import { t } from '../lib.mjs';

// The editor's own screen: the layers list, the Add panel, names on the page, the menus, screen sizes and the clipboard.
export default async function ( ui, check ) {
	const { page, frame } = ui;
	await ui.open();

	// The side panel starts on the layers list, with "Add block" under it.
	check( 'the layers list shows first', await page.locator( '.zb-layers-view' ).isVisible() && await page.locator( '.zb-add-block' ).isVisible() );
	check( 'the Add panel starts closed', ! await page.locator( '.zb-inserter' ).isVisible() && 'false' === await page.locator( '.zb-add-toggle' ).getAttribute( 'aria-expanded' ) );

	// "Add block" adds at the end of the page, and says so.
	const pageWidth = async () => ( await page.locator( '.zb-canvas' ).boundingBox() ).width;
	const width = await pageWidth();
	await page.locator( '.zb-add-block' ).click();
	check( 'the Add panel takes the place of the layers and the page keeps its width', width === await pageWidth() && ! await page.locator( '.zb-layers-view' ).isVisible(), await pageWidth() );
	check( 'Add block opens the Add panel at the search box', await page.locator( '.zb-inserter' ).isVisible() && await page.locator( '.zb-inserter .zb-search' ).evaluate( ( node ) => node === document.activeElement ) );
	check( 'adding at the end of the page needs no note', ! await page.locator( '.zb-adding' ).isVisible() );
	const design = await ui.design( 'hero' );
	// With the shop on, there are designs with products; designs of whole headers and product pages are for those only.
	const shopOn = await page.locator( '.zb-element[data-tag="zola_product_title"]:not(.is-locked)' ).count();
	check( 'a page is offered sections, those with products only with the shop', ( shopOn ? 1 : 0 ) === await page.locator( '[data-designs="products"]' ).count() && 0 === await page.locator( '[data-designs="header"], [data-designs="product"]' ).count() );
	// Other tests may have left one on the page already: the new one is the last.
	const title = ( await design.textContent() ).trim();
	const heroes = page.locator( '.zb-layer__row', { hasText: title } );
	const before = await heroes.count();
	await design.click();
	await ui.settled();
	const hero = heroes.last();
	check( 'a design keeps its name in the layers', before + 1 === await heroes.count() );

	// Selecting shows the options; the back button shows the layers again, the element still chosen.
	check( 'the new section is selected and its options show', await page.locator( '.zb-inspector__head' ).isVisible() && ! await page.locator( '.zb-layers-view' ).isVisible() );
	await page.locator( '.zb-back' ).click();
	check( 'back shows the layers, the section still chosen', await page.locator( '.zb-layers-view' ).isVisible() && 1 === await page.locator( '.zb-layer__row.is-active', { hasText: title } ).count() );

	// The name of the selected element shows on the page.
	const tag = frame.locator( '.zb-tag--selected' );
	check( 'the selected element is named on the page', await tag.isVisible() && title === ( await tag.textContent() ).trim() );

	// Open the section in the layers list and add into it with "Add to …".
	await page.locator( '.zb-layer__line', { has: page.locator( '.zb-layer__row.is-active' ) } ).locator( '.zb-layer__toggle' ).click();
	const addTo = page.locator( '.zb-layer__add', { hasText: t( 'Add to %s' ).replace( '%s', title ) } );
	check( 'an open container offers Add to …', await addTo.isVisible() );
	await addTo.click();
	check( 'it says which container new elements go in', ( await page.locator( '.zb-adding' ).textContent() ).includes( title ) );
	await ui.tab( 0 );
	await page.locator( '.zb-inserter .zb-search' ).fill( t( 'Divider' ) );
	check( 'the search leaves only the matching elements', 1 === await page.locator( '.zb-element:visible' ).count() && await ui.palette( 'zola_divider' ).isVisible() );
	await ui.palette( 'zola_divider' ).click();
	await ui.settled();
	check( 'Add to … puts it at the end of that container', 1 === await frame.locator( '.zola-el-section' ).last().locator( '.zola-el-divider' ).count() );
	check( 'the options of the new element take the place of the Add panel', ! await page.locator( '.zb-inserter' ).isVisible() && t( 'Divider' ) === ( await page.locator( '.zb-inspector__head strong' ).textContent() ).trim() );
	await page.locator( '.zb-add-toggle' ).click();
	check( 'opened again, the search is empty and every element is back', '' === await page.locator( '.zb-inserter .zb-search' ).inputValue() && await ui.palette( 'zola_section' ).isVisible() );
	await page.keyboard.press( 'Escape' );
	check( 'Escape closes it, the element still chosen', ! await page.locator( '.zb-inserter' ).isVisible() && await page.locator( '.zb-inspector__head' ).isVisible() );

	// Renaming in the layers list is kept in the page.
	await page.locator( '.zb-back' ).click();
	const layers = page.locator( '.zb-layers-view' );
	const head = page.locator( '.zb-inspector__head' );
	await page.locator( '.zb-layer__row' ).first().click();
	check( 'a click anywhere on a layer opens its options', await head.isVisible() && ! await layers.isVisible() );
	await page.locator( '.zb-back' ).click();
	const slip = await page.locator( '.zb-layer__row' ).first().boundingBox();
	await page.mouse.move( slip.x + 90, slip.y + 20 );
	await page.mouse.down();
	await page.mouse.move( slip.x + 93, slip.y + 20 );
	await page.mouse.up();
	check( 'a press that slides, too short to be a drag, leaves the list', await layers.isVisible() );
	const names = () => page.locator( '.zb-layers > .zb-layer > .zb-layer__line .zb-layer__title' ).allTextContents();
	const order = await names();
	const last = page.locator( '.zb-layers > .zb-layer' ).last().locator( '.zb-layer__row' ).first();
	const above = await page.locator( '.zb-layers > .zb-layer' ).nth( -2 ).locator( '.zb-layer__row' ).first().boundingBox();
	const grab = await last.boundingBox();
	await page.mouse.move( grab.x + 60, grab.y + 20 );
	await page.mouse.down();
	await page.mouse.move( grab.x + 66, grab.y + 10, { steps: 4 } );
	await page.mouse.move( above.x + 60, above.y + 5, { steps: 8 } );
	await page.mouse.move( above.x + 61, above.y + 4 );
	await page.mouse.up();
	await ui.settled();
	const moved = await names();
	check( 'a layer that is dragged moves and the list stays', await layers.isVisible() && ! await head.isVisible() && order.at( -1 ) === moved.at( -2 ) && order.join() !== moved.join(), moved );
	await ui.undo();
	check( 'undo leaves the list as it was', await layers.isVisible() && order.join() === ( await names() ).join() );
	// The line with a + between the layers, above or below the one under the pointer.
	const insert = page.locator( '.zb-layer__insert' );
	const plus = page.locator( '.zb-layer__insert-btn' );
	const adding = page.locator( '.zb-adding' );
	const over = async ( row, ratio ) => {
		const box = await row.boundingBox();
		await page.mouse.move( box.x + 60, box.y + box.height * ratio, { steps: 3 } );
		return box;
	};
	await page.mouse.move( 900, 30 );
	check( 'no line without the pointer', ! await insert.count() );
	const heroRow = page.locator( '.zb-layers > .zb-layer' ).last().locator( '> .zb-layer__line .zb-layer__row' );
	await over( page.locator( '.zb-layers .zb-layer__row' ).first(), 0.2 );
	const onTop = await insert.count();
	await over( heroRow, 0.8 );
	check( 'none above the first layer of the page or below the last', ! onTop && ! await insert.count() );
	const heroBox = await over( heroRow, 0.2 );
	const between = await insert.boundingBox();
	check( 'one between two layers of the page', between.y < heroBox.y && between.y > heroBox.y - 6 && Math.abs( between.width - heroBox.width ) < 1, between );
	await plus.click();
	check( 'its + adds a section there', t( 'Adding before: %s' ).replace( '%s', title ) === ( await adding.textContent() ).trim(), await adding.textContent() );
	await page.keyboard.press( 'Escape' );
	const inner = page.locator( '.zb-layer__row', { hasText: t( 'Divider' ) } ).last();
	const innerBox = await over( inner, 0.2 );
	const line = await insert.boundingBox();
	check( 'in the upper half of a layer inside, the line is above it', line.y < innerBox.y && line.y > innerBox.y - 6 && Math.abs( line.width - innerBox.width ) < 1, line );
	await plus.click();
	check( 'its + opens the Add panel for that place', t( 'Adding before: %s' ).replace( '%s', t( 'Divider' ) ) === ( await adding.textContent() ).trim(), await adding.textContent() );
	await page.keyboard.press( 'Escape' );
	await over( inner, 0.8 );
	check( 'in the lower half it is below', ( await insert.boundingBox() ).y >= innerBox.y + innerBox.height );
	await plus.click();
	check( 'and the + adds after it', t( 'Adding after: %s' ).replace( '%s', t( 'Divider' ) ) === ( await adding.textContent() ).trim(), await adding.textContent() );
	await ui.palette( 'zola_row' ).click();
	await ui.settled();
	const band = frame.locator( '.zola-el-section' ).last();
	check( 'right after it', 1 === await band.locator( '.zola-el-divider + .zola-el-row' ).count() );
	await page.locator( '.zb-back' ).click();
	// A row takes columns only: added at once, the list stays.
	const rowLayer = page.locator( '.zb-layer__line', { hasText: t( 'Row' ) } ).last();
	if ( 'true' !== await rowLayer.locator( '.zb-layer__toggle' ).getAttribute( 'aria-expanded' ) ) {
		await rowLayer.locator( '.zb-layer__toggle' ).click();
	}
	await over( rowLayer.locator( '.zb-layer__row' ), 0.8 );
	const firstColumn = await page.locator( '.zb-layer', { has: rowLayer } ).last().locator( '.zb-layer__children .zb-layer__row' ).first().boundingBox();
	const under = await insert.boundingBox();
	check( 'under an open layer it is the place before the first one inside', Math.abs( under.x - firstColumn.x ) < 1 && under.y < firstColumn.y, under );
	const columns = band.locator( '.zola-el-divider + .zola-el-row .zola-el-col' );
	const had = await columns.count();
	await page.locator( '.zb-layer__add', { hasText: t( 'Add %s' ).replace( '%s', t( 'Column' ) ) } ).last().click();
	await ui.settled();
	check( 'Add Column adds one at once', had + 1 === await columns.count() && await layers.isVisible() );
	await over( page.locator( '.zb-layer__row', { hasText: t( 'Column' ) } ).last(), 0.2 );
	await plus.click();
	await ui.settled();
	check( 'so does the + between columns', had + 2 === await columns.count() && await layers.isVisible() );
	await hero.focus();
	await page.keyboard.press( 'Enter' );
	check( 'Enter opens the options of a layer', await head.isVisible() );
	await page.locator( `.zb-actions [aria-label="${ t( 'Rename' ) }"]` ).click();
	await page.locator( '.zb-layer__rename' ).fill( 'Welcome band' );
	await page.keyboard.press( 'Enter' );
	check( 'a layer can be renamed', 1 === await page.locator( '.zb-layer__row', { hasText: 'Welcome band' } ).count() );
	const stored = await ui.save();
	check( 'the name is stored with the element', stored.includes( '"layer":"Welcome band"' ), stored );
	const live = await ui.context.newPage();
	await live.goto( ui.site.view );
	check( 'the name never reaches the page', ! ( await live.content() ).includes( 'Welcome band' ) );
	await live.close();

	// Display conditions: the layer is marked, the condition is stored, and the editor still shows the element.
	if ( await page.locator( '.zb-layers-view' ).isVisible() ) {
		await page.locator( '.zb-layer__row', { hasText: 'Welcome band' } ).click();
	}
	await page.locator( '.zb-advanced summary', { hasText: t( 'Display conditions' ) } ).click();
	await page.locator( '[data-field="show_if"] .zb-btn' ).click();
	await page.locator( '[data-field="show_if"] .zb-when__check select' ).nth( 1 ).selectOption( 'out' );
	await ui.settled();
	await page.locator( '.zb-back' ).click();
	check( 'a layer with display conditions is marked', 1 === await page.locator( '.zb-layer__row', { hasText: 'Welcome band' } ).locator( '.zb-layer__conditional' ).count() );
	check( 'the editor still shows an element with conditions', await frame.locator( '.zola-el-section' ).last().isVisible() );
	const ruled = await ui.save();
	check( 'the condition is stored with the element', ruled.includes( '"showIf":"visitor out"' ), ruled );
	const member = await ui.context.newPage();
	await member.goto( ui.site.view );
	check( 'a signed-in visitor does not get an element for visitors who are not signed in', ! ( await member.content() ).includes( 'data-zb-id' ) && await member.locator( '.zola-el-section' ).count() < await frame.locator( '.zola-el-section' ).count() );
	await member.close();

	// Copy and paste with the keyboard.
	await page.locator( '.zb-layer__row', { hasText: 'Welcome band' } ).click();
	await page.locator( '.zb-layer__row.is-active' ).focus();
	const sections = await frame.locator( '.zola-el-section' ).count();
	await page.keyboard.press( 'ControlOrMeta+c' );
	await page.keyboard.press( 'ControlOrMeta+v' );
	await ui.settled();
	check( 'a copied section is pasted after it', sections + 1 === await frame.locator( '.zola-el-section' ).count() );

	// Screen sizes: a dot marks one where the selected element has values of its own.
	await frame.locator( '.zola-el-section h1' ).first().click();
	check( 'a device with values of its own is marked', await ui.device( 'mobile' ).evaluate( ( node ) => node.classList.contains( 'has-values' ) ) );
	await ui.device( 'mobile' ).click();
	check( 'the chosen screen size is pressed', 'true' === await ui.device( 'mobile' ).getAttribute( 'aria-pressed' ) && 'false' === await ui.device( 'desktop' ).getAttribute( 'aria-pressed' ) );
	await ui.device( 'desktop' ).click();

	// The document menu lists the pages, the one open marked.
	await page.locator( '.zb-doc' ).click();
	await page.locator( '#zb-docs .zb-menu__item' ).first().click();
	check( 'the document menu lists this page', 1 === await page.locator( '#zb-docs [aria-current="page"]' ).count() );
	await page.keyboard.press( 'Escape' );
	check( 'Escape closes the menu', ! await page.locator( '#zb-docs' ).isVisible() );

	// On a site without the shop, its elements show greyed out with a note, and a click adds nothing.
	// The editor is opened here as such a site would send it, so the check runs with the shop on or off.
	const bare = await ui.context.newPage();
	await bare.addInitScript( () => {
		Object.defineProperty( window, 'ZolaBuilder', {
			configurable: true,
			get: () => undefined,
			set( value ) {
				value.needs.shop.ready = false;
				value.elements.forEach( ( element ) => {
					if ( 'shop' === element.needs ) {
						element.listed = false;
					}
				} );
				Object.defineProperty( window, 'ZolaBuilder', { value, writable: true, configurable: true } );
			},
		} );
	} );
	await bare.goto( ui.site.builder );
	await bare.frameLocator( '.zb-preview' ).locator( 'template[data-zb-start]' ).waitFor( { state: 'attached' } );
	await bare.locator( '.zb-add-toggle' ).click();
	const locked = bare.locator( '.zb-element.is-locked' );
	await bare.waitForTimeout( 400 );
	await bare.waitForFunction( () => ! document.querySelector( '.zb-canvas.is-loading' ) );
	const nodes = await bare.locator( '.zb-layer__row' ).count();
	check( 'without the shop, its elements show greyed out under a note', 47 === await locked.count() && 'true' === await locked.first().getAttribute( 'aria-disabled' ) && await bare.locator( '.zb-locked-note' ).first().isVisible() );
	await locked.first().click( { force: true } );
	await bare.waitForTimeout( 400 );
	check( 'a greyed-out element adds nothing', nodes === await bare.locator( '.zb-layer__row' ).count(), nodes );
	await bare.close();

	// The side panel can be hidden for a wider page.
	const wide = ( await page.locator( '.zb-canvas' ).boundingBox() ).width;
	await page.locator( '.zb-panel-toggle' ).click();
	check( 'hiding the side panel widens the page', ( await page.locator( '.zb-canvas' ).boundingBox() ).width > wide && 'false' === await page.locator( '.zb-panel-toggle' ).getAttribute( 'aria-expanded' ) );
	// With it hidden, the Add panel lies over the page, which keeps its width.
	const widest = await pageWidth();
	await page.locator( '.zb-add-toggle' ).click();
	check( 'with the side panel hidden, the Add panel lies over the page', await page.locator( '.zb-inserter' ).isVisible() && widest === await pageWidth(), await pageWidth() );
	const items = await frame.locator( '[data-zb-id]' ).count();
	const tile = await ui.palette( 'zola_divider' ).boundingBox();
	await page.mouse.move( tile.x + 20, tile.y + 20 );
	await page.mouse.down();
	await page.mouse.move( tile.x + 40, tile.y + 30, { steps: 4 } );
	await page.waitForTimeout( 60 );
	check( 'it gets out of the way while dragging', '0' === await page.locator( '.zb-sidebar' ).evaluate( ( node ) => getComputedStyle( node ).opacity ) );
	const landing = await frame.locator( '.zola-el-section[data-zb-id]' ).last().boundingBox();
	await page.mouse.move( landing.x + 60, Math.min( landing.y + landing.height - 6, 900 ), { steps: 10 } );
	await page.mouse.move( landing.x + 61, Math.min( landing.y + landing.height - 5, 901 ) );
	await page.waitForTimeout( 60 );
	await page.mouse.up();
	await ui.settled();
	check( 'what is dropped is added, and the panel is hidden again', items < await frame.locator( '[data-zb-id]' ).count() && ! await page.locator( '.zb-sidebar' ).isVisible() );
	await ui.undo();
	await page.locator( '.zb-panel-toggle' ).click();

	// The look of the editor: light, dark or as the device, kept with the user. The page being edited keeps its colors.
	const looks = () => page.evaluate( () => {
		const rgb = ( color ) => color.match( /[\d.]+/g ).slice( 0, 3 ).map( Number );
		const light = ( color ) => rgb( color ).map( ( part ) => part / 255 ).map( ( part ) => part <= 0.03928 ? part / 12.92 : ( ( part + 0.055 ) / 1.055 ) ** 2.4 ).reduce( ( sum, part, index ) => sum + part * [ 0.2126, 0.7152, 0.0722 ][ index ], 0 );
		const ground = ( node ) => {
			const color = getComputedStyle( node ).backgroundColor;
			return /, 0\)$/.test( color ) && node.parentElement ? ground( node.parentElement ) : color;
		};
		const hard = [];
		document.querySelectorAll( '.zb-app *' ).forEach( ( node ) => {
			const words = [ ...node.childNodes ].some( ( child ) => 3 === child.nodeType && child.textContent.trim() );
			// A sample of a color is what it is, and what is turned off may be faint.
			if ( words && node.checkVisibility( { opacityProperty: true } ) && ! node.closest( ':disabled, .zb-letters, .is-locked' ) ) {
				const [ a, b ] = [ light( getComputedStyle( node ).color ), light( ground( node ) ) ].sort( ( one, two ) => two - one );
				if ( ( a + 0.05 ) / ( b + 0.05 ) < 4.5 ) {
					hard.push( node.textContent.trim().slice( 0, 30 ) + ' ' + ( ( a + 0.05 ) / ( b + 0.05 ) ).toFixed( 1 ) );
				}
			}
		} );
		const inside = document.querySelector( '.zb-preview' ).contentDocument;
		return {
			panel: getComputedStyle( document.querySelector( '.zb-topbar' ) ).backgroundColor,
			page: [ inside.documentElement, inside.body, inside.querySelector( 'h1, h2, p' ) ].map( ( node ) => getComputedStyle( node ).color + getComputedStyle( node ).backgroundColor + getComputedStyle( node ).colorScheme ).join(),
			hard,
		};
	} );
	const settings = page.locator( '[popovertarget="zb-settings"]' );
	const look = ( name ) => page.locator( `[data-scheme="${ name }"]` );
	const choose = async ( name ) => {
		await settings.click();
		await Promise.all( [ page.waitForResponse( ( response ) => /\/scheme(\?|$)/.test( decodeURIComponent( response.url() ) ) && response.ok() ), look( name ).click() ] );
	};
	const WHITE = 'rgb(255, 255, 255)';
	const DARK = 'rgb(28, 28, 32)';
	await page.locator( '.zb-back' ).click();
	const first = await looks();
	await choose( 'dark' );
	const dark = await looks();
	check( 'the editor is light until the dark look is chosen, which shows at once', WHITE === first.panel && DARK === dark.panel && 'true' === await look( 'dark' ).getAttribute( 'aria-pressed' ) && 'false' === await look( 'light' ).getAttribute( 'aria-pressed' ), [ first.panel, dark.panel ] );
	check( 'the page being edited keeps its colors', first.page === dark.page, [ first.page, dark.page ] );
	check( 'words are easy to read on the dark screen', ! dark.hard.length, dark.hard );
	await page.keyboard.press( 'Escape' );
	await page.locator( '.zb-layer__row' ).last().click();
	const options = await looks();
	await page.locator( '.zb-add-toggle' ).click();
	const addPanel = await looks();
	await page.keyboard.press( 'Escape' );
	check( 'so they are in the Add panel and the options', ! addPanel.hard.length && ! options.hard.length, addPanel.hard.concat( options.hard ) );
	await ui.open();
	check( 'the dark look is kept', DARK === ( await looks() ).panel );
	await choose( 'auto' );
	const byDay = ( await looks() ).panel;
	await page.emulateMedia( { colorScheme: 'dark' } );
	const byNight = ( await looks() ).panel;
	await page.emulateMedia( { colorScheme: null } );
	check( 'as the device: light or dark as it is set', WHITE === byDay && DARK === byNight, [ byDay, byNight ] );
	await look( 'light' ).click();
	await page.keyboard.press( 'Escape' );

	// Choices shown as buttons have an icon each, for a tablet and a phone too, and so do those of the color picker.
	const drawn = ( buttons ) => buttons.evaluateAll( ( all ) => [ all.length, all.filter( ( button ) => button.querySelector( '.zb-ui-icon svg' ) ).length ].join() );
	await ui.add( 'zola_paragraph' );
	const sizes = [];
	for ( const size of [ 'desktop', 'tablet', 'mobile' ] ) {
		await ui.device( size ).click();
		sizes.push( await drawn( ui.field( 'align' ).locator( '.zb-choice' ) ) );
	}
	check( 'the choices of Align have icons on every screen size', '4,4 4,4 4,4' === sizes.join( ' ' ), sizes );
	await ui.device( 'desktop' ).click();
	await ui.add( 'zola_section' );
	await page.locator( '.zb-inspector [data-field="bg"] .zb-color' ).evaluate( ( button ) => button.click() );
	await page.locator( '.zb-picker__kind .zb-choice' ).nth( 1 ).click();
	const picker = await drawn( page.locator( '.zb-picker .zb-choice' ) );
	check( 'so do the kinds of color and of gradient', '4,4' === picker, picker );
	await page.keyboard.press( 'Escape' );
	if ( shopOn ) {
		await ui.add( 'zola_product_title' );
		const level = ui.field( 'level' ).locator( '.zb-choice' );
		const lines = await level.evaluateAll( ( all ) => new Set( all.map( ( button ) => Math.round( button.getBoundingClientRect().top ) ) ).size );
		const named = await ui.field( 'level' ).getByRole( 'button', { name: 'H2', exact: true } ).count();
		check( 'H1 to H4 are icons alone, on one line with Paragraph, and keep their names', 1 === lines && 1 === named && 4 === await ui.field( 'level' ).locator( '.zb-choice--sign' ).count() && '5,5' === await drawn( level ), { lines, named } );
	}
}
