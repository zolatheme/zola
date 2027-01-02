// The Customizer, used by an administrator: changes show without loading the page again, each section shows
// what it is about, options wait for one another, the Header Builder, the notes, and what a visitor sees once published.
import { execFileSync } from 'node:child_process';
import path from 'node:path';
import { check, dir } from '../lib.mjs';

export default async function ( browser ) {
	const run = ( mode ) => execFileSync( process.env.PHP || 'php', [ path.join( dir, 'shop', 'customizer.php' ), mode ], { encoding: 'utf8' } );
	const made = JSON.parse( run( 'on' ) );
	const admin = await browser.newContext( { viewport: { width: 1440, height: 900 }, reducedMotion: 'reduce' } );
	await admin.addCookies( made.cookies );
	const guest = await browser.newContext( { viewport: { width: 1440, height: 900 } } );
	const errors = [];
	try {
		const page = await admin.newPage();
		page.setDefaultTimeout( 10000 );
		page.on( 'pageerror', ( error ) => errors.push( String( error ) ) );
		page.on( 'dialog', ( dialog ) => dialog.accept() );
		const shot = async ( name ) => process.env.SHOTS && page.screenshot( { path: `${ process.env.SHOTS }/customizer-${ name }.png` } );
		const open = async () => {
			await page.goto( made.customizer );
			await page.waitForFunction( () => window.wp && wp.customize && wp.customize.previewer && wp.customize.previewer.deferred && 'resolved' === wp.customize.previewer.deferred.active.state() );
		};
		// The frame is replaced when the page is loaded again: always ask for the one shown.
		const inPage = ( work, argument ) => page.evaluate( ( [ source, value ] ) => {
			const frames = document.querySelectorAll( '#customize-preview iframe' );
			const view = frames[ frames.length - 1 ].contentWindow;
			return view.document.body ? view.eval( `(${ source })` )( value ) : null;
		}, [ String( work ), argument ] );
		const until = async ( work, argument ) => {
			for ( let tries = 0; tries < 80; tries++ ) {
				if ( await inPage( work, argument ).catch( () => false ) ) {
					return true;
				}
				await page.waitForTimeout( 100 );
			}
			return false;
		};
		const set = ( id, value ) => page.evaluate( ( [ name, to ] ) => { wp.customize( name ).set( to ); }, [ id, value ] );
		const expand = ( id ) => page.evaluate( ( name ) => { ( wp.customize.section( name ) || wp.customize.panel( name ) ).expand( { duration: 0 } ); }, id );
		const collapse = ( id ) => page.evaluate( ( name ) => { wp.customize.section( name ).collapse( { duration: 0 } ); }, id );
		const shows = ( id ) => page.evaluate( ( name ) => wp.customize.control( name ).active.get(), id );
		const mark = () => inPage( () => { window.sameLoad = true; } );
		const sameLoad = () => inPage( () => true === window.sameLoad );
		const css = ( text ) => until( ( wanted ) => document.getElementById( 'zola-components-inline-css' ).textContent.includes( wanted ), text );
		const at = ( url ) => until( ( wanted ) => window.location.href.split( '?' )[ 0 ] === wanted, url );

		await open();
		await expand( 'zola_header' );
		const builder = page.locator( '.zola-header-builder__overlay' );
		await builder.waitFor();
		const row = ( name, column ) => builder.locator( `[data-row="${ name }"][data-column="${ column }"]` );
		const inRow = ( name, column ) => row( name, column ).locator( '[data-zola-item]' ).evaluateAll( ( items ) => items.map( ( item ) => item.dataset.zolaItem ).join() );
		check( 'customizer: the Header Builder stands under the preview, not over it', await page.waitForFunction( () => {
			const frames = document.querySelectorAll( '#customize-preview iframe' );
			return Math.abs( frames[ frames.length - 1 ].getBoundingClientRect().bottom - document.querySelector( '.zola-header-builder__overlay' ).getBoundingClientRect().top ) < 2;
		} ).then( () => true, () => false ) );
		check( 'customizer: its rows do not lie over each other', await builder.locator( '.zola-header-builder__row' ).evaluateAll( ( rows ) => rows.every( ( one, index ) => ! index || one.getBoundingClientRect().top >= rows[ index - 1 ].getBoundingClientRect().bottom ) ) );
		await shot( 'header' );

		// A slider and a color, at once and without loading the page again.
		await mark();
		const slider = page.locator( '#customize-control-zola_header_height input[type="range"]' );
		await slider.fill( '100' );
		check( 'customizer: a slider shows at once', '100px' === await inPage( () => document.documentElement.style.getPropertyValue( '--zola-header-height' ) ) );
		check( 'customizer: then the stylesheet says it', await css( '--zola-header-height:100px' ) && await until( () => '' === document.documentElement.style.getPropertyValue( '--zola-header-height' ) ) );
		await set( 'zola_accent_color', '#aa3300' );
		check( 'customizer: a color changes the page', await css( '--zola-accent:#aa3300' ) );

		// The header is drawn again, and still works.
		await page.locator( '#customize-control-zola_header_nav_style_visual_control label', { has: page.locator( 'input[value="pills"]' ) } ).click();
		check( 'customizer: a menu style draws the header again', await until( () => document.querySelector( '.site-header-builder__device--desktop .site-header-builder__row--main.site-header-builder__row--nav-pills' ) ) );
		check( 'customizer: its submenu buttons come back, once each', await until( () => {
			const items = [ ...document.querySelectorAll( '.site-header .site-nav li.menu-item-has-children' ) ];
			return items.length > 1 && items.every( ( item ) => 1 === item.querySelectorAll( ':scope > [data-zola-submenu-toggle]' ).length );
		} ) );
		check( 'customizer: and its pencils', await until( () => document.querySelectorAll( '.site-header--builder .site-brand > .customize-partial-edit-shortcut' ).length > 0 ) );
		await set( 'zola_header_custom_html_1', '<p>Call us <b>now</b></p>' );
		check( 'customizer: words of the header change as they are typed', await until( () => /Call us now/.test( document.querySelector( '.site-header--builder .site-header-html--1' )?.textContent ) ) );
		check( 'customizer: the menu of the Top Bar place shows in its row', await inPage( () => 1 === document.querySelectorAll( '.site-header-builder__row--top .site-nav > .menu' ).length ) );
		await set( 'zola_sticky_header_main', false );
		await set( 'zola_sticky_header_bottom', false );
		check( 'customizer: a header that no longer stays says so on the body', await until( () => document.body.classList.contains( 'zola-nonsticky-header' ) ) );
		check( 'customizer: options of a sticky header go with it', ! await shows( 'zola_sticky_style' ) && await shows( 'zola_sticky_header_main' ) );
		await set( 'zola_sticky_header_main', true );
		check( 'customizer: and come back', await until( () => ! document.body.classList.contains( 'zola-nonsticky-header' ) ) && await shows( 'zola_sticky_style' ) );
		check( 'customizer: all of that in one load', await sameLoad() );

		// The Header Builder.
		check( 'customizer: an element with nothing to show says so', await builder.locator( '[data-zola-item="button"].is-empty' ).count() === 1 && await builder.locator( '[data-zola-item="html_1"].is-empty' ).count() === 0 );
		await builder.locator( '[data-zola-settings="button"]' ).click();
		check( 'customizer: the gear opens the option of that element', await page.locator( '#customize-control-zola_header_cta_label input' ).evaluate( async ( input ) => {
			for ( let tries = 0; tries < 30 && input !== document.activeElement; tries++ ) {
				await new Promise( ( done ) => setTimeout( done, 100 ) );
			}
			return input === document.activeElement;
		} ) );
		await set( 'zola_header_cta_url', 'https://example.com/' );
		check( 'customizer: with a link the button shows', await until( () => document.querySelector( '.site-header__cta--1' ) ) && 0 === await builder.locator( '[data-zola-item="button"].is-empty' ).count() );
		await row( 'main', 'right' ).click( { position: { x: 4, y: 4 } } );
		await builder.locator( '[data-zola-add="search"]' ).click();
		check( 'customizer: an element is added to the chosen position', 'button,cart,search' === await inRow( 'main', 'right' ), await inRow( 'main', 'right' ) );
		await page.keyboard.press( 'ArrowLeft' );
		check( 'customizer: the arrow keys move it', 'button,search,cart' === await inRow( 'main', 'right' ), await inRow( 'main', 'right' ) );
		await page.keyboard.press( 'ArrowDown' );
		check( 'customizer: and take it to another row', 'button,cart' === await inRow( 'main', 'right' ) && 'search' === await inRow( 'bottom', 'right' ) );
		check( 'customizer: the page follows', await until( () => document.querySelector( '.site-header-builder__device--desktop .site-header-builder__row--bottom .search-form' ) ) );
		await builder.locator( '[data-zola-item="search"]' ).dragTo( builder.locator( '[data-zola-item="cart"]' ), { targetPosition: { x: 3, y: 10 } } );
		check( 'customizer: a dropped element goes before the one it is dropped on', 'button,search,cart' === await inRow( 'main', 'right' ), await inRow( 'main', 'right' ) );
		await builder.locator( '[data-zola-remove="search"]' ).click();
		check( 'customizer: the cross takes it out', 'button,cart' === await inRow( 'main', 'right' ) && 1 === await builder.locator( '[data-zola-add="search"]' ).count() );
		await builder.locator( '[data-zola-device="mobile"]' ).click();
		check( 'customizer: its phone layout shows the page as a phone', 'mobile' === await page.evaluate( () => wp.customize.previewedDevice.get() ) && 0 === await builder.locator( '[data-zola-add="menu_top"]' ).count() );
		await page.locator( '.preview-desktop' ).click();
		check( 'customizer: the screen buttons change its layout too', 'true' === await builder.locator( '[data-zola-device="desktop"]' ).getAttribute( 'aria-pressed' ) );
		await builder.locator( '[data-zola-close]' ).click();
		check( 'customizer: closed, a tab is left to open it', await builder.locator( '[data-zola-open]' ).isVisible() && 0 === await builder.locator( '.zola-header-builder__rows' ).count() );
		await builder.locator( '[data-zola-open]' ).click();
		check( 'customizer: and it opens again', await builder.locator( '.zola-header-builder__rows' ).isVisible() );

		// Choices in a row share it whole, however many there are, and cards stay inside the panel.
		const odd = await page.evaluate( () => {
			const wrong = [], right = ( element ) => element.getBoundingClientRect().right;
			for ( const id of [ 'zola_header', 'zola_header_bottom', 'zola_header_buttons', 'zola_header_account' ] ) {
				wp.customize.section( id ).expand( { duration: 0 } );
				document.querySelectorAll( `#sub-accordion-section-${ id } .zola-header-visual-choice__options` ).forEach( ( row ) => {
					const choices = [ ...row.children ].map( ( choice ) => choice.lastElementChild );
					const last = Math.max( ...choices.map( right ) );
					if ( ! row.offsetWidth || last > right( row ) + 1 || ( row.querySelector( '.zola-header-visual-choice__segment' ) && last < right( row ) - 2 ) ) {
						wrong.push( row.parentElement.dataset.zolaSetting );
					}
				} );
			}
			return wrong;
		} );
		check( 'customizer: a row of choices is filled and nothing stands out of the panel', 0 === odd.length, odd );

		// The presets are for the screen shown.
		await expand( 'zola_header_presets' );
		const preset = ( device ) => page.locator( `.zola-header-preset-picker .zola-header-preset__preview--${ device }` );
		check( 'customizer: Presets shows those of the desktop', 10 === await preset( 'desktop' ).count() && 0 === await preset( 'mobile' ).count() );
		await page.locator( '.preview-mobile' ).click();
		check( 'customizer: and those of a phone with the phone', 10 === await preset( 'mobile' ).count() && 0 === await preset( 'desktop' ).count() );
		await page.locator( '.preview-desktop' ).click();

		// Logo position and the Header Builder are one thing.
		await expand( 'title_tagline' );
		const logoAt = ( where ) => page.locator( `#customize-control-zola_logo_position_control input[value="${ where }"]` );
		const inMiddle = () => until( () => {
			const box = document.querySelector( '.site-header-builder__device--desktop .site-header-builder__row--main .site-brand .custom-logo, .site-header-builder__device--desktop .site-header-builder__row--main .site-brand__copy' ).getBoundingClientRect();
			return Math.abs( box.left + box.width / 2 - document.documentElement.clientWidth / 2 ) < 3;
		} );
		check( 'customizer: Logo position tells where the builder has the logo', await logoAt( 'left' ).isChecked() && ! await inMiddle() );
		await page.locator( '#customize-control-zola_logo_position_control .zola-header-visual-choice__option--center' ).click();
		check( 'customizer: Center moves the logo there, and the menu where it was', 'menu' === await inRow( 'main', 'left' ) && 'logo' === await inRow( 'main', 'center' ), [ await inRow( 'main', 'left' ), await inRow( 'main', 'center' ) ] );
		check( 'customizer: the logo is in the middle of the page', await inMiddle() );
		await builder.locator( '[data-zola-item="logo"]' ).focus();
		await page.keyboard.press( 'ArrowLeft' );
		check( 'customizer: moved in the builder, Logo position follows', await logoAt( 'left' ).isChecked() && 'menu,logo' === await inRow( 'main', 'left' ), await inRow( 'main', 'left' ) );
		await builder.locator( '[data-zola-item="menu"]' ).dragTo( builder.locator( '[data-row="main"][data-column="center"]' ) );
		check( 'customizer: and the header is as it was', 'logo' === await inRow( 'main', 'left' ) && 'menu' === await inRow( 'main', 'center' ) );

		// Sections show what they are about.
		await expand( 'zola_header_dropdown' );
		check( 'customizer: Dropdown Style keeps a dropdown open', await until( () => {
			const menu = document.querySelector( '.site-header-builder__device--desktop .site-header-builder__row--main .is-submenu-open > .sub-menu' ) || document.querySelector( '.site-header-builder__device--desktop .is-submenu-open > .sub-menu' );
			return menu && 'visible' === getComputedStyle( menu ).visibility && menu.getBoundingClientRect().height > 20;
		} ) );
		await set( 'zola_dropdown_link_style', 'pill' );
		check( 'customizer: its link style shows at once', await until( () => document.body.classList.contains( 'zola-dropdown-link-style--pill' ) && ! document.body.classList.contains( 'zola-dropdown-link-style--divider' ) ) );
		await set( 'zola_dropdown_text_style', 'uppercase' );
		check( 'customizer: and its text style reaches the links', await until( () => 'uppercase' === getComputedStyle( document.querySelector( '.site-header-builder__device--desktop .sub-menu a' ) ).textTransform ) );
		await page.locator( '#customize-control-zola_dropdown_add_border input' ).uncheck();
		check( 'customizer: without a border there is no color to choose for it', ! await shows( 'zola_dropdown_border_color' ) );
		await shot( 'dropdown' );
		await expand( 'zola_header_sticky' );
		check( 'customizer: Sticky Header scrolls the page', await until( () => window.scrollY > 100 && document.querySelector( '.site-header' ).classList.contains( 'is-scrolled' ) && ! document.querySelector( '.is-submenu-open' ) ) );
		await expand( 'zola_header_mobile' );
		check( 'customizer: the mobile menu shows open, on a phone', await until( () => window.innerWidth < 500 && document.querySelector( '.zola-mobile-menu-overlay.is-open' ) ) );
		await set( 'zola_mobile_menu_overlay', 'left' );
		check( 'customizer: and stays open while it is changed', await until( () => document.querySelector( '.zola-mobile-menu-overlay--left.is-open' ) ) );
		await shot( 'mobile' );
		await collapse( 'zola_header_mobile' );
		check( 'customizer: the screen goes back after it', 'desktop' === await page.evaluate( () => wp.customize.previewedDevice.get() ) && await until( () => ! document.body.classList.contains( 'zola-mobile-menu-is-open' ) ) );

		// Sections go to a page that shows them.
		await expand( 'zola_blog' );
		check( 'customizer: Blog shows the blog', await at( made.blog ) );
		check( 'customizer: outside the header the Header Builder is gone', 0 === await builder.count() );
		await set( 'zola_archive_layout', 'list' );
		check( 'customizer: a list has no columns to choose', ! await shows( 'zola_archive_columns' ) );
		await until( () => document.querySelector( '.post-grid--list' ) );
		await page.locator( '#customize-control-zola_single_author input' ).check();
		check( 'customizer: an option of single posts shows one', await at( made.post ) );
		await expand( 'zola_cookie_consent' );
		check( 'customizer: a notice that is off has nothing to set', ! await shows( 'zola_cookie_notice_text' ) );
		await set( 'zola_cookie_notice_enabled', true );
		await until( () => document.querySelector( '.zola-cookie-notice' ) );
		await page.waitForTimeout( 500 );
		await mark();
		await set( 'zola_cookie_notice_text', 'We bake <b>our own</b>.' );
		check( 'customizer: the notice changes as it is written, and stays in view', await until( () => /We bake our own/.test( document.querySelector( '.zola-cookie-notice' ).textContent ) && ! document.querySelector( '.zola-cookie-notice' ).hidden ) && await sameLoad() );
		await expand( 'zola_footer' );
		await set( 'zola_footer_copyright', '© {year} Somebody' );
		check( 'customizer: the footer changes in the same load', await until( () => /© \d{4} Somebody/.test( document.querySelector( '.site-footer' ).textContent ) ) && await sameLoad() );
		await inPage( () => { document.querySelector( '.site-brand > .customize-partial-edit-shortcut button' ).click(); } );
		check( 'customizer: a pencil opens its option', await page.waitForFunction( () => wp.customize.section( 'title_tagline' ).expanded.get() ).then( () => true, () => false ) );

		// A font whose files are not here.
		await expand( 'zola_style_typography' );
		const fontNote = page.locator( '#customize-control-zola_font_family .notice-info' );
		await page.locator( '#customize-control-zola_font_family select' ).selectOption( 'prompt' );
		check( 'customizer: a font that is not on the site says so', await fontNote.waitFor().then( () => true, () => false ) );
		await shot( 'font' );
		await page.locator( '#customize-control-zola_font_family select' ).selectOption( 'georgia' );
		check( 'customizer: one that every computer has does not', await fontNote.waitFor( { state: 'detached' } ).then( () => true, () => false ) );

		// Published, a visitor sees it.
		await page.locator( '#save' ).click();
		await page.waitForFunction( () => wp.customize.state( 'saved' ).get() && ! wp.customize.state( 'saving' ).get() );
		const visit = await guest.newPage();
		await visit.goto( made.home );
		check( 'customizer: published, a visitor sees it', await visit.locator( '.site-header-builder__row--nav-pills' ).count() > 0
			&& '100px' === await visit.evaluate( () => getComputedStyle( document.documentElement ).getPropertyValue( '--zola-header-height' ) )
			&& /Call us now/.test( await visit.locator( '.site-header-html' ).first().textContent() )
			&& 0 === await visit.locator( '.customize-partial-edit-shortcut' ).count() );

		// Parts a Block draws.
		const title = run( 'block' );
		await open();
		await expand( 'zola_header' );
		const note = page.locator( '#sub-accordion-section-zola_header .notice-info' );
		check( 'customizer: where a Block is the header, the section says which and leads to it', await note.waitFor().then( () => true, () => false ) && ( await note.textContent() ).includes( title ) && /zola/.test( await note.locator( 'a' ).getAttribute( 'href' ) ) );
		await shot( 'drawn' );
		check( 'customizer: options of the theme’s own footer wait too', ! await shows( 'zola_footer_copyright' ) && await shows( 'zola_footer_block' ) );
		check( 'customizer: no script errors', ! errors.length, errors.join( ' | ' ) );
	} finally {
		run( 'off' );
		await admin.close();
		await guest.close();
	}
}
