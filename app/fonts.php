<?php
/**
 * Fonts: pick a heading font and a body font from the Google Fonts library, and serve them from this site.
 *
 * The owner searches the library on the Fonts tab of Settings → Theme Settings and adds a font. This site's server
 * downloads the font files once, from Google's file host, into the uploads folder. After that visitors are served the
 * files from your own site and never contact Google, which keeps it private, fast and inside the performance budget.
 *
 * The WordPress Font Library was not used for the download: its server-side install only records Google's address
 * (the Site Editor's screen downloads the files in the browser instead), and WordPress prints only fonts that the
 * styles use. Here the server does the download, and the fonts are applied through the theme's own font variables
 * (--font-heading for headings, --font-sans for body text), so every block and template follows.
 *
 * The library's list comes from WordPress's own Google Fonts collection (the one the Site Editor shows).
 *
 * Ported from the Cobble & Candle theme (same author), adapted to this theme’s font variables.
 */

defined( 'ABSPATH' ) || exit;

/** Installed fonts: slug => name, stack, category and faces. */
const BGL_FONTS_OPTION = 'bgl_fonts';
/** Which installed font is used for headings (display) and body text (sans), and the heading weight. */
const BGL_FONT_ROLES_OPTION = 'bgl_font_roles';
/** The project's font budget for one page, in bytes (120 KB). */
const BGL_FONTS_BUDGET = 122880;
/** The most fonts kept on a site, and styles per font, so the uploads folder and the page stay light. */
const BGL_FONTS_MAX_FAMILIES = 6;
const BGL_FONTS_MAX_STYLES   = 6;

/**
 * Whether this site can use the Google Fonts list (WordPress 6.5 or newer).
 *
 * @return bool
 */
function bgl_fonts_supported() {
	return class_exists( 'WP_REST_Font_Collections_Controller' );
}

/**
 * Whether the active theme draws its type from the --font-display and --font-sans variables (this theme does).
 *
 * @return bool
 */
function bgl_fonts_theme_ready() {
	return true;
}

/**
 * Where the downloaded fonts are kept.
 *
 * @return array{path: string, url: string}
 */
function bgl_fonts_dir() {
	$uploads = wp_upload_dir( null, false );
	return array(
		'path' => trailingslashit( $uploads['basedir'] ) . 'bgl-fonts',
		'url'  => trailingslashit( $uploads['baseurl'] ) . 'bgl-fonts',
	);
}

/**
 * Human label for a font weight.
 *
 * @param int $weight 100-900.
 * @return string
 */
function bgl_font_weight_label( $weight ) {
	$names = array(
		100 => __( 'Thin', 'sage' ),
		200 => __( 'Extra light', 'sage' ),
		300 => __( 'Light', 'sage' ),
		400 => __( 'Regular', 'sage' ),
		500 => __( 'Medium', 'sage' ),
		600 => __( 'Semi bold', 'sage' ),
		700 => __( 'Bold', 'sage' ),
		800 => __( 'Extra bold', 'sage' ),
		900 => __( 'Black', 'sage' ),
	);
	return $names[ (int) $weight ] ?? (string) $weight;
}

/**
 * The fallback fonts for a category, used while the file loads and if it ever fails.
 *
 * @param string $category Google Fonts category.
 * @return string
 */
function bgl_font_fallback( $category ) {
	switch ( $category ) {
		case 'serif':
			return 'Georgia, "Times New Roman", serif';
		case 'monospace':
			return 'ui-monospace, "SFMono-Regular", Menlo, Consolas, monospace';
		case 'handwriting':
			return '"Segoe Print", "Bradley Hand", cursive';
		case 'display':
			return 'Georgia, serif';
		default:
			return 'system-ui, -apple-system, "Segoe UI", Roboto, sans-serif';
	}
}

/**
 * The whole Google Fonts collection as WordPress serves it. Large, so used only to build the index and to find the
 * file addresses when a font is added.
 *
 * @return array<int, array<string, mixed>>|WP_Error
 */
function bgl_gfonts_collection() {
	if ( get_transient( 'bgl_gfonts_down' ) ) {
		return new WP_Error( 'bgl_fonts_unreachable', __( 'The Google Fonts list could not be loaded. Check that this site can reach the internet and try again in a minute.', 'sage' ) );
	}
	if ( ! bgl_fonts_supported() ) {
		return new WP_Error( 'bgl_fonts_unsupported', __( 'This version of WordPress cannot browse Google Fonts. Update WordPress to 6.5 or newer.', 'sage' ) );
	}
	wp_raise_memory_limit( 'admin' ); // The whole library is big (tens of MB while it is decoded).
	$response = rest_do_request( new WP_REST_Request( 'GET', '/wp/v2/font-collections/google-fonts' ) );
	$data     = $response->get_data();
	if ( 200 !== $response->get_status() || empty( $data['font_families'] ) || ! is_array( $data['font_families'] ) ) {
		set_transient( 'bgl_gfonts_down', 1, MINUTE_IN_SECONDS );
		return new WP_Error( 'bgl_fonts_unreachable', __( 'The Google Fonts list could not be loaded. Check that this site can reach the internet and try again in a minute.', 'sage' ) );
	}
	return $data['font_families'];
}

/**
 * A small searchable index of the library: slug => name, category, styles and a preview image.
 * Styles are "400", "700", "400i" (italic). Cached for 12 hours.
 *
 * @return array<string, array{name: string, cat: string, v: array<int, string>, preview: string}>|WP_Error
 */
function bgl_gfonts_index() {
	$cached = get_transient( 'bgl_gfonts_index' );
	if ( is_array( $cached ) && $cached ) {
		return $cached;
	}
	$families = bgl_gfonts_collection();
	if ( is_wp_error( $families ) ) {
		return $families;
	}
	$index = array();
	foreach ( $families as $entry ) {
		$settings = (array) ( $entry['font_family_settings'] ?? array() );
		$slug     = sanitize_title( (string) ( $settings['slug'] ?? '' ) );
		$name     = sanitize_text_field( (string) ( $settings['name'] ?? '' ) );
		if ( '' === $slug || '' === $name ) {
			continue;
		}
		$styles = array();
		foreach ( (array) ( $settings['fontFace'] ?? array() ) as $face ) {
			$weight = (string) ( $face['fontWeight'] ?? '' );
			if ( preg_match( '/^[1-9]00\z/D', $weight ) ) { // Fixed weights only: one file each.
				$styles[] = $weight . ( 'italic' === ( $face['fontStyle'] ?? '' ) ? 'i' : '' );
			}
		}
		if ( ! $styles ) {
			continue;
		}
		sort( $styles );
		$preview = (string) ( $settings['preview'] ?? '' );
		$index[ $slug ] = array(
			'name'    => $name,
			'cat'     => (string) ( ( (array) ( $entry['categories'] ?? array() ) )[0] ?? '' ),
			'v'       => array_values( array_unique( $styles ) ),
			// Only WordPress's own preview host is ever loaded in the admin.
			'preview' => 's.w.org' === wp_parse_url( $preview, PHP_URL_HOST ) && 0 === strpos( $preview, 'https://' ) ? $preview : '',
		);
	}
	uasort( $index, static fn( $a, $b ) => strcasecmp( $a['name'], $b['name'] ) );
	set_transient( 'bgl_gfonts_index', $index, 12 * HOUR_IN_SECONDS );
	return $index;
}

/**
 * Families to show before the owner has searched: well-liked, readable choices that suit a law firm.
 *
 * @return array<int, string> Slugs.
 */
function bgl_gfonts_popular() {
	return array( 'vollkorn', 'lora', 'merriweather', 'source-serif-4', 'libre-baskerville', 'crimson-pro', 'atkinson-hyperlegible', 'inter', 'source-sans-3', 'open-sans', 'work-sans', 'nunito-sans' );
}

/**
 * Search the index.
 *
 * @param string $query    Words in the name.
 * @param string $category serif | sans-serif | display | handwriting | monospace | ''.
 * @param int    $page     1-based.
 * @param int    $per_page Results per page.
 * @return array{items: array<string, array>, total: int, pages: int, page: int}|WP_Error
 */
function bgl_gfonts_search( $query, $category, $page, $per_page = 12 ) {
	$index = bgl_gfonts_index();
	if ( is_wp_error( $index ) ) {
		return $index;
	}
	$query = trim( (string) $query );
	if ( '' === $query && '' === $category ) {
		$matches = array();
		foreach ( bgl_gfonts_popular() as $slug ) {
			if ( isset( $index[ $slug ] ) ) {
				$matches[ $slug ] = $index[ $slug ];
			}
		}
	} else {
		$matches = array_filter(
			$index,
			static fn( $font ) => ( '' === $query || false !== stripos( $font['name'], $query ) ) && ( '' === $category || $font['cat'] === $category )
		);
	}
	if ( '' !== $query ) {
		$needle = strtolower( $query );
		$rank   = static function ( $name ) use ( $needle ) {
			$name = strtolower( $name );
			return 0 === strpos( $name, $needle ) ? 0 : ( false !== strpos( $name, ' ' . $needle ) ? 1 : 2 );
		};
		uasort( $matches, static fn( $a, $b ) => ( $rank( $a['name'] ) <=> $rank( $b['name'] ) ) ?: strcasecmp( $a['name'], $b['name'] ) );
	}
	$total = count( $matches );
	$pages = max( 1, (int) ceil( $total / $per_page ) );
	$page  = max( 1, min( $pages, (int) $page ) );
	return array(
		'items' => array_slice( $matches, ( $page - 1 ) * $per_page, $per_page, true ),
		'total' => $total,
		'pages' => $pages,
		'page'  => $page,
	);
}

/**
 * The styles to tick when adding a font: Regular and Bold if the family has them, otherwise its first regular style.
 *
 * @param array<int, string> $styles Styles of a family ("400", "700i").
 * @return array<int, string>
 */
function bgl_gfonts_default_styles( array $styles ) {
	$wanted = array_values( array_intersect( array( '400', '700' ), $styles ) );
	if ( $wanted ) {
		return $wanted;
	}
	$upright = array_values( array_filter( $styles, static fn( $style ) => 'i' !== substr( $style, -1 ) ) );
	return $upright ? array( $upright[0] ) : array( $styles[0] );
}

/**
 * Fonts added to this site.
 *
 * @return array<string, array{name: string, stack: string, cat: string, faces: array<int, array{weight: int, style: string, file: string, bytes: int}>}>
 */
function bgl_fonts_installed() {
	$saved = get_option( BGL_FONTS_OPTION, array() );
	$out   = array();
	foreach ( is_array( $saved ) ? $saved : array() as $slug => $font ) {
		if ( ! is_array( $font ) || ! is_array( $font['faces'] ?? null ) || ! preg_match( '/^[a-z0-9-]+\z/D', (string) $slug ) ) {
			continue;
		}
		// Re-checked on every read: these values are printed into the page's CSS, so they are never trusted just
		// because they were clean when saved.
		$name = trim( (string) preg_replace( '/[^A-Za-z0-9 \-]/', '', is_scalar( $font['name'] ?? null ) ? (string) $font['name'] : '' ) );
		if ( '' === $name ) {
			continue;
		}
		$faces = array();
		foreach ( $font['faces'] as $face ) {
			if ( ! is_array( $face ) || ! preg_match( '/^[a-z0-9-]+\.woff2\z/D', is_scalar( $face['file'] ?? null ) ? (string) $face['file'] : '' ) ) {
				continue;
			}
			$faces[] = array(
				'weight' => max( 100, min( 900, (int) ( $face['weight'] ?? 400 ) ) ),
				'style'  => 'italic' === ( $face['style'] ?? '' ) ? 'italic' : 'normal',
				'file'   => (string) $face['file'],
				'bytes'  => max( 0, (int) ( $face['bytes'] ?? 0 ) ),
			);
		}
		if ( ! $faces ) {
			continue;
		}
		$cat = in_array( $font['cat'] ?? '', array( 'serif', 'sans-serif', 'display', 'handwriting', 'monospace' ), true ) ? (string) $font['cat'] : '';
		$out[ (string) $slug ] = array(
			'name'  => $name,
			'cat'   => $cat,
			'stack' => '"' . $name . '", ' . bgl_font_fallback( $cat ),
			'faces' => $faces,
		);
	}
	return $out;
}

/**
 * Download a font from the library into this site.
 *
 * Only addresses that the library itself lists, on Google's font file host over https, are fetched. Each file must be
 * a real WOFF2 and under 600 KB. All files are checked before any is kept, so a failure leaves nothing behind.
 *
 * @param string             $slug   Family slug from the index.
 * @param array<int, string> $styles Styles to add ("400", "700i").
 * @return true|WP_Error
 */
function bgl_fonts_install( $slug, array $styles ) {
	$slug      = sanitize_title( $slug );
	$installed = bgl_fonts_installed();
	if ( ! preg_match( '/^[a-z0-9-]+\z/D', $slug ) ) {
		return new WP_Error( 'bgl_fonts_unknown', __( 'That font is not in the Google Fonts library.', 'sage' ) );
	}
	if ( isset( $installed[ $slug ] ) ) {
		return new WP_Error( 'bgl_fonts_have', __( 'That font is already on your site.', 'sage' ) );
	}
	if ( count( $installed ) >= BGL_FONTS_MAX_FAMILIES ) {
		return new WP_Error( 'bgl_fonts_max', __( 'Your site already has the most fonts it keeps. Remove one first: fewer fonts load faster.', 'sage' ) );
	}
	$index = bgl_gfonts_index();
	if ( is_wp_error( $index ) ) {
		return $index;
	}
	if ( ! isset( $index[ $slug ] ) ) {
		return new WP_Error( 'bgl_fonts_unknown', __( 'That font is not in the Google Fonts library.', 'sage' ) );
	}
	$styles = array_values( array_unique( array_intersect( array_map( 'strval', $styles ), $index[ $slug ]['v'] ) ) );
	if ( ! $styles ) {
		return new WP_Error( 'bgl_fonts_none', __( 'Choose at least one style to add.', 'sage' ) );
	}
	if ( count( $styles ) > BGL_FONTS_MAX_STYLES ) {
		return new WP_Error( 'bgl_fonts_many', __( 'Choose fewer styles: each one adds to the page’s weight.', 'sage' ) );
	}

	// File addresses come from the library's own list, never from the request.
	$families = bgl_gfonts_collection();
	if ( is_wp_error( $families ) ) {
		return $families;
	}
	$sources = array();
	foreach ( $families as $entry ) {
		$settings = (array) ( $entry['font_family_settings'] ?? array() );
		if ( sanitize_title( (string) ( $settings['slug'] ?? '' ) ) !== $slug ) {
			continue;
		}
		foreach ( (array) ( $settings['fontFace'] ?? array() ) as $face ) {
			$key = (string) ( $face['fontWeight'] ?? '' ) . ( 'italic' === ( $face['fontStyle'] ?? '' ) ? 'i' : '' );
			if ( in_array( $key, $styles, true ) && is_string( $face['src'] ?? null ) ) {
				$sources[ $key ] = $face['src'];
			}
		}
		break;
	}

	require_once ABSPATH . 'wp-admin/includes/file.php';
	// Cap each download a little over the 600 KB limit and refuse redirects, so a bad answer cannot make this site fetch a
	// large body or follow the request elsewhere. A body over the cap is then thrown away by the size check below.
	$limit = static function ( $args, $url ) {
		if ( 'fonts.gstatic.com' === wp_parse_url( (string) $url, PHP_URL_HOST ) ) {
			$args['limit_response_size'] = 614401;
			$args['redirection']         = 0;
		}
		return $args;
	};
	add_filter( 'http_request_args', $limit, 10, 2 );
	try {
		$temp = array();
		wp_raise_memory_limit( 'admin' );
		if ( function_exists( 'set_time_limit' ) ) {
			set_time_limit( 120 ); // Up to six downloads, each limited to 15 seconds below.
		}
		foreach ( $styles as $style ) {
			$src = $sources[ $style ] ?? '';
			$url = wp_parse_url( $src );
			if ( 'https' !== ( $url['scheme'] ?? '' ) || 'fonts.gstatic.com' !== ( $url['host'] ?? '' ) ) {
				bgl_fonts_discard( $temp );
				return new WP_Error( 'bgl_fonts_source', __( 'That font’s file is not on Google’s font server, so it was not downloaded.', 'sage' ) );
			}
			$file = download_url( $src, 15 );
			if ( is_wp_error( $file ) ) {
				bgl_fonts_discard( $temp );
				return new WP_Error( 'bgl_fonts_download', __( 'The font could not be downloaded. Try again in a minute.', 'sage' ) );
			}
			$temp[ $style ] = $file;
			$size           = (int) filesize( $file );
			$magic          = (string) file_get_contents( $file, false, null, 0, 4 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- the first four bytes of a file just downloaded to a temporary path.
			if ( $size < 1000 || $size > 614400 || 'wOF2' !== $magic ) {
				bgl_fonts_discard( $temp );
				return new WP_Error( 'bgl_fonts_invalid', __( 'The downloaded file was not a usable font, so nothing was added.', 'sage' ) );
			}
		}

	} finally {
		remove_filter( 'http_request_args', $limit, 10 );
	}

	$dir = bgl_fonts_dir();
	if ( ! wp_mkdir_p( $dir['path'] ) ) {
		bgl_fonts_discard( $temp );
		return new WP_Error( 'bgl_fonts_dir', __( 'The uploads folder is not writable, so the font could not be saved.', 'sage' ) );
	}
	$faces = array();
	foreach ( $temp as $style => $file ) {
		$name   = $slug . '-' . $style . '.woff2';
		$target = trailingslashit( $dir['path'] ) . $name;
		if ( ! copy( $file, $target ) ) {
			wp_delete_file( $target );
			bgl_fonts_discard( $temp );
			foreach ( $faces as $done ) {
				wp_delete_file( trailingslashit( $dir['path'] ) . $done['file'] );
			}
			return new WP_Error( 'bgl_fonts_save', __( 'The font could not be saved to the uploads folder.', 'sage' ) );
		}
		chmod( $target, defined( 'FS_CHMOD_FILE' ) ? FS_CHMOD_FILE : 0644 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_chmod -- the download starts as a private temporary file; this gives the saved font WordPress's normal file mode so the web server can read it.
		$faces[] = array(
			'weight' => (int) $style,
			'style'  => 'i' === substr( $style, -1 ) ? 'italic' : 'normal',
			'file'   => $name,
			'bytes'  => (int) filesize( $target ),
		);
	}
	bgl_fonts_discard( $temp );

	// A font name becomes CSS, so it keeps only letters, digits, spaces and hyphens.
	$clean_name = trim( (string) preg_replace( '/[^A-Za-z0-9 \-]/', '', $index[ $slug ]['name'] ) );
	$installed[ $slug ] = array(
		'name'  => '' !== $clean_name ? $clean_name : $slug,
		'cat'   => $index[ $slug ]['cat'],
		'stack' => '"' . ( '' !== $clean_name ? $clean_name : $slug ) . '", ' . bgl_font_fallback( $index[ $slug ]['cat'] ),
		'faces' => $faces,
	);
	update_option( BGL_FONTS_OPTION, $installed, false );
	return true;
}

/**
 * Delete temporary download files.
 *
 * @param array<string, string> $files Paths.
 */
function bgl_fonts_discard( array $files ) {
	foreach ( $files as $file ) {
		wp_delete_file( $file );
	}
}

/**
 * Remove a font and its files, and stop using it.
 *
 * @param string $slug Installed font slug.
 * @return bool
 */
function bgl_fonts_remove( $slug ) {
	$installed = bgl_fonts_installed();
	if ( ! isset( $installed[ $slug ] ) ) {
		return false;
	}
	$dir = bgl_fonts_dir();
	foreach ( $installed[ $slug ]['faces'] as $face ) {
		if ( preg_match( '/^[a-z0-9-]+\.woff2\z/D', (string) $face['file'] ) ) {
			wp_delete_file( trailingslashit( $dir['path'] ) . $face['file'] );
		}
	}
	unset( $installed[ $slug ] );
	update_option( BGL_FONTS_OPTION, $installed, false );
	$roles = (array) get_option( BGL_FONT_ROLES_OPTION, array() );
	foreach ( array( 'display', 'sans' ) as $role ) {
		if ( ( $roles[ $role ] ?? '' ) === $slug ) {
			$roles[ $role ] = '';
		}
	}
	update_option( BGL_FONT_ROLES_OPTION, $roles );
	return true;
}

/**
 * Which fonts are used where, limited to fonts that are installed.
 *
 * @return array{display: string, sans: string, display_weight: int}
 */
function bgl_font_roles() {
	$saved     = (array) get_option( BGL_FONT_ROLES_OPTION, array() );
	$installed = bgl_fonts_installed();
	$roles     = array(
		'display'        => '',
		'sans'           => '',
		'display_weight' => 0,
	);
	foreach ( array( 'display', 'sans' ) as $role ) {
		$value          = $saved[ $role ] ?? '';
		$slug           = is_scalar( $value ) ? (string) $value : '';
		$roles[ $role ] = isset( $installed[ $slug ] ) ? $slug : '';
	}
	if ( '' !== $roles['display'] ) {
		$weights = bgl_font_upright_weights( $installed[ $roles['display'] ] );
		$wanted  = (int) ( $saved['display_weight'] ?? 0 );
		// The weight must be one this font really has; otherwise Regular, or the lightest it has.
		$roles['display_weight'] = in_array( $wanted, $weights, true ) ? $wanted : ( in_array( 400, $weights, true ) ? 400 : (int) min( $weights ) );
	}
	return $roles;
}

/**
 * The upright (non-italic) weights an installed font has.
 *
 * @param array<string, mixed> $font Installed font.
 * @return array<int, int>
 */
function bgl_font_upright_weights( array $font ) {
	$weights = array();
	foreach ( (array) $font['faces'] as $face ) {
		if ( 'normal' === $face['style'] ) {
			$weights[] = (int) $face['weight'];
		}
	}
	sort( $weights );
	return $weights ? $weights : array( 400 );
}

/**
 * Total size in bytes of the fonts the page loads (only fonts that are in use).
 *
 * @return int
 */
function bgl_fonts_in_use_bytes() {
	$roles     = bgl_font_roles();
	$installed = bgl_fonts_installed();
	$bytes     = 0;
	foreach ( array_unique( array_filter( array( $roles['display'], $roles['sans'] ) ) ) as $slug ) {
		foreach ( $installed[ $slug ]['faces'] as $face ) {
			$bytes += (int) $face['bytes'];
		}
	}
	return $bytes;
}

/**
 * CSS for the chosen fonts: the @font-face rules and the theme's font variables. Empty when none is chosen.
 * `html:root` is more specific than the theme's [data-theme] blocks, so this wins whichever style is active.
 *
 * @return string
 */
function bgl_fonts_css() {
	$roles     = bgl_font_roles();
	$installed = bgl_fonts_installed();
	if ( '' === $roles['display'] && '' === $roles['sans'] ) {
		return '';
	}
	$dir   = bgl_fonts_dir();
	$faces = '';
	$vars  = '';
	$done  = array();
	foreach ( array(
		'display' => '--font-heading',
		'sans'    => '--font-sans',
	) as $role => $variable ) {
		$slug = $roles[ $role ];
		if ( '' === $slug ) {
			continue;
		}
		$font = $installed[ $slug ];
		if ( ! isset( $done[ $slug ] ) ) {
			$done[ $slug ] = true;
			foreach ( $font['faces'] as $face ) {
				$faces .= sprintf(
					'@font-face{font-family:"%1$s";font-style:%2$s;font-weight:%3$d;font-display:swap;src:url("%4$s") format("woff2");}',
					$font['name'],
					'italic' === $face['style'] ? 'italic' : 'normal',
					(int) $face['weight'],
					esc_url_raw( trailingslashit( $dir['url'] ) . $face['file'] )
				);
			}
		}
		$vars .= $variable . ':' . $font['stack'] . ';--wp--preset--font-family--' . ( 'display' === $role ? 'heading' : $role ) . ':' . $font['stack'] . ';';
	}
	if ( '' !== $roles['display'] ) {
		$vars .= '--display-weight:' . (int) $roles['display_weight'] . ';';
		$has_italic = false;
		foreach ( $installed[ $roles['display'] ]['faces'] as $face ) {
			$has_italic = $has_italic || 'italic' === $face['style'];
		}
		if ( ! $has_italic ) {
			$vars .= '--em-style:normal;'; // No italic file: do not let the browser slant the letters itself.
		}
	}
	return $faces . 'html:root{' . $vars . '}';
}

/**
 * The files worth preloading: the headline and body fonts in their regular style.
 *
 * @return array<int, string> URLs.
 */
function bgl_fonts_preloads() {
	$roles     = bgl_font_roles();
	$installed = bgl_fonts_installed();
	$dir       = bgl_fonts_dir();
	$urls      = array();
	foreach ( array(
		'display' => $roles['display_weight'],
		'sans'    => 400,
	) as $role => $weight ) {
		if ( '' === $roles[ $role ] ) {
			continue;
		}
		foreach ( $installed[ $roles[ $role ] ]['faces'] as $face ) {
			if ( 'normal' === $face['style'] && (int) $face['weight'] === (int) $weight ) {
				$urls[] = trailingslashit( $dir['url'] ) . $face['file'];
				break;
			}
		}
	}
	return array_values( array_unique( $urls ) );
}

/**
 * Print the chosen fonts on the front end, after the theme's own styles so they win.
 */
function bgl_fonts_print() {
	if ( ! bgl_fonts_theme_ready() ) {
		return;
	}
	$css = bgl_fonts_css();
	if ( '' === $css ) {
		return;
	}
	foreach ( bgl_fonts_preloads() as $url ) {
		printf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url( $url ) );
	}
	echo '<style id="bgl-custom-fonts">' . $css . "</style>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built by bgl_fonts_css() from sanitized names, numbers and escaped URLs.
}
add_action( 'wp_head', 'bgl_fonts_print', 100 );

/**
 * Tell the theme not to preload its own headline font when a different one is chosen.
 *
 * @param bool $skip Whether to skip.
 * @return bool
 */
function bgl_fonts_skip_theme_preload( $skip ) {
	return $skip || ( bgl_fonts_theme_ready() && '' !== bgl_font_roles()['display'] );
}

/**
 * The block editor shows the same fonts as the site.
 *
 * @param array<string, mixed> $settings Editor settings.
 * @return array<string, mixed>
 */
function bgl_fonts_editor( $settings ) {
	if ( bgl_fonts_theme_ready() ) {
		$css = bgl_fonts_css();
		if ( '' !== $css ) {
			$settings['styles'][] = array( 'css' => $css );
		}
	}
	return $settings;
}
add_filter( 'block_editor_settings_all', 'bgl_fonts_editor', 30 );

/**
 * Handle the Fonts tab: save the choice, add a font, remove a font.
 */
function bgl_fonts_handle() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to change fonts.', 'sage' ), 403 );
	}
	check_admin_referer( 'bgl_fonts' );
	$do     = isset( $_POST['bgl_do'] ) ? sanitize_key( wp_unslash( $_POST['bgl_do'] ) ) : '';
	$notice = 'fonts-error';
	$error  = null;

	if ( 'install' === $do ) {
		$slug   = isset( $_POST['bgl_font'] ) && is_string( $_POST['bgl_font'] ) ? sanitize_title( wp_unslash( $_POST['bgl_font'] ) ) : '';
		$chosen = isset( $_POST['bgl_weights'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['bgl_weights'] ) ) : array();
		$chosen = array_values( array_filter( $chosen, static fn( $weight ) => (bool) preg_match( '/^[1-9]00\z/D', $weight ) ) );
		$styles = $chosen;
		if ( ! empty( $_POST['bgl_italics'] ) ) {
			foreach ( $chosen as $weight ) {
				$styles[] = $weight . 'i'; // Added only if the family has that italic: the installer keeps real styles only.
			}
		}
		$result = bgl_fonts_install( $slug, $styles );
		if ( true === $result ) {
			$notice = 'fonts-added';
			// "Use and download" from the preview: put the new font to work straight away.
			$use = isset( $_POST['bgl_use'] ) ? sanitize_key( wp_unslash( $_POST['bgl_use'] ) ) : '';
			if ( in_array( $use, array( 'display', 'sans' ), true ) ) {
				$roles         = bgl_font_roles();
				$roles[ $use ] = $slug;
				if ( 'display' === $use ) {
					// Headings read best in a heavier weight when one was added.
					$heavy                   = array_values( array_intersect( array( '600', '700', '500', '800' ), $chosen ) );
					$roles['display_weight'] = (int) ( $heavy[0] ?? ( $chosen[0] ?? 400 ) );
				}
				update_option( BGL_FONT_ROLES_OPTION, $roles );
				\App\settings_mark_done( 'fonts' );
				$notice = 'fonts-used';
			}
		} else {
			$error = $result;
		}
	} elseif ( 'remove' === $do ) {
		$slug   = isset( $_POST['bgl_font'] ) && is_string( $_POST['bgl_font'] ) ? sanitize_key( wp_unslash( $_POST['bgl_font'] ) ) : '';
		$notice = bgl_fonts_remove( $slug ) ? 'fonts-removed' : 'fonts-error';
		$error  = 'fonts-error' === $notice ? new WP_Error( 'bgl_fonts_gone', __( 'That font is not on your site.', 'sage' ) ) : null;
	} elseif ( 'roles' === $do || 'reset' === $do ) {
		$installed = bgl_fonts_installed();
		$roles     = array(
			'display'        => '',
			'sans'           => '',
			'display_weight' => 0,
		);
		if ( 'roles' === $do ) {
			foreach ( array( 'display', 'sans' ) as $role ) {
				$slug           = isset( $_POST[ 'bgl_font_' . $role ] ) ? sanitize_key( wp_unslash( $_POST[ 'bgl_font_' . $role ] ) ) : '';
				$roles[ $role ] = isset( $installed[ $slug ] ) ? $slug : '';
			}
			$roles['display_weight'] = isset( $_POST['bgl_display_weight'] ) ? absint( wp_unslash( $_POST['bgl_display_weight'] ) ) : 0;
		}
		update_option( BGL_FONT_ROLES_OPTION, $roles );
		\App\settings_mark_done( 'fonts' ); // Counts toward setup progress in Theme Settings.
		$notice = 'fonts-saved';
	}
	if ( is_wp_error( $error ) ) {
		set_transient( 'bgl_fonts_error_' . get_current_user_id(), $error->get_error_message(), MINUTE_IN_SECONDS );
	}
	wp_safe_redirect( add_query_arg( 'notice', $notice, \App\settings_url( 'fonts' ) ) );
	exit;
}
add_action( 'admin_post_bgl_fonts', 'bgl_fonts_handle' );

/**
 * The nonce field for the Fonts forms. WordPress's wp_nonce_field() gives every copy the same id, which is invalid on a
 * page with several forms, so this prints the same hidden field without one.
 */
function bgl_fonts_nonce() {
	echo '<input type="hidden" name="_wpnonce" value="' . esc_attr( wp_create_nonce( 'bgl_fonts' ) ) . '">';
}

/**
 * A form that posts to the Fonts handler.
 *
 * @param string $do      roles | reset | install | remove.
 * @param string $label   Button text.
 * @param string $class   Button class.
 * @param array  $hidden  Extra hidden fields: name => value.
 */
function bgl_fonts_button( $do, $label, $class = 'button', array $hidden = array() ) {
	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline">
		<input type="hidden" name="action" value="bgl_fonts">
		<input type="hidden" name="bgl_do" value="<?php echo esc_attr( $do ); ?>">
		<?php foreach ( $hidden as $name => $value ) : ?>
			<input type="hidden" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>">
		<?php endforeach; ?>
		<?php bgl_fonts_nonce(); ?>
		<button type="submit" class="<?php echo esc_attr( $class ); ?>"><?php echo esc_html( $label ); ?></button>
	</form>
	<?php
}

/**
 * The Fonts tab.
 */
function bgl_render_fonts_step() {
	$installed = bgl_fonts_installed();
	$roles     = bgl_font_roles();
	$notice    = isset( $_GET['notice'] ) ? sanitize_key( wp_unslash( $_GET['notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- status flag only.
	$error     = get_transient( 'bgl_fonts_error_' . get_current_user_id() );
	if ( false !== $error ) {
		delete_transient( 'bgl_fonts_error_' . get_current_user_id() );
	}
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- search words, a category and a page number: read-only.
	$query    = isset( $_GET['fq'] ) ? sanitize_text_field( wp_unslash( $_GET['fq'] ) ) : '';
	$category = isset( $_GET['fcat'] ) ? sanitize_key( wp_unslash( $_GET['fcat'] ) ) : '';
	$page     = isset( $_GET['fpage'] ) ? absint( wp_unslash( $_GET['fpage'] ) ) : 1;
	// phpcs:enable
	$categories = array(
		'serif'       => __( 'Serif', 'sage' ),
		'sans-serif'  => __( 'Sans serif', 'sage' ),
		'display'     => __( 'Display', 'sage' ),
		'handwriting' => __( 'Handwriting', 'sage' ),
		'monospace'   => __( 'Monospace', 'sage' ),
	);
	$category   = isset( $categories[ $category ] ) ? $category : '';
	$bytes      = bgl_fonts_in_use_bytes();
	?>
	<h2><?php esc_html_e( 'Fonts', 'sage' ); ?></h2>
	<p><?php esc_html_e( 'Choose the fonts for your headings and your text from the Google Fonts library. Each font is downloaded once and then served from your own site, so your visitors never contact Google.', 'sage' ); ?></p>

	<?php if ( false !== $error ) : ?>
		<div class="notice notice-error inline" role="alert"><p><?php echo esc_html( (string) $error ); ?></p></div>
	<?php elseif ( 'fonts-added' === $notice ) : ?>
		<div class="notice notice-success inline"><p><?php esc_html_e( 'Font added. Choose where to use it below.', 'sage' ); ?></p></div>
	<?php elseif ( 'fonts-used' === $notice ) : ?>
		<div class="notice notice-success inline"><p><?php esc_html_e( 'Font downloaded and now in use. Reload your site to see it.', 'sage' ); ?></p></div>
	<?php elseif ( 'fonts-removed' === $notice ) : ?>
		<div class="notice notice-success inline"><p><?php esc_html_e( 'Font removed.', 'sage' ); ?></p></div>
	<?php elseif ( 'fonts-saved' === $notice ) : ?>
		<div class="notice notice-success inline"><p><?php esc_html_e( 'Saved. Reload your site to see the fonts.', 'sage' ); ?></p></div>
	<?php endif; ?>

	<?php if ( ! bgl_fonts_theme_ready() ) : ?>
		<div class="notice notice-warning inline"><p><?php esc_html_e( 'This theme is not active, so these fonts will not show on your site.', 'sage' ); ?></p></div>
	<?php endif; ?>

	<h3><?php esc_html_e( 'Where to use your fonts', 'sage' ); ?></h3>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="bgl_fonts">
		<input type="hidden" name="bgl_do" value="roles">
		<?php bgl_fonts_nonce(); ?>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="bgl-font-display"><?php esc_html_e( 'Headings', 'sage' ); ?></label></th>
				<td>
					<select id="bgl-font-display" name="bgl_font_display">
						<option value=""><?php esc_html_e( 'The theme’s own font', 'sage' ); ?></option>
						<?php foreach ( $installed as $slug => $font ) : ?>
							<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $roles['display'], $slug ); ?>><?php echo esc_html( $font['name'] ); ?></option>
						<?php endforeach; ?>
					</select>
					<?php if ( '' !== $roles['display'] ) : ?>
						<label for="bgl-display-weight" class="screen-reader-text"><?php esc_html_e( 'Heading weight', 'sage' ); ?></label>
						<select id="bgl-display-weight" name="bgl_display_weight">
							<?php foreach ( bgl_font_upright_weights( $installed[ $roles['display'] ] ) as $weight ) : ?>
								<option value="<?php echo esc_attr( (string) $weight ); ?>" <?php selected( $roles['display_weight'], $weight ); ?>><?php echo esc_html( bgl_font_weight_label( $weight ) ); ?></option>
							<?php endforeach; ?>
						</select>
					<?php endif; ?>
					<p class="description"><?php esc_html_e( 'Page titles and the big lines on every page.', 'sage' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="bgl-font-sans"><?php esc_html_e( 'Text', 'sage' ); ?></label></th>
				<td>
					<select id="bgl-font-sans" name="bgl_font_sans">
						<option value=""><?php esc_html_e( 'The theme’s own font', 'sage' ); ?></option>
						<?php foreach ( $installed as $slug => $font ) : ?>
							<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $roles['sans'], $slug ); ?>><?php echo esc_html( $font['name'] ); ?></option>
						<?php endforeach; ?>
					</select>
					<p class="description"><?php esc_html_e( 'Paragraphs, buttons, menus and forms. Add Regular and Bold so bold text looks right.', 'sage' ); ?></p>
				</td>
			</tr>
		</table>
		<p class="bgl-actions">
			<button type="submit" class="button button-primary"><?php esc_html_e( 'Save fonts', 'sage' ); ?></button>
		</p>
	</form>
	<?php if ( '' !== $roles['display'] || '' !== $roles['sans'] ) : ?>
		<p><?php bgl_fonts_button( 'reset', __( 'Go back to the theme’s fonts', 'sage' ) ); ?></p>
		<p class="description">
			<?php
			echo esc_html(
				sprintf(
					/* translators: 1: size in kilobytes, 2: the budget in kilobytes. */
					__( 'Your fonts add %1$d KB to each page. The aim is %2$d KB or less: fewer styles load faster.', 'sage' ),
					(int) round( $bytes / 1024 ),
					(int) round( BGL_FONTS_BUDGET / 1024 )
				)
			);
			echo $bytes > BGL_FONTS_BUDGET ? ' ' . esc_html__( 'That is over the aim, so consider removing a style or a font.', 'sage' ) : '';
			?>
		</p>
	<?php endif; ?>

	<h3><?php esc_html_e( 'Fonts on your site', 'sage' ); ?></h3>
	<?php if ( ! $installed ) : ?>
		<p class="description"><?php esc_html_e( 'None yet. Add one from the library below.', 'sage' ); ?></p>
	<?php else : ?>
		<table class="widefat striped bgl-fonts-table" style="max-width:900px">
			<thead><tr>
				<th scope="col"><?php esc_html_e( 'Font', 'sage' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Styles', 'sage' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Used for', 'sage' ); ?></th>
				<th scope="col"><span class="screen-reader-text"><?php esc_html_e( 'Remove', 'sage' ); ?></span></th>
			</tr></thead>
			<tbody>
			<?php foreach ( $installed as $slug => $font ) : ?>
				<?php
				$labels = array();
				$size   = 0;
				foreach ( $font['faces'] as $face ) {
					$labels[] = bgl_font_weight_label( $face['weight'] ) . ( 'italic' === $face['style'] ? ' ' . __( 'italic', 'sage' ) : '' );
					$size    += (int) $face['bytes'];
				}
				$uses = array();
				if ( $roles['display'] === $slug ) {
					$uses[] = __( 'Headings', 'sage' );
				}
				if ( $roles['sans'] === $slug ) {
					$uses[] = __( 'Text', 'sage' );
				}
				?>
				<tr>
					<td><strong><?php echo esc_html( $font['name'] ); ?></strong></td>
					<td>
						<?php echo esc_html( implode( ', ', $labels ) . ' · ' . (int) round( $size / 1024 ) . ' KB' ); ?>
						<?php if ( $size > 102400 ) : ?>
							<br><span class="description"><?php esc_html_e( 'Large: this font alone is over 100 KB. Regular only, or a lighter font, will load faster.', 'sage' ); ?></span>
						<?php endif; ?>
					</td>
					<td><?php echo esc_html( $uses ? implode( ', ', $uses ) : __( 'Not used yet', 'sage' ) ); ?></td>
					<td><?php bgl_fonts_button( 'remove', __( 'Remove', 'sage' ), 'button', array( 'bgl_font' => $slug ) ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>

	<h3 id="bgl-font-search"><?php esc_html_e( 'Add a font from Google Fonts', 'sage' ); ?></h3>
	<form method="get" action="<?php echo esc_url( admin_url( 'options-general.php' ) ); ?>" class="bgl-font-search">
		<input type="hidden" name="page" value="bgl-settings">
		<input type="hidden" name="tab" value="fonts">
		<p>
			<label for="bgl-font-q"><strong><?php esc_html_e( 'Search by name', 'sage' ); ?></strong></label><br>
			<input type="search" id="bgl-font-q" name="fq" class="regular-text" value="<?php echo esc_attr( $query ); ?>" placeholder="<?php esc_attr_e( 'For example Lora or Playfair', 'sage' ); ?>">
			<label for="bgl-font-cat" class="screen-reader-text"><?php esc_html_e( 'Style of font', 'sage' ); ?></label>
			<select id="bgl-font-cat" name="fcat">
				<option value=""><?php esc_html_e( 'Every kind', 'sage' ); ?></option>
				<?php foreach ( $categories as $key => $label ) : ?>
					<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $category, $key ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
			<button type="submit" class="button"><?php esc_html_e( 'Search', 'sage' ); ?></button>
		</p>
	</form>
	<?php
	$results = bgl_gfonts_search( $query, $category, $page );
	if ( is_wp_error( $results ) ) :
		?>
		<div class="notice notice-error inline" role="alert"><p><?php echo esc_html( $results->get_error_message() ); ?></p></div>
		<?php
	else :
		?>
		<p class="description">
			<?php
			if ( '' === $query && '' === $category ) {
				esc_html_e( 'A few popular choices. Search to see all of them.', 'sage' );
			} else {
				echo esc_html(
					sprintf(
						/* translators: %d: number of fonts found. */
						_n( '%d font found.', '%d fonts found.', $results['total'], 'sage' ),
						$results['total']
					)
				);
			}
			?>
		</p>
		<div class="bgl-font-grid" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:12px;max-width:1000px">
			<?php foreach ( $results['items'] as $slug => $font ) : ?>
				<?php
				$have     = isset( $installed[ $slug ] );
				$upright  = array_values( array_filter( $font['v'], static fn( $style ) => 'i' !== substr( $style, -1 ) ) );
				$defaults = bgl_gfonts_default_styles( $font['v'] );
				$has_ital = (bool) array_filter( $font['v'], static fn( $style ) => 'i' === substr( $style, -1 ) );
				?>
				<div class="bgl-font-card" style="background:#fff;border:1px solid #dcdcde;border-radius:8px;padding:12px">
					<?php if ( '' !== $font['preview'] ) : ?>
						<img src="<?php echo esc_url( $font['preview'] ); ?>" alt="<?php echo esc_attr( sprintf( /* translators: %s: font name. */ __( '%s, sample text', 'sage' ), $font['name'] ) ); ?>" loading="lazy" style="max-width:100%;height:40px;object-fit:contain;object-position:left">
					<?php endif; ?>
					<p style="margin:6px 0"><strong><?php echo esc_html( $font['name'] ); ?></strong> <span class="description"><?php echo esc_html( $categories[ $font['cat'] ] ?? '' ); ?></span></p>
					<?php if ( $have ) : ?>
						<p class="description"><?php esc_html_e( 'Already on your site.', 'sage' ); ?></p>
					<?php else : ?>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<input type="hidden" name="action" value="bgl_fonts">
							<input type="hidden" name="bgl_do" value="install">
							<input type="hidden" name="bgl_font" value="<?php echo esc_attr( $slug ); ?>">
							<?php bgl_fonts_nonce(); ?>
							<fieldset>
								<legend class="screen-reader-text"><?php echo esc_html( sprintf( /* translators: %s: font name. */ __( 'Styles of %s to add', 'sage' ), $font['name'] ) ); ?></legend>
								<?php foreach ( $upright as $style ) : ?>
									<label style="display:inline-block;margin:0 10px 4px 0">
										<input type="checkbox" name="bgl_weights[]" value="<?php echo esc_attr( $style ); ?>" <?php checked( in_array( $style, $defaults, true ) ); ?>>
										<?php echo esc_html( bgl_font_weight_label( (int) $style ) ); ?>
									</label>
								<?php endforeach; ?>
								<?php if ( $has_ital ) : ?>
									<br><label><input type="checkbox" name="bgl_italics" value="1"> <?php esc_html_e( 'Also add italics', 'sage' ); ?></label>
								<?php endif; ?>
							</fieldset>
							<p class="bgl-actions" style="margin:8px 0 0">
								<?php
								$bgl_weights = array();
								foreach ( $upright as $style ) {
									$bgl_weights[] = array(
										'value'   => $style,
										'label'   => bgl_font_weight_label( (int) $style ),
										'checked' => in_array( $style, $defaults, true ),
									);
								}
								?>
								<button type="button" class="button" data-bgl-font-preview data-slug="<?php echo esc_attr( $slug ); ?>" data-name="<?php echo esc_attr( $font['name'] ); ?>" data-weights="<?php echo esc_attr( (string) wp_json_encode( $bgl_weights ) ); ?>">
									<?php esc_html_e( 'Preview', 'sage' ); ?><span class="screen-reader-text"> <?php echo esc_html( $font['name'] ); ?></span>
								</button>
								<button type="submit" class="button button-primary"><?php esc_html_e( 'Add this font', 'sage' ); ?></button>
							</p>
						</form>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		</div>
		<?php if ( $results['pages'] > 1 ) : ?>
			<p class="bgl-actions" style="margin-top:14px">
				<?php
				$base = array(
					'page' => 'bgl-settings',
					'tab'  => 'fonts',
					'fq'   => $query,
					'fcat' => $category,
				);
				if ( $results['page'] > 1 ) {
					printf( '<a class="button" href="%s#bgl-font-search">%s</a> ', esc_url( add_query_arg( $base + array( 'fpage' => $results['page'] - 1 ), admin_url( 'options-general.php' ) ) ), esc_html__( 'Previous', 'sage' ) );
				}
				echo esc_html(
					sprintf(
						/* translators: 1: current page, 2: number of pages. */
						__( 'Page %1$d of %2$d', 'sage' ),
						$results['page'],
						$results['pages']
					)
				);
				if ( $results['page'] < $results['pages'] ) {
					printf( ' <a class="button" href="%s#bgl-font-search">%s</a>', esc_url( add_query_arg( $base + array( 'fpage' => $results['page'] + 1 ), admin_url( 'options-general.php' ) ) ), esc_html__( 'Next', 'sage' ) );
				}
				?>
			</p>
		<?php endif; ?>
	<?php endif; ?>


	<dialog class="bgl-font-dialog" id="bgl-font-dialog" aria-labelledby="bgl-font-dialog-title" data-ajax="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" data-nonce="<?php echo esc_attr( wp_create_nonce( 'bgl_fonts' ) ); ?>" data-loading="<?php esc_attr_e( 'Loading the preview…', 'sage' ); ?>" data-failed="<?php esc_attr_e( 'The preview could not be loaded. You can still add the font.', 'sage' ); ?>">
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="bgl_fonts">
			<input type="hidden" name="bgl_do" value="install">
			<input type="hidden" name="bgl_font" value="">
			<?php bgl_fonts_nonce(); ?>

			<h2 id="bgl-font-dialog-title"></h2>
			<p class="description"><?php esc_html_e( 'The preview loads this font from Google in your browser only. Once you use it, the files are served from your own site and visitors never contact Google.', 'sage' ); ?></p>

			<p>
				<label for="bgl-font-sample"><strong><?php esc_html_e( 'Try your own words', 'sage' ); ?></strong></label><br>
				<input type="text" class="large-text" id="bgl-font-sample" value="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
			</p>

			<div class="bgl-font-preview" data-bgl-font-sample aria-live="polite">
				<p class="bgl-font-preview__heading" data-bgl-font-heading></p>
				<p class="bgl-font-preview__text"><?php esc_html_e( 'You know your child. We know Pennsylvania school law. This is how paragraphs, menus and buttons will read in this font, with some bold text here.', 'sage' ); ?> <strong><?php esc_html_e( 'Bold text looks like this.', 'sage' ); ?></strong></p>
				<p class="bgl-font-preview__small">ABCDEFGHIJKLMNOPQRSTUVWXYZ abcdefghijklmnopqrstuvwxyz 0123456789 (610) 750-5565</p>
			</div>
			<p class="bgl-font-dialog__status" role="status"></p>

			<fieldset>
				<legend><strong><?php esc_html_e( 'Styles to download', 'sage' ); ?></strong></legend>
				<div data-bgl-font-weights></div>
			</fieldset>

			<fieldset>
				<legend><strong><?php esc_html_e( 'Use this font for', 'sage' ); ?></strong></legend>
				<label><input type="radio" name="bgl_use" value="display" checked> <?php esc_html_e( 'Headings', 'sage' ); ?></label>
				<label><input type="radio" name="bgl_use" value="sans"> <?php esc_html_e( 'Text', 'sage' ); ?></label>
				<label><input type="radio" name="bgl_use" value=""> <?php esc_html_e( 'Just add it for now', 'sage' ); ?></label>
			</fieldset>

			<p class="bgl-actions">
				<button type="submit" class="button button-primary"><?php esc_html_e( 'Use and download', 'sage' ); ?></button>
				<button type="button" class="button" data-bgl-font-close><?php esc_html_e( 'Close', 'sage' ); ?></button>
			</p>
		</form>
	</dialog>
	<?php
}

/**
 * File addresses for one library font, for the live preview in Theme Settings.
 * Only Google's font file host is ever returned, and only to people who can manage settings.
 *
 * @link https://developer.wordpress.org/reference/hooks/wp_ajax_action/
 */
function bgl_fonts_preview_faces() {
	check_ajax_referer( 'bgl_fonts' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( null, 403 );
	}
	$slug = isset( $_GET['slug'] ) ? sanitize_title( wp_unslash( $_GET['slug'] ) ) : '';
	if ( ! preg_match( '/^[a-z0-9-]+\z/D', $slug ) ) {
		wp_send_json_error( null, 400 );
	}
	$faces = get_transient( 'bgl_gfont_faces_' . $slug );
	if ( ! is_array( $faces ) ) {
		$families = bgl_gfonts_collection();
		if ( is_wp_error( $families ) ) {
			wp_send_json_error( array( 'message' => $families->get_error_message() ), 503 );
		}
		$faces = array();
		foreach ( $families as $entry ) {
			$settings = (array) ( $entry['font_family_settings'] ?? array() );
			if ( sanitize_title( (string) ( $settings['slug'] ?? '' ) ) !== $slug ) {
				continue;
			}
			foreach ( (array) ( $settings['fontFace'] ?? array() ) as $face ) {
				$src    = is_string( $face['src'] ?? null ) ? $face['src'] : '';
				$weight = (string) ( $face['fontWeight'] ?? '' );
				$parts  = wp_parse_url( $src );
				// Upright, fixed weights from Google's file host only.
				if ( 'italic' === ( $face['fontStyle'] ?? '' ) || ! preg_match( '/^[1-9]00\z/D', $weight ) || 'https' !== ( $parts['scheme'] ?? '' ) || 'fonts.gstatic.com' !== ( $parts['host'] ?? '' ) ) {
					continue;
				}
				$faces[] = array(
					'weight' => (int) $weight,
					'src'    => esc_url_raw( $src ),
				);
			}
			break;
		}
		set_transient( 'bgl_gfont_faces_' . $slug, $faces, 12 * HOUR_IN_SECONDS );
	}
	wp_send_json_success( array( 'faces' => $faces ) );
}
add_action( 'wp_ajax_bgl_font_faces', 'bgl_fonts_preview_faces' );
