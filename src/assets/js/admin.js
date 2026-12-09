/* Notivane Order Alerts admin behaviour: confirmations and the guide search. */
( function () {
	'use strict';

	document.addEventListener( 'DOMContentLoaded', function () {
		document.querySelectorAll( '[data-w360n-confirm]' ).forEach( function ( element ) {
			element.addEventListener( 'click', function ( event ) {
				var message = element.getAttribute( 'data-w360n-confirm' );

				if ( message && ! window.confirm( message ) ) {
					event.preventDefault();
					event.stopPropagation();
				}
			} );
		} );

		var search = document.getElementById( 'w360n-guide-search' );

		if ( search ) {
			var sections = Array.prototype.slice.call( document.querySelectorAll( '.w360n-guide-section' ) );
			var links = Array.prototype.slice.call( document.querySelectorAll( '.w360n-guide-nav a' ) );
			var empty = document.getElementById( 'w360n-guide-empty' );

			var filter = function () {
				var term = search.value.toLowerCase().trim();
				var shown = 0;

				sections.forEach( function ( section ) {
					var match = '' === term || section.textContent.toLowerCase().indexOf( term ) !== -1;

					section.classList.toggle( 'is-hidden', ! match );

					if ( match ) {
						shown += 1;
					}
				} );

				links.forEach( function ( link ) {
					var target = document.getElementById( link.getAttribute( 'data-target' ) );
					var match = target ? ! target.classList.contains( 'is-hidden' ) : false;

					link.classList.toggle( 'is-hidden', '' !== term && ! match );
				} );

				if ( empty ) {
					empty.style.display = shown === 0 ? 'block' : 'none';
				}
			};

			search.addEventListener( 'input', filter );
			filter();
		}
	} );
}() );
