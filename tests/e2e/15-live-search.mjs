import { fixture, withoutPopups } from '../lib.mjs';

// Live search: results under a search box while a visitor types, by mouse and by keyboard.
export default async function ( ui, check ) {
	const word = 'Quokka' + Date.now().toString( 36 );
	const pages = [];
	for ( let index = 1; index <= 7; index++ ) {
		pages.push( JSON.parse( fixture( 'page', `${ word } page ${ index }`, '<p>A page the live search finds.</p>' ) ) );
	}
	const made = JSON.parse( fixture( 'page', 'Live search test', `<!-- wp:shortcode -->
[zola_section anchor="live-test"][zola_search_form placeholder="Find a page"][zola_spacer height="500px"][/zola_section]
<!-- /wp:shortcode -->` ) );

	const visitor = await ui.context.browser().newContext( { ignoreHTTPSErrors: true, viewport: { width: 1280, height: 800 } } );
	await withoutPopups( visitor );
	await visitor.addInitScript( () => window.localStorage.setItem( 'zola-age-ok', '1' ) );
	const live = await visitor.newPage();
	const errors = [];
	live.on( 'pageerror', ( error ) => errors.push( String( error ) ) );
	await live.goto( made.url );

	const form = live.locator( '#live-test form[data-zola-live-search]' );
	const input = form.locator( 'input[name="s"]' );
	const box = form.locator( '.zola-live-search' );
	check( 'the search box is marked as a combobox, closed', 'combobox' === await input.getAttribute( 'role' ) && 'false' === await input.getAttribute( 'aria-expanded' ) && 'off' === await input.getAttribute( 'autocomplete' ) && ! await box.isVisible() );

	// One letter asks nothing; a word lists up to six results and a link to them all.
	await input.fill( 'q' );
	await live.waitForTimeout( 500 );
	check( 'one letter shows nothing', ! await box.isVisible() );
	const answer = live.waitForResponse( ( response ) => response.url().includes( 'zola/v1/search' ) );
	await input.fill( word );
	await answer;
	await box.waitFor( { state: 'visible' } );
	const options = box.locator( '[role="option"]' );
	check( 'a word lists six results, the words typed marked', 6 === await options.count() && ( await options.first().locator( 'mark' ).textContent() ).toLowerCase() === word.toLowerCase() );
	check( 'the list is open and named for the box', 'true' === await input.getAttribute( 'aria-expanded' ) && await input.getAttribute( 'aria-controls' ) === await box.locator( '[role="listbox"]' ).getAttribute( 'id' ) );
	const all = box.locator( '.zola-live-search__all' );
	check( 'more than six: a link to all seven on the search page', await all.isVisible() && ( await all.textContent() ).includes( '7' ) && ( await all.getAttribute( 'href' ) ).includes( 's=' + word ) );
	check( 'a result is said to be a page', ( await options.first().locator( '.zola-live-search__meta' ).textContent() ).trim().length > 0 );
	check( 'the number of results is read out', ( await form.locator( '[role="status"]' ).textContent() ).includes( '7' ) );

	// The keyboard: arrows choose, Escape closes, Enter opens the one chosen.
	await input.press( 'ArrowDown' );
	await input.press( 'ArrowDown' );
	const second = options.nth( 1 );
	check( 'arrows choose a result', 'true' === await second.getAttribute( 'aria-selected' ) && await input.getAttribute( 'aria-activedescendant' ) === await second.getAttribute( 'id' ) );
	await input.press( 'ArrowUp' );
	await input.press( 'ArrowUp' );
	check( 'up past the first goes back to the box', ! await input.getAttribute( 'aria-activedescendant' ) );
	await input.press( 'Escape' );
	check( 'Escape closes the list', ! await box.isVisible() && 'false' === await input.getAttribute( 'aria-expanded' ) );
	await input.press( 'ArrowDown' );
	check( 'an arrow opens it again', await box.isVisible() );
	const target = await options.first().getAttribute( 'href' );
	await Promise.all( [ live.waitForURL( target ), input.press( 'Enter' ) ] );
	check( 'Enter opens the result chosen', live.url() === target );

	// Nothing found says so; a click outside closes the list.
	await live.goto( made.url );
	const none = live.waitForResponse( ( response ) => response.url().includes( 'zola/v1/search' ) );
	await input.fill( word + 'xyz' );
	await none;
	await box.waitFor( { state: 'visible' } );
	check( 'nothing found says so', 0 === await options.count() && ( await box.locator( '.zola-live-search__none' ).textContent() ).includes( word + 'xyz' ) );
	await live.mouse.click( 5, 700 );
	check( 'a click outside closes the list', ! await box.isVisible() );

	// Enter with nothing chosen still opens the search page.
	await input.fill( word );
	await Promise.all( [ live.waitForURL( /[?&]s=/ ), input.press( 'Enter' ) ] );
	check( 'Enter with nothing chosen opens the search page', live.url().includes( 's=' + word ) );

	// The route itself: short words are refused, and only published pages come back.
	const short = await live.request.get( new URL( 'wp-json/zola/v1/search?s=a', ui.site.home ).toString() );
	check( 'the route refuses a single letter', 400 === short.status() );
	check( 'every result is published', ( await ( await live.request.get( new URL( 'wp-json/zola/v1/search?s=' + word, ui.site.home ).toString() ) ).json() ).items.every( ( item ) => pages.some( ( page ) => page.url === item.url ) ) );

	check( 'live search: no script errors', ! errors.length, errors.join( '\n' ) );
	await visitor.close();
}
