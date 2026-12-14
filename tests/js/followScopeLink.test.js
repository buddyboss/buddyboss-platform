/**
 * Followers / Following links (PROD-10926): a link opens that tab only when the directory shows it.
 *
 * Emails and widgets link to the Members directory with ?bb-rl-scope=followers and #followers
 * (or following). A member with no followers, or a visitor, has no such tab. objectRequest()
 * swaps a scope with no tab for "all" and saves that, so the tab the member last picked was lost.
 * These tests load the real BP Nouveau and ReadyLaunch bundles (sources and builds) against
 * WordPress's own jQuery and Underscore, stub only the AJAX transport, and check the scope
 * initObjects() requests and the one it leaves in session memory.
 *
 * Run: npx wp-scripts test-unit-js tests/js/followScopeLink.test.js
 * WP_JS=/path/to/wp-includes/js points at another WordPress install's scripts.
 *
 * Kept outside src/ for the same reasons as loadMoreQuery.test.js.
 */
/* eslint-disable no-eval -- the bundles and WordPress's jQuery are classic scripts that must run in the jsdom global scope. */
const fs = require( 'fs' );
const path = require( 'path' );

const NOUVEAU = path.resolve( __dirname, '../../src/bp-templates/bp-nouveau' );
// The plugin is developed inside a WordPress install; reuse the jQuery/Underscore it ships.
const WP_JS =
	process.env.WP_JS || path.resolve( __dirname, '../../../../../wp-includes/js' );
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

/**
 * The directory tabs, as the template prints them for this member.
 *
 * @param {string[]} scopes Scopes that have a tab.
 * @return {string} Markup.
 */
const NAV = ( scopes ) =>
	'<ul>' +
	scopes
		.map(
			( scope ) =>
				'<li data-bp-object="members" data-bp-scope="' +
				scope +
				'"></li>'
		)
		.join( '' ) +
	'</ul>';

/**
 * Open the members directory at a URL and run initObjects().
 *
 * @param {string}   bundle Bundle path relative to bp-nouveau/.
 * @param {string}   url    Directory URL (path, query and hash).
 * @param {string[]} tabs   Scopes the directory shows a tab for.
 * @param {Object}   stored Session memory for the members directory.
 * @return {Object} The request sent and the scope left in session memory.
 */
function openDirectory( bundle, url, tabs, stored ) {
	window.history.replaceState( {}, '', url );
	document.body.innerHTML =
		'<div id="buddypress">' +
		NAV( tabs ) +
		'<div data-bp-list="members"><ul class="bp-list"></ul></div></div>';
	window.sessionStorage.clear();
	window.sessionStorage.setItem( 'bp-members', JSON.stringify( stored ) );
	window.bp = {};
	window.BP_Nouveau = {
		nonces: {},
		objects: [ 'members' ],
		object_nav_parent: '#buddypress',
		dir_labels: {},
	};
	window.bbRLObjects = [ 'members' ];
	window.bbRLObjectNavParent = '#buddypress';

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

	const nouveau = window.bp.Nouveau;
	const posts = [];
	window.jQuery.fx.off = true;
	nouveau.objects = [ 'members' ];
	nouveau.objectNavParent = '#buddypress';
	nouveau.querystring = nouveau.getLinkParams();
	nouveau.ajax = ( postData ) => {
		posts.push( window.jQuery.extend( {}, postData ) );
		return window.jQuery
			.Deferred()
			.resolve( { success: true, data: { contents: '' } } )
			.promise();
	};

	nouveau.initObjects();
	window.history.replaceState( {}, '', '/' );

	return {
		scope: posts.length ? posts[ 0 ].scope : undefined,
		stored: JSON.parse( window.sessionStorage.getItem( 'bp-members' ) )
			.scope,
	};
}

const describeWithLibs = haveLibs ? describe : describe.skip;

if ( ! haveLibs ) {
	// eslint-disable-next-line no-console
	console.warn(
		'followScopeLink tests skipped: WordPress jQuery/Underscore not found at ' +
			WP_JS
	);
}

describeWithLibs.each( BUNDLES )( 'Followers link (%s)', ( label, bundle ) => {
	test.each( [
		[ 'the digest link', '/members/?bb-rl-scope=followers#followers' ],
		[ 'a hash link', '/members/#followers' ],
		[ 'a query link', '/members/?bb-rl-scope=followers' ],
	] )(
		'%s keeps the remembered tab when the directory has no Followers tab',
		( _case, url ) => {
			const result = openDirectory(
				bundle,
				url,
				[ 'all', 'following' ],
				{ scope: 'following' }
			);

			expect( result.scope ).toBe( 'following' );
			expect( result.stored ).toBe( 'following' );
		}
	);

	test.each( [
		[ 'the digest link', '/members/?bb-rl-scope=followers#followers' ],
		[ 'a hash link', '/members/#followers' ],
		[ 'a query link', '/members/?bb-rl-scope=followers' ],
	] )( '%s opens the Followers tab when the directory shows it', ( _case, url ) => {
		const result = openDirectory(
			bundle,
			url,
			[ 'all', 'followers', 'following' ],
			{ scope: 'all' }
		);

		expect( result.scope ).toBe( 'followers' );
	} );
} );
