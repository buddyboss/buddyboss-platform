<?php

/**
 * Forums Localization
 *
 * @package BuddyBoss\Localization
 */

// Exit if accessed directly
defined( 'ABSPATH' ) || exit;

/**
 * Translates role name.
 *
 * Since the role names are in the database and not in the source there
 * are dummy gettext calls to get them into the POT file and this function
 * properly translates them back.
 *
 * The before_last_bar() call is needed, because older installs keep the roles
 * using the old context format: 'Role name|User role' and just skipping the
 * content after the last bar is easier than fixing them in the DB. New installs
 * won't suffer from that problem.
 *
 * @see translate_user_role()
 *
 * @since BuddyPress 2.6.0 Forums
 *
 * @param string $name The role name.
 * @return string Translated role name on success, original name on failure.
 */
function bboss_bbp_translate_user_role( $name ) {
	// Read from the loaded translations object, as core's translate_user_role() does through
	// its gettext call: the role name comes from the database, so it is not a string literal.
	$domain      = 'buddyboss';
	$text        = before_last_bar( $name );
	$translation = get_translations_for_domain( $domain )->translate( $text, 'User role' );

	/** This filter is documented in wp-includes/l10n.php */
	$translation = apply_filters( 'gettext_with_context', $translation, $text, 'User role', $domain );

	/** This filter is documented in wp-includes/l10n.php */
	return apply_filters( "gettext_with_context_{$domain}", $translation, $text, 'User role', $domain );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_translate_user_role' ) && ! function_exists( 'bbp_translate_user_role' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_translate_user_role()}.
	 *
	 * @deprecated Use bboss_bbp_translate_user_role() instead.
	 */
	function bbp_translate_user_role( $name ) {
		return bboss_bbp_translate_user_role( $name );
	}
}
// @bbwt-com-end compat-layer


/**
 * Dummy gettext calls to get strings in the catalog.
 *
 * @since BuddyPress 2.6.0 Forums
 */
function bboss_bbp_dummy_role_names() {

	/* translators: user role */
	__( 'Organizer', 'buddyboss' );

	/* translators: user role */
	__( 'Moderator', 'buddyboss' );

	/* translators: user role */
	__( 'Participant', 'buddyboss' );

	/* translators: user role */
	__( 'Spectator', 'buddyboss' );

	/* translators: user role */
	__( 'Blocked', 'buddyboss' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_bbp_dummy_role_names' ) && ! function_exists( 'bbp_dummy_role_names' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_bbp_dummy_role_names()}.
	 *
	 * @deprecated Use bboss_bbp_dummy_role_names() instead.
	 */
	function bbp_dummy_role_names() {
		return bboss_bbp_dummy_role_names();
	}
}
// @bbwt-com-end compat-layer

