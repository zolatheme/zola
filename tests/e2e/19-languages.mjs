import { fixture } from '../lib.mjs';

// Two languages in the editor: its own words in the language of the person editing, the page's words in the
// page's language, whichever address it is opened with. Needs Polylang with English and Thai.
export default async function ( ui, check ) {
	const languages = JSON.parse( fixture( 'languages' ) );
	if ( 'th' !== languages.th || ! Object.values( languages ).includes( 'en_US' ) ) {
		check( 'languages: skipped, the site does not have both English and Thai', true );
		return;
	}
	const english = Object.keys( languages ).find( ( code ) => 'en_US' === languages[ code ] );
	const make = ( command, title, code, ...rest ) => {
		const made = JSON.parse( fixture( command, title, ...rest ) );
		fixture( 'language', made.id, code );
		return made;
	};
	const wrap = ( content ) => `<!-- wp:shortcode -->\n${ content }\n<!-- /wp:shortcode -->`;
	const thai = make( 'page', 'Thai language test', 'th', wrap( '[zola_section][zola_query empty="Nothing to show here yet."][/zola_query][/zola_section]' ) );
	const plain = make( 'page', 'English language test', english );

	const page = await ui.context.newPage();
	const frame = page.frameLocator( '.zb-preview' );
	const errors = [];
	page.on( 'pageerror', ( error ) => errors.push( String( error ) ) );
	const settled = async () => {
		await page.waitForTimeout( 260 );
		await page.waitForFunction( () => ! document.querySelector( '.zb-canvas.is-loading' ) );
	};
	const open = async ( id, path = '' ) => {
		await page.goto( ui.site.home + path + '?zola_builder=' + id );
		await frame.locator( 'template[data-zb-start]' ).waitFor( { state: 'attached' } );
		await settled();
		return page.evaluate( () => ( {
			lang: document.documentElement.lang,
			add: window.ZolaBuilder.i18n.addBlock,
			documents: window.ZolaBuilder.documents.flatMap( ( list ) => list.items.map( ( item ) => item.url ) ).sort().join( ' ' ),
			url: window.location.pathname,
		} ) );
	};
	const add = async ( tag ) => {
		if ( 'true' !== await page.locator( '.zb-add-toggle' ).getAttribute( 'aria-expanded' ) ) {
			await page.locator( '.zb-add-toggle' ).click();
		}
		await page.locator( `.zb-element[data-tag="${ tag }"]` ).click();
		await settled();
	};
	const selected = frame.locator( '.zb-selected' );
	// The buttons of one option: how many, how many with an icon, and how many lines they take.
	const row = ( key ) => page.locator( `.zb-inspector [data-field="${ key }"] .zb-choice` ).evaluateAll( ( buttons ) => [ buttons.length, buttons.filter( ( button ) => button.querySelector( 'svg' ) ).length, new Set( buttons.map( ( button ) => Math.round( button.getBoundingClientRect().top ) ) ).size ].join() );
	const aligned = async ( name ) => {
		await add( 'zola_text' );
		const text = await row( 'align' );
		if ( process.env.SHOTS ) {
			await page.screenshot( { path: process.env.SHOTS + '/align-' + name + '.png', clip: { x: 0, y: 60, width: 360, height: 640 } } );
		}
		await add( 'zola_row' );
		const across = await row( 'valign' );
		check( 'languages: the alignment buttons have icons and stay on one line, ' + name, '4,4,1' === text && '3,3,1' === across, { text, across } );
		// A Button has one more, across the whole panel under the others.
		await add( 'zola_section' );
		await add( 'zola_button' );
		const button = await row( 'align' );
		const last = await page.locator( '.zb-inspector [data-field="align"] .zb-choice' ).evaluateAll( ( buttons ) => buttons.filter( ( other ) => Math.abs( other.getBoundingClientRect().top - buttons[ 4 ].getBoundingClientRect().top ) < 2 ).length );
		if ( process.env.SHOTS ) {
			await page.screenshot( { path: process.env.SHOTS + '/button-' + name + '.png', clip: { x: 0, y: 60, width: 360, height: 640 } } );
		}
		await add( 'zola_posts' );
		const posts = await row( 'layout' );
		if ( process.env.SHOTS ) {
			await page.screenshot( { path: process.env.SHOTS + '/posts-' + name + '.png', clip: { x: 0, y: 60, width: 360, height: 640 } } );
		}
		await add( 'zola_marquee' );
		const moving = await row( 'direction' );
		check( 'languages: and the layouts of a post list and the directions of a marquee, ' + name, '3,3,1' === posts && '2,2,1' === moving, { posts, moving } );
		check( 'languages: so do those of a Button, Full width under the other four, ' + name, '5,5,2' === button && 1 === last, { button, last } );
	};

	/* ---------- an English editor ---------- */
	fixture( 'speak', 'en_US' );
	const main = await open( thai.id );
	const inThai = await open( thai.id, 'th/' );
	check( 'languages: the editor is in the user’s language, whichever address opens it', 'en-US' === main.lang && 'en-US' === inThai.lang && 'Add block' === main.add && 'Add block' === inThai.add, { main, inThai } );
	check( 'languages: both addresses lead to the same place, with the same documents', main.url === inThai.url && main.documents === inThai.documents && main.documents.includes( 'zola_builder=' + thai.id ) && ! main.documents.includes( 'zola_builder=' + plain.id + ' ' ), { main, inThai } );
	check( 'languages: the page inside is in its own language', 'th' === await frame.locator( 'html' ).getAttribute( 'lang' ) );
	await add( 'zola_section' );
	await add( 'zola_heading' );
	check( 'languages: a new element starts in the page’s language', 'หัวข้อของคุณ' === ( await selected.first().textContent() ).trim(), await selected.first().textContent() );
	await add( 'zola_gallery' );
	check( 'languages: a note to the person editing is in their language', 'Gallery: not shown until it is filled in' === ( await selected.first().textContent() ).trim(), await selected.first().textContent() );
	await page.locator( '.zb-topbar .zb-btn--primary' ).click();
	await page.waitForFunction( () => document.querySelector( '.zb-topbar .zb-btn--primary' ).disabled );
	await settled();
	const kept = await page.evaluate( async () => {
		const data = window.ZolaBuilder;
		const ask = ( url, body ) => fetch( url, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': data.nonce }, body: JSON.stringify( body ) } ).then( ( response ) => response.json() );
		const item = await ask( data.saveUrl, { title: 'Language test', post: data.post, node: { tag: 'zola_query', atts: { empty: 'Nothing to show here yet.' }, content: '', children: [] } } );
		await ask( data.saveUrl + '/' + item.id + '/delete', {} );
		return item;
	} );
	check( 'languages: an element saved for reuse keeps them too', 'Nothing to show here yet.' === kept.tree?.atts?.empty, kept );
	const stored = fixture( 'content', thai.id );
	check( 'languages: English words typed on a Thai page stay, although they are the English default', stored.includes( '"empty":"Nothing to show here yet."' ), stored );
	check( 'languages: the Thai starting text is stored', stored.includes( 'หัวข้อของคุณ' ), stored );
	await aligned( 'English' );

	/* ---------- a Thai editor ---------- */
	fixture( 'speak', 'th' );
	const other = await open( plain.id, 'th/' );
	check( 'languages: with Thai in the profile the editor is Thai, on an English page too', 'th' === other.lang && 'เพิ่มบล็อก' === other.add, other );
	check( 'languages: an English page is edited in English', 'en-US' === await frame.locator( 'html' ).getAttribute( 'lang' ) );
	await add( 'zola_section' );
	await add( 'zola_heading' );
	check( 'languages: and its new elements start in English', 'Your heading' === ( await selected.first().textContent() ).trim(), await selected.first().textContent() );
	await add( 'zola_gallery' );
	const note = ( await selected.first().textContent() ).trim();
	check( 'languages: the notes on it are Thai', /[ก-๙]/.test( note ) && ! /Gallery|not shown/.test( note ), note );
	await aligned( 'Thai' );
	fixture( 'speak', '' );

	/* ---------- Load more, on the live page ---------- */
	const titles = [];
	for ( const [ title, code ] of [ [ 'Thai list one', 'th' ], [ 'English list one', english ], [ 'Thai list two', 'th' ], [ 'English list two', english ] ] ) {
		titles.push( make( 'post', title, code ).id );
	}
	const list = make( 'page', 'Thai list test', 'th', wrap( '[zola_section][zola_posts count="1" order="new" pagination="more"][/zola_posts][/zola_section]' ) );
	const next = await page.request.get( ui.site.home + 'wp-json/zola/v1/list/posts/' + list.id + '?index=1&page=2' );
	const cards = ( await next.json() ).html;
	check( 'languages: Load more goes on with posts in the page’s language', /Thai list (one|two)/.test( cards ) && ! /English list/.test( cards ), cards );
	check( 'languages: no script errors', ! errors.length, errors );
	await page.close();
}
