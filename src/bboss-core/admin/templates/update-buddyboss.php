<?php
/**
 * BuddyBoss Admin Screen.
 *
 * This file contains update information about BuddyBoss.
 *
 * @package BuddyBoss
 * @since   BuddyBoss 1.9.1
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

// If you have not any release note, then set $show_overview as false.
$show_overview = false;

// Get release data from a local readme.txt file.
$cache_key         = 'bb_changelog_' . BBOSS_PLATFORM_VERSION;
$bb_changelog_data = wp_cache_get( $cache_key, 'bp' );
if ( false === $bb_changelog_data ) {
	$readme_file = bboss()->plugin_dir . 'readme.txt';

	if ( file_exists( $readme_file ) ) {
		$readme_content = file_get_contents( $readme_file );

		// Extract a changelog section from readme.txt.
		if ( preg_match( '/== Changelog ==(.+?)(?:== [^=]|$)/s', $readme_content, $matches ) ) {
			$changelog_section = trim( $matches[1] );
			$lines             = preg_split( '/[\n\r]+/', $changelog_section );
			$versions          = array();
			$version           = '';
			$version_content   = '';

			if ( ! empty( $lines ) ) {
				foreach ( $lines as $line ) {
					$line = trim( $line );
					if ( empty( $line ) ) {
						continue;
					}

					// Check if line is a version header (e.g., "= 2.15.3 =").
					if ( preg_match( '/^=\s*(\d+\.\d+(?:\.\d+)?)\s*=$/', $line, $version_match ) ) {
						$version = $version_match[1];
						// Reset the version content when a new version is detected.
						$version_content = '';

						// Convert markdown-style list items to HTML.
					} else if ( preg_match( '/^\*\s*(.+)$/', $line, $item_match ) ) {
						$version_content .= '<li>' . esc_html( $item_match[1] ) . '</li>';
					}

					if ( ! empty( $version ) && ! empty( $version_content ) ) {
						$versions[ $version ] = '<ul>' . $version_content . '</ul>';
					}
				}
			}

			// Get changelog for current version.
			if ( isset( $versions[ BBOSS_PLATFORM_VERSION ] ) ) {
				$bb_changelog_data = $versions[ BBOSS_PLATFORM_VERSION ];
			} elseif ( ! empty( $versions ) ) {
				// Fallback to the first (latest) version in changelog.
				$bb_changelog_data = reset( $versions );
			}

			if ( ! empty( $bb_changelog_data ) ) {
				wp_cache_set( $cache_key, $bb_changelog_data, 'bp' );
			}
		}
	}
}

?>
<div id="bp-hello-backdrop" style="display: none;"></div>

<div id="bp-hello-container" class="bp-hello-buddyboss bb-update-modal bb-onload-modal" role="dialog" aria-labelledby="bp-hello-title" style="display: none;">
	<div class="bp-hello-header" role="document">
		<div class="bp-hello-close">
			<button type="button" class="close-modal button bp-tooltip" data-bp-tooltip-pos="down" data-bp-tooltip="<?php esc_attr_e( 'Close pop-up', 'buddyboss-community-social-network-groups-forums' ); ?>">
				<?php esc_html_e( 'Close', 'buddyboss-community-social-network-groups-forums' ); ?>
			</button>
		</div>

		<div class="bp-hello-title">
			<h1 id="bp-hello-title" tabindex="-1"><?php esc_html_e( 'Release Notes', 'buddyboss-community-social-network-groups-forums' ); ?></h1>
			<span class="bb-version"><?php echo esc_html__( 'BuddyBoss Community v', 'buddyboss-community-social-network-groups-forums' ) . esc_html( BBOSS_PLATFORM_VERSION ); ?></span>
		</div>
		<ul class="bb-hello-tabs">
			<?php
			?>
		</ul>
	</div>

	<div class="bp-hello-content">
		<div id="bb-release-content" class="bb-release-content">
			<?php
			if ( isset( $bb_changelog_data ) && ! empty( $bb_changelog_data ) ) {
				?>
				<div id="bb-release-changelog" class="bb-hello-tabs_content bb-release-changelog <?php echo esc_attr( false === $show_overview ? 'is_active' : '' ); ?>">
					<h2><?php esc_html_e( 'Changes:', 'buddyboss-community-social-network-groups-forums' ); ?></h2>
					<?php
					echo wp_kses_post( $bb_changelog_data );
					?>
				</div>
				<?php
			} else {
				// Show a message if no changelog data is available.
				?>
				<div id="bb-release-changelog" class="bb-hello-tabs_content bb-release-changelog is_active">
					<p><?php esc_html_e( 'Release notes are not available at this time. Please visit the BuddyBoss website for the latest information.', 'buddyboss-community-social-network-groups-forums' ); ?></p>
					<p>
						<a href="https://wordpress.org/plugins/buddyboss-community-social-network-groups-forums/#developers" target="_blank">
							<?php esc_html_e( 'View Release Notes', 'buddyboss-community-social-network-groups-forums' ); ?>
						</a>
					</p>
				</div>
				<?php
			}
			?>
		</div>
	</div>
</div>
