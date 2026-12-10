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


		// Variables: press one to put it where the cursor is in the template.
		var lastField = null;

		document.addEventListener( 'focusin', function ( event ) {
			if ( event.target && 'TEXTAREA' === event.target.tagName ) {
				lastField = event.target;
			}
		} );

		document.querySelectorAll( '[data-w360n-insert]' ).forEach( function ( button ) {
			button.addEventListener( 'click', function ( event ) {
				event.preventDefault();

				var token     = button.getAttribute( 'data-w360n-insert' ) || '';
				var container = button.closest( '.w360n-card, .w360n-vars-scope' ) || document;
				var field     = ( lastField && container.contains( lastField ) ) ? lastField : container.querySelector( 'textarea' );

				if ( ! token || ! field ) {
					return;
				}

				var start = field.selectionStart;
				var end   = field.selectionEnd;
				var value = field.value;

				if ( 'number' !== typeof start ) {
					start = value.length;
					end   = value.length;
				}

				field.value = value.slice( 0, start ) + token + value.slice( end );

				var caret = start + token.length;

				field.focus();
				field.setSelectionRange( caret, caret );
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

/* Template editor: format bar, variable picker, live preview, counter. */
( function () {
	'use strict';

	var editor = document.querySelector( '[data-w360n-editor]' );

	if ( ! editor ) {
		return;
	}

	var fields = Array.prototype.slice.call( editor.querySelectorAll( '[data-w360n-field]' ) );
	var active = fields.length ? fields[0] : null;

	var samples = {};

	var sampleScript = document.querySelector( 'script[id^="w360n-samples-"]' );

	if ( sampleScript ) {
		try {
			samples = JSON.parse( sampleScript.textContent ) || {};
		} catch ( error ) {
			samples = {};
		}
	}

	var allowed = {};

	editor.querySelectorAll( '[data-w360n-pick]' ).forEach( function ( item ) {
		allowed[ item.getAttribute( 'data-w360n-pick' ) ] = true;
	} );

	Object.keys( samples ).forEach( function ( key ) {
		allowed[ key ] = true;
	} );

	var languageTabs = Array.prototype.slice.call( editor.querySelectorAll( '[data-w360n-lang-tab]' ) );
	var panels = Array.prototype.slice.call( editor.querySelectorAll( '[data-w360n-lang-panel]' ) );

	var showLanguage = function ( code ) {
		panels.forEach( function ( panel ) {
			panel.hidden = panel.getAttribute( 'data-w360n-lang-panel' ) !== code;
		} );

		languageTabs.forEach( function ( tab ) {
			tab.classList.toggle( 'button-primary', tab.getAttribute( 'data-w360n-lang-tab' ) === code );
		} );

		var shown = editor.querySelector( '[data-w360n-field="' + code + '"]' );

		if ( shown ) {
			active = shown;
		}
	};

	languageTabs.forEach( function ( tab ) {
		tab.addEventListener( 'click', function () {
			showLanguage( tab.getAttribute( 'data-w360n-lang-tab' ) );
		} );
	} );

	var insert = function ( token ) {
		if ( ! active || ! token ) {
			return;
		}

		var start = active.selectionStart;
		var end = active.selectionEnd;
		var value = active.value;

		if ( 'number' !== typeof start ) {
			start = value.length;
			end = value.length;
		}

		active.value = value.slice( 0, start ) + token + value.slice( end );

		var caret = start + token.length;

		active.focus();
		active.setSelectionRange( caret, caret );
		active.dispatchEvent( new Event( 'input', { bubbles: true } ) );
	};

	var wrap = function ( marker ) {
		if ( ! active ) {
			return;
		}

		var start = active.selectionStart;
		var end = active.selectionEnd;
		var value = active.value;

		if ( 'number' !== typeof start ) {
			start = value.length;
			end = value.length;
		}

		var selected = value.slice( start, end );

		active.value = value.slice( 0, start ) + marker + selected + marker + value.slice( end );

		active.focus();
		active.setSelectionRange( start + marker.length, start + marker.length + selected.length );
		active.dispatchEvent( new Event( 'input', { bubbles: true } ) );
	};

	editor.querySelectorAll( '[data-w360n-format]' ).forEach( function ( button ) {
		button.addEventListener( 'click', function ( event ) {
			event.preventDefault();
			wrap( button.getAttribute( 'data-w360n-format' ) );
		} );
	} );

	var highlight = function ( field ) {
		var code = field.getAttribute( 'data-w360n-field' );
		var layer = editor.querySelector( '[data-w360n-highlight="' + code + '"]' );

		if ( ! layer ) {
			return;
		}

		var text = field.value.replace( /&/g, '&amp;' ).replace( /</g, '&lt;' ).replace( />/g, '&gt;' );

		text = text.replace( /\{\{?[A-Za-z0-9_]+\}?\}/g, function ( match ) {
			return '<span class="w360n-token">' + match + '</span>';
		} );

		layer.innerHTML = text + '\n';
	};

	// The values a store does not always send. The second preview leaves them
	// out, because that is the message a customer really gets from a shop with
	// no total or no tracking link.
	var optional = [ '{customer_name}', '{order_total}', '{tracking_link}', '{order_status}', '{customer_phone}', '{post_url}', '{user_email}', '{author_name}' ];

	var renderPreview = function ( text, drop ) {
		// The picker inserts the double-brace form, so the preview reads it the
		// same way the sender does: {{name}} and {name} mean the same variable.
		text = text.replace( /\{\{([A-Za-z0-9_]+)\}\}/g, '{$1}' );

		Object.keys( samples ).forEach( function ( key ) {
			if ( drop.indexOf( key ) !== -1 ) {
				return;
			}

			text = text.split( key ).join( samples[ key ] );
		} );

		if ( drop.length ) {
			text = text.split( '\n' ).filter( function ( line, index ) {
				if ( 0 === index ) {
					return true;
				}

				return ! drop.some( function ( key ) {
					return line.indexOf( key ) !== -1;
				} );
			} ).join( '\n' );
		}

		text = text.replace( /\{\{?[A-Za-z0-9_]+\}?\}/g, '' );
		text = text.replace( /[ \t]{2,}/g, ' ' ).replace( /\s+([,\u060C.\u0964!?])/g, '$1' );

		return text.trim();
	};

	var preview = function ( field ) {
		var code = field.getAttribute( 'data-w360n-field' );
		var full = editor.querySelector( '[data-w360n-preview="' + code + '"]' );
		var missing = editor.querySelector( '[data-w360n-preview-missing="' + code + '"]' );

		if ( full ) {
			full.textContent = renderPreview( field.value, [] );
		}

		if ( missing ) {
			missing.textContent = renderPreview( field.value, optional );
		}
	};

	var count = function ( field ) {
		var code = field.getAttribute( 'data-w360n-field' );
		var out = editor.querySelector( '[data-w360n-count="' + code + '"]' );
		var warn = editor.querySelector( '[data-w360n-warn="' + code + '"]' );
		var limit = parseInt( editor.getAttribute( 'data-w360n-limit' ), 10 );

		if ( ! ( limit > 0 ) ) {
			limit = parseInt( field.getAttribute( 'maxlength' ), 10 );
		}

		if ( ! ( limit > 0 ) ) {
			limit = Number.MAX_SAFE_INTEGER;
		}

		if ( out ) {
			out.textContent = String( field.value.length );
			out.classList.toggle( 'w360n-over', field.value.length > limit );
		}

		if ( warn ) {
			var bad = [];
			var found = field.value.match( /\{\{?[A-Za-z0-9_]+\}?\}/g ) || [];

			found.forEach( function ( match ) {
				var normalized = match.replace( /^\{\{?/, '{' ).replace( /\}?\}$/, '}' );

				if ( ! allowed[ match ] && ! allowed[ normalized ] ) {
					bad.push( match );
				}
			} );

			if ( bad.length ) {
				warn.hidden = false;
				warn.textContent = ' ' + ( editor.getAttribute( 'data-w360n-unknown' ) || '' ) + ' ' + bad.join( ' ' );
			} else {
				warn.hidden = true;
				warn.textContent = '';
			}
		}
	};

	var refresh = function ( field ) {
		highlight( field );
		preview( field );
		count( field );
	};

	fields.forEach( function ( field ) {
		field.addEventListener( 'input', function () {
			active = field;
			refresh( field );
		} );

		field.addEventListener( 'focus', function () {
			active = field;
		} );

		field.addEventListener( 'scroll', function () {
			var code = field.getAttribute( 'data-w360n-field' );
			var layer = editor.querySelector( '[data-w360n-highlight="' + code + '"]' );

			if ( layer ) {
				layer.scrollTop = field.scrollTop;
			}
		} );

		refresh( field );
	} );

	editor.querySelectorAll( '[data-w360n-restore]' ).forEach( function ( button ) {
		button.addEventListener( 'click', function () {
			var code = button.getAttribute( 'data-w360n-restore' );
			var field = editor.querySelector( '[data-w360n-field="' + code + '"]' );

			if ( ! field ) {
				return;
			}

			if ( ! window.confirm( button.getAttribute( 'data-w360n-confirm-restore' ) || 'Replace the text with the default?' ) ) {
				return;
			}

			field.value = field.getAttribute( 'data-w360n-default' ) || '';
			active = field;
			refresh( field );
		} );
	} );

	var picker = editor.querySelector( '[data-w360n-picker]' );
	var toggle = editor.querySelector( '[data-w360n-picker-toggle]' );
	var panel = editor.querySelector( '.w360n-picker-panel' );
	var search = editor.querySelector( '[data-w360n-picker-search]' );

	var closePicker = function () {
		if ( panel ) {
			panel.hidden = true;
		}

		if ( toggle ) {
			toggle.setAttribute( 'aria-expanded', 'false' );
		}
	};

	if ( toggle && panel ) {
		toggle.addEventListener( 'click', function ( event ) {
			event.preventDefault();

			var willOpen = panel.hidden;

			panel.hidden = ! willOpen;
			toggle.setAttribute( 'aria-expanded', willOpen ? 'true' : 'false' );

			if ( willOpen && search ) {
				search.value = '';
				search.dispatchEvent( new Event( 'input' ) );
				search.focus();
			}
		} );

		document.addEventListener( 'click', function ( event ) {
			if ( picker && ! picker.contains( event.target ) ) {
				closePicker();
			}
		} );

		document.addEventListener( 'keydown', function ( event ) {
			if ( 'Escape' === event.key ) {
				closePicker();
			}
		} );
	}

	var items = function () {
		return Array.prototype.slice.call( editor.querySelectorAll( '[data-w360n-pick]' ) ).filter( function ( item ) {
			return ! item.hidden;
		} );
	};

	if ( search ) {
		search.addEventListener( 'input', function () {
			var term = search.value.toLowerCase().trim();

			editor.querySelectorAll( '[data-w360n-pick]' ).forEach( function ( item ) {
				var hay = ( item.textContent || '' ).toLowerCase();
				item.hidden = '' !== term && hay.indexOf( term ) === -1;
			} );
		} );

		search.addEventListener( 'keydown', function ( event ) {
			var list = items();

			if ( ! list.length ) {
				return;
			}

			if ( 'ArrowDown' === event.key || 'ArrowUp' === event.key ) {
				event.preventDefault();

				var current = list.indexOf( document.activeElement );
				var next = 'ArrowDown' === event.key ? current + 1 : current - 1;

				if ( next < 0 ) {
					next = list.length - 1;
				}

				if ( next >= list.length ) {
					next = 0;
				}

				list[ next ].focus();
			}

			if ( 'Enter' === event.key ) {
				var chosen = list.indexOf( document.activeElement ) !== -1 ? document.activeElement : list[0];

				event.preventDefault();
				insert( chosen.getAttribute( 'data-w360n-pick' ) );
			}
		} );
	}

	editor.querySelectorAll( '[data-w360n-pick]' ).forEach( function ( item ) {
		item.addEventListener( 'click', function () {
			insert( item.getAttribute( 'data-w360n-pick' ) );
		} );

		item.addEventListener( 'keydown', function ( event ) {
			if ( 'Enter' === event.key || ' ' === event.key ) {
				event.preventDefault();
				insert( item.getAttribute( 'data-w360n-pick' ) );
			}
		} );
	} );

	var dirty = false;

	editor.addEventListener( 'input', function () {
		dirty = true;
	} );

	var form = editor.closest( 'form' );

	if ( form ) {
		form.addEventListener( 'submit', function ( event ) {
			var blocked = Array.prototype.slice.call( editor.querySelectorAll( '[data-w360n-warn]' ) ).filter( function ( warn ) {
				return ! warn.hidden;
			} );

			if ( blocked.length ) {
				event.preventDefault();
				window.alert( editor.getAttribute( 'data-w360n-blocked' ) || '' );
				blocked[0].closest( '.w360n-lang-panel' ).querySelector( '[data-w360n-field]' ).focus();

				return;
			}

			dirty = false;
		} );
	}

	window.addEventListener( 'beforeunload', function ( event ) {
		if ( dirty ) {
			event.preventDefault();
			event.returnValue = '';
		}
	} );
}() );

/* Send screen: put a ready-made message into the box. */
( function () {
	'use strict';

	var select = document.querySelector( '[data-w360n-ready]' );
	var data = document.getElementById( 'w360n-ready-text' );
	var box = document.getElementById( 'w360n-text-msg' );

	if ( ! select || ! data || ! box ) {
		return;
	}

	var texts = {};

	try {
		texts = JSON.parse( data.textContent ) || {};
	} catch ( error ) {
		texts = {};
	}

	select.addEventListener( 'change', function () {
		var text = texts[ select.value ];

		if ( 'string' !== typeof text || '' === text ) {
			return;
		}

		box.value = text;
		box.focus();
	} );
}() );
