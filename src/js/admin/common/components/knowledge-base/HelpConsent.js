/**
 * BuddyBoss Admin - Help content on request.
 *
 * Help articles and documentation are fetched from buddyboss.com. Where the
 * build asks for it, nothing is requested until the administrator chooses
 * "Load help"; the choice is remembered in this browser.
 *
 * @package BuddyBoss\Core\Administration
 * @since BuddyBoss [BBVERSION]
 */

import { useState, useEffect } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

const STORAGE_KEY   = 'bb_help_load_allowed';
const CONSENT_EVENT = 'bb-help-load-allowed';

let consentRequired = true;

// Kept in memory as well, for browsers where localStorage is unavailable.
let granted = false;

/**
 * Whether Help content may be requested.
 *
 * @since BuddyBoss [BBVERSION]
 *
 * @return {boolean} True when no choice is needed or the administrator has chosen to load Help.
 */
export function hasHelpConsent() {
	if ( ! consentRequired || granted ) {
		return true;
	}
	try {
		granted = '1' === window.localStorage.getItem( STORAGE_KEY );
	} catch ( e ) {
		granted = false;
	}
	return granted;
}

/**
 * Record the administrator's choice to load Help content.
 *
 * @since BuddyBoss [BBVERSION]
 */
export function grantHelpConsent() {
	granted = true;
	try {
		window.localStorage.setItem( STORAGE_KEY, '1' );
	} catch ( e ) {
		// The in-memory flag still covers this page.
	}
	window.dispatchEvent( new window.Event( CONSENT_EVENT ) );
}

/**
 * React state for the choice; every mounted Help view updates when it is made.
 *
 * @since BuddyBoss [BBVERSION]
 *
 * @return {boolean} Whether Help content may be requested.
 */
export function useHelpConsent() {
	const [ allowed, setAllowed ] = useState( hasHelpConsent );

	useEffect( () => {
		if ( allowed ) {
			return undefined;
		}
		const onGranted = () => setAllowed( true );
		window.addEventListener( CONSENT_EVENT, onGranted );
		return () => window.removeEventListener( CONSENT_EVENT, onGranted );
	}, [ allowed ] );

	return allowed;
}

/**
 * Notice shown in place of Help content until the administrator chooses to load it.
 *
 * @since BuddyBoss [BBVERSION]
 *
 * @param {Object}   props         Component props.
 * @param {Function} props.onAllow Optional callback run after the choice is recorded.
 * @return {JSX.Element} Notice with a "Load help" button.
 */
export function HelpConsentNotice( { onAllow } ) {
	return (
		<div className="bb-help-consent" style={ { maxWidth: '560px', margin: '32px auto', padding: '24px', background: '#fff', border: '1px solid #dcdcde', borderRadius: '8px', textAlign: 'center' } }>
			<p style={ { margin: '0 0 8px', fontSize: '14px', fontWeight: 600 } }>
				{ __( 'Help is loaded from buddyboss.com', 'buddyboss-community-social-network-groups-forums' ) }
			</p>
			<p style={ { margin: '0 0 16px', fontSize: '13px' } }>
				{ __( 'Help articles and search results come from buddyboss.com. Nothing is requested until you choose to load them, and the request does not include your site address. Your choice is remembered in this browser.', 'buddyboss-community-social-network-groups-forums' ) }
			</p>
			<button
				type="button"
				className="components-button is-primary"
				onClick={ () => {
					grantHelpConsent();
					if ( 'function' === typeof onAllow ) {
						onAllow();
					}
				} }
			>
				{ __( 'Load help', 'buddyboss-community-social-network-groups-forums' ) }
			</button>
		</div>
	);
}
