import path from 'node:path';
import { fixture, output, t, withoutPopups } from '../lib.mjs';

// The header and navigation elements on a live page and in the editor.
export default async function ( ui, check ) {
	const menu = fixture( 'menu' ).trim();
	const made = JSON.parse( fixture( 'page', 'Navigation test', `<!-- wp:shortcode -->
[zola_section anchor="nav-test"][zola_header border="1"][zola_site_logo][zola_navigation menu="${ menu }" collapse="mobile" label="Test menu"][zola_search placeholder="Find it"][zola_offcanvas menu="${ menu }" side="right" text="More"][zola_paragraph]Panel words[/zola_paragraph][/zola_offcanvas][zola_account_item][/zola_header][zola_breadcrumbs][zola_menu menu="${ menu }" direction="row" label="Row menu"][zola_languages][zola_spacer height="600px"][/zola_section]
<!-- /wp:shortcode -->` ) );

	const visitor = await ui.context.browser().newContext( { ignoreHTTPSErrors: true, viewport: { width: 1280, height: 800 } } );
	await withoutPopups( visitor );
	await visitor.addInitScript( () => window.localStorage.setItem( 'zola-age-ok', '1' ) );
	const live = await visitor.newPage();
	const errors = [];
	live.on( 'pageerror', ( error ) => errors.push( String( error ) ) );
	await live.goto( made.url );
	const box = live.locator( '#nav-test' );
	const isOpen = ( locator ) => locator.evaluate( ( node ) => node.matches( ':popover-open' ) );

	// Navigation on a wide screen: a bar, dropdowns on pointing and with their buttons.
	const nav = box.locator( '.zola-el-nav' );
	check( 'navigation: the bar shows and its menu button does not', await nav.locator( '.zola-el-nav__menu' ).isVisible() && ! await nav.locator( '.zola-el-nav__toggle' ).isVisible() );
	const shop = nav.locator( '.zola-el-nav__menu > .zola-el-nav__item.has-children' ).first();
	const dropdown = shop.locator( ':scope > .zola-el-nav__sub' );
	check( 'navigation: dropdowns hidden at first', ! await dropdown.isVisible() );
	await shop.hover();
	await dropdown.waitFor( { state: 'visible' } );
	check( 'navigation: pointing at a parent opens its dropdown', await dropdown.isVisible() );
	await live.mouse.move( 5, 790 );
	await dropdown.waitFor( { state: 'hidden' } );
	const opener = shop.locator( ':scope > .zola-el-nav__open' );
	// Safari moves to links with Alt+Tab; Tab alone skips them.
	const next = 'webkit' === visitor.browser().browserType().name() ? 'Alt+Tab' : 'Tab';
	await shop.locator( ':scope > .zola-el-nav__link' ).focus();
	check( 'navigation: reaching a parent with the keyboard leaves its dropdown closed', ! await dropdown.isVisible() );
	await live.keyboard.press( next );
	check( 'navigation: the next key goes to its button, which says what it opens', await opener.evaluate( ( node ) => node === document.activeElement ) && ( await opener.getAttribute( 'aria-label' ) ).includes( 'Shop' ) );
	await live.keyboard.press( 'Enter' );
	check( 'navigation: the button opens it and says so', await dropdown.isVisible() && 'true' === await opener.getAttribute( 'aria-expanded' ) );
	await live.keyboard.press( 'Escape' );
	await dropdown.waitFor( { state: 'hidden' } );
	check( 'navigation: Escape closes it, the button still reached', 'false' === await opener.getAttribute( 'aria-expanded' ) && await opener.evaluate( ( node ) => node === document.activeElement ) );
	await live.keyboard.press( 'Enter' );
	await live.keyboard.press( next );
	check( 'navigation: the next key goes into the dropdown', 'Shoes' === ( await live.evaluate( () => document.activeElement.textContent.trim() ) ), await live.evaluate( () => document.activeElement.outerHTML.slice( 0, 200 ) ) );
	check( 'header: the parts sit in one row', await box.locator( '.zola-el-header__inner > *' ).evaluateAll( ( items ) => {
		const middles = items.map( ( item ) => item.getBoundingClientRect() ).map( ( place ) => place.top + place.height / 2 );
		return Math.max( ...middles ) - Math.min( ...middles ) < 10;
	} ) );

	// Search: the button opens the search from the top, Escape closes it.
	const searchPanel = box.locator( '.zola-el-search .zola-el-panel' );
	check( 'search: closed at first', ! await searchPanel.isVisible() );
	await box.locator( '.zola-el-search__open' ).click();
	check( 'search: the button opens it', await isOpen( searchPanel ) && await searchPanel.locator( 'input[type="search"]' ).isVisible() );
	check( 'search: the box says what it is for', 'Find it' === await searchPanel.locator( 'input' ).getAttribute( 'placeholder' ) );
	await live.keyboard.press( 'Escape' );
	check( 'search: Escape closes it', ! await isOpen( searchPanel ) );

	// Off-canvas: a panel from the right with the menu and the editor's own elements.
	const side = box.locator( '.zola-el-offcanvas .zola-el-panel' );
	await box.locator( '.zola-el-offcanvas__open' ).click();
	await live.waitForTimeout( 400 ); // It slides in.
	const shown = await side.boundingBox();
	check( 'off-canvas: opens at the right edge', await isOpen( side ) && Math.abs( shown.x + shown.width - 1280 ) < 20, shown );
	check( 'off-canvas: holds the menu and what was put in it', await side.locator( '.zola-el-accordion-nav__menu' ).isVisible() && await side.getByText( 'Panel words' ).isVisible() );
	await side.locator( '.zola-el-panel__close' ).click();
	check( 'off-canvas: its close button closes it', ! await isOpen( side ) );

	// Plain menu, languages and the stylesheet.
	const row = box.locator( '.zola-el-menu__list > li' );
	check( 'menu: a row of links', 1 === new Set( await row.evaluateAll( ( items ) => items.map( ( item ) => Math.round( item.getBoundingClientRect().top ) ) ) ).size );
	check( 'navigation: its small stylesheet is printed inline', 1 === await live.locator( 'style#zola-builder-nav-inline-css' ).count(), await live.locator( 'link[rel="stylesheet"], style[id]' ).evaluateAll( ( styles ) => styles.map( ( style ) => ( style.id || style.href ) + ' ' + style.textContent.length ) ) );
	const small = await box.locator( 'a, button, summary' ).evaluateAll( ( items ) => items.filter( ( item ) => item.checkVisibility() ).filter( ( item ) => item.getBoundingClientRect().width < 24 || item.getBoundingClientRect().height < 24 ).map( ( item ) => item.outerHTML.slice( 0, 120 ) + ' ' + Math.round( item.getBoundingClientRect().height ) ) );
	check( 'navigation: everything tapped is at least 24 pixels', 0 === small.length, small );

	// A phone: the bar becomes a menu button with the same menu as an accordion.
	await live.setViewportSize( { width: 390, height: 844 } );
	check( 'navigation: on a phone the bar hides and its menu button shows', ! await nav.locator( '.zola-el-nav__menu' ).isVisible() && await nav.locator( '.zola-el-nav__toggle' ).isVisible() );
	await nav.locator( '.zola-el-nav__toggle' ).click();
	const panel = nav.locator( '.zola-el-panel' );
	check( 'navigation: the menu button opens the menu panel', await isOpen( panel ) );
	const branch = panel.locator( 'details' ).first();
	check( 'accordion: a parent starts closed', null === await branch.getAttribute( 'open' ) );
	await branch.locator( ':scope > summary' ).click();
	check( 'accordion: tapping a parent shows its links, its own page first', null !== await branch.getAttribute( 'open' ) && 'Shop' === ( await branch.locator( '.zola-el-accordion-nav__link' ).first().textContent() ).trim() );
	await live.keyboard.press( 'Escape' );
	check( 'navigation: Escape closes the menu panel', ! await isOpen( panel ) );
	check( 'navigation: nothing is wider than a phone', await live.evaluate( () => document.documentElement.scrollWidth <= innerWidth ) );
	await live.screenshot( { path: path.join( output, 'navigation.png' ), fullPage: true } );
	check( 'navigation: no script errors on the page', ! errors.length, errors );
	await visitor.close();

	// In the editor: a new Header comes with its parts, an Off-Canvas Menu shows its panel open.
	await ui.open();
	await ui.add( 'zola_header' );
	const header = ui.frame.locator( '.zola-el-header' ).last();
	await header.waitFor();
	check( 'editor: a new header holds a logo, a navigation and a search', 1 === await header.locator( '.zola-el-site-logo' ).count() && 1 === await header.locator( '.zola-el-nav' ).count() && 1 === await header.locator( '.zola-el-search' ).count() );
	check( 'editor: the navigation shows as a bar, with no panel', 0 === await header.locator( '.zola-el-nav .zola-el-panel' ).count() );
	await ui.page.keyboard.press( 'Escape' );
	await ui.add( 'zola_offcanvas' );
	const offcanvas = ui.frame.locator( '.zola-el-offcanvas' ).last();
	await offcanvas.waitFor();
	check( 'editor: the off-canvas panel is open in the page', await offcanvas.locator( '.zola-el-panel--preview' ).isVisible() );
	const stored = await ui.save();
	check( 'editor: the header is saved with its parts', /<!-- wp:zola\/header[^\n]*-->\s+<!-- wp:zola\/site-logo \/-->\s+<!-- wp:zola\/navigation \/-->\s+<!-- wp:zola\/search \/-->\s+<!-- \/wp:zola\/header -->/.test( stored ), stored.slice( -600 ) );
	check( 'editor: the menu name is in the interface language', ( await ui.page.locator( 'body' ).textContent() ).includes( t( 'Off-Canvas Menu' ) ) );
}
