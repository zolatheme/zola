import { fixture, t } from '../lib.mjs';

// SHOTS=<folder> keeps pictures of the buttons, for showing the feature; never in the repo.
const shot = ( page, name ) => process.env.SHOTS ? page.screenshot( { path: process.env.SHOTS + '/' + name + '.png' } ) : null;

// The buttons that format rich text, over the text the pointer is on, on a page of its own. Nothing here is saved.
export default async function ( ui, check ) {
	const box = ( width, inner ) => `[zola_col span="${ width }"]${ inner }[/zola_col]`;
	const made = JSON.parse( fixture( 'page', 'Text tools test', '<!-- wp:shortcode -->\n[zola_section][zola_heading]Words above[/zola_heading]'
		+ '[zola_text]<p>First words here</p>\n<p>Second words here</p>[/zola_text]'
		+ '[zola_text]<p>Other words below</p>[/zola_text]'
		+ '[zola_row]' + box( 4, '[zola_heading]Narrow[/zola_heading][zola_icon_box icon="star" title="Box"]คำในกล่อง[/zola_icon_box]' ) + box( 4, '[zola_text]<p>Side</p>[/zola_text]' ) + box( 4, '' ) + '[/zola_row]'
		+ '[/zola_section]\n<!-- /wp:shortcode -->' ) );
	const page = await ui.context.newPage();
	const errors = [];
	page.on( 'pageerror', ( error ) => errors.push( String( error ) ) );
	await page.goto( ui.site.builder.replace( /zola_builder=\d+/, 'zola_builder=' + made.id ) );
	const frame = page.frameLocator( '.zb-preview' );
	await frame.locator( 'template[data-zb-start]' ).waitFor( { state: 'attached' } );
	const settled = async () => {
		await page.waitForTimeout( 260 );
		await page.waitForFunction( () => ! document.querySelector( '.zb-canvas.is-loading' ) );
	};
	await settled();

	const bar = frame.locator( '.zb-tools' );
	const tool = ( label ) => bar.locator( `button[title="${ t( label ) }"]` );
	const heading = frame.locator( '.zola-el-heading' ).first();
	const text = frame.locator( '.zola-el-text' ).first();
	const other = frame.locator( '.zola-el-text' ).nth( 1 );
	const inBox = frame.locator( '.zola-icon-box__text' );
	const field = page.locator( '.zb-inspector:not( .zb-styles ) .zb-rich' );
	const stored = async () => ( await field.innerHTML() ).replace( /\s*\n\s*/g, '' );
	// The middle of a text, a little to the left: where its words are.
	const point = async ( element, steps = 1 ) => {
		const at = await element.boundingBox();
		await page.mouse.move( at.x + 60, at.y + at.height / 2, { steps } );
		await page.waitForTimeout( 200 );
	};
	const wait = () => page.waitForTimeout( 400 );
	// Typing ends with a click on the page's own background.
	const leave = async () => {
		await page.keyboard.press( 'Escape' );
		await settled();
	};

	/* ---------- when it shows ---------- */
	await text.scrollIntoViewIfNeeded();
	await wait();
	await point( heading );
	check( 'text tools: none over a heading, which is plain text', ! await bar.isVisible() );
	await point( text );
	const over = await text.boundingBox();
	const at = await bar.boundingBox();
	check( 'text tools: they show over the rich text the pointer is on', !! at && at.y + at.height <= over.y && over.y - at.y - at.height < 10 && at.x - over.x >= 100 && at.x - over.x < 140, { over, at } );
	const labels = await bar.locator( 'button' ).evaluateAll( ( buttons ) => buttons.map( ( button ) => button.title ).join() );
	check( 'text tools: the same as in the options panel, each with its name and icon', [ 'Paragraph', 'Heading', 'Bold', 'Italic', 'Bulleted list', 'Numbered list', 'Link' ].map( t ).join() === labels && 7 === await bar.locator( 'svg' ).count(), labels );
	check( 'text tools: nothing is chosen or typed in by pointing at it', ! await frame.locator( '.zb-selected, [contenteditable]' ).count() );
	await shot( page, 'text-tools-1' );

	/* ---------- on the way to it ---------- */
	await page.mouse.move( at.x + 40, at.y + at.height + 3, { steps: 6 } );
	await page.mouse.move( at.x + 40, at.y + 12, { steps: 3 } );
	await wait();
	check( 'text tools: they stay for the pointer to get to them, the text still marked', await bar.isVisible() && await text.evaluate( ( node ) => node.classList.contains( 'zb-hover' ) ) );
	check( 'text tools: no + under them', ! await frame.locator( '.zb-insert--near .zb-insert__btn' ).isVisible() );
	await point( other );
	await wait();
	const below = await other.boundingBox();
	check( 'text tools: another text gets them once the pointer rests on it', Math.abs( ( await bar.boundingBox() ).y + at.height + 6 - below.y ) < 2, { below, bar: await bar.boundingBox() } );
	await point( heading );
	await wait();
	check( 'text tools: they go when the pointer is somewhere else', ! await bar.isVisible() );

	/* ---------- using it ---------- */
	await point( text );
	await tool( 'Bold' ).click();
	check( 'text tools: a click starts typing in that text', 'true' === await text.getAttribute( 'contenteditable' ) );
	check( 'text tools: with nothing selected all of the text changes', '<p><b>First words here</b></p><p><b>Second words here</b></p>' === ( await text.innerHTML() ).replace( /\s*\n\s*/g, '' ), await text.innerHTML() );
	await point( other );
	await wait();
	const typing = await text.boundingBox();
	check( 'text tools: while typing they stay over that text', Math.abs( ( await bar.boundingBox() ).y + at.height + 6 - typing.y ) < 2 );
	await shot( page, 'text-tools-2' );
	await tool( 'Bold' ).click();
	await leave();
	check( 'text tools: a second click takes it off, and the text is as it was', '<p>First words here</p><p>Second words here</p>' === await stored(), await stored() );

	const chosen = () => text.evaluate( ( node ) => node.ownerDocument.getSelection().toString() );
	const pick = ( element, from, to ) => element.evaluate( ( node, [ start, end ] ) => {
		const range = node.ownerDocument.createRange();
		range.setStart( node.firstChild, start );
		range.setEnd( node.firstChild, end );
		const selection = node.ownerDocument.getSelection();
		selection.removeAllRanges();
		selection.addRange( range );
	}, [ from, to ] );
	await text.locator( 'p' ).first().dblclick( { position: { x: 60, y: 8 } } );
	check( 'text tools: a double click selects the word it is on', 'words' === await chosen(), await chosen() );
	await tool( 'Bold' ).click();
	check( 'text tools: and a button changes that word only', '<p>First <b>words</b> here</p>' === ( await text.innerHTML() ).split( '\n' )[ 0 ].trim(), await text.innerHTML() );
	await tool( 'Bold' ).click();
	await pick( text.locator( 'p' ).first(), 0, 5 );
	await tool( 'Italic' ).click();
	await pick( text.locator( 'p' ).nth( 1 ), 0, 6 );
	const asked = [];
	const answer = ( value ) => page.once( 'dialog', ( dialog ) => {
		asked.push( dialog.type() );
		return null === value ? dialog.dismiss() : dialog.accept( value );
	} );
	answer( 'https://example.com/' );
	await tool( 'Link' ).click();
	check( 'text tools: the address for a link is asked for, and typing goes on', 'prompt' === asked.join() && 'true' === await text.getAttribute( 'contenteditable' ) );
	await leave();
	check( 'text tools: selected words change, the others do not', '<p><i>First</i> words here</p><p><a href="https://example.com/">Second</a> words here</p>' === await stored(), await stored() );
	await page.keyboard.press( process.platform === 'darwin' ? 'Meta+z' : 'Control+z' );
	await settled();
	check( 'text tools: Undo takes it back', '<p>First words here</p><p>Second words here</p>' === await stored(), await stored() );

	await point( heading );
	await wait();
	await point( text );
	answer( null );
	await tool( 'Link' ).click();
	check( 'text tools: a link that is called off changes nothing', ! await text.getAttribute( 'contenteditable' ) );
	await tool( 'Bulleted list' ).click();
	await leave();
	check( 'text tools: a list of all the lines', '<ul><li>First words here</li><li>Second words here</li></ul>' === await stored(), await stored() );
	await point( heading );
	await wait();
	await point( text );
	await tool( 'Numbered list' ).click();
	await leave();
	check( 'text tools: a numbered one instead', '<ol><li>First words here</li><li>Second words here</li></ol>' === await stored(), await stored() );
	await point( other );
	await wait();
	await tool( 'Heading' ).click();
	await leave();
	check( 'text tools: a paragraph becomes a heading', '<h2>Other words below</h2>' === await stored(), await stored() );
	await tool( 'Paragraph' ).click();
	await leave();
	check( 'text tools: and a paragraph again, the buttons still there for the pointer', '<p>Other words below</p>' === await stored() && await bar.isVisible(), await stored() );

	/* ---------- a text inside its element ---------- */
	await inBox.scrollIntoViewIfNeeded();
	await wait();
	await frame.locator( '.zola-icon-box__title' ).hover();
	await wait();
	check( 'text tools: none over the title of an Icon Box', ! await bar.isVisible() );
	await point( inBox );
	const inner = await inBox.boundingBox();
	const near = await bar.boundingBox();
	check( 'text tools: right over its text', near && Math.abs( inner.y - near.y - near.height - 6 ) < 2, { inner, near } );
	await shot( page, 'text-tools-3' );
	await tool( 'Italic' ).click();
	await leave();
	check( 'text tools: the text inside an element can be formatted too', '<i>คำในกล่อง</i>' === await stored(), await stored() );
	await inBox.dblclick();
	check( 'text tools: a word of Thai too, which has no spaces', 'กล่อง' === await chosen(), await chosen() );
	await page.keyboard.press( process.platform === 'darwin' ? 'Meta+ArrowRight' : 'End' );
	await page.keyboard.type( ' now' );
	await leave();
	check( 'text tools: and typed in with a double click', /คำในกล่อง now/.test( await inBox.textContent() ), await inBox.textContent() );

	/* ---------- out of the way ---------- */
	const side = frame.locator( '.zola-el-text' ).nth( 2 );
	await point( heading );
	await wait();
	await point( side );
	const narrow = await side.boundingBox();
	const high = await bar.boundingBox();
	check( 'text tools: in a narrow column above the name tag and the +', high && narrow.width < 600 && narrow.y - high.y - high.height >= 26, { narrow, high } );
	await shot( page, 'text-tools-4' );
	await point( heading );
	await wait();
	await point( text );
	await text.click( { button: 'right', position: { x: 60, y: 10 } } );
	await wait();
	check( 'text tools: not while the right-click menu is open', ! await bar.isVisible() && await page.locator( '.zb-menu--layer' ).isVisible() );
	await page.keyboard.press( 'Escape' );
	await point( heading );
	await wait();
	await point( text );
	const from = await text.boundingBox();
	await page.mouse.down();
	await page.mouse.move( from.x + 90, from.y + from.height + 4, { steps: 8 } );
	await page.waitForTimeout( 100 );
	check( 'text tools: not while something is dragged', await page.evaluate( () => document.body.classList.contains( 'zb-dragging' ) ) && ! await bar.isVisible() );
	await page.keyboard.press( 'Escape' );
	await page.mouse.up();
	await settled();
	await page.mouse.move( 700, 20 );
	await wait();
	check( 'text tools: gone when the pointer leaves the page', ! await bar.isVisible() );

	/* ---------- at the top of the window ---------- */
	await page.setViewportSize( { width: 1600, height: 420 } );
	await frame.locator( '.site-header' ).first().evaluate( ( node ) => {
		node.style.display = 'none';
	} );
	await text.evaluate( ( node ) => node.ownerDocument.defaultView.scrollTo( { top: node.getBoundingClientRect().top + node.ownerDocument.defaultView.scrollY - 2, behavior: 'instant' } ) );
	await wait();
	await point( text );
	const under = await text.boundingBox();
	const low = await bar.boundingBox();
	check( 'text tools: with no room above they are under the text', low && low.y >= under.y + under.height, { under, low } );
	check( 'text tools: no script errors', ! errors.length, errors );
	await page.close();
}
