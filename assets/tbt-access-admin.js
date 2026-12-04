/**
 * TBT Access admin screens (0.9.0): person search, By person card, By course
 * table, the write calls, toast with Undo and the "paid course" dialog.
 * Vanilla JS. Every value from the server that isn't server-built HTML goes
 * in with textContent.
 */
( function () {
	'use strict';

	const cfg = window.tbtAccessAdmin;
	if ( ! cfg ) {
		return;
	}
	const T = cfg.texts || {};

	/* ---------------------------------------------------------------
	 * Helpers
	 * ------------------------------------------------------------- */

	// Same folding as TBT Register's foldText(): "lukasz" finds "Łukasz".
	function fold( text ) {
		return String( text || '' )
			.toLowerCase()
			.replace( /ł/g, 'l' )
			.normalize( 'NFD' )
			.replace( /[̀-ͯ]/g, '' );
	}

	function words( text ) {
		return fold( text ).split( /\s+/ ).filter( Boolean );
	}

	function el( tag, attrs, text ) {
		const node = document.createElement( tag );
		Object.keys( attrs || {} ).forEach( function ( name ) {
			node.setAttribute( name, attrs[ name ] );
		} );
		if ( undefined !== text && null !== text ) {
			node.textContent = String( text );
		}
		return node;
	}

	function post( action, data ) {
		const body = new FormData();
		body.append( 'action', action );
		body.append( 'nonce', cfg.nonce );
		Object.keys( data || {} ).forEach( function ( name ) {
			body.append( name, data[ name ] );
		} );
		return fetch( cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body } )
			.then( function ( res ) {
				return res.json().catch( function () {
					return { ok: false };
				} );
			} )
			.catch( function () {
				return { ok: false };
			} );
	}

	// Server-built HTML (escaped in PHP) → element.
	function fromHtml( html, inTable ) {
		const tpl = document.createElement( 'template' );
		if ( inTable ) {
			tpl.innerHTML = '<table><tbody>' + html + '</tbody></table>';
			return tpl.content.querySelector( 'tr' );
		}
		tpl.innerHTML = String( html ).trim();
		return tpl.content.firstElementChild;
	}

	function fill( template, values ) {
		return String( template ).replace( /%(\d)\$s|%s/g, function ( m, n ) {
			return n ? values[ n - 1 ] : values[ 0 ];
		} );
	}

	// Text with the typed words marked, built from text nodes.
	function highlight( target, text, typed ) {
		const chars = Array.from( String( text || '' ) );
		let folded = '';
		const map = [];
		chars.forEach( function ( ch, i ) {
			const f = fold( ch );
			for ( let j = 0; j < f.length; j++ ) {
				folded += f[ j ];
				map.push( i );
			}
		} );
		const marks = chars.map( function () {
			return false;
		} );
		typed.forEach( function ( w ) {
			const at = folded.indexOf( w );
			if ( at < 0 ) {
				return;
			}
			for ( let k = at; k < at + w.length && k < map.length; k++ ) {
				marks[ map[ k ] ] = true;
			}
		} );
		let buf = '';
		let cur = false;
		function flush() {
			if ( ! buf ) {
				return;
			}
			target.appendChild( cur ? el( 'mark', {}, buf ) : document.createTextNode( buf ) );
			buf = '';
		}
		chars.forEach( function ( ch, i ) {
			if ( marks[ i ] !== cur ) {
				flush();
				cur = marks[ i ];
			}
			buf += ch;
		} );
		flush();
	}

	/* ---------------------------------------------------------------
	 * Toast (10 s, optional Undo)
	 * ------------------------------------------------------------- */

	let toastEl = null;
	let toastTimer = null;

	function hideToast() {
		if ( toastEl ) {
			toastEl.classList.remove( 'is-shown' );
		}
	}

	function toast( message, undo, isError ) {
		if ( ! toastEl ) {
			toastEl = el( 'div', { 'class': 'tbt-access-adm-toast', role: 'status', 'aria-live': 'polite' } );
			document.body.appendChild( toastEl );
		}
		toastEl.textContent = '';
		toastEl.appendChild( el( 'span', {}, message ) );
		if ( undo ) {
			const btn = el( 'button', { type: 'button' }, T.undo || 'Undo' );
			btn.addEventListener( 'click', function () {
				hideToast();
				undo();
			} );
			toastEl.appendChild( btn );
		}
		toastEl.classList.toggle( 'is-error', !! isError );
		toastEl.classList.add( 'is-shown' );
		clearTimeout( toastTimer );
		toastTimer = setTimeout( hideToast, 10000 );
	}

	/* ---------------------------------------------------------------
	 * "Remove a paid course?" dialog (decision 5)
	 * ------------------------------------------------------------- */

	function confirmRemove( row ) {
		if ( ! row.dataset.paidOrder ) {
			return Promise.resolve( true );
		}
		return new Promise( function ( resolve ) {
			const back = document.activeElement;
			const modal = el( 'div', { 'class': 'tbt-access-adm-modal' } );
			const dlg = el( 'div', { 'class': 'tbt-access-adm-dlg', role: 'dialog', 'aria-modal': 'true', 'aria-labelledby': 'tbt-access-adm-dlg-title' } );
			dlg.appendChild( el( 'h2', { id: 'tbt-access-adm-dlg-title' }, T.paidTitle ) );
			const body = el( 'p' );
			const values = [ row.dataset.person, row.dataset.label, row.dataset.paidOrder, row.dataset.paidTotal ];
			String( T.paidBody ).split( /(%\d\$s)/ ).forEach( function ( part ) {
				const m = /^%(\d)\$s$/.exec( part );
				if ( ! m ) {
					body.appendChild( document.createTextNode( part ) );
				} else if ( '2' === m[ 1 ] ) {
					body.appendChild( el( 'b', {}, values[ 1 ] ) );
				} else {
					body.appendChild( document.createTextNode( values[ m[ 1 ] - 1 ] || '' ) );
				}
			} );
			dlg.appendChild( body );
			const acts = el( 'div', { 'class': 'tbt-access-adm-acts' } );
			const no = el( 'button', { type: 'button', 'class': 'button' }, T.cancel );
			const yes = el( 'button', { type: 'button', 'class': 'button button-primary' }, T.removeAccess );
			acts.appendChild( no );
			acts.appendChild( yes );
			dlg.appendChild( acts );
			modal.appendChild( dlg );
			document.body.appendChild( modal );

			function done( answer ) {
				document.removeEventListener( 'keydown', onKey, true );
				modal.remove();
				if ( back && back.focus ) {
					back.focus();
				}
				resolve( answer );
			}
			function onKey( e ) {
				if ( 'Escape' === e.key ) {
					e.preventDefault();
					e.stopPropagation();
					done( false );
				} else if ( 'Tab' === e.key ) {
					// Keep focus inside the dialog.
					e.preventDefault();
					( document.activeElement === yes ? no : yes ).focus();
				}
			}
			no.addEventListener( 'click', function () {
				done( false );
			} );
			yes.addEventListener( 'click', function () {
				done( true );
			} );
			modal.addEventListener( 'mousedown', function ( e ) {
				if ( e.target === modal ) {
					done( false );
				}
			} );
			document.addEventListener( 'keydown', onKey, true );
			yes.focus();
		} );
	}

	/* ---------------------------------------------------------------
	 * Person search (one component, two places)
	 * ------------------------------------------------------------- */

	let searchCount = 0;

	function userSearch( wrap, onPick ) {
		const input = wrap.querySelector( 'input' );
		const list = el( 'ul', { 'class': 'tbt-access-adm-sugg', id: input.id + '-list', role: 'listbox' } );
		list.hidden = true;
		wrap.appendChild( list );
		input.setAttribute( 'role', 'combobox' );
		input.setAttribute( 'aria-autocomplete', 'list' );
		input.setAttribute( 'aria-expanded', 'false' );
		input.setAttribute( 'aria-controls', list.id );

		const excludeKey = wrap.dataset.excludeKey || '';
		const uid = ++searchCount;
		let hits = [];
		let active = -1;
		let timer = null;
		let seq = 0;

		function close() {
			seq++;
			list.hidden = true;
			list.textContent = '';
			input.setAttribute( 'aria-expanded', 'false' );
			input.removeAttribute( 'aria-activedescendant' );
			hits = [];
			active = -1;
		}

		function mark() {
			list.querySelectorAll( 'li[role="option"]' ).forEach( function ( li, i ) {
				li.setAttribute( 'aria-selected', i === active ? 'true' : 'false' );
				if ( i === active ) {
					input.setAttribute( 'aria-activedescendant', li.id );
					li.scrollIntoView( { block: 'nearest' } );
				}
			} );
		}

		function pick( i ) {
			const user = hits[ i ];
			if ( ! user ) {
				return;
			}
			close();
			onPick( user, input );
		}

		function render( term, users ) {
			list.textContent = '';
			hits = users;
			const typed = words( term );
			if ( ! users.length ) {
				list.appendChild( el( 'li', { 'class': 'tbt-access-adm-none' }, fill( T.noMatch, [ term ] ) ) );
			}
			users.forEach( function ( user, i ) {
				const li = el( 'li', { role: 'option', id: 'tbt-access-adm-opt-' + uid + '-' + i, 'aria-selected': 'false' } );
				const name = el( 'span' );
				highlight( name, user.name, typed );
				const meta = el( 'small' );
				highlight( meta, user.email, typed );
				meta.appendChild( document.createTextNode( ' · ' ) );
				highlight( meta, user.login, typed );
				li.appendChild( name );
				li.appendChild( meta );
				li.addEventListener( 'mousedown', function ( e ) {
					e.preventDefault();
					pick( i );
				} );
				list.appendChild( li );
			} );
			active = users.length ? 0 : -1;
			list.hidden = false;
			input.setAttribute( 'aria-expanded', 'true' );
			mark();
		}

		function search() {
			const term = input.value.trim();
			if ( words( term ).join( '' ).length < 2 ) {
				close();
				return;
			}
			const mine = ++seq;
			post( 'tbt_access_user_search', { term: term, exclude_key: excludeKey } ).then( function ( res ) {
				if ( mine !== seq || document.activeElement !== input ) {
					return;
				}
				render( term, res && res.ok && Array.isArray( res.users ) ? res.users : [] );
			} );
		}

		input.addEventListener( 'input', function () {
			clearTimeout( timer );
			timer = setTimeout( search, 200 );
		} );
		input.addEventListener( 'focus', function () {
			if ( input.value.trim() ) {
				search();
			}
		} );
		input.addEventListener( 'blur', function () {
			clearTimeout( timer );
			setTimeout( close, 120 );
		} );
		input.addEventListener( 'keydown', function ( e ) {
			const open = ! list.hidden;
			if ( 'ArrowDown' === e.key || 'ArrowUp' === e.key ) {
				e.preventDefault();
				if ( ! open ) {
					search();
					return;
				}
				if ( ! hits.length ) {
					return;
				}
				active += 'ArrowDown' === e.key ? 1 : -1;
				if ( active < 0 ) {
					active = hits.length - 1;
				}
				if ( active >= hits.length ) {
					active = 0;
				}
				mark();
			} else if ( 'Enter' === e.key ) {
				e.preventDefault();
				if ( open && hits[ active ] ) {
					pick( active );
				}
			} else if ( 'Escape' === e.key && open ) {
				e.preventDefault();
				e.stopPropagation();
				close();
			}
		} );

		return { input: input, close: close };
	}

	/* ---------------------------------------------------------------
	 * Writes
	 * ------------------------------------------------------------- */

	function send( params, busy ) {
		if ( busy ) {
			busy.classList.add( 'is-busy' );
		}
		return post( 'tbt_access_admin_grant', params ).then( function ( res ) {
			if ( busy ) {
				busy.classList.remove( 'is-busy' );
			}
			if ( ! res || ! res.ok ) {
				toast( ( res && res.message ) || T.failed, null, true );
				return null;
			}
			return res;
		} );
	}

	/* ---------------------------------------------------------------
	 * By person
	 * ------------------------------------------------------------- */

	function initPerson() {
		const searchWrap = document.querySelector( '.tbt-access-adm-search[data-search="person"]' );
		const cardBox = document.getElementById( 'tbt-access-adm-card' );
		const recentBox = document.getElementById( 'tbt-access-adm-recent' );
		if ( ! searchWrap || ! cardBox ) {
			return;
		}

		function loadCard( id ) {
			const card = cardBox.querySelector( '.tbt-access-adm-card' );
			if ( card ) {
				card.classList.add( 'is-loading' );
			}
			post( 'tbt_access_person_card', { user_id: id } ).then( function ( res ) {
				if ( ! res || ! res.ok ) {
					if ( card ) {
						card.classList.remove( 'is-loading' );
					}
					toast( T.failed, null, true );
					return;
				}
				cardBox.innerHTML = res.html; // Built and escaped in PHP.
				const url = res.user ? cfg.personUrl + '&user=' + encodeURIComponent( res.user ) : cfg.personUrl;
				window.history.replaceState( null, '', url );
			} );
		}

		const search = userSearch( searchWrap, function ( user ) {
			search.input.value = '';
			loadCard( user.id );
		} );

		function renderRecent( items ) {
			if ( ! recentBox || ! Array.isArray( items ) ) {
				return;
			}
			recentBox.textContent = '';
			recentBox.appendChild( document.createTextNode( ( T.recent || 'Recently changed:' ) + ' ' ) );
			items.forEach( function ( item ) {
				const a = el( 'a', { 'class': 'tbt-access-adm-chipb', href: cfg.personUrl + '&user=' + encodeURIComponent( item.id ), 'data-user': item.id }, item.name );
				recentBox.appendChild( a );
				recentBox.appendChild( document.createTextNode( ' ' ) );
			} );
			recentBox.hidden = ! items.length;
		}

		if ( recentBox ) {
			recentBox.addEventListener( 'click', function ( e ) {
				const chip = e.target.closest( '[data-user]' );
				if ( ! chip || e.ctrlKey || e.metaKey || e.shiftKey ) {
					return;
				}
				e.preventDefault();
				loadCard( chip.dataset.user );
			} );
		}

		function rowFor( user, key ) {
			return Array.from( cardBox.querySelectorAll( '.tbt-access-adm-row' ) ).find( function ( r ) {
				return r.dataset.user === String( user ) && r.dataset.key === key;
			} );
		}

		function applied( res, user, key ) {
			const row = rowFor( user, key );
			const fresh = res.row_html ? fromHtml( res.row_html ) : null;
			if ( row && fresh ) {
				row.replaceWith( fresh );
			}
			const count = cardBox.querySelector( '.tbt-access-adm-active' );
			if ( count && undefined !== res.active ) {
				count.textContent = String( res.active );
			}
			renderRecent( res.recent );
		}

		function write( row, data ) {
			const user = row.dataset.user;
			const key = row.dataset.key;
			const params = Object.assign( { user_id: user, key: key, view: 'person' }, data );
			return send( params, row ).then( function ( res ) {
				if ( ! res ) {
					return null;
				}
				applied( res, user, key );
				toast( res.toast, res.undo ? function () {
					send( { user_id: user, key: key, view: 'person', op: 'undo' } ).then( function ( r ) {
						if ( r ) {
							applied( r, user, key );
							toast( r.toast );
						}
					} );
				} : null );
				return res;
			} );
		}

		let panelCount = 0;

		function closePanels() {
			cardBox.querySelectorAll( '.tbt-access-adm-pop' ).forEach( function ( pop ) {
				pop.remove();
			} );
		}

		function openPanel( row ) {
			closePanels();
			const n = ++panelCount;
			const until = row.dataset.until && row.dataset.until >= cfg.today ? row.dataset.until : cfg.defaultUntil;
			const dated = '1' === row.dataset.dated;
			const pop = el( 'div', { 'class': 'tbt-access-adm-pop' } );

			const lifeLabel = el( 'label' );
			const life = el( 'input', { type: 'radio', name: 'tbt-access-adm-len-' + n, value: 'lifetime' } );
			lifeLabel.appendChild( life );
			lifeLabel.appendChild( document.createTextNode( ' ' + T.lifetime ) );

			const dateLabel = el( 'label' );
			const dateRadio = el( 'input', { type: 'radio', name: 'tbt-access-adm-len-' + n, value: 'until' } );
			const date = el( 'input', { type: 'date', min: cfg.today, 'aria-label': T.untilIncl } );
			date.value = until;
			dateLabel.appendChild( dateRadio );
			dateLabel.appendChild( document.createTextNode( ' ' + T.untilIncl + ' ' ) );
			dateLabel.appendChild( date );

			const save = el( 'button', { type: 'button', 'class': 'button button-primary' }, T.save );
			const cancel = el( 'button', { type: 'button', 'class': 'button' }, T.cancel );
			const err = el( 'p', { 'class': 'tbt-access-adm-err', role: 'alert' } );

			( dated ? dateRadio : life ).checked = true;
			date.addEventListener( 'focus', function () {
				dateRadio.checked = true;
			} );

			function doSave() {
				err.textContent = '';
				if ( life.checked ) {
					write( row, { op: 'lifetime' } );
					return;
				}
				if ( ! date.value ) {
					date.focus();
					return;
				}
				if ( date.value < cfg.today ) {
					err.textContent = T.pickDate;
					date.focus();
					return;
				}
				write( row, { op: 'until', date: date.value } );
			}

			save.addEventListener( 'click', doSave );
			cancel.addEventListener( 'click', function () {
				pop.remove();
			} );
			pop.addEventListener( 'keydown', function ( e ) {
				if ( 'Escape' === e.key ) {
					e.preventDefault();
					pop.remove();
					const opener = row.querySelector( '[data-op="panel"]' );
					if ( opener ) {
						opener.focus();
					}
				} else if ( 'Enter' === e.key && 'INPUT' === e.target.tagName ) {
					e.preventDefault();
					doSave();
				}
			} );

			[ lifeLabel, dateLabel, save, cancel, err ].forEach( function ( node ) {
				pop.appendChild( node );
			} );
			const extra = row.querySelector( '.tbt-access-adm-extra' );
			row.insertBefore( pop, extra );
			( dated ? date : life ).focus();
		}

		cardBox.addEventListener( 'click', function ( e ) {
			const btn = e.target.closest( 'button[data-op]' );
			const row = btn && btn.closest( '.tbt-access-adm-row' );
			if ( ! row ) {
				return;
			}
			const op = btn.dataset.op;
			if ( 'lifetime' === op ) {
				write( row, { op: 'lifetime' } );
			} else if ( 'extend-1' === op || 'extend-12' === op ) {
				write( row, { op: 'extend', months: 'extend-1' === op ? 1 : 12 } );
			} else if ( 'panel' === op ) {
				openPanel( row );
			} else if ( 'remove' === op ) {
				confirmRemove( row ).then( function ( ok ) {
					if ( ok ) {
						write( row, { op: 'remove' } );
					}
				} );
			}
		} );
	}

	/* ---------------------------------------------------------------
	 * By course
	 * ------------------------------------------------------------- */

	function initCourse() {
		const card = document.querySelector( '.tbt-access-adm-holders' );
		if ( ! card ) {
			return;
		}
		const key = card.dataset.key;
		const table = card.querySelector( '.tbt-access-adm-table' );
		const tbody = table.querySelector( 'tbody' );
		const noFilter = tbody.querySelector( '.tbt-access-adm-nofilter' );
		const empty = card.querySelector( '.tbt-access-adm-noholders' );
		const filter = document.getElementById( 'tbt-access-adm-filter' );
		const len = document.getElementById( 'tbt-access-adm-add-len' );
		const dateIn = document.getElementById( 'tbt-access-adm-add-date' );

		function rows() {
			return Array.from( tbody.querySelectorAll( 'tr.tbt-access-adm-hrow' ) );
		}

		function sortRows() {
			rows()
				.sort( function ( a, b ) {
					return a.dataset.person.localeCompare( b.dataset.person, 'pl', { sensitivity: 'base' } );
				} )
				.forEach( function ( tr ) {
					tbody.insertBefore( tr, noFilter );
				} );
		}

		function applyFilter() {
			const typed = words( filter ? filter.value : '' );
			let shown = 0;
			const all = rows();
			all.forEach( function ( tr ) {
				const hay = fold( tr.dataset.filter );
				const ok = typed.every( function ( w ) {
					return hay.indexOf( w ) >= 0;
				} );
				tr.hidden = ! ok;
				if ( ok ) {
					shown++;
				}
			} );
			noFilter.hidden = ! all.length || shown > 0;
			table.hidden = ! all.length;
			empty.hidden = !! all.length;
		}

		function upsert( user, html ) {
			const old = tbody.querySelector( 'tr.tbt-access-adm-hrow[data-user="' + String( Number( user ) ) + '"]' );
			const fresh = html ? fromHtml( html, true ) : null;
			if ( old && fresh ) {
				old.replaceWith( fresh );
			} else if ( old ) {
				old.remove();
			} else if ( fresh ) {
				tbody.insertBefore( fresh, noFilter );
			}
			sortRows();
			applyFilter();
		}

		function counts( res ) {
			const n = document.querySelector( '[data-count-key="' + CSS.escape( key ) + '"]' );
			if ( n && undefined !== res.counts ) {
				n.textContent = String( res.counts );
			}
			const total = card.querySelector( '.tbt-access-adm-total' );
			if ( total && undefined !== res.total ) {
				total.textContent = String( res.total );
			}
		}

		function write( user, data, busy ) {
			const params = Object.assign( { user_id: user, key: key, view: 'course' }, data );
			return send( params, busy ).then( function ( res ) {
				if ( ! res ) {
					return;
				}
				upsert( user, res.row_html );
				counts( res );
				toast( res.toast, res.undo ? function () {
					send( { user_id: user, key: key, view: 'course', op: 'undo' } ).then( function ( r ) {
						if ( r ) {
							upsert( user, r.row_html );
							counts( r );
							toast( r.toast );
						}
					} );
				} : null );
			} );
		}

		const addWrap = card.querySelector( '.tbt-access-adm-search[data-search="add"]' );
		if ( addWrap ) {
			const search = userSearch( addWrap, function ( user ) {
				search.input.value = '';
				if ( 'until' === len.value ) {
					if ( ! dateIn.value || dateIn.value < cfg.today ) {
						toast( T.pickDate, null, true );
						dateIn.focus();
						return;
					}
					write( user.id, { op: 'until', date: dateIn.value } );
				} else {
					write( user.id, { op: 'lifetime' } );
				}
				search.input.focus();
			} );
		}

		const syncDate = function () {
			dateIn.disabled = 'until' !== len.value;
		};
		len.addEventListener( 'change', syncDate );
		syncDate();

		if ( filter ) {
			filter.addEventListener( 'input', applyFilter );
		}

		tbody.addEventListener( 'click', function ( e ) {
			const btn = e.target.closest( 'button[data-op="remove"]' );
			const tr = btn && btn.closest( 'tr.tbt-access-adm-hrow' );
			if ( ! tr ) {
				return;
			}
			confirmRemove( tr ).then( function ( ok ) {
				if ( ok ) {
					write( tr.dataset.user, { op: 'remove' }, tr );
				}
			} );
		} );

		sortRows();
		applyFilter();
	}

	function init() {
		initPerson();
		initCourse();
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
