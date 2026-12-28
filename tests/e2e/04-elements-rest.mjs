import { addAll } from './02-elements.mjs';

// The elements for the header, lists, posts and the shop, all on one page. 02-elements.mjs has the others.
export default async function ( ui, check ) {
	await ui.open();
	const headings = await ui.page.locator( '.zb-element-group[data-group]' ).evaluateAll( ( groups ) => groups.map( ( group ) => group.dataset.group ) );
	check( 'every heading of the Add panel is in one of the two', ! headings.filter( ( name ) => ! [ 'recent', 'layout', 'content', 'media', 'interactive', 'navigation', 'dynamic', 'shop' ].includes( name ) ).length, headings );
	const tags = await addAll( ui, check, [ 'navigation', 'dynamic', 'shop' ] );
	check( 'there are some of each', tags.includes( 'zola_navigation' ) && tags.includes( 'zola_query' ), tags );
	const live = await ui.context.newPage();
	await ui.save();
	await live.goto( ui.site.view );
	await live.setViewportSize( { width: 390, height: 800 } );
	check( 'nothing is wider than a phone', await live.evaluate( () => document.documentElement.scrollWidth <= 390 ) );
	await live.close();
}
