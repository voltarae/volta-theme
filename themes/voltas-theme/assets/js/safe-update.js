/**
 * Safe Update runner for Appearance > Volta's Theme > Updates.
 *
 * Drives the steps one request at a time so no single request runs long:
 * start → backup → baseline → update → check → (rollback) → backup → finish.
 * "check" and "rollback" go to the Volta Update Guard, which answers before the
 * theme loads, so they work even if the new version can't load.
 */
( function () {
	'use strict';

	var cfg = window.voltaSafeUpdate;
	var runButton = document.getElementById( 'volta-run' );
	var box = document.getElementById( 'volta-progress' );
	if ( ! cfg || ! runButton || ! box ) {
		return;
	}
	var t = cfg.i18n;
	var runId = '';
	var busy = false;
	var steps = {};

	function sleep( ms ) {
		return new Promise( function ( resolve ) {
			setTimeout( resolve, ms );
		} );
	}

	function call( action, data ) {
		var body = new FormData();
		body.append( 'action', action );
		body.append( 'nonce', cfg.nonce );
		if ( runId ) {
			body.append( 'run', runId );
		}
		Object.keys( data || {} ).forEach( function ( key ) {
			var value = data[ key ];
			if ( Array.isArray( value ) ) {
				value.forEach( function ( v ) {
					body.append( key + '[]', v );
				} );
			} else {
				body.append( key, value );
			}
		} );
		return fetch( cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body } )
			.then( function ( response ) {
				return response.text().then( function ( text ) {
					var json = null;
					try {
						json = JSON.parse( text );
					} catch ( e ) {
						json = null;
					}
					if ( ! json || typeof json.success === 'undefined' ) {
						var err = new Error( t.networkError + ' (HTTP ' + response.status + ')' );
						err.broken = true;
						throw err;
					}
					if ( ! json.success ) {
						var failure = new Error( ( json.data && json.data.message ) || t.failed );
						failure.data = json.data || {};
						throw failure;
					}
					return json.data || {};
				} );
			}, function () {
				var err = new Error( t.networkError );
				err.broken = true;
				throw err;
			} );
	}

	/* ---------- UI ---------- */

	function el( tag, cls, text ) {
		var node = document.createElement( tag );
		if ( cls ) {
			node.className = cls;
		}
		if ( text ) {
			node.textContent = text;
		}
		return node;
	}

	function buildSteps( withBackup ) {
		box.innerHTML = '';
		box.hidden = false;
		var list = el( 'ol', 'volta-steps' );
		var keys = [ 'start', 'backupBefore', 'baseline', 'update', 'check', 'backupAfter', 'finish' ];
		steps = {};
		keys.forEach( function ( key ) {
			var li = el( 'li', 'is-waiting' );
			li.appendChild( el( 'span', 'volta-step-label', t[ key ] ) );
			var detail = el( 'span', 'volta-step-detail' );
			li.appendChild( detail );
			list.appendChild( li );
			steps[ key ] = { li: li, detail: detail };
		} );
		box.appendChild( list );
		if ( ! withBackup ) {
			mark( 'backupBefore', 'skipped', t.skipped );
			mark( 'backupAfter', 'skipped', t.skipped );
		}
	}

	function mark( key, state, detail ) {
		var step = steps[ key ];
		if ( ! step ) {
			return;
		}
		step.li.className = 'is-' + state;
		if ( typeof detail === 'string' ) {
			step.detail.textContent = detail;
		}
	}

	function addRollbackStep() {
		var li = el( 'li', 'is-running' );
		li.appendChild( el( 'span', 'volta-step-label', t.rollback ) );
		var detail = el( 'span', 'volta-step-detail' );
		li.appendChild( detail );
		steps.check.li.parentNode.insertBefore( li, steps.check.li.nextSibling );
		steps.rollback = { li: li, detail: detail };
	}

	function showResult( kind, message, lines ) {
		var notice = el( 'div', 'notice inline notice-' + kind );
		notice.appendChild( el( 'p', '', message ) );
		( lines || [] ).forEach( function ( group ) {
			if ( ! group.items || ! group.items.length ) {
				return;
			}
			notice.appendChild( el( 'p', 'volta-result-heading', group.title ) );
			var ul = el( 'ul', 'volta-result-list' );
			group.items.forEach( function ( item ) {
				ul.appendChild( el( 'li', '', item ) );
			} );
			notice.appendChild( ul );
		} );
		box.appendChild( notice );
	}

	function ask( buttons ) {
		return new Promise( function ( resolve ) {
			var wrap = el( 'p', 'volta-choices' );
			buttons.forEach( function ( b, i ) {
				var btn = el( 'button', i === 0 ? 'button button-primary' : 'button', b.label );
				btn.type = 'button';
				btn.addEventListener( 'click', function () {
					wrap.remove();
					resolve( b.value );
				} );
				wrap.appendChild( btn );
			} );
			box.appendChild( wrap );
		} );
	}

	/* ---------- Steps ---------- */

	function backup( phase, key ) {
		mark( key, 'running', '' );
		return call( 'volta_su_backup', { phase: phase } ).then( function ( res ) {
			if ( res.skipped ) {
				mark( key, 'skipped', t.skipped );
				return true;
			}
			return pollBackup( phase, key, Date.now() );
		} );
	}

	function pollBackup( phase, key, startedAt ) {
		return sleep( 5000 )
			.then( function () {
				return call( 'volta_su_backup_status', { phase: phase } );
			} )
			.then( function ( s ) {
				mark( key, 'running', s.message || '' );
				if ( s.state === 'done' ) {
					mark( key, 'done', s.message );
					return true;
				}
				var tooLong = Date.now() - startedAt > 45 * 60 * 1000;
				if ( s.state === 'failed' || s.state === 'stalled' || tooLong ) {
					mark( key, 'warning', s.message );
					var options = [ { label: t.keepWaiting, value: 'wait' } ];
					options.push( s.state === 'failed'
						? { label: t.continueAnyway, value: 'failed' }
						: { label: t.manualBackup, value: 'manual' } );
					if ( phase === 'before' ) {
						options.push( { label: t.cancel, value: 'cancel' } );
					}
					return ask( options ).then( function ( choice ) {
						if ( choice === 'wait' ) {
							return pollBackup( phase, key, Date.now() );
						}
						if ( choice === 'cancel' ) {
							return false;
						}
						return call( 'volta_su_backup_status', { phase: phase, override: choice } ).then( function ( r ) {
							mark( key, 'done', r.message );
							return true;
						} );
					} );
				}
				return pollBackup( phase, key, startedAt );
			}, function ( err ) {
				if ( err.broken ) {
					// A hiccup while a long backup runs: keep polling.
					return pollBackup( phase, key, startedAt );
				}
				throw err;
			} );
	}

	function check() {
		mark( 'check', 'running', '' );
		var attempt = function ( n ) {
			return call( 'volta_guard_check' ).catch( function ( err ) {
				if ( err.broken && n < 2 ) {
					return sleep( 4000 ).then( function () {
						return attempt( n + 1 );
					} );
				}
				return { passed: false, regressions: [ err.message ], existing: [] };
			} );
		};
		return sleep( 2500 ).then( function () {
			return attempt( 1 );
		} );
	}

	function rollback( reason ) {
		addRollbackStep();
		return call( 'volta_guard_rollback' ).then( function ( res ) {
			steps.rollback.li.className = 'is-done';
			steps.rollback.detail.textContent = ( res.restored || [] ).join( ', ' );
			return finish( 'rolled-back', reason ).then( function () {
				mark( 'finish', 'warning', '' );
				showResult( 'warning', t.rolledBack, reason.groups );
			} );
		}, function ( err ) {
			steps.rollback.li.className = 'is-error';
			steps.rollback.detail.textContent = err.message;
			showResult( 'error', t.failed + ' ' + err.message, reason.groups );
			return finish( 'failed', { text: 'Rollback failed: ' + err.message } ).catch( function () {} );
		} );
	}

	function finish( status, reason ) {
		return call( 'volta_su_finish', { status: status, detail: ( reason && reason.text ) || '' } );
	}

	function run( force ) {
		var picked = Array.prototype.map.call(
			document.querySelectorAll( 'input[name="volta_themes[]"]:checked' ),
			function ( input ) {
				return input.value;
			}
		);
		if ( ! picked.length ) {
			window.alert( t.pickOne ); // eslint-disable-line no-alert
			return;
		}
		var backupBox = document.getElementById( 'volta-backup' );
		var withBackup = !! ( backupBox && backupBox.checked && ! backupBox.disabled );

		busy = true;
		runButton.disabled = true;
		runId = '';
		buildSteps( withBackup );
		mark( 'start', 'running', '' );

		var withBackups = withBackup;
		var baselineFailing = [];
		var handedOff = false;

		call( 'volta_su_start', { themes: picked, backup: withBackup ? 1 : 0, force: force ? 1 : 0 } )
			.then( function ( res ) {
				runId = res.run;
				mark( 'start', 'done', res.summary );
				return withBackup ? backup( 'before', 'backupBefore' ) : true;
			} )
			.then( function ( ok ) {
				if ( ! ok ) {
					mark( 'backupBefore', 'error', t.cancelled );
					return finish( 'cancelled', { text: 'Cancelled while backing up' } ).then( function () {
						showResult( 'info', t.cancelled );
						return 'stop';
					} );
				}
				mark( 'baseline', 'running', '' );
				return call( 'volta_su_baseline' ).then( function ( res ) {
					baselineFailing = res.failing || [];
					mark( 'baseline', baselineFailing.length ? 'warning' : 'done', baselineFailing.length ? baselineFailing.length + ' already failing' : '' );
					mark( 'update', 'running', '' );
					return call( 'volta_su_update' ).then( function ( up ) {
						mark( 'update', 'done', ( up.updated || [] ).join( ', ' ) );
						return check();
					}, function ( err ) {
						mark( 'update', 'error', err.message );
						if ( err.broken || ( err.data && err.data.rollback ) ) {
							return { passed: false, regressions: [ err.message ], existing: [], installFailed: true };
						}
						throw err;
					} );
				} );
			} )
			.then( function ( result ) {
				if ( result === 'stop' ) {
					return;
				}
				var groups = [
					{ title: t.newErrors, items: result.regressions || [] },
					{ title: t.existing, items: result.existing || [] },
				];
				if ( ! result.passed ) {
					if ( ! result.installFailed ) {
						mark( 'check', 'error', ( result.regressions || [] ).length + ' new error(s)' );
					} else {
						mark( 'check', 'skipped', '' );
					}
					mark( 'backupAfter', 'skipped', t.skipped );
					return rollback( { text: ( result.regressions || [] ).join( ' | ' ), groups: groups } );
				}
				mark( 'check', ( result.existing || [] ).length ? 'warning' : 'done', '' );
				var after = withBackups ? backup( 'after', 'backupAfter' ) : Promise.resolve( true );
				return after.then( function () {
					return finish( 'done', { text: '' } );
				} ).then( function () {
					mark( 'finish', 'done', '' );
					showResult( 'success', withBackups ? t.success : t.successNoBkp, [ { title: t.existing, items: result.existing || [] } ] );
				} );
			} )
			.catch( function ( err ) {
				if ( err.data && err.data.busy ) {
					mark( 'start', 'warning', err.message );
					busy = false;
					handedOff = true;
					ask( [ { label: t.confirmForce, value: 'yes' }, { label: t.cancel, value: 'no' } ] ).then( function ( choice ) {
						if ( choice === 'yes' ) {
							run( true );
						} else {
							runButton.disabled = false;
						}
					} );
					return;
				}
				showResult( 'error', t.failed + ' ' + err.message );
				if ( runId ) {
					return finish( 'failed', { text: err.message } ).catch( function () {} );
				}
			} )
			.then( function () {
				if ( ! handedOff ) {
					busy = false;
					runButton.disabled = false;
				}
			} );
	}

	runButton.addEventListener( 'click', function () {
		if ( busy ) {
			return;
		}
		if ( window.confirm( t.confirm ) ) { // eslint-disable-line no-alert
			run( false );
		}
	} );

	window.addEventListener( 'beforeunload', function ( event ) {
		if ( busy ) {
			event.preventDefault();
			event.returnValue = t.leave;
			return t.leave;
		}
	} );
}() );
