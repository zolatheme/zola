/**
 * An "Edit with Zola Builder" button in the block editor's document panel.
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

	function Launcher() {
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

		return el( wp.editor.PluginPostStatusInfo, { className: 'zola-builder-launch' },
			el( wp.components.Button, { variant: 'secondary', icon: 'layout', isBusy: busy[ 0 ], disabled: busy[ 0 ] || state.saving, onClick: open, __next40pxDefaultSize: true },
				__( 'Edit with Zola Builder', 'zola' )
			)
		);
	}

	wp.plugins.registerPlugin( 'zola-builder-launch', { render: Launcher } );
} )( window.wp, window.zolaBuilderLaunch );
