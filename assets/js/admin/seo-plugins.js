/**
 * Rank Math scores a post's content in the editor. Of a Zola Builder element
 * it would score the stored words only, without pictures or lists of posts:
 * give it the HTML visitors see (window.zolaSeoContent.pairs, from
 * inc/integrations/seo-plugins/seo-plugins.php). A block edited since the page
 * opened stays as written.
 */
( function ( hooks, data ) {
	if ( ! hooks || ! data || ! Array.isArray( data.pairs ) || ! data.pairs.length ) {
		return;
	}

	// The block editor writes a block it does not know with other line breaks and no indentation.
	function flat( text ) {
		return text.replace( /\s+/g, ' ' );
	}

	hooks.addFilter( 'rank_math_content', 'zola/builder-html', function ( content ) {
		if ( 'string' !== typeof content ) {
			return content;
		}
		return data.pairs.reduce( function ( text, pair ) {
			return text.split( flat( pair[ 0 ] ) ).join( pair[ 1 ] );
		}, flat( content ) );
	} );

	// Rank Math may have scored the content before this filter was added.
	window.addEventListener( 'load', function () {
		if ( window.rankMathEditor && 'function' === typeof window.rankMathEditor.refresh ) {
			window.rankMathEditor.refresh( 'content' );
		}
	} );
}( window.wp && window.wp.hooks, window.zolaSeoContent ) );
