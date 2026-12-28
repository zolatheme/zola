/**
 * The way to Zola Builder from the block editor: an "Edit with Zola Builder"
 * button in the document panel, and the same button in place of the elements
 * of the page, which WordPress would call blocks the site does not support.
 * Unsaved changes are saved first, so the builder opens what is on screen.
 *
 * Plain JS, no build step.
 */
( function ( wp, launch ) {
	'use strict';

	if ( ! launch || ! wp.plugins || ! wp.editor || ! wp.editor.PluginPostStatusInfo ) {
		return;
	}
	var el = wp.element.createElement;
	var __ = wp.i18n.__;

	function OpenButton( props ) {
		var busy = wp.element.useState( false );
		var state = wp.data.useSelect( function ( select ) {
			var editor = select( 'core/editor' );
			return { dirty: editor.isEditedPostDirty(), saving: editor.isSavingPost() };
		}, [] );
		var savePost = wp.data.useDispatch( 'core/editor' ).savePost;

		function open() {
			if ( ! state.dirty ) {
				window.location.href = launch.url;
				return;
			}
			busy[ 1 ]( true );
			Promise.resolve( savePost() ).then( function () {
				if ( wp.data.select( 'core/editor' ).didPostSaveRequestSucceed() ) {
					window.location.href = launch.url;
				} else {
					busy[ 1 ]( false );
				}
			} );
		}

		return el( wp.components.Button, { variant: 'secondary', icon: props.icon, isBusy: busy[ 0 ], disabled: busy[ 0 ] || state.saving, onClick: open, __next40pxDefaultSize: true },
			__( 'Edit with Zola Builder', 'zola' )
		);
	}

	function Launcher() {
		return el( wp.editor.PluginPostStatusInfo, { className: 'zola-builder-launch' }, el( OpenButton, { icon: 'layout' } ) );
	}

	wp.plugins.registerPlugin( 'zola-builder-launch', { render: Launcher } );

	/** An element of the page: what it is, and its first words. The icon font is not loaded in here. */
	function Part( props ) {
		var words = new DOMParser().parseFromString( props.markup.replace( /></g, '> <' ), 'text/html' ).body.textContent.replace( /\s+/g, ' ' ).trim();
		return el( 'div', wp.blockEditor.useBlockProps(),
			el( wp.components.Placeholder, { label: props.name, instructions: words.length > 160 ? words.slice( 0, 160 ) + '…' : words }, el( OpenButton ) )
		);
	}

	wp.hooks.addFilter( 'editor.BlockEdit', 'zola/builder-element', function ( BlockEdit ) {
		return function ( props ) {
			var name = 'core/missing' === props.name && launch.names[ props.attributes.originalName ];
			return name ? el( Part, { name: name, markup: props.attributes.originalUndelimitedContent || '' } ) : el( BlockEdit, props );
		};
	} );
} )( window.wp, window.zolaBuilderLaunch );
