import json
import os
import posixpath
import re
import subprocess
import sys
from functools import lru_cache
from html import escape
from urllib.parse import quote, unquote, urlsplit

# Maintainers curate Featured by folder name so title edits do not change the selection.
FEATURED_BLUEPRINTS = {
    'brewcommerce',
    'friends-cors',
    'news-piel',
    'news-spiel',
    'organization-kentwood',
    'organization-koinonia',
    'personal-readymade',
    'personal-substrata',
    'portfolio-grammer',
    'portfolio-vueo',
    'slide-deck',
    'student-cv-editorial',
    'student-cv-studio',
    'student-cv-swiss',
    'woocommerce-test-store-hello-elementor',
    'yoga-school',
}


def gallery_metadata(meta, slug):
    """
    Publish one selection for the gallery tab and Playground's category search.

    >>> gallery_metadata({'categories': ['Apps', 'featured']}, 'example')
    {'categories': ['Apps'], 'featured': False}
    >>> pick = next(iter(FEATURED_BLUEPRINTS))
    >>> gallery_metadata({'categories': ['Apps', 'Featured']}, pick)
    {'categories': ['Apps', 'Featured'], 'featured': True}
    >>> gallery_metadata({'categories': ['Apps', 'Travel']}, pick)
    {'categories': ['Apps', 'Travel', 'Featured'], 'featured': True}
    """
    featured = slug in FEATURED_BLUEPRINTS
    categories = [name for name in meta.get('categories', []) if name.lower() != 'featured']
    if featured:
        categories.append('Featured')
    return {**meta, 'categories': categories, 'featured': featured}


@lru_cache(maxsize=512)
def get_last_commit_for_file(path):
    """
    Get the commit hash where this specific file was last changed.
    This ensures URLs are stable and only change when the file itself changes.
    """
    try:
        result = subprocess.check_output(
            ['git', 'log', '-1', '--format=%H', '--', path],
            text=True
        ).strip()
        return result if result else 'trunk'
    except Exception:
        return 'trunk'


def build_raw_repo_url(path):
    rel = path.lstrip('./').replace('\\', '/')
    commit_hash = get_last_commit_for_file(path)
    return 'https://raw.githubusercontent.com/wordpress/blueprints/{rev}/{path}'.format(
        rev=commit_hash,
        path=rel
    )


def build_raw_blueprint_url(path):
    return build_raw_repo_url(path)


def build_preview_url(path):
    return 'https://playground.wordpress.net/?blueprint-url={0}'.format(build_raw_blueprint_url(path))


def build_edit_url(path):
    """
    >>> from urllib.parse import parse_qs
    >>> path = 'blueprints/brewcommerce/blueprint.json'
    >>> edit = urlsplit(build_edit_url(path))
    >>> edit.path
    '/'
    >>> parse_qs(edit.query) == {'blueprint-url': [build_raw_blueprint_url(path)], 'overlay': ['blueprint']}
    True
    """
    return build_preview_url(path) + '&overlay=blueprint'


def resolve_screenshot_path(meta, blueprint_path):
    screenshot = meta.get('screenshot')
    if screenshot:
        normalized = screenshot.replace('\\', '/').lstrip('./')
        if normalized.startswith('http://') or normalized.startswith('https://'):
            return normalized
        if screenshot.startswith('/'):
            return normalized
        blueprint_dir = os.path.dirname(blueprint_path).replace('\\', '/')
        return f"{blueprint_dir}/{normalized}".replace('//', '/')

    blueprint_dir = os.path.dirname(blueprint_path)
    return os.path.join(blueprint_dir, 'screenshot.jpg').replace('\\', '/')


def screenshot_source_exists(path):
    if not path:
        return False
    if re.match(r'^[a-z]+://', path):
        return True
    absolute = os.path.abspath(path)
    return os.path.exists(absolute)


def build_screenshot_html(preview, screenshot_path, title):
    label = title or 'Blueprint'
    if screenshot_source_exists(screenshot_path):
        return '<p align="left"><img src="{src}" alt="{alt} screenshot" width="400"></p>'.format(
            preview=preview,
            src=screenshot_path,
            alt=label
        )
    return '<p align="left"><em>No screenshot yet for {name}. Open it in Playground.</em></p>'.format(
        name=label,
        preview=preview
    )

def build_json_index():
    index = {}
    for root, dirs, files in os.walk('blueprints'):
        for file in files:
            if file == 'blueprint.json':
                path = os.path.join(root, file)
                with open(path, 'r') as f:
                    data = json.load(f)
                    meta = data.get('meta', {})
                    meta_with_media = dict(meta)
                    screenshot_path = resolve_screenshot_path(meta, path)
                    if screenshot_source_exists(screenshot_path):
                        if screenshot_path.startswith('http://') or screenshot_path.startswith('https://'):
                            screenshot_url = screenshot_path
                        else:
                            screenshot_url = build_raw_repo_url(screenshot_path)
                        meta_with_media['screenshot_url'] = screenshot_url
                    mobile_path = os.path.join(os.path.dirname(path), 'screenshot-mobile.jpg').replace('\\', '/')
                    if os.path.exists(mobile_path):
                        meta_with_media['screenshot_mobile_url'] = build_raw_repo_url(mobile_path)
                    index[path] = gallery_metadata(meta_with_media, os.path.basename(root))
    # Playground displays the index in order. Sort each group by title.
    index = dict(sorted(index.items(), key=lambda item: (
        not item[1]['featured'],
        item[1].get('title', '')
    )))
    with open('index.json', 'w') as f:
        json.dump(index, f, indent=2)
    return index


def get_dot_template_files():
    dot_template_files = []
    for root, dirs, files in os.walk('.'):
        for file in files:
            if file.endswith('.template'):
                path = os.path.join(root, file)
                dot_template_files.append(path)
    return dot_template_files


def build_gallery_html(index_data=None):
    """
    Generate gallery.html from gallery.html.template and embed the blueprint index JSON
    so the front-end can render without additional network requests.
    """
    template_file = 'gallery.html.template'
    output_file = 'gallery.html'

    if os.path.exists(template_file):
        with open(template_file, 'r') as f:
            content = f.read()

        placeholder = '{BLUEPRINT_INDEX_JSON}'
        if placeholder in content:
            if index_data is None:
                if os.path.exists('index.json'):
                    with open('index.json', 'r') as index_file:
                        index_data = json.load(index_file)
                else:
                    index_data = {}

            serialized_index = json.dumps(index_data or {}, ensure_ascii=False, separators=(',', ':'))
            serialized_index = serialized_index.replace('</script', '<\\/script')
            content = content.replace(placeholder, serialized_index)

        with open(output_file, 'w') as f:
            f.write(content)


def build_markdown_table():
    with open('index.json', 'r') as f:
        index = json.load(f)
    entries = []
    for path, meta in index.items():
        title = meta.get('title', '')
        display_title = title or 'Untitled Blueprint'
        if meta.get('featured'):
            display_title = f"<strong>{display_title}</strong>"

        preview = build_preview_url(path)
        screenshot_path = resolve_screenshot_path(meta, path)
        screenshot_html = build_screenshot_html(preview, screenshot_path, title)

        description = meta.get('description', '')
        description_html = f'<p>{description}</p>' if description else ''

        preview_button = f'<p><a href="{preview}"><img src="playground-preview-button.svg" alt="Try it in Playground" width="220"></a></p>'
        edit_url = escape(build_edit_url(path))
        author = meta.get('author', '').strip()
        if author:
            author_link = f'<a href="https://github.com/{author}">@{author}</a>'
            meta_line = (
                '<p><small>'
                f'By {author_link} • <a href="https://github.com/wordpress/blueprints/blob/trunk/{path}">View source</a> '
                f'• <a href="{edit_url}">Edit</a>'
                '</small></p>'
            )
        else:
            meta_line = (
                '<p><small>'
                f'<a href="https://github.com/wordpress/blueprints/blob/trunk/{path}">View source</a> '
                f'• <a href="{edit_url}">Edit</a>'
                '</small></p>'
            )

        entry = (
            f'<h2>{display_title}</h2>\n'
            f'{description_html}\n'
            f'{meta_line}\n'
            f'{preview_button}\n'
            f'{screenshot_html}\n'
            '<br clear="all">\n'
        )

        entries.append(entry)

    formatted_table = '\n\n'.join(entries)

    # Replace "{BLUEPRINTS_TABLE}" in all the *.template files
    DOT_TEMPLATE_FILES = get_dot_template_files()
    for file in DOT_TEMPLATE_FILES:
        with open(file, 'r') as f:
            template = f.read()
            with open(file.replace('.template', ''), 'w') as f:
                f.write(re.sub(r'{BLUEPRINTS_TABLE}', ''.join(formatted_table), template))


def rewrite_branch_urls_to_trunk():
    with open('index.json', 'r') as f:
        index = json.load(f)

    for path, meta in index.items():
        with open(path, 'r') as f:
            original_blueprint = f.read()
            json_blueprint = json.loads(original_blueprint)
            blueprint_dir = os.path.dirname(path).replace('\\', '/')
            map_url_resources(
                json_blueprint,
                lambda url: branch_url_mapper(url, blueprint_dir)
            )
            new_blueprint = json.dumps(json_blueprint, indent="\t")
            # Only write if content changed to avoid unnecessary modifications
            if original_blueprint != new_blueprint:
                with open(path, 'w') as f:
                    f.write(new_blueprint)


def map_url_resources(blueprint_fragment, mapper):
    """
    Recursively map URL resources in a blueprint using a mapper function.
    A URL resource is a dictionary with a "resource": "url" entry, and a "url" key.
    """
    if isinstance(blueprint_fragment, dict):
        if 'resource' in blueprint_fragment and blueprint_fragment['resource'] == 'url' and 'url' in blueprint_fragment:
            blueprint_fragment['url'] = mapper(blueprint_fragment['url'])
        else:
            for key, value in blueprint_fragment.items():
                map_url_resources(value, mapper)
    elif isinstance(blueprint_fragment, list):
        for item in blueprint_fragment:
            map_url_resources(item, mapper)

def branch_url_mapper(url, blueprint_dir):
    """
    Rewrite a local raw GitHub Blueprint attachment URL to upstream trunk.

    >>> branch_url_mapper('HTTPS://RAW.GITHUBUSERCONTENT.COM/contributor/blueprints/feature/blueprints/fix/blueprints/woo-shipping/sample_products.xml', 'blueprints/woo-shipping')
    'https://raw.githubusercontent.com/wordpress/blueprints/trunk/blueprints/woo-shipping/sample_products.xml'
    >>> branch_url_mapper('https://raw.githubusercontent.com/contributor/blueprints/feature/blueprints/woo-shipping/sample_products.xml?cache=1', 'blueprints/woo-shipping')
    'https://raw.githubusercontent.com/contributor/blueprints/feature/blueprints/woo-shipping/sample_products.xml?cache=1'
    >>> branch_url_mapper('https://raw.githubusercontent.com/contributor/blueprints/feature/blueprints/tt5-demo/tt5-demo-content.xml', 'blueprints/woo-shipping')
    'https://raw.githubusercontent.com/contributor/blueprints/feature/blueprints/tt5-demo/tt5-demo-content.xml'
    >>> branch_url_mapper('https://raw.githubusercontent.com/example/external/main/data.xml', 'blueprints/woo-shipping')
    'https://raw.githubusercontent.com/example/external/main/data.xml'
    >>> branch_url_mapper('https://raw.githubusercontent.com/example/external/main/blueprints/not-in-this-repository.xml', 'blueprints/woo-shipping')
    'https://raw.githubusercontent.com/example/external/main/blueprints/not-in-this-repository.xml'
    """
    try:
        parsed = urlsplit(url)
        port = parsed.port
    except ValueError:
        return url

    if (
        parsed.scheme.lower() != 'https'
        or (parsed.hostname or '').lower() != 'raw.githubusercontent.com'
        or parsed.username
        or parsed.password
        or port not in (None, 443)
        or parsed.query
        or parsed.fragment
    ):
        return url

    try:
        normalized_path = posixpath.normpath(unquote(parsed.path, errors='strict'))
    except UnicodeDecodeError:
        return url

    # A fork URL is a repository attachment only when the referenced file is
    # present beside this Blueprint in the checkout. Preserve external URLs.
    blueprint_dir = blueprint_dir.replace('\\', '/').strip('/')
    blueprint_prefix = blueprint_dir + '/'
    marker = '/' + blueprint_prefix
    marker_position = normalized_path.rfind(marker)
    if marker_position < 0:
        return url

    resource_path = normalized_path[marker_position + 1:]
    if (
        not blueprint_dir
        or posixpath.normpath(blueprint_dir) != blueprint_dir
        or not resource_path.startswith(blueprint_prefix)
        or posixpath.normpath(resource_path) != resource_path
        or not os.path.isfile(resource_path)
    ):
        return url
    return (
        'https://raw.githubusercontent.com/wordpress/blueprints/trunk/'
        + quote(resource_path, safe='/')
    )

if '--test' in sys.argv:
    print("Running doctests")
    import doctest
    failures, _ = doctest.testmod()
    sys.exit(1 if failures else 0)
else:
    print("Reindexing")
    index_data = build_json_index()
    build_markdown_table()
    build_gallery_html(index_data)
    rewrite_branch_urls_to_trunk()
