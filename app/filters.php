<?php

/**
 * Theme filters.
 */

namespace App;

/**
 * End trimmed excerpts with an ellipsis only. Cards already link to the full article,
 * so a second "Continued" link inside them would be a duplicate for screen readers.
 *
 * @link https://developer.wordpress.org/reference/hooks/excerpt_more/
 */
add_filter('excerpt_more', fn (): string => ' &hellip;');
