/**
 * Zola Builder: Lottie animations. The player (lottie-web, light build) is
 * fetched only once an animation comes near the screen, plays while it is in
 * view or while pointed at, and stands on its first frame for visitors who ask
 * for less motion.
 */
( function () {
	'use strict';

	var settings = window.zolaLottie || {};
	var players = document.querySelectorAll( '.zola-el-lottie__player[data-src]' );
	if ( ! players.length || ! settings.player ) {
		return;
	}
	var still = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
	var loading = null;

	function player() {
		if ( ! loading ) {
			loading = new Promise( function ( resolve, reject ) {
				var script = document.createElement( 'script' );
				script.src = settings.player;
				script.async = true;
				script.onload = function () {
					resolve( window.lottie );
				};
				script.onerror = reject;
				document.head.appendChild( script );
			} );
		}
		return loading;
	}

	function start( box ) {
		player().then( function ( lottie ) {
			var hover = 'hover' === box.dataset.play;
			var animation = lottie.loadAnimation( {
				container: box,
				renderer: 'svg',
				loop: '1' === box.dataset.loop,
				autoplay: false,
				path: box.dataset.src,
				rendererSettings: { preserveAspectRatio: 'xMidYMid meet', progressiveLoad: true },
			} );
			animation.setSpeed( parseFloat( box.dataset.speed ) || 1 );
			var toggle = box.parentNode.querySelector( '.zola-el-lottie__toggle' );
			var stopped = still;
			var visible = false;

			function update() {
				if ( stopped || hover ) {
					animation.pause();
				} else if ( visible ) {
					animation.play();
				} else {
					animation.pause();
				}
			}

			animation.addEventListener( 'DOMLoaded', function () {
				if ( toggle ) {
					toggle.hidden = false;
					toggle.setAttribute( 'aria-pressed', String( stopped ) );
					toggle.firstChild.textContent = stopped ? settings.play : settings.pause;
				}
				update();
			} );
			if ( toggle ) {
				toggle.addEventListener( 'click', function () {
					stopped = ! stopped;
					toggle.setAttribute( 'aria-pressed', String( stopped ) );
					toggle.firstChild.textContent = stopped ? settings.play : settings.pause;
					update();
				} );
			}
			if ( hover && ! still ) {
				box.parentNode.addEventListener( 'mouseenter', function () {
					animation.setDirection( 1 );
					animation.play();
				} );
				box.parentNode.addEventListener( 'mouseleave', function () {
					animation.setDirection( -1 );
					animation.play();
				} );
			}
			new IntersectionObserver( function ( entries ) {
				visible = entries[ 0 ].isIntersecting;
				update();
			} ).observe( box );
		} ).catch( function () {} );
	}

	var near = new IntersectionObserver( function ( entries ) {
		entries.forEach( function ( entry ) {
			if ( entry.isIntersecting ) {
				near.unobserve( entry.target );
				start( entry.target );
			}
		} );
	}, { rootMargin: '200px' } );
	players.forEach( function ( box ) {
		near.observe( box );
	} );
}() );
