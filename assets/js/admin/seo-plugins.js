/**
 * Rank Math scores a post's content in the editor. Zola Builder elements are
 * stored in Shortcode blocks, so it would score shortcode tags: give it each
 * block's HTML as visitors see it (window.zolaSeoContent.pairs, from
 * inc/integrations/seo-plugins/seo-plugins.php). A block edited since the page
 * opened stays as written.
 */
( function ( hooks, data ) {
	if ( ! hooks || ! data || ! Array.isArray( data.pairs ) || ! data.pairs.length ) {
		return;
	}

	hooks.addFilter( 'rank_math_content', 'zola/builder-html', function ( content ) {
		if ( 'string' !== typeof content ) {
			return content;
		}
		data.pairs.forEach( function ( pair ) {
			content = content.split( pair[ 0 ] ).join( pair[ 1 ] );
		} );
		return content;
	} );

	// Rank Math may have scored the content before this filter was added.
	window.addEventListener( 'load', function () {
		if ( window.rankMathEditor && 'function' === typeof window.rankMathEditor.refresh ) {
			window.rankMathEditor.refresh( 'content' );
		}
	} );
}( window.wp && window.wp.hooks, window.zolaSeoContent ) );
