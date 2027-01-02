<?php
/**
 * Checks for the second set of elements: Flex, Grid, Card, Widget Area,
 * Paragraph, List, Icon, Section Title, Message Box, Rating, Progress Bar,
 * HTML, Video Button, Image Comparer, Marquee, Popover, State Switcher,
 * Share Icons, Follow Icons and Age Gate.
 * Included by content.php, which defines $html.
 *
 * @package Zola
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}

// The element panel: every element sits in a group the panel shows, and the new groups are there.
$groups = array_column( zola_builder_groups_for_ui(), 'name' );
$lost   = array();
foreach ( zola_builder_get_elements() as $tag => $element ) {
	if ( ! in_array( $element['group'], $groups, true ) ) {
		$lost[] = $tag;
	}
	if ( ( $element['listed'] ?? true ) && ! zola_icon_exists( $element['icon'] ) ) {
		$lost[] = $tag . ' (icon ' . $element['icon'] . ')';
	}
}
zola_check( 'blocks: every element has a group the panel shows and an icon from the set', ! $lost && array( 'layout', 'content', 'media', 'interactive', 'navigation', 'dynamic', 'shop' ) === $groups, implode( ', ', $lost ) );
$lost = array();
// The editor is given the set, not the whole library.
$drawn = zola_icon_set()['icons'];
foreach ( zola_builder_get_elements() as $tag => $element ) {
	foreach ( $element['options'] as $key => $field ) {
		foreach ( $field['choice_icons'] ?? array() as $value => $icon ) {
			if ( ! isset( $field['choices'][ $value ] ) || ! isset( $drawn[ $icon ] ) || str_ends_with( $icon, '-filled' ) ) {
				$lost[] = "$tag $key $value";
			}
		}
		// The icons of the shared names are in editor.js.
		if ( 'buttons' === ( $field['control'] ?? '' ) && ! preg_match( '/^(align|valign|side|shadow)(_[tm])?$/', $key ) && array_diff_key( $field['choices'], array( '' => 1 ), $field['choice_icons'] ?? array() ) ) {
			$lost[] = "$tag $key has choices without an icon";
		}
	}
}
zola_check( 'blocks: every choice shown as a button has an icon, one of the set drawn with a line', ! $lost, implode( ', ', $lost ) );
$ui = array_column( zola_builder_registry_for_ui(), 'svg', 'tag' );
zola_check( 'blocks: the panel gets each element\'s icon name', 'section' === ( $ui['zola_section'] ?? '' ) && 'tooltip' === ( $ui['zola_popover'] ?? '' ) );

// Flex and Grid.
$out = $html( '[zola_flex direction="row" direction_m="column" justify="space-between" justify_t="nope" gap="20px;x" wrap=""][zola_paragraph]A[/zola_paragraph][/zola_flex]' );
zola_check( 'flex: direction, spacing and alignment per screen, and nothing that is not one of them', str_contains( $out, '<div class="zola-el-flex" style="--zb-flex-dir:row;--zb-flex-dir-m:column;--zb-flex-justify:space-between;' ) && ! str_contains( $out, 'nope' ) && ! str_contains( $out, ';x' ), $out );
$out = $html( '[zola_flex][/zola_flex]' );
zola_check( 'flex: items wrap onto a new line by default', str_contains( $out, 'zola-el-flex zola-el-flex--wrap' ), $out );
$out = $html( '[zola_grid columns="4" columns_m="2" columns_t="40" gap="10px"][/zola_grid]' );
zola_check( 'grid: columns per screen, kept to twelve', str_contains( $out, '--zb-grid-cols:4;' ) && str_contains( $out, '--zb-grid-cols-m:2;' ) && ! str_contains( $out, ':40' ) && str_contains( $out, '--zb-grid-gap:10px;' ), $out );

// Card.
$out = $html( '[zola_card link="javascript:alert(1)" shadow="huge"][zola_heading]Hi[/zola_heading][/zola_card]' );
zola_check( 'card: an unsafe link and an unknown shadow are dropped', '<div class="zola-el-card"><h2 class="zola-el-heading">Hi</h2></div>' === trim( $out ), $out );
$out = $html( '[zola_card link="https://example.com/a" hover="lift"][zola_heading]Plans &amp; prices[/zola_heading][zola_text]<p>Long text</p>[/zola_text][/zola_card]' );
zola_check( 'card: a link covers the whole card, named after its heading', str_contains( $out, 'zola-el-card zola-el-card--lift zola-el-card--linked' ) && str_contains( $out, '<a class="zola-el-card__link" href="https://example.com/a" aria-label="Plans &amp; prices"></a></div>' ), $out );
$out = $html( '[zola_card link="https://example.com/a" link_label="See the plans"][zola_text]<p>x</p>[/zola_text][/zola_card]' );
zola_check( 'card: a name of the editor\'s own wins', str_contains( $out, 'aria-label="See the plans"' ), $out );

// Widget Area.
zola_check( 'widgets: two page widget areas are registered', is_registered_sidebar( 'zola-page-widgets-1' ) && is_registered_sidebar( 'zola-page-widgets-2' ) );
zola_check( 'widgets: an area that does not exist shows nothing', '' === trim( $html( '[zola_widgets area="nope"]' ) ) );

// Paragraph and List.
$out = $html( '[zola_paragraph lead="1"]Hello <b>x</b> <script>y</script>[/zola_paragraph]' );
zola_check( 'paragraph: one paragraph of plain text, larger as a lead', str_contains( $out, '<p class="zola-el-paragraph zola-el-paragraph--lead">Hello x' ) && ! str_contains( $out, '<b>' ) && ! str_contains( $out, '<script' ), $out );
$out = $html( '[zola_list icon="check"][zola_list_item]One[/zola_list_item][zola_list_item link="javascript:x"]Two[/zola_list_item][zola_list_item][/zola_list_item][/zola_list]' );
zola_check( 'list: a list a screen reader still reads as one, its icon painted by CSS', str_contains( $out, '<ul class="zola-el-list zola-el-list--stack" role="list" style="--zb-list-icon:url(&quot;data:image/svg+xml,' ) && 2 === substr_count( $out, '<li ' ) && 2 === substr_count( $out, 'aria-hidden="true"' ), $out );
zola_check( 'list: an unsafe link is dropped and an empty item is not shown', ! str_contains( $out, 'javascript' ) && ! str_contains( $out, '<a' ), $out );
$out = $html( '[zola_list][zola_list_item link="https://example.com" icon="star"]Go[/zola_list_item][/zola_list]' );
zola_check( 'list: an item can link and wear its own icon', str_contains( $out, '<a class="zola-el-list__link" href="https://example.com"><span class="zola-el-list__text">Go</span></a>' ) && 2 === substr_count( $out, '--zb-list-icon:' ), $out );

// Icon.
$out = $html( '[zola_icon icon="phone" link="tel:123"]' );
zola_check( 'icon: a linked icon is named for screen readers', str_contains( $out, '<a class="zola-el-icon__shape" href="tel:123" aria-label="phone">' ), $out );
$out = $html( '[zola_icon icon="phone" link="#" label="Call &quot;us&quot; <b>now</b>" shape="circle" bg="#ff0000"]' );
zola_check( 'icon: a name of the editor\'s own, as plain escaped text, on a coloured shape', str_contains( $out, 'aria-label="Call &quot;us&quot; now"' ) && str_contains( $out, 'zola-el-icon__shape--circle' ) && str_contains( $out, '--zb-icon-bg:#ff0000' ), $out );

// Section Title and Message Box.
$out = $html( '[zola_section_title level="3" link="/shop" link_text="All products"]Best sellers[/zola_section_title]' );
zola_check( 'section title: a heading at its level with a link that says where it leads', str_contains( $out, '<h3 class="zola-el-section-title__heading"><span class="zola-el-section-title__text">Best sellers</span></h3>' ) && str_contains( $out, '<a class="zola-el-section-title__link" href="/shop">All products' ), $out );
$out = $html( '[zola_message_box kind="warning" title="Note"]<p>Hi<script>x</script></p>[/zola_message_box]' );
zola_check( 'message box: its kind, an icon, a title and cleaned text', str_contains( $out, 'zola-el-message zola-el-message--warning' ) && str_contains( $out, '<p class="zola-el-message__title">Note</p>' ) && str_contains( $out, '<p>Hi</p>' ) && ! str_contains( $out, '<script' ), $out );
zola_check( 'message box: an unknown kind is an information box', str_contains( $html( '[zola_message_box kind="nope"]<p>x</p>[/zola_message_box]' ), 'zola-el-message--info' ) );

// Rating and Progress Bar.
$out = $html( '[zola_rating score="3.5" show_score="1"]' );
zola_check( 'rating: the stars are filled to the score and read out as one picture', str_contains( $out, '--zb-rating:70%;' ) && str_contains( $out, 'role="img" aria-label="' . esc_attr( sprintf( __( 'Rated %s out of 5', 'zola' ), '3.5' ) ) . '"' ) && 10 === substr_count( $out, '<svg' ), $out );
zola_check( 'rating: a score that is not on the scale falls back to five', str_contains( $html( '[zola_rating score="9"]' ), esc_attr( sprintf( __( 'Rated %s out of 5', 'zola' ), '5' ) ) ) );
$out = $html( '[zola_progress value="150" label="Skill"]' );
zola_check( 'progress: a progress bar for screen readers, kept to 100', str_contains( $out, 'role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="100" aria-label="Skill"' ) && str_contains( $out, '--zb-progress:100%;' ), $out );
zola_check( 'progress: it fills when it scrolls into view unless that is turned off', str_contains( $out, 'zola-el-progress--animate' ) && ! str_contains( $html( '[zola_progress value="10" animate=""]' ), '--animate' ) );

// HTML.
$element = zola_builder_get_elements()['zola_html'];
$code    = '<div id="a">x</div><!-- note --><script>go()</script>[/zola_html]';
$kept    = zola_builder_sanitize_content( 'zola_html', $element, $code );
$user    = get_current_user_id();
wp_set_current_user( 0 );
$cleaned = zola_builder_sanitize_content( 'zola_html', $element, $code );
wp_set_current_user( $user );
zola_check( 'html: someone allowed to post any HTML keeps their code; comments go; the element\'s own tag cannot end it early', '<div id="a">x</div><script>go()</script>&#91;/zola_html]' === $kept, $kept );
zola_check( 'html: anyone else gets it cleaned the way WordPress cleans posts', ! str_contains( $cleaned, '<script' ) && str_contains( $cleaned, '<div id="a">x</div>' ), $cleaned );
$out = $html( '[zola_html]<div id="a">x</div>[/zola_html]' );
zola_check( 'html: the code is printed as it was stored', '<div class="zola-el-html"><div id="a">x</div></div>' === trim( $out ), $out );
$out = zola_builder_mark_element( '<div class="zola-el-html">x</div>', array( 'id' => 'n1', 'tag' => 'zola_html', 'atts' => array(), 'content' => 'x', 'children' => array() ), $element, true );
zola_check( 'html: it is never edited in place on the page', str_contains( $out, 'data-zb-id="n1"' ) && ! str_contains( $out, 'data-zb-inline' ), $out );

// Video Button.
$out = $html( '[zola_video_button url="https://youtu.be/aqz-KE-bpKQ" label="Our <b>story</b> &amp; more" color="#ff0000"]' );
zola_check( 'video button: plays the video from YouTube\'s no-cookie address in the lightbox, and links to the video\'s page without a script', str_contains( $out, 'href="https://www.youtube.com/watch?v=aqz-KE-bpKQ" data-embed="https://www.youtube-nocookie.com/embed/aqz-KE-bpKQ?autoplay=1&#038;rel=0"' ) && str_contains( $out, 'data-zola-lightbox="video"' ), $out );
/* translators: %s: what the video is about. */
zola_check( 'video button: a button with no words beside it is named after the video', str_contains( $out, 'aria-label="' . esc_attr( sprintf( __( 'Play the video: %s', 'zola' ), 'Our story & more' ) ) . '"' ) && ! str_contains( $out, '<b>' ) && str_contains( $out, '--zb-vb-color:#ff0000' ), $out );
$out = $html( '[zola_video_button url="https://vimeo.com/76979871" label="Tour" text="1" pulse=""]' );
zola_check( 'video button: words beside the button name it, and the ring can be turned off', str_contains( $out, '<span class="zola-el-video-button__text">Tour</span>' ) && ! str_contains( $out, 'aria-label' ) && ! str_contains( $out, '--pulse' ) && str_contains( $out, 'player.vimeo.com/video/76979871' ), $out );
zola_check( 'video button: an address that is not YouTube or Vimeo shows nothing', '' === trim( $html( '[zola_video_button url="https://example.com/a.mp4"]' ) . $html( '[zola_video_button url="javascript:alert(1)"]' ) ) );

// Image Comparer.
$pictures = get_posts( array( 'post_type' => 'attachment', 'post_mime_type' => 'image', 'numberposts' => 2, 'fields' => 'ids' ) );
if ( 2 === count( $pictures ) ) {
	$out = $html( '[zola_compare before="' . $pictures[0] . '" after="' . $pictures[1] . '" alt="Kitchen &amp; garden" before_label="Old" after_label="New" start="30"]' );
	zola_check( 'compare: two pictures, a real slider that starts where it was set, and the edge drawn there', 2 === substr_count( $out, '<img ' ) && str_contains( $out, 'style="--zb-compare:30%"' ) && str_contains( $out, '<input class="zola-el-compare__range" type="range" min="0" max="100" value="30" aria-label="' . esc_attr__( 'Slide to compare the two pictures', 'zola' ) . '">' ), $out );
	zola_check( 'compare: each picture says what it shows and which one it is', str_contains( $out, 'alt="Kitchen &amp; garden (Old)"' ) && str_contains( $out, 'alt="Kitchen &amp; garden (New)"' ), $out );
	zola_check( 'compare: the labels on the pictures are not read twice', 2 === substr_count( $out, 'zola-el-compare__label zola-el-compare__label--' ) && 3 <= substr_count( $out, 'aria-hidden="true"' ), $out );
	zola_check( 'compare: a start beyond the ends is kept to them', str_contains( $html( '[zola_compare before="' . $pictures[0] . '" after="' . $pictures[1] . '" start="500"]' ), 'value="100"' ) );
}
zola_check( 'compare: without both pictures it shows nothing on the page', '' === trim( $html( '[zola_compare before="999999"]' ) ) );

// Marquee.
$out = $html( '[zola_marquee speed="20" direction="end" gap="2rem"][zola_paragraph anchor="first"]Free delivery[/zola_paragraph][/zola_marquee]' );
zola_check( 'marquee: the line, then a copy for the loop that screen readers and keyboards skip', 2 === substr_count( $out, 'class="zola-el-marquee__group"' ) && str_contains( $out, '<div class="zola-el-marquee__group" aria-hidden="true" inert>' ), $out );
zola_check( 'marquee: the copy names nothing twice', 1 === substr_count( $out, 'id="first"' ), $out );
zola_check( 'marquee: speed, direction and spacing, and a pause button', str_contains( $out, 'zola-el-marquee zola-el-marquee--end zola-el-marquee--fade' ) && str_contains( $out, '--zb-marquee-time:20s;--zb-marquee-gap:2rem;' ) && str_contains( $out, '<label class="zola-el-marquee__pause"><input type="checkbox"><span class="screen-reader-text">' . esc_html__( 'Pause the moving line', 'zola' ) . '</span>' ), $out );
zola_check( 'marquee: an empty line shows nothing', '' === trim( $html( '[zola_marquee][/zola_marquee]' ) ) );
$css = (string) file_get_contents( ZOLA_DIR . '/assets/css/builder/elements/marquee.css' );
zola_check( 'marquee: it moves only with transform, and only for visitors who have not asked for less motion', ! preg_match( '/@keyframes[^}]*\{[^}]*(?:left|margin|width)/', $css ) && (bool) preg_match( '/@media \(prefers-reduced-motion: no-preference\) \{\s*\.zola-el-marquee:not\(\.zola-el-marquee--still\) \.zola-el-marquee__track \{\s*animation:/', $css ) );

// Popover.
$out = $html( '[zola_popover label="Sizes" title="Size <i>guide</i>" look="button"][zola_text]<p>Hello</p>[/zola_text][/zola_popover]' );
preg_match( '/popovertarget="([^"]+)"/', $out, $target );
zola_check( 'popover: a button opens the browser\'s own popover, which a close button shuts', isset( $target[1] ) && str_contains( $out, 'id="' . $target[1] . '" popover role="dialog" aria-labelledby="' . $target[1] . '-title"' ) && str_contains( $out, 'popovertarget="' . $target[1] . '" popovertargetaction="hide" aria-label="' ), $out );
zola_check( 'popover: the title is plain text and names the panel', str_contains( $out, 'id="' . ( $target[1] ?? '' ) . '-title">Size guide</p>' ), $out );
$again = $html( '[zola_popover][zola_text]<p>x</p>[/zola_text][/zola_popover]' );
zola_check( 'popover: two popovers never share an id, and one without a title is named after its button', ! str_contains( $again, 'popovertarget="' . ( $target[1] ?? '' ) . '"' ) && str_contains( $again, 'popover role="dialog" aria-label="' . esc_attr__( 'Size guide', 'zola' ) . '"' ), $again );

// State Switcher.
$switch = '[zola_switcher label="Prices"][zola_state title="Monthly"][zola_text]<p>A</p>[/zola_text][/zola_state][zola_state title="Yearly &amp; more"][zola_text]<p>B</p>[/zola_text][/zola_state][/zola_switcher]';
$out    = $html( $switch );
preg_match_all( '/<input type="radio" name="([^"]+)"( checked)?>/', $out, $radios );
zola_check( 'switcher: one radio button per state in one named group, the first chosen', 2 === count( $radios[0] ) && 1 === count( array_unique( $radios[1] ) ) && ' checked' === $radios[2][0] && '' === $radios[2][1] && str_contains( $out, 'role="radiogroup" aria-label="Prices"' ), $out );
zola_check( 'switcher: the choice text is escaped and every state is printed, so the swap needs no script', str_contains( $out, '<span>Yearly &amp; more</span>' ) && 2 === substr_count( $out, '<div class="zola-el-state">' ) && ! str_contains( $out, 'zola-el-state__title' ), $out );
$css = (string) file_get_contents( ZOLA_DIR . '/assets/css/builder/elements/switcher.css' );
zola_check( 'switcher: the CSS has a rule for every state it allows', ZOLA_BUILDER_SWITCHER_MAX === substr_count( $css, ':checked) > .zola-el-state:nth-child(' ) );

// Share Icons and Follow Icons.
$out = $html( '[zola_share share_whatsapp="1" share_email="1"]' );
zola_check( 'share: links that share this page, each named, opening in a new tab', str_contains( $out, 'href="https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode( home_url( '/' ) ) . '"' ) && str_contains( $out, 'aria-label="' . esc_attr( sprintf( __( 'Share on %s', 'zola' ), 'Facebook' ) ) . '" target="_blank" rel="noopener noreferrer"' ) && str_contains( $out, 'social-plugins.line.me' ), $out );
zola_check( 'share: e-mail opens in the visitor\'s own mail app, not a new tab', (bool) preg_match( '/<a class="zola-el-social__link" href="mailto:\?subject=[^"]*" aria-label="[^"]+" style=/', $out ), $out );
zola_check( 'share: copying the link is a button, with a place to say it worked', str_contains( $out, '<button type="button" class="zola-el-social__link zola-el-social__copy" data-zola-copy="' ) && str_contains( $out, 'aria-live="polite"' ), $out );
zola_check( 'share: with every network turned off it shows nothing', '' === trim( $html( '[zola_share share_facebook="" share_x="" share_line="" share_copy=""]' ) ) );
$out = $html( '[zola_follow url_facebook="https://facebook.com/x" url_x="javascript:alert(1)" url_email="a@b.co" colors="brand" names="1"]' );
zola_check( 'follow: only safe addresses, each with its name, in brand colours', 2 === substr_count( $out, '<li>' ) && ! str_contains( $out, 'javascript' ) && str_contains( $out, '<span class="zola-el-social__name">Facebook</span>' ) && str_contains( $out, 'zola-el-social--brand' ), $out );
zola_check( 'follow: an e-mail address is hidden from address harvesters', str_contains( $out, 'href="mailto:' ) && ! str_contains( $out, 'a@b.co' ), $out );
zola_check( 'follow: with no address it shows nothing', '' === trim( $html( '[zola_follow]' ) ) );

// Age Gate.
$out = $html( '[zola_age_gate age="18" leave="javascript:alert(1)"]<p>Text <script>x</script></p>[/zola_age_gate]' );
zola_check( 'age gate: a modal window the script opens, remembering the answer for the days set', str_starts_with( trim( $out ), '<dialog class="zola-el-age-gate" data-days="30" aria-labelledby="' ) && ! str_contains( $out, ' open' ), $out );
zola_check( 'age gate: the age is put into the yes button; an unsafe address leaves a no button that shows a message', str_contains( $out, 'data-age-yes>' . esc_html( str_replace( '%d', '18', __( 'I am %d or older', 'zola' ) ) ) . '</button>' ) && str_contains( $out, '<button type="button" class="zola-el-age-gate__no" data-age-no>' ) && ! str_contains( $out, 'javascript' ) && str_contains( $out, 'role="alert" hidden>' ), $out );
zola_check( 'age gate: the text is cleaned', str_contains( $out, '<p>Text </p>' ) && ! str_contains( $out, '<script' ), $out );
$out = $html( '[zola_age_gate leave="https://example.com" title="" days="999"][/zola_age_gate]' );
zola_check( 'age gate: no leads to the address set; without a title the window still has a name', str_contains( $out, '<a class="zola-el-age-gate__no" href="https://example.com" rel="nofollow">' ) && str_contains( $out, 'aria-label="' . esc_attr__( 'Confirm your age', 'zola' ) . '"' ) && str_contains( $out, 'data-days="365"' ), $out );

// In the editor: everything shows, nothing moves, nothing opens over the page.
$preview = zola_builder_render_preview( $tree( '[zola_marquee][zola_paragraph]A[/zola_paragraph][/zola_marquee][zola_popover title="T"][zola_text]<p>x</p>[/zola_text][/zola_popover]' . $switch . '[zola_age_gate]<p>x</p>[/zola_age_gate][zola_compare]' ) );
zola_check( 'editor: the marquee stands still, once', str_contains( $preview, 'zola-el-marquee--still' ) && 1 === substr_count( $preview, 'zola-el-marquee__group' ) && ! str_contains( $preview, 'inert' ), $preview );
zola_check( 'editor: the popover panel shows under its button', str_contains( $preview, 'zola-el-popover--open' ) && ! str_contains( $preview, ' popover ' ) && ! str_contains( $preview, 'popovertarget' ), $preview );
zola_check( 'editor: every state shows, with its title', str_contains( $preview, 'zola-el-switcher zola-el-switcher--all' ) && 2 === substr_count( $preview, 'zola-el-state__title' ), $preview );
zola_check( 'editor: the age gate is a box on the page, not a window', str_contains( $preview, 'zola-el-age-gate zola-el-age-gate--preview' ) && ! str_contains( $preview, '<dialog' ), $preview );
zola_check( 'editor: an image comparer without pictures asks for them', str_contains( $preview, 'zola-el-compare--empty' ), $preview );

// Scripts load only where they are needed.
zola_check( 'blocks: the comparer and the age gate name the small shared script; the others need none', in_array( 'zola-builder-interactive', zola_builder_get_elements()['zola_compare']['scripts'], true ) && in_array( 'zola-builder-interactive', zola_builder_get_elements()['zola_age_gate']['scripts'], true ) && ! zola_builder_get_elements()['zola_marquee']['scripts'] && ! zola_builder_get_elements()['zola_popover']['scripts'] && ! zola_builder_get_elements()['zola_switcher']['scripts'] );
