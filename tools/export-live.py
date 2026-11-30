#!/usr/bin/env python3
"""
Export the live site's public content so it can be imported into the new theme.

Reads posts, pages, categories, the media list and the testimonial from the
public REST API, and the three attorney bios from their public pages. Elementor
markup is reduced to plain WordPress blocks (paragraphs, headings, lists,
tables, images). Nothing here needs a login.

Usage:  python3 tools/export-live.py <output-folder> [--no-media]

Writes <output-folder>/content.json and <output-folder>/media/*.
Keep the output folder out of this repo: the copy and photos belong to the client.
Then run tools/import-content.php (see docs/migration.md).
"""

import json
import re
import sys
import urllib.parse
import urllib.request
from pathlib import Path

from bs4 import BeautifulSoup, NavigableString

BASE = 'https://bradleygoldsmithlaw.com'
API = BASE + '/wp-json/wp/v2/'
ATTORNEYS = ['jennifer-bradley', 'heidi-goldsmith', 'alissa-gorman']
INLINE = {'a', 'strong', 'em', 'br', 'sup', 'sub'}
SKIP_WIDGETS = {'nav-menu', 'posts', 'MEC', 'wp-widget-wpforms-widget', 'spacer', 'divider', 'boosted-elements-team-member', 'button'}


def get(url):
    request = urllib.request.Request(url, headers={'User-Agent': 'bgl-content-export/1.0'})
    with urllib.request.urlopen(request, timeout=60) as response:
        return response.read()


def api(path):
    return json.loads(get(API + path))


def local_url(url):
    """Links to the live site become root-relative, so they work on staging and after launch."""
    return re.sub(r'^/+', '/', url[len(BASE):] or '/') if url.startswith(BASE) else url


def image_src(img):
    for attr in ('data-src', 'data-lazy-src', 'src'):
        src = img.get(attr, '')
        if src and not src.startswith('data:'):
            return src
    return ''


def image_token(img):
    src = image_src(img)
    if not src:
        return ''
    # Use the original upload, not a resized copy such as photo-300x200.jpg.
    src = re.sub(r'-\d+x\d+(\.\w+)$', r'\1', src)
    return '<!--BGLIMG ' + json.dumps({'file': src.rsplit('/', 1)[-1], 'alt': img.get('alt', '')}) + '-->'


def inline_html(node):
    """Inner HTML of a node, keeping only simple inline tags."""
    node = BeautifulSoup(str(node), 'html.parser').find()
    for tag in node.find_all(['script', 'style', 'noscript', 'img']):
        tag.decompose()
    for tag in node.find_all(True):
        if tag.name == 'b':
            tag.name = 'strong'
        if tag.name == 'i':
            tag.name = 'em'
        if tag.name not in INLINE:
            tag.unwrap()
            continue
        href = tag.get('href')
        tag.attrs = {}
        if tag.name == 'a':
            if not href:
                tag.unwrap()
                continue
            tag['href'] = local_url(href)
    html = node.decode_contents().replace('\xa0', ' ').replace('&nbsp;', ' ')
    html = re.sub(r'\s+', ' ', html)
    html = re.sub(r'^(\s|<br/?>)+|(\s|<br/?>)+$', '', html)
    return html


def list_block(node):
    ordered = node.name == 'ol'
    items = ''
    for li in node.find_all('li', recursive=False):
        nested = ''.join(list_block(child) for child in li.find_all(['ul', 'ol'], recursive=False))
        for child in li.find_all(['ul', 'ol'], recursive=False):
            child.extract()
        text = inline_html(li)
        if text or nested:
            items += f'<!-- wp:list-item -->\n<li>{text}{nested}</li>\n<!-- /wp:list-item -->\n'
    if not items:
        return ''
    tag = 'ol' if ordered else 'ul'
    attrs = ' {"ordered":true}' if ordered else ''
    return f'<!-- wp:list{attrs} -->\n<{tag} class="wp-block-list">{items.rstrip()}</{tag}>\n<!-- /wp:list -->\n\n'


def table_block(node):
    rows = ''
    for tr in node.find_all('tr'):
        cells = ''.join(f'<td>{inline_html(cell)}</td>' for cell in tr.find_all(['td', 'th'], recursive=False))
        if cells:
            rows += f'<tr>{cells}</tr>'
    if not rows:
        return ''
    return f'<!-- wp:table -->\n<figure class="wp-block-table"><table class="has-fixed-layout"><tbody>{rows}</tbody></table></figure>\n<!-- /wp:table -->\n\n'


def paragraph(html):
    return f'<!-- wp:paragraph -->\n<p>{html}</p>\n<!-- /wp:paragraph -->\n\n' if html else ''


def heading(html, level):
    level = min(max(level, 2), 4)
    attrs = '' if level == 2 else ' {"level":%d}' % level
    return f'<!-- wp:heading{attrs} -->\n<h{level} class="wp-block-heading">{html}</h{level}>\n<!-- /wp:heading -->\n\n' if html else ''


def blocks_from(container):
    """Turn the direct children of a rich-text container into block markup."""
    out = ''
    for node in container.children:
        if isinstance(node, NavigableString):
            out += paragraph(inline_html(BeautifulSoup(f'<p>{node}</p>', 'html.parser').p)) if node.strip() else ''
            continue
        if node.name in ('script', 'style', 'noscript'):
            continue
        if node.name in ('ul', 'ol'):
            out += list_block(node)
        elif node.name == 'table':
            out += table_block(node)
        elif re.fullmatch(r'h[1-6]', node.name):
            out += heading(inline_html(node), int(node.name[1]))
        elif node.name == 'dl':
            for part in node.find_all(['dt', 'dd']):
                html = inline_html(part)
                out += paragraph(f'<strong>{html}</strong>' if part.name == 'dt' and html else html)
        elif node.name == 'blockquote':
            out += f'<!-- wp:quote -->\n<blockquote class="wp-block-quote">{blocks_from(node).strip()}</blockquote>\n<!-- /wp:quote -->\n\n'
        elif node.name == 'img':
            out += image_token(node) + '\n\n'
        elif node.name in ('div', 'section', 'article') and node.find(['p', 'ul', 'ol', 'table', 'div', 'h2', 'h3', 'h4'], recursive=False):
            out += blocks_from(node)
        else:
            # A paragraph (or loose wrapper): images inside it become their own blocks, above the text.
            for img in node.find_all('img'):
                if not img.find_parent('noscript'):
                    token = image_token(img)
                    out += token + '\n\n' if token else ''
            out += paragraph(inline_html(node))
    return out


def elementor_blocks(html, skip_first_heading=True):
    """Walk Elementor widgets in page order and keep the ones that hold content."""
    soup = BeautifulSoup(html, 'html.parser')
    widgets = soup.select('[data-widget_type]')
    if not widgets:
        return blocks_from(soup)
    out = ''
    first = skip_first_heading
    for widget in widgets:
        kind = widget['data-widget_type'].split('.')[0]
        box = widget.select_one('.elementor-widget-container') or widget
        if kind in SKIP_WIDGETS:
            continue
        if kind == 'heading':
            if first:  # the page title: the theme prints it in the page header
                first = False
                continue
            tag = box.find(re.compile(r'^h[1-6]$'))
            out += heading(inline_html(tag), int(tag.name[1])) if tag else ''
        elif kind == 'text-editor':
            out += blocks_from(box)
        elif kind == 'image':
            img = next((i for i in box.find_all('img') if not i.find_parent('noscript')), None)
            out += image_token(img) + '\n\n' if img else ''
        elif kind == 'icon-list':
            items = ''.join(f'<li>{inline_html(item)}</li>' for item in box.select('.elementor-icon-list-text'))
            out += list_block(BeautifulSoup(f'<ul>{items}</ul>', 'html.parser').ul)
        elif kind == 'icon-box':
            title = box.select_one('.elementor-icon-box-title')
            text = box.select_one('.elementor-icon-box-description')
            out += heading(inline_html(title), 3) if title else ''
            out += blocks_from(text) if text and text.find(['p', 'ul']) else paragraph(inline_html(text)) if text else ''
    return out


def text_of(html):
    return re.sub(r'\s+', ' ', BeautifulSoup(html, 'html.parser').get_text(' ')).strip()


def cut_sidebar(markup):
    """Practice pages end with a sidebar ("Practice Areas" menu, "Latest News"). Drop it and the firm-name sign-off."""
    markup = re.split(r'<!-- wp:heading[^>]*-->\s*<h\d[^>]*>(?:Practice Areas|Latest News)</h\d>', markup)[0]
    return markup.replace(paragraph('Bradley Goldsmith Law'), '')


def main():
    out_dir = Path(sys.argv[1])
    with_media = '--no-media' not in sys.argv
    (out_dir / 'media').mkdir(parents=True, exist_ok=True)

    site = json.loads(get(BASE + '/wp-json/'))
    categories = api('categories?per_page=100&_fields=id,slug,name,parent,description')
    category_by_id = {c['id']: c for c in categories}
    media = api('media?per_page=100&_fields=id,source_url,alt_text,title,mime_type')
    media_by_id = {m['id']: m for m in media}

    def featured(item):
        found = media_by_id.get(item.get('featured_media') or 0)
        return found['source_url'].rsplit('/', 1)[-1] if found else ''

    posts = []
    for post in api('posts?per_page=100&_fields=id,slug,link,date,modified,featured_media,categories,content,excerpt,title'):
        posts.append({
            'id': post['id'],
            'slug': post['slug'],
            'path': local_url(post['link']),
            'title': text_of(post['title']['rendered']),
            'date': post['date'],
            'modified': post['modified'],
            'categories': [category_by_id[c]['slug'] for c in post['categories'] if c in category_by_id],
            'featured': featured(post),
            'content': elementor_blocks(post['content']['rendered'], skip_first_heading=False),
        })

    pages = []
    raw_pages = api('pages?per_page=100&_fields=id,slug,link,parent,featured_media,content,title,modified,menu_order')
    slug_by_id = {p['id']: p['slug'] for p in raw_pages}
    for page in raw_pages:
        content = elementor_blocks(page['content']['rendered'])
        if slug_by_id.get(page['parent']) in ('practice-areas', 'about'):
            content = cut_sidebar(content)
        pages.append({
            'id': page['id'],
            'slug': page['slug'],
            'path': local_url(page['link']),
            'parent': slug_by_id.get(page['parent'], ''),
            'title': text_of(page['title']['rendered']),
            'modified': page['modified'],
            'featured': featured(page),
            'content': content,
        })

    # Practice area cards on the overview page: heading, one paragraph, "Learn more".
    overview = BeautifulSoup(next(p for p in raw_pages if p['slug'] == 'practice-areas')['content']['rendered'], 'html.parser')
    cards = []
    title = None
    for widget in overview.select('[data-widget_type]'):
        kind = widget['data-widget_type'].split('.')[0]
        if kind == 'heading':
            title = text_of(str(widget))
        elif kind == 'text-editor' and title:
            cards.append({'title': title, 'text': text_of(str(widget))})
        elif kind == 'button' and cards and 'url' not in cards[-1]:
            link = widget.find('a')
            cards[-1]['url'] = local_url(link.get('href', '')) if link else ''
    intro = cards.pop(0)['text'] if cards and cards[0]['title'] == 'Practice Areas' else ''

    attorneys = []
    team = BeautifulSoup(next(p for p in raw_pages if p['slug'] == 'about')['content']['rendered'], 'html.parser')
    roles = {}
    for member in team.select('[data-widget_type^="boosted-elements-team-member"]'):
        name = text_of(str(member.select_one('.boosted-elements-team-heading')))
        roles[name] = {
            'role': text_of(str(member.select_one('.boosted-elements-team-job-title'))),
            'phone': re.sub(r'\s*-\s*', '-', text_of(str(member.select_one('.boosted-elements-team-description')))),
        }
    for slug in ATTORNEYS:
        page = BeautifulSoup(get(f'{BASE}/attorneys/{slug}/'), 'html.parser')
        article = page.select_one('article')
        body = article.select_one('.entry-content') or article
        heading_tag = page.select_one('h1')
        name = text_of(str(heading_tag)) if heading_tag else slug.replace('-', ' ').title()
        img = next((i for i in article.find_all('img') if image_src(i)), None)
        attorneys.append({
            'slug': slug,
            'path': f'/attorneys/{slug}/',
            'name': name,
            'photo': image_src(img).rsplit('/', 1)[-1] if img else '',
            'content': blocks_from(body),
            **roles.get(name, {}),
        })

    testimonials = [
        {'name': text_of(t['title']['rendered']), 'quote': text_of(t['content']['rendered'])}
        for t in api('testimonials?per_page=50&_fields=title,content')
    ]

    files = []
    for item in media:
        name = urllib.parse.unquote(item['source_url'].rsplit('/', 1)[-1])
        files.append({'id': item['id'], 'file': name, 'url': item['source_url'], 'alt': item['alt_text'], 'mime': item['mime_type']})
        target = out_dir / 'media' / name
        if with_media and not target.exists():
            target.write_bytes(get(item['source_url']))

    export = {
        'source': BASE,
        'site': {'name': site['name'], 'tagline': site['description'], 'logo': media_by_id.get(site.get('site_logo') or 0, {}).get('source_url', '').rsplit('/', 1)[-1]},
        'categories': [{'slug': c['slug'], 'name': text_of(c['name']), 'parent': category_by_id.get(c['parent'], {}).get('slug', '')} for c in categories],
        'posts': posts,
        'pages': pages,
        'practice_intro': intro,
        'practice_cards': cards,
        'attorneys': attorneys,
        'testimonials': testimonials,
        'media': files,
    }
    (out_dir / 'content.json').write_text(json.dumps(export, indent=2, ensure_ascii=False), encoding='utf-8')
    print(f"{len(posts)} posts, {len(pages)} pages, {len(attorneys)} attorneys, {len(testimonials)} testimonials, {len(files)} media files -> {out_dir}")


if __name__ == '__main__':
    main()
