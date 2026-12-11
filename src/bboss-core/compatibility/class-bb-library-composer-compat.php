<?php
/**
 * Compatibility layer for BuddyBoss Add-ons builds older than 1.3.7.
 *
 * Platform used to bundle the zipstream-php and php-ffmpeg libraries and exposed
 * them through `\BuddyBoss\Library\Composer`. The libraries now ship with
 * BuddyBoss Add-ons. An older Add-ons build still calls this class when another
 * plugin on the site loads its own copy of one of the libraries, so the class
 * stays and degrades the same way as a site without the libraries: no generated
 * video thumbnails, and folder downloads built with ZipArchive.
 *
 * Loaded on demand by BuddyPress::autoload().
 *
 * @todo: Remove after 3 release.
 *
 * @since   BuddyBoss 3.8.3
 * @package BuddyBoss\Core
 */

namespace BuddyBoss\Library;

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Composer class.
 *
 * @since BuddyBoss 2.6.30
 * @since BuddyBoss 3.8.3 Reduced to a compatibility layer; the libraries moved to BuddyBoss Add-ons.
 */
class Composer {

	/**
	 * Class instance.
	 *
	 * @since BuddyBoss 2.6.30
	 *
	 * @var Composer
	 */
	private static $instance;

	/**
	 * Get the instance of the class.
	 *
	 * @since BuddyBoss 2.6.30
	 *
	 * @return Composer
	 */
	public static function instance() {
		if ( ! isset( self::$instance ) ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Zip helper with the methods older Add-ons builds call, backed by ZipArchive.
	 *
	 * @since BuddyBoss 2.6.30
	 * @since BuddyBoss 3.8.3 No longer returns the zipstream-php library.
	 *
	 * @return object
	 */
	public function zipstream_instance() {
		return new class() {

			/**
			 * Archive options: remembers the stream the zip has to be written to.
			 *
			 * @since BuddyBoss 3.8.3
			 *
			 * @return object
			 */
			public function archive() {
				return new class() {

					/**
					 * Output stream.
					 *
					 * @var resource|null
					 */
					public $stream = null;

					/**
					 * Not needed: nothing is sent to the browser.
					 *
					 * @param bool $send Whether to send HTTP headers.
					 */
					public function setSendHttpHeaders( $send ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.MethodNameInvalid, Generic.CodeAnalysis.UnusedFunctionParameter.Found -- Name and signature of the replaced library.
					}

					/**
					 * Set the stream the zip is written to.
					 *
					 * @param resource $stream File handle.
					 */
					public function setOutputStream( $stream ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.MethodNameInvalid -- Name of the replaced library.
						$this->stream = $stream;
					}
				};
			}

			/**
			 * Zip writer.
			 *
			 * Stops the request with an error when no zip can be written (no ZipArchive
			 * extension, or the file cannot be opened), instead of letting the caller
			 * send an empty file.
			 *
			 * @since BuddyBoss 3.8.3
			 *
			 * @param string $file_name Unused; the zip is written to the options' stream.
			 * @param object $options   Options from archive().
			 *
			 * @return object
			 */
			public function zipstream( $file_name, $options ) {
				$path = '';

				if ( isset( $options->stream ) && is_resource( $options->stream ) ) {
					$meta = stream_get_meta_data( $options->stream );
					$path = isset( $meta['uri'] ) ? (string) $meta['uri'] : '';
					fclose( $options->stream ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Handle opened by the caller with fopen().
				}

				$zip = null;
				if ( '' !== $path && class_exists( 'ZipArchive' ) ) {
					$zip = new \ZipArchive();
					if ( true !== $zip->open( $path, \ZipArchive::CREATE | \ZipArchive::OVERWRITE ) ) {
						$zip = null;
					}
				}

				// Without a zip writer the caller would send the empty file it opened as the
				// download. Stop with an error instead, and remove the temporary download folder.
				if ( null === $zip ) {
					$temp_dir = '' !== $path ? dirname( $path ) : '';

					if (
						'' !== $temp_dir &&
						false !== strpos( wp_basename( $temp_dir ), '-download-folder-' ) &&
						function_exists( 'bp_document_remove_temp_directory' )
					) {
						bp_document_remove_temp_directory( $temp_dir );
					} elseif ( '' !== $path && file_exists( $path ) && 0 === filesize( $path ) ) {
						wp_delete_file( $path );
					}

					wp_die(
						esc_html__( 'The folder could not be downloaded because the PHP Zip extension is not available on this server. Update BuddyBoss Add-ons, or ask your web host to enable the PHP Zip extension.', 'buddyboss-community-social-network-groups-forums' ),
						esc_html__( 'Download failed', 'buddyboss-community-social-network-groups-forums' ),
						array( 'response' => 500 )
					);
				}

				return new class( $zip ) {

					/**
					 * Zip archive, or null when it could not be opened.
					 *
					 * @var \ZipArchive|null
					 */
					private $zip;

					/**
					 * Constructor.
					 *
					 * @param \ZipArchive|null $zip Zip archive.
					 */
					public function __construct( $zip ) {
						$this->zip = $zip;
					}

					/**
					 * Add a file from a string; an empty string adds a directory.
					 *
					 * @param string $name Path inside the zip.
					 * @param string $data File contents.
					 */
					public function addFile( $name, $data ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.MethodNameInvalid -- Name of the replaced library.
						if ( ! $this->zip ) {
							return;
						}

						if ( '' === (string) $data ) {
							$this->zip->addEmptyDir( $name );
						} else {
							$this->zip->addFromString( $name, $data );
						}
					}

					/**
					 * Add a file from disk.
					 *
					 * @param string $name Path inside the zip.
					 * @param string $path File on disk.
					 */
					public function addFileFromPath( $name, $path ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.MethodNameInvalid -- Name of the replaced library.
						if ( $this->zip ) {
							$this->zip->addFile( $path, $name );
						}
					}

					/**
					 * Write the zip.
					 */
					public function finish() {
						if ( $this->zip ) {
							$this->zip->close();
							$this->zip = null;
						}
					}
				};
			}
		};
	}

	/**
	 * FFmpeg helper with the methods older Add-ons builds call.
	 *
	 * The create methods throw, which those builds catch and treat as
	 * "FFmpeg is not available".
	 *
	 * @since BuddyBoss 2.6.30
	 * @since BuddyBoss 3.8.3 No longer returns the php-ffmpeg library.
	 *
	 * @return object
	 */
	public function ffmpeg_instance() {
		return new class() {

			/**
			 * Any library call: not available.
			 *
			 * @since BuddyBoss 3.8.3
			 *
			 * @throws \Exception Always.
			 *
			 * @param string $name      Method name.
			 * @param array  $arguments Method arguments.
			 */
			public function __call( $name, $arguments ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- Magic method signature.
				throw new \Exception( esc_html__( 'Update BuddyBoss Add-ons to generate video thumbnails.', 'buddyboss-community-social-network-groups-forums' ) );
			}
		};
	}
}
