import path from 'node:path';
import { fixture, output, t } from '../lib.mjs';

// Fields of one's own in a Contact Form, its messages in the dashboard, and placing Hotspot points by hand.
export default async function ( ui, check ) {
	const { page, frame, site } = ui;
	// As in fixture.php, which deletes this sender's messages.
	const sender = `zola-test${ process.env.ZOLA_TEST_RUN || '' }@example.invalid`;

	// A form with fields of its own. It keeps messages in the dashboard only, so sending it emails nobody.
	fixture( 'append', site.page, `

<!-- wp:shortcode -->
[zola_section anchor="form-test"][zola_form keep="dashboard" message="optional"][zola_form_field label="Size" type="select" choices="S, M, L" required="1" width="half"][/zola_form_field][zola_form_field label="Date" type="date" width="half"][/zola_form_field][zola_form_field label="Extras" type="checkboxes" choices="Gift wrap, Card"][/zola_form_field][zola_form_field label="Agree" type="checkbox" required="1"][/zola_form_field][/zola_form][/zola_section]
<!-- /wp:shortcode -->` );

	const live = await ui.context.newPage();
	const errors = [];
	live.on( 'pageerror', ( error ) => errors.push( String( error ) ) );
	const address = fixture( 'publish', site.page );
	await live.goto( address );
	const opened = Date.now();
	const form = live.locator( '#form-test form.zola-el-form' );
	const size = form.locator( 'select[name="field_1"]' );
	const date = form.locator( 'input[name="field_2"]' );
	// The top of the field's box (label and control): Safari draws a select shorter than an input, so the controls themselves may differ by a pixel.
	const top = ( field ) => field.evaluate( ( node ) => Math.round( node.closest( '.zola-el-form__field' ).getBoundingClientRect().y ) );
	check( 'the fields are numbered in order', 1 === await size.count() && 'date' === await date.getAttribute( 'type' ) && 2 === await form.locator( '[name="field_3[]"]' ).count() && 1 === await form.locator( '[name="field_4"]' ).count() );
	check( 'two half-width fields share a row', await top( size ) === await top( date ) );
	await live.setViewportSize( { width: 390, height: 844 } );
	check( 'on a phone they stack', await top( size ) < await top( date ) );
	check( 'nothing is wider than a phone', await live.evaluate( () => document.documentElement.scrollWidth <= window.innerWidth ) );
	await live.setViewportSize( { width: 1280, height: 900 } );

	await form.locator( '[name="name"]' ).fill( 'Test Person' );
	await form.locator( '[name="email"]' ).fill( sender );
	await form.locator( 'button[type="submit"]' ).click();
	check( 'a required choice is asked for before sending', await size.evaluate( ( node ) => node.validity.valueMissing ) && '' === ( await form.locator( '.zola-el-form__status' ).textContent() ).trim() );
	await size.selectOption( 'M' );
	await form.getByLabel( 'Card' ).check();
	await form.getByLabel( 'Agree' ).check();
	// The server turns away what comes within three seconds of the page, and more than a few sends in ten minutes.
	await live.waitForTimeout( Math.max( 0, 3500 - ( Date.now() - opened ) ) );
	fixture( 'forget-sends' );
	await form.locator( 'button[type="submit"]' ).click();
	const status = form.locator( '.zola-el-form__status' );
	await status.filter( { hasText: /\S/ } ).waitFor();
	check( 'the message is accepted', /is-sent/.test( await status.getAttribute( 'class' ) ), await status.textContent() );
	await live.screenshot( { path: path.join( output, 'form-fields.png' ), fullPage: true } );

	// The dashboard, in whatever language the test user's dashboard is in.
	await live.goto( site.admin + 'edit.php?post_type=zola_message' );
	const row = live.locator( '#the-list tr', { hasText: sender } );
	check( 'the message is listed, marked as new', 1 === await row.count() && /\bzola-unread\b/.test( await row.getAttribute( 'class' ) ) && await row.locator( '.post-state' ).isVisible() );
	check( 'the menu counts it', /\d/.test( await live.locator( '#menu-posts-zola_message .awaiting-mod' ).textContent() ) );
	check( 'no one can write a message by hand', 0 === await live.locator( '.page-title-action' ).count() );
	await row.locator( 'a.row-title' ).click();
	const details = live.locator( '#zola-message' );
	await details.waitFor();
	check( 'opening it shows every answer', await details.locator( 'tr', { hasText: 'Size' } ).locator( 'td', { hasText: /^M$/ } ).isVisible() && await details.locator( 'tr', { hasText: 'Extras' } ).locator( 'td', { hasText: /^Card$/ } ).isVisible() );
	check( 'it names the page it came from', 1 === await details.locator( `td a[href="${ address }"]` ).count(), address );
	check( 'a reply goes to the sender', 'mailto:' + sender === ( await live.locator( '#zola-message-actions a.button-primary' ).getAttribute( 'href' ) ).split( '?' )[ 0 ] );
	check( 'nothing on it can be edited', 0 === await live.locator( '#publish, #title, #content' ).count() );
	check( 'the menu no longer counts it while it is open', 0 === await live.locator( '#menu-posts-zola_message .awaiting-mod' ).count() );
	// The dashboard fades from one page to the next.
	await live.waitForTimeout( 600 );
	await live.screenshot( { path: path.join( output, 'message.png' ), fullPage: true } );
	await live.goto( site.admin + 'edit.php?post_type=zola_message' );
	check( 'once read it is no longer new', ! /\bzola-unread\b/.test( await row.getAttribute( 'class' ) ) && 0 === await row.locator( '.post-state' ).count() );
	const csvLink = live.locator( 'a.zola-messages-csv' );
	check( 'the list offers the messages as a CSV file', 1 === await csvLink.count() );
	const csv = await live.request.get( await csvLink.getAttribute( 'href' ) );
	const csvText = await csv.text();
	check( 'the CSV file holds the message, with a column for each field', /^text\/csv/.test( csv.headers()[ 'content-type' ] || '' ) && /attachment/.test( csv.headers()[ 'content-disposition' ] || '' ) && csvText.includes( sender ) && csvText.split( '\n' )[ 0 ].includes( 'Size' ), csv.headers()[ 'content-type' ] );
	check( 'no script errors on these pages', 0 === errors.length, errors.join( '\n' ) );

	// A form in one line, with a field that waits for the answer to the one before it, and a page to go to.
	fixture( 'append', site.page, `

<!-- wp:shortcode -->
[zola_section anchor="line-test"][zola_form title="Letters" keep="dashboard" ask_name="none" message="none" columns="line" labels="inside" goto="${ address }#line-test"][zola_form_field label="Size" type="select" choices="S, Other"][/zola_form_field][zola_form_field label="Which" required="1" when="Size = Other"][/zola_form_field][/zola_form][/zola_section]
<!-- /wp:shortcode -->` );
	await live.goto( address );
	const ready = Date.now();
	const line = live.locator( '#line-test form.zola-el-form' );
	const which = line.locator( '[name="field_2"]' );
	const box = ( locator ) => locator.boundingBox();
	check( 'a field that waits is not there at first', ! await which.isVisible() && await which.isDisabled() );
	await line.locator( '[name="email"]' ).fill( sender );
	const email = await box( line.locator( '[name="email"]' ) );
	const go = await box( line.locator( 'button[type="submit"]' ) );
	check( 'the button is on the line of the email address, as tall', Math.abs( go.y + go.height - email.y - email.height ) <= 2 && go.x > email.x + email.width, JSON.stringify( [ email, go ] ) );
	await line.locator( '[name="field_1"]' ).selectOption( 'Other' );
	check( 'it shows, and is asked for, once the answer is given', await which.isVisible() && await which.evaluate( ( node ) => node.required && ! node.disabled ) );
	await line.locator( '[name="field_1"]' ).selectOption( 'S' );
	check( 'another answer takes it away', ! await which.isVisible() );
	await live.locator( '#line-test' ).screenshot( { path: path.join( output, 'form-line.png' ) } );
	await live.waitForTimeout( Math.max( 0, 3500 - ( Date.now() - ready ) ) );
	fixture( 'forget-sends' );
	await Promise.all( [ live.waitForURL( /#line-test$/ ), line.locator( 'button[type="submit"]' ).click() ] );
	check( 'after sending, the page chosen opens', live.url().endsWith( '#line-test' ) );
	await live.goto( site.admin + 'edit.php?post_type=zola_message&zola_form_name=Letters' );
	check( 'the messages can be listed by form', 1 === await row.count() && 1 === await row.locator( '.column-zola_form', { hasText: 'Letters' } ).count() && 1 === await live.locator( '#zola-form-name option:checked', { hasText: 'Letters' } ).count() );
	await live.close();

	// In the builder: points are dragged, added with a double-click and moved with the arrow keys.
	await ui.open();
	await ui.add( 'zola_hotspot' );
	const spotId = await frame.locator( '.zola-el-hotspot.zb-selected' ).getAttribute( 'data-zb-id' );
	const spot = frame.locator( `[data-zb-id="${ spotId }"]` );
	const points = spot.locator( '.zola-el-hotspot__point' );
	const where = async ( index ) => {
		const style = await points.nth( index ).getAttribute( 'style' );
		return [ Number( /--zb-x:\s*(\d+)%/.exec( style )[ 1 ] ), Number( /--zb-y:\s*(\d+)%/.exec( style )[ 1 ] ) ];
	};
	const near = ( a, b ) => Math.abs( a[ 0 ] - b[ 0 ] ) <= 2 && Math.abs( a[ 1 ] - b[ 1 ] ) <= 2;
	check( 'the options say how to place points', t( 'Drag a point on the picture to move it. Double-click the picture to add a point there.' ) === await page.locator( '.zb-help' ).first().textContent() );
	check( 'while editing, no card covers the picture', 2 === await points.count() && 0 === await spot.locator( '.zola-el-hotspot__card:visible' ).count() );

	// The page scrolls smoothly to a new element: measure once it has stopped.
	let area = null;
	for ( let last = ''; ; await page.waitForTimeout( 100 ) ) {
		area = await spot.boundingBox();
		if ( last === JSON.stringify( area ) ) {
			break;
		}
		last = JSON.stringify( area );
	}
	const dot = await points.nth( 0 ).locator( '.zola-el-hotspot__dot' ).boundingBox();
	await page.mouse.move( dot.x + dot.width / 2, dot.y + dot.height / 2 );
	await page.mouse.down();
	await page.mouse.move( area.x + area.width * 0.6, area.y + area.height * 0.55, { steps: 10 } );
	await page.mouse.up();
	await ui.settled();
	check( 'a point is dragged to a new place', near( await where( 0 ), [ 60, 55 ] ), String( await where( 0 ) ) );
	check( 'the dragged point is chosen and shows its card', await points.nth( 0 ).evaluate( ( node ) => node.classList.contains( 'zb-selected' ) ) && await points.nth( 0 ).locator( '.zola-el-hotspot__card' ).isVisible() );
	check( 'its options follow', String( ( await where( 0 ) )[ 0 ] ) === await ui.field( 'x' ).locator( 'input' ).inputValue() );
	await ui.undo();
	check( 'one undo puts it back', near( await where( 0 ), [ 30, 40 ] ), String( await where( 0 ) ) );

	await spot.dblclick( { position: { x: area.width * 0.2, y: area.height * 0.8 } } );
	await ui.settled();
	check( 'a double-click on the picture adds a point there', 3 === await points.count() && near( await where( 2 ), [ 20, 80 ] ), String( await points.count() ) );
	const added = await where( 2 );
	await page.keyboard.press( 'Shift+ArrowRight' );
	await page.keyboard.press( 'ArrowUp' );
	await ui.settled();
	check( 'arrow keys move the chosen point', added[ 0 ] + 5 === ( await where( 2 ) )[ 0 ] && added[ 1 ] - 1 === ( await where( 2 ) )[ 1 ], String( await where( 2 ) ) );
	await ui.undo();
	check( 'the key presses undo as one step', added.join() === ( await where( 2 ) ).join(), String( await where( 2 ) ) );
	await ui.shot( 'hotspot-editor' );

	// Fields are added to a form from its options.
	await ui.add( 'zola_form' );
	const formId = await frame.locator( 'form.zola-el-form.zb-selected' ).getAttribute( 'data-zb-id' );
	const editing = frame.locator( `[data-zb-id="${ formId }"]` );
	check( 'a form is not framed as a place to drop into', null === await editing.getAttribute( 'data-zb-empty' ) );
	await page.locator( '.zb-add-child' ).click();
	await ui.settled();
	check( 'a field is added from the options', 1 === await editing.locator( '.zola-el-form__field--text', { hasText: t( 'New field' ) } ).count() );
	await ui.field( 'type' ).locator( 'select' ).selectOption( 'select' );
	await ui.field( 'choices' ).locator( 'input' ).fill( 'Red, Blue' );
	await ui.settled();
	check( 'it becomes a list with the choices given', 3 === await editing.locator( 'select option' ).count() );

	// A second one waits for an answer to the first.
	await page.locator( '.zb-back' ).click();
	await frame.locator( `[data-zb-id="${ formId }"]` ).click( { position: { x: 4, y: 4 } } );
	await page.locator( '.zb-add-child' ).click();
	await ui.settled();
	const ask = page.locator( '[data-field="when"]' );
	await ask.locator( 'select' ).first().selectOption( { label: t( 'After an answer to “%s”' ).replace( '%s', t( 'New field' ) ) } );
	await ask.locator( 'select' ).nth( 1 ).selectOption( 'Blue' );
	await ui.settled();
	check( 'a field is told what it waits for', 1 === await editing.locator( '[data-when="1"][data-is="Blue"]' ).count() );
	await ui.shot( 'form-editor' );

	// The form once, for every page: the dialog opens with the Synced Block chosen.
	await frame.locator( `[data-zb-id="${ formId }"]` ).click( { position: { x: 4, y: 4 } } );
	await page.locator( '.zb-more', { hasText: t( 'Use this %s on other pages too' ).split( '%s' )[ 0 ].trim() } ).click();
	check( 'a form offers to be one Block for many pages', await page.locator( '.zb-dialog [value="sync"]' ).isChecked() );
	await page.keyboard.press( 'Escape' );
	await ui.save();
}
