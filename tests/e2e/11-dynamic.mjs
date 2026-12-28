import path from 'node:path';
import { fixture, output, t } from '../lib.mjs';

// The loops on a live page and in the editor: Repeater and Posts Query, with the dynamic elements in their item.
export default async function ( ui, check ) {
	const first = JSON.parse( fixture( 'post', 'Loop test older' ) );
	const second = JSON.parse( fixture( 'post', 'Loop test newer' ) );
	const made = JSON.parse( fixture( 'page', 'Loop test', `<!-- wp:shortcode -->
[zola_section anchor="loop-test"][zola_repeater items="Fast | Pages load in a blink.&#10;Simple | Change anything on the page.&#10;Yours | Every colour can change." columns="3"][zola_card][zola_heading level="3"]{1}[/zola_heading][zola_paragraph]{2}[/zola_paragraph][/zola_card][/zola_repeater][zola_query count="2" columns="2" exclude=""][zola_card][zola_post_date][/zola_post_date][zola_post_title level="3"][/zola_post_title][zola_post_excerpt][/zola_post_excerpt][zola_post_read_more][/zola_post_read_more][/zola_card][/zola_query][/zola_section]
<!-- /wp:shortcode -->` ) );

	const live = await ui.context.newPage();
	const errors = [];
	live.on( 'pageerror', ( error ) => errors.push( String( error ) ) );
	await live.goto( made.url );
	const box = live.locator( '#loop-test' );

	const rows = box.locator( '.zola-el-repeater .zola-el-query__item' );
	check( 'repeater: one item per line, each with its own words', 3 === await rows.count() && 'Simple' === ( await rows.nth( 1 ).locator( 'h3' ).textContent() ) );
	const tops = await rows.evaluateAll( ( items ) => items.map( ( item ) => Math.round( item.getBoundingClientRect().top ) ) );
	check( 'repeater: three columns side by side', 1 === new Set( tops ).size, tops );

	const posts = box.locator( '.zola-el-posts-query .zola-el-query__item' );
	// Both were made in the same second, so either may come first.
	const titles = ( await posts.locator( '.zola-el-post-title' ).allTextContents() ).sort();
	check( 'query: the newest posts', 2 === await posts.count() && 'Loop test newer,Loop test older' === titles.join( ',' ), titles );
	const newer = posts.filter( { hasText: 'Loop test newer' } );
	check( 'query: the title links to the post', second.url === await newer.locator( '.zola-el-post-title a' ).getAttribute( 'href' ) );
	const name = await newer.locator( '.zola-el-read-more' ).evaluate( ( link ) => link.textContent.trim() );
	check( 'read more: its words name the post for screen readers', name.startsWith( t( 'Continue reading' ) ) && name.includes( 'Loop test newer' ), name );
	const hidden = await newer.locator( '.zola-el-read-more .screen-reader-text' ).boundingBox();
	check( 'read more: the post title is read out, not shown', hidden.width <= 1 && hidden.height <= 1, hidden );
	check( 'post date: a machine-readable date', null !== await posts.nth( 0 ).locator( 'time[datetime]' ).getAttribute( 'datetime' ) );
	check( 'loops: their small stylesheet is printed inline', 1 === await live.locator( 'style#zola-builder-loop-inline-css' ).count() );

	await live.setViewportSize( { width: 390, height: 844 } );
	const lefts = await posts.evaluateAll( ( items ) => items.map( ( item ) => Math.round( item.getBoundingClientRect().left ) ) );
	check( 'query: one column on a phone', 1 === new Set( lefts ).size, lefts );
	check( 'loops: nothing is wider than a phone', await live.evaluate( () => document.documentElement.scrollWidth <= innerWidth ) );
	await live.screenshot( { path: path.join( output, 'loops.png' ), fullPage: true } );
	check( 'loops: no script errors on the page', ! errors.length, errors );
	await live.close();

	// In the editor: a new Repeater and Posts Query come with an item to design, and only it can be picked.
	await ui.open();
	await ui.add( 'zola_repeater' );
	const repeater = ui.frame.locator( '.zola-el-repeater' ).last();
	check( 'editor: a new repeater shows its three sample lines', 3 === await repeater.locator( '.zola-el-query__item' ).count() );
	check( 'editor: only the first item can be picked', 0 < await repeater.locator( '.zola-el-query__item' ).nth( 0 ).locator( '[data-zb-id]' ).count() && 0 === await repeater.locator( '.zola-el-query__item' ).nth( 1 ).locator( '[data-zb-id]' ).count() );
	check( 'editor: the first item shows where the fields go', ( await repeater.locator( '.zola-el-query__item' ).nth( 0 ).textContent() ).includes( '{1}' ) );
	// A new element is selected, so its options are open.
	const lines = ui.field( 'items' ).locator( 'textarea' );
	check( 'editor: its list is a box of lines', await lines.isVisible() );
	await lines.fill( 'One | first\nTwo | second' );
	await ui.settled();
	check( 'editor: changing the list changes the items', 2 === await ui.frame.locator( '.zola-el-repeater' ).last().locator( '.zola-el-query__item' ).count() );

	await ui.add( 'zola_query' );
	const query = ui.frame.locator( '.zola-el-posts-query' ).last();
	await query.waitFor();
	check( 'editor: a new posts query shows posts in its card design', await query.locator( '.zola-el-query__item' ).count() >= 2 && await query.locator( '.zola-el-post-title' ).count() >= 2 );
	check( 'editor: the copies cannot be picked', 0 === await query.locator( '.zola-el-query__item' ).nth( 1 ).locator( '[data-zb-id]' ).count() );
	const stored = await ui.save();
	check( 'editor: the list is saved with its lines', stored.includes( '\"items\":\"One | first\\nTwo | second\"' ), stored.slice( -600 ) );
	check( 'editor: the posts query is saved with its item', /<!-- wp:zola\/query -->\s+<!-- wp:zola\/card[^\n]* -->\s+<!-- wp:zola\/image \{"source":"featured"/.test( stored ), stored.slice( -600 ) );
	check( 'fixture posts exist', first.id > 0 && second.id > 0 );
}
