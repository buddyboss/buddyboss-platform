/**
 * Presence polling (PROD-10923): retries, the full REST API fallback, and member batches.
 *
 * requestUsersPresence() polls an early route (the presence API mu-plugin or the native presence
 * file). It refreshes a stale REST nonce once, falls back to the full REST API with `?bypass=1`
 * once, and must stop retrying on every failure so a page never keeps sending extra requests.
 * These tests load the real BP Nouveau and ReadyLaunch bundles (sources and builds) against
 * WordPress's own jQuery and Underscore and replace only the AJAX transport.
 *
 * Run: npx wp-scripts test-unit-js tests/js/presenceRequest.test.js
 *
 * Kept outside src/ for the same reasons as loadMoreQuery.test.js.
 */
/* eslint-disable no-eval -- the bundles and WordPress's jQuery are classic scripts that must run in the jsdom global scope. */
const fs = require( 'fs' );
const path = require( 'path' );

const NOUVEAU = path.resolve( __dirname, '../../src/bp-templates/bp-nouveau' );
const WP_JS = path.resolve( __dirname, '../../../../../wp-includes/js' );
const LIBS = [
	path.join( WP_JS, 'jquery/jquery.js' ),
	path.join( WP_JS, 'underscore.min.js' ),
];
const haveLibs = LIBS.every( ( file ) => fs.existsSync( file ) );

const BUNDLES = [
	[ 'nouveau source', 'js/buddypress-nouveau.js' ],
	[ 'nouveau build', 'js/buddypress-nouveau.min.js' ],
	[ 'readylaunch source', 'readylaunch/js/buddypress-nouveau.js' ],
	[ 'readylaunch build', 'readylaunch/js/buddypress-nouveau.min.js' ],
];

const REST = 'https://site.test/wp-json/buddyboss/v1/members/presence';
const NATIVE =
	'https://site.test/wp-content/plugins/buddyboss-platform/bp-core/bb-core-native-presence.php';
const NONCE_URL = 'https://site.test/wp-admin/admin-ajax.php?action=rest-nonce';

const NONCE_403 = ( marker ) => ( {
	status: 403,
	json: {
		code: 'rest_cookie_invalid_nonce',
		data: marker
			? { status: 403, bb_presence_full_route: true }
			: { status: 403 },
	},
} );
const UNAUTHORIZED = {
	status: 401,
	json: { code: 'bp_rest_authorization_required', data: { status: 401 } },
};
const OK = { status: 200, json: [ { id: 1, status: 'online' } ] };
// A page served for the presence URL, for example by a server that does not pass it to WordPress.
const HTML_PAGE = { status: 200, body: '<!DOCTYPE html><html><body>Home</body></html>' };
const FULL_ROUTE_PLAIN =
	'https://site.test/?rest_route=/buddyboss/v1/members/presence&bypass=1';

// Errors thrown by a `success` callback during the last run().
const errors = [];

/**
 * Load a bundle and the presence settings.
 *
 * @param {string} bundle   Bundle path relative to bp-nouveau/.
 * @param {Object} settings BB_Nouveau_Presence values to set.
 */
function boot( bundle, settings ) {
	document.body.innerHTML = '<div id="buddypress"></div>';
	window.bp = {};
	window.BP_Nouveau = {
		nonces: {},
		objects: [],
		object_nav_parent: '#buddypress',
		dir_labels: {},
	};
	window.BB_Nouveau_Presence = Object.assign(
		{
			native_presence: '',
			native_presence_url: NATIVE,
			presence_rest_url: REST,
			rest_nonce: 'old-nonce',
			rest_nonce_url: NONCE_URL,
			presence_max_ids: '100',
			logged_in: '1',
		},
		settings || {}
	);

	if ( ! window.jQuery ) {
		LIBS.forEach( ( file ) =>
			( 0, eval )( fs.readFileSync( file, 'utf8' ) )
		);
	}
	try {
		( 0, eval )( fs.readFileSync( path.join( NOUVEAU, bundle ), 'utf8' ) );
	} catch ( e ) {
		// start() wires page features that jsdom does not have; the methods under test are defined before it runs.
	}
	window.bp.Nouveau.realUpdateUsersPresence = window.bp.Nouveau.updateUsersPresence;
	window.bp.Nouveau.updateUsersPresence = () => {};
}

/**
 * Use the bundle's own updateUsersPresence(), which reads every member of the answer.
 */
function useRealUpdater() {
	window.bp.Nouveau.updateUsersPresence = window.bp.Nouveau.realUpdateUsersPresence;
}

/**
 * Replace the AJAX transport with a scripted server and count the requests of each poll.
 *
 * @param {Function} server Returns { status, json, body } for a request ({ type, url }).
 * @param {number}   polls  Number of polls to run.
 * @return {Array} Requests of each poll, as "TYPE url -> status".
 */
function run( server, polls ) {
	const perPoll = [];
	let current = null;
	errors.length = 0;

	window.jQuery.ajax = ( options ) => {
		const answer = server( options );
		current.push(
			options.type +
				' ' +
				options.url.replace( 'https://site.test', '' ) +
				' -> ' +
				answer.status
		);
		if ( current.length > 20 ) {
			throw new Error( 'Request loop' );
		}
		const xhr = {
			status: answer.status,
			responseJSON: answer.json,
			setRequestHeader() {},
		};
		if ( options.beforeSend ) {
			options.beforeSend( xhr );
		}
		if ( answer.status >= 200 && answer.status < 300 ) {
			if ( options.success ) {
				try {
					options.success(
						undefined !== answer.body ? answer.body : answer.json
					);
				} catch ( e ) {
					// As in jQuery: an error thrown by `success` ends the request before `complete`.
					errors.push( e.message );
					return;
				}
			}
		} else if ( options.error ) {
			options.error( xhr );
		}
		if ( options.complete ) {
			options.complete( xhr );
		}
	};

	for ( let i = 0; i < polls; i++ ) {
		current = [];
		window.bp.Nouveau.requestUsersPresence( { ids: [ 1, 2 ] }, false );
		perPoll.push( current );
	}

	return perPoll;
}

const counts = ( perPoll ) => perPoll.map( ( requests ) => requests.length );

const describeWithLibs = haveLibs ? describe : describe.skip;

if ( ! haveLibs ) {
	// eslint-disable-next-line no-console
	console.warn(
		'presenceRequest tests skipped: WordPress jQuery/Underscore not found at ' +
			WP_JS
	);
}

describeWithLibs.each( BUNDLES )( 'Presence polling (%s)', ( label, bundle ) => {
	test( 'a working early route sends one request per poll', () => {
		boot( bundle );
		expect( counts( run( () => OK, 3 ) ) ).toEqual( [ 1, 1, 1 ] );
	} );

	test( 'a stale nonce is refreshed once and the early route is used again', () => {
		boot( bundle );
		const polls = run( ( o ) => {
			if ( o.url === NONCE_URL ) {
				return { status: 200, body: 'new-nonce' };
			}
			return 'new-nonce' === window.BB_Nouveau_Presence.rest_nonce
				? OK
				: NONCE_403( true );
		}, 3 );

		expect( counts( polls ) ).toEqual( [ 3, 1, 1 ] );
		expect( polls[ 1 ][ 0 ] ).toBe(
			'POST /wp-json/buddyboss/v1/members/presence -> 200'
		);
	} );

	test( 'a site whose early route refuses every nonce moves to the full REST API and stays there', () => {
		boot( bundle );
		const polls = run( ( o ) => {
			if ( o.url === NONCE_URL ) {
				return { status: 200, body: 'new-nonce' };
			}
			return -1 !== o.url.indexOf( 'bypass=1' ) ? OK : NONCE_403( true );
		}, 3 );

		expect( counts( polls ) ).toEqual( [ 4, 1, 1 ] );
		expect( polls[ 1 ][ 0 ] ).toContain( 'presence?bypass=1 -> 200' );
		expect( window.BB_Nouveau_Presence.presence_full_route ).toBe( true );
	} );

	test.each( [
		[ 'a 400 (signed out)', { status: 400, body: '0' } ],
		[ 'a 403 (blocked)', { status: 403 } ],
		[ 'a 500', { status: 500 } ],
		[ 'a network error', { status: 0 } ],
	] )( 'a nonce request that fails with %s stops refreshing', ( name, refresh ) => {
		boot( bundle );
		const polls = run(
			( o ) => ( o.url === NONCE_URL ? refresh : NONCE_403( true ) ),
			4
		);

		expect( counts( polls ) ).toEqual( [ 2, 1, 1, 1 ] );
		expect( window.BB_Nouveau_Presence.rest_nonce_refresh_failed ).toBe( true );
	} );

	test.each( [
		[ '401', UNAUTHORIZED ],
		[ '403 from a plugin', { status: 403, json: { code: 'rest_forbidden' } } ],
		[ '500', { status: 500 } ],
		[ 'network error', { status: 0 } ],
	] )( 'a full REST API fallback that fails with %s is not tried again', ( name, fullAnswer ) => {
		boot( bundle );
		const polls = run( ( o ) => {
			if ( o.url === NONCE_URL ) {
				// WordPress still issues the refused nonce: only the early route refuses it.
				return { status: 200, body: 'old-nonce' };
			}
			return -1 !== o.url.indexOf( 'bypass=1' ) ? fullAnswer : NONCE_403( true );
		}, 4 );

		expect( counts( polls ) ).toEqual( [ 3, 1, 1, 1 ] );
	} );

	test( 'a fresh nonce refused by the full REST API too stops refreshing', () => {
		boot( bundle );
		const polls = run( ( o ) => {
			if ( o.url === NONCE_URL ) {
				return { status: 200, body: 'new-nonce' };
			}
			return -1 !== o.url.indexOf( 'bypass=1' )
				? NONCE_403( false )
				: NONCE_403( true );
		}, 3 );

		expect( counts( polls ) ).toEqual( [ 4, 1, 1 ] );
	} );

	test( 'a member page refused by the early route with 401 tries the full REST API once and keeps it when it works', () => {
		boot( bundle );
		const polls = run(
			( o ) => ( -1 !== o.url.indexOf( 'bypass=1' ) ? OK : UNAUTHORIZED ),
			3
		);

		expect( counts( polls ) ).toEqual( [ 2, 1, 1 ] );
		expect( polls[ 1 ][ 0 ] ).toContain( 'presence?bypass=1 -> 200' );
	} );

	test( 'a member page refused everywhere with 401 tries the full REST API only once', () => {
		boot( bundle );
		expect( counts( run( () => UNAUTHORIZED, 4 ) ) ).toEqual( [ 2, 1, 1, 1 ] );
	} );

	test( 'a guest page never falls back after a 401', () => {
		boot( bundle, { logged_in: '' } );
		expect( counts( run( () => UNAUTHORIZED, 3 ) ) ).toEqual( [ 1, 1, 1 ] );
	} );

	test( 'native mode: a 401 on a member page falls back once to the full REST API', () => {
		boot( bundle, { native_presence: '1' } );
		const polls = run(
			( o ) => ( -1 !== o.url.indexOf( 'bypass=1' ) ? OK : UNAUTHORIZED ),
			2
		);

		expect( polls[ 0 ][ 0 ] ).toContain( 'bb-core-native-presence.php -> 401' );
		expect( counts( polls ) ).toEqual( [ 2, 1 ] );
	} );

	test.each( [
		[ '500', { status: 500 } ],
		[ 'network error', { status: 0 } ],
	] )( 'an early route %s is never retried', ( name, answer ) => {
		boot( bundle );
		expect( counts( run( () => answer, 3 ) ) ).toEqual( [ 1, 1, 1 ] );
	} );

	test( 'a later success lets an expired nonce be refreshed again', () => {
		boot( bundle );
		let phase = 'refresh fails';
		const server = ( o ) => {
			if ( o.url === NONCE_URL ) {
				return 'refresh fails' === phase
					? { status: 500 }
					: { status: 200, body: 'new-nonce-2' };
			}
			if ( 'works' === phase ) {
				return OK;
			}
			return 'new-nonce-2' === window.BB_Nouveau_Presence.rest_nonce
				? OK
				: NONCE_403( true );
		};

		expect( counts( run( server, 2 ) ) ).toEqual( [ 2, 1 ] );
		phase = 'works';
		expect( counts( run( server, 1 ) ) ).toEqual( [ 1 ] );
		phase = 'expired again';
		expect( counts( run( server, 1 ) ) ).toEqual( [ 3 ] );
	} );

	test( 'a failed full REST API fallback is tried again once the wait is over', () => {
		boot( bundle );
		let fullWorks = false;
		const server = ( o ) =>
			fullWorks && -1 !== o.url.indexOf( 'bypass=1' ) ? OK : UNAUTHORIZED;
		const start = Date.now();
		const now = jest.spyOn( Date, 'now' ).mockReturnValue( start );

		try {
			expect( counts( run( server, 2 ) ) ).toEqual( [ 2, 1 ] );

			// The member signs in again elsewhere; within the wait the page stays put.
			fullWorks = true;
			now.mockReturnValue( start + 9 * 60 * 1000 );
			expect( counts( run( server, 1 ) ) ).toEqual( [ 1 ] );

			// After the wait the fallback is tried again, works, and is kept.
			now.mockReturnValue( start + 11 * 60 * 1000 );
			const polls = run( server, 2 );
			expect( counts( polls ) ).toEqual( [ 2, 1 ] );
			expect( polls[ 1 ][ 0 ] ).toContain( 'presence?bypass=1 -> 200' );
		} finally {
			now.mockRestore();
		}
	} );

	test( 'a stopped nonce refresh starts again after the wait', () => {
		boot( bundle );
		let refreshWorks = false;
		const server = ( o ) => {
			if ( o.url === NONCE_URL ) {
				return refreshWorks
					? { status: 200, body: 'new-nonce' }
					: { status: 500 };
			}
			return 'new-nonce' === window.BB_Nouveau_Presence.rest_nonce
				? OK
				: NONCE_403( true );
		};
		const start = Date.now();
		const now = jest.spyOn( Date, 'now' ).mockReturnValue( start );

		try {
			expect( counts( run( server, 2 ) ) ).toEqual( [ 2, 1 ] );

			refreshWorks = true;
			now.mockReturnValue( start + 11 * 60 * 1000 );
			expect( counts( run( server, 2 ) ) ).toEqual( [ 3, 1 ] );
		} finally {
			now.mockRestore();
		}
	} );

	test( 'a new nonce from Heartbeat lets a stopped page refresh and fall back again', () => {
		boot( bundle, {
			heartbeat_enabled: '1',
			presence_interval: '30',
			idle_inactive_span: '600',
		} );
		window.jQuery( document ).off( 'heartbeat-tick heartbeat-send' );
		window.bp.Nouveau.userPresenceStatus();

		// This site's early route refuses every nonce, so the page needs the full REST API.
		let signedIn = false;
		const server = ( o ) => {
			if ( o.url === NONCE_URL ) {
				return { status: 200, body: window.BB_Nouveau_Presence.rest_nonce };
			}
			if ( -1 !== o.url.indexOf( 'bypass=1' ) ) {
				return signedIn ? OK : UNAUTHORIZED;
			}
			return NONCE_403( true );
		};

		// Signed out in another tab: the fallback fails and the page stops trying.
		expect( counts( run( server, 2 ) ) ).toEqual( [ 3, 1 ] );

		// Signed in again; Heartbeat hands this page the nonce of the new login.
		signedIn = true;
		window
			.jQuery( document )
			.trigger( 'heartbeat-tick', [ { rest_nonce: 'login-2-nonce' } ] );

		const polls = run( server, 2 );
		expect( counts( polls ) ).toEqual( [ 3, 1 ] );
		expect( polls[ 1 ][ 0 ] ).toContain( 'presence?bypass=1 -> 200' );
		window.jQuery( document ).off( 'heartbeat-tick heartbeat-send' );
	} );

	test( 'members are sent in rotating batches of presence_max_ids', () => {
		boot( bundle, { presence_max_ids: '2' } );
		document.body.innerHTML = [ 11, 12, 13, 14, 15 ]
			.map(
				( id ) =>
					'<span class="member-status" data-bb-user-id="' +
					id +
					'"></span>'
			)
			.join( '' );

		const batches = [ 1, 2, 3 ].map( () =>
			window.bp.Nouveau.getPresenceUserIDs()
		);

		expect( batches ).toEqual( [
			[ 11, 12 ],
			[ 13, 14 ],
			[ 15, 11 ],
		] );

		window.BB_Nouveau_Presence.presence_max_ids = '100';
		expect( window.bp.Nouveau.getPresenceUserIDs() ).toEqual( [
			11, 12, 13, 14, 15,
		] );
	} );

	test( 'a dot stays offline while the admin turned the online status off', () => {
		boot( bundle, { online_status_hidden: '1' } );
		document.body.innerHTML =
			'<span class="member-status online" data-bb-user-id="7"></span>';

		window.bp.Nouveau.updateUserPresence( 7, 'online' );

		expect(
			document.querySelector( '.member-status' ).className
		).toContain( 'offline' );
	} );

	test( 'the fallback uses the full REST API URL given by the server, such as a plain permalink URL', () => {
		boot( bundle, { presence_full_route_url: FULL_ROUTE_PLAIN } );
		const polls = run(
			( o ) => ( o.url === FULL_ROUTE_PLAIN ? OK : UNAUTHORIZED ),
			2
		);

		expect( polls[ 0 ][ 1 ] ).toBe(
			'POST /?rest_route=/buddyboss/v1/members/presence&bypass=1 -> 200'
		);
		expect( counts( polls ) ).toEqual( [ 2, 1 ] );
		expect( polls[ 1 ][ 0 ] ).toContain( 'bypass=1 -> 200' );
	} );

	test( 'a full REST API fallback answered with a page is not tried again', () => {
		boot( bundle );
		useRealUpdater();
		const polls = run(
			( o ) => ( -1 !== o.url.indexOf( 'bypass=1' ) ? HTML_PAGE : UNAUTHORIZED ),
			3
		);

		expect( errors ).toEqual( [] );
		expect( counts( polls ) ).toEqual( [ 2, 1, 1 ] );
		expect( polls[ 1 ][ 0 ] ).toBe(
			'POST /wp-json/buddyboss/v1/members/presence -> 401'
		);
		expect( window.BB_Nouveau_Presence.presence_full_route ).not.toBe( true );
		expect( window.BB_Nouveau_Presence.presence_full_route_failed ).toBe( true );
	} );

	test( 'a kept full REST API route that starts answering with a page goes back to the early route', () => {
		boot( bundle, { presence_full_route: true } );
		useRealUpdater();
		const polls = run(
			( o ) => ( -1 !== o.url.indexOf( 'bypass=1' ) ? HTML_PAGE : UNAUTHORIZED ),
			3
		);

		expect( errors ).toEqual( [] );
		expect( counts( polls ) ).toEqual( [ 1, 1, 1 ] );
		expect( polls[ 0 ][ 0 ] ).toContain( 'bypass=1 -> 200' );
		expect( polls[ 1 ][ 0 ] ).toBe(
			'POST /wp-json/buddyboss/v1/members/presence -> 401'
		);
	} );

	test( 'an early route answered with a page changes nothing and throws nothing', () => {
		boot( bundle );
		useRealUpdater();

		expect( counts( run( () => HTML_PAGE, 3 ) ) ).toEqual( [ 1, 1, 1 ] );
		expect( errors ).toEqual( [] );
		expect( window.BB_Nouveau_Presence.presence_full_route ).not.toBe( true );
	} );

	test( 'an empty list is a valid answer', () => {
		boot( bundle );
		useRealUpdater();

		expect( counts( run( () => ( { status: 200, json: [] } ), 2 ) ) ).toEqual( [ 1, 1 ] );
		expect( errors ).toEqual( [] );
	} );
} );
