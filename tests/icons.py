# Builds inc/icons/set.php, the theme's icons, from the Tabler Icons package (MIT).
#
# Usage, from the theme folder:
#   mkdir -p /tmp/tabler && cd /tmp/tabler && npm pack @tabler/icons && tar -xzf tabler-icons-*.tgz
#   python3 -I tests/icons.py /tmp/tabler/package
#
# The package is read as data only: every shape is checked against a short
# list of SVG elements, attributes and plain values, and nothing in it is run.
# To add or remove an icon, change GROUPS below and build the file again; keep
# inc/icons/LICENSE.txt in step with the package's LICENSE.
#
# It also builds inc/icons/more.php, the library: the rest of the package under
# the same groups (CATEGORIES), without letters and numbers and without the many
# small variations of one icon (VARIATIONS).
import json
import os
import re
import sys
import xml.etree.ElementTree as ET

if len(sys.argv) != 2:
    raise SystemExit('usage: python3 -I tests/icons.py <path to the unpacked @tabler/icons package>')
pkg = sys.argv[1]
theme = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
version = json.load(open(f'{pkg}/package.json', encoding='utf-8'))['version']
if not re.fullmatch(r'\d+\.\d+\.\d+', version):
    raise SystemExit(f'unexpected package version {version!r}')

# The icons the theme ships, by group. A name ending in -filled comes from Tabler's filled set.
GROUPS = {
    'general': 'check x plus minus circle-check circle-check-filled circle-x circle-plus info-circle alert-triangle help-circle star star-filled heart heart-filled bookmark flag bolt sparkles crown award trophy medal thumb-up mood-smile bell search eye lock lock-open shield-check key settings adjustments filter list-check clipboard-check calendar calendar-event clock hourglass alarm infinity square-check rosette-discount-check badge certificate gift confetti circle circle-dot square square-rounded square-half rectangle capsule-horizontal point dots asterisk hand-stop zoom-in',
    'arrows': 'arrow-right arrow-left arrow-up arrow-down arrow-up-right arrow-narrow-right arrow-narrow-left chevron-right chevron-left chevron-down chevron-up chevrons-right circle-arrow-right external-link download upload refresh repeat arrows-maximize corner-down-right switch-horizontal arrows-horizontal login logout arrows-vertical arrow-bar-to-left arrow-bar-to-right arrow-bar-to-up arrow-autofit-content arrow-autofit-width maximize',
    'ui': 'section layout-rows layout-columns columns-1 columns-2 columns-3 layout-sidebar layout-sidebar-right spacing-vertical separator-horizontal layout-distribute-horizontal layout-cards layout-board heading pilcrow align-left align-center align-right layout-align-top layout-align-middle layout-align-bottom circle-dashed bold italic list list-details list-numbers hand-click icons letter-t info-square-rounded progress forms photo-scan library-photo slideshow arrows-diff marquee-2 tabs app-window layout-list tooltip toggle-left toggle-right cookie user-shield 123 focus-2 layout-navbar menu-2 list-tree text-caption square-rounded-chevron-down repeat-once box-multiple arrow-back-up arrow-forward-up trash copy copy-plus clipboard eye-off dots-vertical grip-vertical layout-sidebar-left-collapse layout-sidebar-left-expand template components corner-left-up separator-vertical layout-bottombar box-align-bottom-left box-align-bottom-right viewport-narrow viewport-wide transition-right layers-intersect select pointer cursor-text underline h-1 h-2 h-3 h-4 parentheses article abc language letter-s letter-m letter-l antenna-bars-2 antenna-bars-3 antenna-bars-5',
    'contact': 'phone phone-filled phone-call mail mail-opened message message-circle messages message-dots send at headset speakerphone inbox address-book id world-www link share rss qrcode help',
    'shop': 'shopping-cart shopping-bag basket building-store credit-card cash coin coins wallet receipt discount percentage tag tags gift-card truck truck-delivery truck-return package box barcode currency-baht currency-dollar pig-money calculator building-bank adjustments-horizontal',
    'business': 'briefcase building building-skyscraper chart-bar chart-line chart-pie trending-up target bulb rocket presentation file-text files folder clipboard-list checklist report-analytics user-check users-group sitemap puzzle gavel license writing signature stack-2 layout-grid timeline scale copyright',
    'people': 'user users user-circle user-plus mood-happy friends man woman accessible school heart-handshake baby-carriage',
    'tech': 'device-laptop device-desktop device-mobile device-tablet device-tv code terminal-2 cloud cloud-upload database server wifi cpu world api plug battery printer fingerprint robot brain keyboard mouse bluetooth device-gamepad-2 headphones',
    'places': 'home map-pin map-pin-filled map map-2 compass navigation route building-community plane car bus bike train ship parking beach mountain tent globe',
    'media': 'photo camera video movie player-play player-play-filled player-pause music microphone volume brush palette pencil ruler scissors book book-2 books news notebook quote typography color-swatch layout photo-star bucket-droplet',
    'nature': 'leaf plant plant-2 tree flower sun moon cloud-rain snowflake droplet flame recycle paw heartbeat stethoscope pill first-aid-kit dental yoga run barbell swimming coffee cup tools-kitchen-2 chef-hat pizza salad bread glass-full cake',
    'brands': 'brand-facebook brand-instagram brand-x brand-tiktok brand-youtube brand-line brand-linkedin brand-whatsapp brand-telegram brand-messenger brand-pinterest brand-threads brand-discord brand-github brand-google brand-apple brand-android brand-spotify brand-shopee brand-visa brand-mastercard brand-paypal brand-stripe brand-alipay brand-amazon brand-google-maps brand-wechat brand-snapchat brand-reddit brand-vimeo brand-twitch brand-dribbble brand-behance brand-figma brand-wordpress',
}

SVG = '{http://www.w3.org/2000/svg}'
SHAPES = {'path', 'circle', 'rect', 'line', 'polyline', 'polygon', 'ellipse'}
ATTRS = {'d', 'cx', 'cy', 'r', 'rx', 'ry', 'x', 'y', 'width', 'height', 'x1', 'y1', 'x2', 'y2', 'points', 'fill', 'stroke', 'stroke-width'}
VALUE = re.compile(r'^[0-9A-Za-z .,\-]+$')
PAINT = {'none', 'currentColor'}


def inner(path):
    text = open(path, encoding='utf-8').read()
    if '<!' in text or '<?xml-stylesheet' in text:
        raise SystemExit(f'{path}: unexpected declaration')
    root = ET.fromstring(text)
    parts = []
    for child in root:
        tag = child.tag.replace(SVG, '')
        if tag not in SHAPES:
            raise SystemExit(f'{path}: unexpected element {tag}')
        attrs = dict(child.attrib)
        # Tabler's invisible 24x24 frame, kept only for design tools.
        if 'path' == tag and attrs.get('d') == 'M0 0h24v24H0z':
            continue
        out = []
        for key, value in attrs.items():
            if key not in ATTRS or not VALUE.match(value):
                raise SystemExit(f'{path}: unexpected attribute {key}="{value}"')
            if key in ('fill', 'stroke') and value not in PAINT:
                raise SystemExit(f'{path}: unexpected paint {value}')
            out.append(f'{key}="{value}"')
        parts.append('<' + tag + ' ' + ' '.join(out) + '/>')
    if not parts:
        raise SystemExit(f'{path}: empty')
    return ''.join(parts)


icons = {}
groups = {}
for group, names in GROUPS.items():
    groups[group] = names.split()
    for name in groups[group]:
        if name.endswith('-filled'):
            icons[name] = inner(f'{pkg}/icons/filled/{name[:-7]}.svg')
        else:
            icons[name] = inner(f'{pkg}/icons/outline/{name}.svg')


# Tabler's categories => the groups of the picker. Categories not named are left out.
CATEGORIES = {
    'general': 'System Symbols Shapes Badges Games',
    'arrows': 'Arrows Gestures',
    'ui': 'Design Text',
    'contact': 'Communication Extensions',
    'shop': 'E-commerce Currencies',
    'business': 'Document Charts Database',
    'people': 'Mood Gender Sport',
    'tech': 'Devices Computers Development',
    'places': 'Map Buildings Vehicles',
    'media': 'Media Photography',
    'nature': 'Food Health Weather Nature Animals Laundry',
    'brands': 'Brand',
}
VARIATIONS = re.compile(
    r'-(off|cancel|code|cog|dollar|down|exclamation|minus|pause|pin|plus|question|search|share|star|up|x|check|bolt|heart'
    r'|edit|copy|spark|half|ai|infinity|flame|key|bitcoin|euro|pound|rupee|yen|\d+)$'
    r'|(^|-)(letter|number|dashed|dotted|square-rounded|hexagon|circuit|transform|keyframe|braces)(-|$)'
    r'|^(align-box|arrow-(badge|bear|capsule|merge|rotary|ramp|roundabout|curve|guide)|http|file-type|lens|badge)-'
)
where = {category: group for group, names in CATEGORIES.items() for category in names.split()}
more_icons = {}
more_groups = {group: [] for group in GROUPS}
for name, about in json.load(open(f'{pkg}/icons.json', encoding='utf-8')).items():
    if not re.fullmatch(r'[a-z0-9]+(-[a-z0-9]+)*', name):
        raise SystemExit(f'unexpected name {name!r}')
    group = where.get(about['category'])
    if group is None or (group != 'brands' and name not in icons and VARIATIONS.search(name)):
        continue
    for style, one in (('outline', name), ('filled', name + '-filled')):
        path = f'{pkg}/icons/{style}/{name}.svg'
        if one in icons or not os.path.exists(path):
            continue
        try:
            more_icons[one] = inner(path)
        except SystemExit as reason:
            print('left out:', os.path.basename(str(reason)))
            continue
        more_groups[group].append(one)


def php(value):
    return "'" + value.replace('\\', '\\\\').replace("'", "\\'") + "'"


def write(file, about, groups, icons):
    lines = [
        '<?php',
        '/**',
        *(f' * {line}'.rstrip() for line in about),
        ' *',
        ' * Generated, do not edit by hand. Each icon is the inside of a 24x24 SVG;',
        ' * names ending in -filled are filled shapes, the rest are drawn with a line.',
        ' * Change tests/icons.py, then build this file again with it.',
        ' *',
        ' * @package Zola',
        ' */',
        '',
        "if ( ! defined( 'ABSPATH' ) ) {",
        '\texit;',
        '}',
        '',
        'return array(',
        "\t'groups' => array(",
    ]
    for group, names in groups.items():
        lines.append(f"\t\t{php(group)} => array( " + ', '.join(php(n) for n in names) + ' ),')
    lines.append('\t),')
    lines.append("\t'icons'  => array(")
    for name in sorted(icons):
        lines.append(f'\t\t{php(name)} => {php(icons[name])},')
    lines.append('\t),')
    lines.append(');')
    open(f'{theme}/inc/icons/{file}', 'w', encoding='utf-8').write('\n'.join(lines) + '\n')
    print(file, len(icons), 'icons in', len(groups), 'groups')


write('set.php', [
    f'The theme\'s icons: a selection from Tabler Icons {version} (MIT License, see',
    'LICENSE.txt in this folder), https://tabler.io/icons.',
], groups, icons)
write('more.php', [
    f'The icon library: more of Tabler Icons {version} (MIT License, see LICENSE.txt in',
    'this folder), https://tabler.io/icons. Read only when an icon that is not in',
    'set.php is shown, or when the library is opened in Zola Builder.',
], more_groups, more_icons)
