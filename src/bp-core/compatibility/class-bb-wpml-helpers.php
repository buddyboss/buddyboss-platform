<?php
/**
 * Helper class for the third party plugins WPML
 *
 * @package BuddyBoss
 *
 * @since BuddyBoss 2.0.6
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'BB_WPML_Helpers' ) ) {

	/**
	 * BB_WPML_Helpers Class
	 *
	 * This class handles compatibility code for third party plugins used in conjunction with Platform
	 */
	class BB_WPML_Helpers {

		/**
		 * The single instance of the class.
		 *
		 * @var self
		 */
		private static $instance = null;

		/**
		 * Default-language page IDs of the pages being deleted, keyed by the deleted page ID.
		 *
		 * WPML removes a translation's language data on 'delete_post' before Platform's
		 * handler runs, so the default-language ID is read on 'before_delete_post'.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @var array
		 */
		private $deleting_page_default_ids = array();

		/**
		 * BB_WPML_Helpers constructor.
		 */
		public function __construct() {

			$this->compatibility_init();
		}

		/**
		 * Get the instance of this class.
		 *
		 * @return Controller|null
		 */
		public static function instance() {

			if ( null === self::$instance ) {
				$class_name     = __CLASS__;
				self::$instance = new $class_name();
			}

			return self::$instance;
		}

		/**
		 * Register the compatibility hooks for the plugin.
		 */
		public function compatibility_init() {
			add_action( 'wp_loaded', array( $this, 'remove_filter_for_the_content' ) );
			add_action( 'parse_query', array( $this, 'bp_core_fix_wpml_redirection' ), 5 );

			add_filter( 'bp_core_get_root_domain', array( $this, 'bp_core_wpml_fix_get_root_domain' ) );
			add_filter( 'bp_core_get_directory_page_ids', array( $this, 'bb_core_get_wpml_directory_page_ids' ), 10, 1 );
			add_filter( 'pre_update_option_bp-pages', array( $this, 'bb_core_save_wpml_default_directory_page_ids' ), 10, 1 );
			add_action( 'before_delete_post', array( $this, 'bb_core_record_deleting_page_default_id' ), 10, 1 );
			add_action( 'deleted_post', array( $this, 'bb_core_forget_deleting_page_default_id' ), 10, 1 );
			add_filter( 'bb_core_get_directory_page_stored_id', array( $this, 'bb_core_get_deleting_page_default_id' ), 10, 1 );
			add_filter( 'bb_core_directory_pages_cache_key', array( $this, 'bb_core_wpml_directory_pages_cache_key' ), 10, 1 );

			add_filter( 'bp_profile_search_main_form', array( $this, 'bb_profile_search_main_form' ) );

			// Forum/Topic.
			add_filter( 'bbp_after_has_topics_parse_args', array( $this, 'bb_wpml_member_profile_topic_reply' ) );
			add_filter( 'bbp_after_has_replies_parse_args', array( $this, 'bb_wpml_member_profile_topic_reply' ) );

			// Fix incorrect search results for Global Search for translated/non-translated posts.
			add_filter( 'Bp_Search_Posts_sql', array( $this, 'bb_wpml_search_posts_sql' ), 10, 2 );
			add_filter( 'BP_Search_CPT_sql', array( $this, 'bb_wpml_search_posts_sql' ), 10, 2 );

			add_action( 'bb_get_the_profile_field_options_select_html', array( $this, 'bb_wpml_profile_field_options_order' ), 10, 2 );

			// Translate the Gender field's displayed value on the profile view page.
			// The "BuddyPress Multilingual" bridge plugin translates radio/selectbox/checkbox/
			// multiselectbox option values on view via `bp_get_the_profile_field_value`, but its
			// switch statement has no `gender` case, so the Gender field silently falls through
			// untranslated there (it is translated correctly in the edit-screen dropdown, via the
			// separate `bp_get_the_profile_field_options_select_gender` filter that plugin also hooks).
			add_filter( 'bp_get_the_profile_field_value', array( $this, 'bb_wpml_translate_gender_field_value' ), 9, 3 );

			add_filter( 'bp_groups_get_where_conditions', array( $this, 'bb_wpml_groups_dir_search_where_conditions' ), 10, 2 );
			add_filter( 'bp_group_search_where_conditions', array( $this, 'bb_wpml_groups_search_global_where_conditions' ), 10, 2 );

			// Prevent activity creation for WPML translated posts.
			add_filter( 'bp_init', array( $this, 'bb_prevent_translated_post_activities' ) );

			// Handle WPML language change for block editor.
			add_action( 'pre_post_update', array( $this, 'bb_capture_original_language' ), 10, 2 );
			add_action( 'post_updated', array( $this, 'bb_handle_wpml_language_change' ), 10, 3 );

			// Handle WPML language switch action from wpml(eg classic editor meta box).
			add_action( 'wp_ajax_wpml_switch_post_language', array( $this, 'bb_handle_wpml_switch_post_language' ), 9 );
		}

		/**
		 * Remove the_content filter for WPML. This filter is added inside a class which has no/untraceable instances
		 * So we will loop $wp_filters and remove it from there and only for the Group & Member profile page.
		 * This filter is added inside this class: WPML_Fix_Links_In_Display_As_Translated_Content and mothod name: fix_fallback_links.
		 *
		 * @since BuddyBoss 2.0.6
		 */
		public function remove_filter_for_the_content() {
			global $wp_filter;

			if ( bp_is_user() || bp_is_group() ) {

				if ( isset( $wp_filter['the_content'] ) && isset( $wp_filter['the_content'][99] ) ) {
					// New filters array.
					$new_filters = array();
					// Loop through 'the_content' filters which has priority 99.
					foreach ( $wp_filter['the_content'][99] as $key => $value ) {
						// Find the exact filter and remove it from array.
						if (
							strpos( $key, 'fix_fallback_links' ) !== false &&
							isset( $value['function'][0] ) &&
							$value['function'][0] instanceof WPML_Fix_Links_In_Display_As_Translated_Content
						) {
							continue;
						}
						$new_filters[ $key ] = $value;
					}

					$wp_filter['the_content'][99] = $new_filters;
				}
			}
		}

		/**
		 * Add fix for WPML redirect issue
		 *
		 * @since BuddyBoss 1.4.0
		 *
		 * @param array $q Array of Query Params.
		 *
		 * @return array
		 */
		public function bp_core_fix_wpml_redirection( $q ) {
			if (
				! defined( 'DOING_AJAX' )
				&& ! bp_is_blog_page()
				&& (bool) $q->get( 'page_id' ) === false
				&& (bool) $q->get( 'pagename' ) === true
			) {
				$bp_current_component = bp_current_component();
				$bp_pages             = bp_core_get_directory_pages();

				if ( 'photos' === $bp_current_component && isset( $bp_pages->media->id ) ) {
					$q->set( 'page_id', $bp_pages->media->id );
				} elseif ( 'forums' === $bp_current_component && isset( $bp_pages->members->id ) ) {
					$q->set( 'page_id', $bp_pages->members->id );
				} elseif ( 'groups' === $bp_current_component && isset( $bp_pages->groups->id ) ) {
					$q->set( 'page_id', $bp_pages->groups->id );
				} elseif ( 'documents' === $bp_current_component && isset( $bp_pages->document->id ) ) {
					$q->set( 'page_id', $bp_pages->document->id );
				} elseif ( 'videos' === $bp_current_component && isset( $bp_pages->video->id ) ) {
					$q->set( 'page_id', $bp_pages->video->id );
				} elseif ( 'activity' === $bp_current_component && isset( $bp_pages->activity->id ) ) {
					$q->set( 'page_id', $bp_pages->activity->id );
				} else {
					$page_id = apply_filters( 'bpml_redirection_page_id', null, $bp_current_component, $bp_pages );
					if ( $page_id ) {
						$q->set( 'page_id', $page_id );
					}
				}
			}

			return $q;
		}

		/**
		 * Fix for url with wpml.
		 *
		 * @since BuddyBoss 1.2.6
		 *
		 * @param string $url URL.
		 *
		 * @return string
		 */
		public function bp_core_wpml_fix_get_root_domain( $url ) {
			return untrailingslashit( $url );
		}

		/**
		 * Update BP Core pages with WPML if available otherwise return original IDs.
		 *
		 * @since BuddyBoss 2.1.0
		 *
		 * @param array $page_ids BP Core pages ID.
		 *
		 * @return array
		 */
		public function bb_core_get_wpml_directory_page_ids( $page_ids ) {
			// Loop through pages.
			foreach ( $page_ids as $component_name => $page_id ) {
				$page_ids[ $component_name ] = apply_filters( 'wpml_object_id', $page_id, get_post_type( $page_id ), true );
			}

			return $page_ids;
		}

		/**
		 * Keep the stored BP Core pages in the default language, so a translated page ID is never saved.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param array $page_ids BP Core pages ID about to be saved.
		 *
		 * @return array
		 */
		public function bb_core_save_wpml_default_directory_page_ids( $page_ids ) {
			if ( ! is_array( $page_ids ) ) {
				return $page_ids;
			}

			foreach ( $page_ids as $component_name => $page_id ) {
				if ( empty( $page_id ) ) {
					continue;
				}

				$default_page_id = $this->bb_core_get_wpml_default_page_id( $page_id );

				if ( (int) $default_page_id !== (int) $page_id ) {
					$page_ids[ $component_name ] = $default_page_id;
				}
			}

			return $page_ids;
		}

		/**
		 * Get the ID of the default-language version of a page.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param int $page_id Page ID.
		 *
		 * @return int The default-language page ID, or the given ID when there is none.
		 */
		public function bb_core_get_wpml_default_page_id( $page_id ) {
			$page_id          = (int) $page_id;
			$default_language = apply_filters( 'wpml_default_language', null );

			if ( empty( $default_language ) || empty( $page_id ) ) {
				return $page_id;
			}

			$default_page_id = (int) apply_filters( 'wpml_object_id', $page_id, get_post_type( $page_id ), true, $default_language );

			return ! empty( $default_page_id ) ? $default_page_id : $page_id;
		}

		/**
		 * Record the default-language ID of a page before it is deleted.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param int $post_id ID of the post being deleted.
		 */
		public function bb_core_record_deleting_page_default_id( $post_id ) {
			$post_id = (int) $post_id;

			// Directory pages are pages; skip every other post type.
			if ( empty( $post_id ) || 'page' !== get_post_type( $post_id ) ) {
				return;
			}

			$this->deleting_page_default_ids[ $post_id ] = $this->bb_core_get_wpml_default_page_id( $post_id );
		}

		/**
		 * Forget the recorded default-language ID once a page is deleted.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param int $post_id ID of the deleted post.
		 */
		public function bb_core_forget_deleting_page_default_id( $post_id ) {
			unset( $this->deleting_page_default_ids[ (int) $post_id ] );
		}

		/**
		 * Get the default-language ID of a page that is being deleted.
		 *
		 * Uses the ID recorded on 'before_delete_post', because WPML has already removed
		 * the translation's language data when 'delete_post' reaches Platform.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param int $post_id ID of the post being deleted.
		 *
		 * @return int The default-language page ID, or the given ID when there is none.
		 */
		public function bb_core_get_deleting_page_default_id( $post_id ) {
			$post_id = (int) $post_id;

			if ( isset( $this->deleting_page_default_ids[ $post_id ] ) ) {
				$default_page_id = (int) $this->deleting_page_default_ids[ $post_id ];
				unset( $this->deleting_page_default_ids[ $post_id ] );

				return $default_page_id;
			}

			return $this->bb_core_get_wpml_default_page_id( $post_id );
		}

		/**
		 * Keep one directory_pages cache entry per language, as the cached pages are translated.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param string $cache_key Cache key in the 'bp_pages' cache group.
		 *
		 * @return string
		 */
		public function bb_core_wpml_directory_pages_cache_key( $cache_key ) {
			$current_language = apply_filters( 'wpml_current_language', null );

			if ( empty( $current_language ) || ! is_string( $current_language ) ) {
				return $cache_key;
			}

			// The incrementor is reset by bb_core_clear_directory_pages_cache(), which clears every language at once.
			return $cache_key . '_' . sanitize_key( $current_language ) . '_' . md5( bp_core_get_incrementor( 'bp_pages' ) );
		}

		/**
		 * Added support for the profile search translatable.
		 *
		 * @since BuddyBoss 2.4.60
		 *
		 * @param int $post_id Profile search post id.
		 *
		 * @return int
		 */
		public function bb_profile_search_main_form( $post_id ) {
			global $sitepress;
			if ( $sitepress->is_translated_post_type( 'bp_ps_form' ) ) {
				$args = array(
					'post_type'        => 'bp_ps_form',
					'post_status'      => 'publish',
					'numberposts'      => 1,
					'fields'           => 'ids',
					'suppress_filters' => false,
					'lang'             => ICL_LANGUAGE_CODE, // Get the current language code.
				);

				$profile_query = get_posts( $args );
				if ( ! empty( $profile_query ) ) {
					return current( $profile_query );
				}
			}

			return $post_id;
		}

		/**
		 * Adjusts the query arguments for member profile topic replies when using WPML.
		 * If WPML plugin is active and the query arguments include 'post_parent' set to 'any',
		 * this function adjusts it to an empty string to ensure correct filtering.
		 *
		 * @since BuddyBoss 2.5.70
		 *
		 * @param array $r The query arguments.
		 *
		 * @return array Modified query arguments.
		 */
		public function bb_wpml_member_profile_topic_reply( $r ) {
			if ( class_exists( 'Sitepress' ) && isset( $r['post_parent'] ) && 'any' === $r['post_parent'] ) {
				$r['post_parent'] = '';
			}

			return $r;
		}

		/**
		 * Remove WPML post__in filter to allow parent translated post as well if the post is not translatable.
		 *
		 * @since BuddyBoss 2.6.00
		 *
		 * @param WP_Query $q Query for parsing WP QUERY.
		 *
		 * @return WP_Query $q Returns modified Query.
		 */
		public function bb_remove_wpml_post_parse_query( $q ) {
			if ( isset( $q->query_vars['post__in'] ) ) {
				unset( $q->query_vars['post__in'] );
			}

			return $q;
		}

		/**
		 * Add fix for WPML post count issue in Global Search.
		 *
		 * @since BuddyBoss 2.6.00
		 *
		 * @param string $sql_query String of the SQL query to filter.
		 * @param array  $args      Arguments of the filter to get the post_type.
		 *
		 * @return string $sql_query String of the SQL query to filter.
		 */
		public function bb_wpml_search_posts_sql( $sql_query, $args ) {
			global $sitepress;

			if (
				defined( 'ICL_LANGUAGE_CODE' ) &&
				$sitepress->is_translated_post_type( $args['post_type'] )
			) {
				global $wpdb;

				$sql_query .= " AND EXISTS (
						SELECT 1
						FROM {$wpdb->prefix}icl_translations t
						WHERE t.element_type = CONCAT('post_', %s)
						AND t.language_code = %s
						AND t.element_id = p.ID
					)";

				$sql_query = $wpdb->prepare( $sql_query, $args['post_type'], ICL_LANGUAGE_CODE );
			} else {
				add_filter( 'wpml_post_parse_query', array( $this, 'bb_remove_wpml_post_parse_query' ) );
			}

			return $sql_query;
		}

		/**
		 * Sort the xprofile field options alphabetically according to the current language.
		 * Reference: https://wpml.org/errata/buddyboss-alphabetical-sorting-issue-for-translated-taxonomy-fields-in-frontend/
		 *
		 * @since 2.7.40
		 * @since BuddyBoss 3.8.3 Sort on English pages when English is not the default language.
		 * @since BuddyBoss [BBVERSION] Sort by the alphabet of the current language and keep the empty option first.
		 *
		 * @param string $html      The HTML output of the field.
		 * @param object $field_obj The field object.
		 *
		 * @return string $html The sorted HTML output of the field.
		 */
		public function bb_wpml_profile_field_options_order( $html, $field_obj ) {
			$current_lang = apply_filters( 'wpml_current_language', null );
			$default_lang = apply_filters( 'wpml_default_language', null );

			/*
			 * Skip only an English page on an English default site. WPML registers the option
			 * strings as English unless the admin changes it, so the default language page can
			 * also show translated options and needs the sort.
			 */
			if ( class_exists( 'Sitepress' ) && ! ( 'en' === $current_lang && 'en' === $default_lang ) ) {
				$order_by = ! empty( $field_obj->order_by ) ? $field_obj->order_by : 'asc';

				if ( 'custom' === $order_by ) {
					return $html;
				}

				preg_match_all( '/<option(.*?)>(.*?)<\/option>/s', $html, $matches, PREG_SET_ORDER );

				$options     = array();
				$placeholder = array();
				foreach ( $matches as $match ) {
					$option = array(
						'full'       => $match[0],
						'attributes' => $match[1],
						'text'       => $match[2],
					);

					// The empty "----" option is not part of the list to sort; it always comes first.
					if ( empty( $placeholder ) && preg_match( '/\svalue=(""|\'\')/', $match[1] ) ) {
						$placeholder[] = $option;
					} else {
						$options[] = $option;
					}
				}

				$sorted = array();
				foreach ( $this->bb_wpml_sort_labels( wp_list_pluck( $options, 'text' ) ) as $index => $label ) {
					$sorted[] = $options[ $index ];
				}

				if ( 'desc' === $order_by ) {
					$sorted = array_reverse( $sorted );
				}

				// Rebuild the HTML string.
				$sorted_options = '';
				foreach ( array_merge( $placeholder, $sorted ) as $option ) {
					$sorted_options .= sprintf( '<option%s>%s</option>', $option['attributes'], $option['text'] );
				}

				$html = $sorted_options;
			}

			return $html;
		}

		/**
		 * Sort labels in the alphabetical order of the current language.
		 *
		 * Uses the intl extension when it is available. Without it, accents and case are ignored, so
		 * "Écosse" sorts under E, except in languages where accented letters are letters of their own.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param array $labels Escaped labels.
		 *
		 * @return array The labels in ascending order, with their keys kept.
		 */
		private function bb_wpml_sort_labels( $labels ) {
			$locale = get_locale();

			foreach ( $labels as $key => $label ) {
				$labels[ $key ] = html_entity_decode( $label, ENT_QUOTES, 'UTF-8' );
			}

			// The collator returns false and keeps the order when a label is not valid UTF-8.
			$collator = $this->bb_wpml_get_collator( $locale );
			if ( $collator && $collator->asort( $labels, Collator::SORT_STRING ) ) {
				return $labels;
			}

			// These alphabets have letters such as "Å" or "Ö" after Z, where the byte order already puts them.
			$keep_accents = in_array( strtok( $locale, '_' ), array( 'sv', 'da', 'nb', 'nn', 'fi', 'et', 'is' ), true );

			// The fixed locale keeps "Ä" under A in German, where WordPress would turn it into "Ae".
			$sort_keys = array();
			foreach ( $labels as $key => $label ) {
				$sort_keys[ $key ] = $keep_accents ? $label : remove_accents( $label, 'en_US' );
			}

			uksort(
				$labels,
				function ( $a, $b ) use ( $labels, $sort_keys ) {
					$result = strcasecmp( $sort_keys[ $a ], $sort_keys[ $b ] );

					return 0 !== $result ? $result : strcmp( $labels[ $a ], $labels[ $b ] );
				}
			);

			return $labels;
		}

		/**
		 * Get the collator that knows the alphabetical order of a locale.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param string $locale Locale code, for example fr_FR.
		 *
		 * @return Collator|null Null when the intl extension is missing or refuses the locale.
		 */
		protected function bb_wpml_get_collator( $locale ) {
			// A polyfill can define the class without the extension, and accepts only English.
			return extension_loaded( 'intl' ) ? Collator::create( $locale ) : null;
		}

		/**
		 * Translate the Gender field's displayed value on the profile view page.
		 *
		 * The "BuddyPress Multilingual" bridge plugin (`class.xprofile.php`,
		 * `translate_value_profile_view()`) already translates radio/selectbox/checkbox/
		 * multiselectbox option values via this same filter, but its switch statement has
		 * no `gender` case, so a Gender field's value is returned untranslated here even
		 * though the option label is registered in WPML String Translation.
		 *
		 * Runs at priority 9, like the bridge, so the value is still unwrapped (before
		 * `wpautop` at 10). The label is resolved the same way the bridge does it: the
		 * option is matched by its original label and looked up through the
		 * `wpml_translate_single_string` API under the bridge's own string name. Once the
		 * bridge adds a `gender` case, the original label is no longer in the value, so
		 * this becomes a no-op.
		 *
		 * @since BuddyBoss 3.8.0
		 *
		 * @param string $value      The field value to display.
		 * @param string $field_type The type of the field.
		 * @param int    $field_id   ID of the field being rendered.
		 *
		 * @return string The value with the option label translated, if a translation exists.
		 */
		public function bb_wpml_translate_gender_field_value( $value, $field_type, $field_id = 0 ) {
			if ( 'gender' !== $field_type || empty( $value ) || empty( $field_id ) || ! function_exists( 'bpml_sanitize_string_name' ) ) {
				return $value;
			}

			$field = xprofile_get_field( (int) $field_id );
			if ( empty( $field->id ) ) {
				return $value;
			}

			// The stored label; $value may already be escaped or wrapped in a search link.
			$raw_value = ( isset( $GLOBALS['field']->id, $GLOBALS['field']->data->value ) && (int) $GLOBALS['field']->id === (int) $field_id )
				? $GLOBALS['field']->data->value
				: $value;

			foreach ( (array) $field->get_children() as $option ) {
				if ( empty( $option->name ) || $option->name !== $raw_value ) {
					continue;
				}

				// Same string name and context the bridge registers for each option label.
				$string_name = sprintf( "profile field %d - option '%s' name", (int) $field_id, bpml_sanitize_string_name( $option->name, 30 ) );
				$translated  = stripslashes( apply_filters( 'wpml_translate_single_string', $option->name, 'Buddypress Multilingual', $string_name ) );

				if ( '' === $translated || $translated === $option->name ) {
					break;
				}

				$translated = esc_html( $translated );

				// Expected format is a search link: If another filter wrapped the value in a link, only change the link text.
				foreach ( array_unique( array( esc_html( $option->name ), $option->name ) ) as $label ) {
					$linked = str_replace( ">{$label}</a>", ">{$translated}</a>", $value, $count );
					if ( $count ) {
						return $linked;
					}

					// Plain text value.
					if ( $value === $label ) {
						return $translated;
					}
				}

				break;
			}

			return $value;
		}

		/**
		 * Retrieves the original name of a group whose translated name matches the search term.
		 *
		 * @since BuddyBoss 2.8.10
		 * @deprecated BuddyBoss 3.8.3 Use bb_get_wpml_translated_group_ids(), which returns every match.
		 *
		 * @param string $search_term The original search term.
		 *
		 * @return string|false The original group name if found, otherwise false.
		 */
		public static function bb_get_wpml_translated_group_name( $search_term ) {
			$group_ids = self::bb_get_wpml_translated_group_ids( $search_term );

			if ( empty( $group_ids ) || ! bp_is_active( 'groups' ) ) {
				return false;
			}

			$group = groups_get_group( $group_ids[0] );

			return ! empty( $group->name ) ? $group->name : false;
		}

		/**
		 * Retrieves the ids of the groups whose translated name matches the search term.
		 *
		 * Only the group name strings are read ("Group #<id> name"), so other translated
		 * strings containing the term cannot hide a group.
		 *
		 * @since BuddyBoss 3.8.3
		 *
		 * @param string $search_term The search term.
		 *
		 * @return int[] Group ids, empty when nothing matches.
		 */
		public static function bb_get_wpml_translated_group_ids( $search_term ) {
			if ( ! class_exists( 'Sitepress' ) || ! defined( 'ICL_LANGUAGE_CODE' ) || ! is_string( $search_term ) || '' === trim( $search_term ) ) {
				return array();
			}

			global $wpdb;

			$string_names = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT s.name
						FROM {$wpdb->prefix}icl_string_translations st
						JOIN {$wpdb->prefix}icl_strings s ON st.string_id = s.id
						WHERE s.context = %s
						AND s.name LIKE %s
						AND st.value LIKE %s
						AND st.language = %s",
					'Buddypress Multilingual',
					'Group #% name',
					'%' . $wpdb->esc_like( $search_term ) . '%',
					ICL_LANGUAGE_CODE
				)
			);

			$group_ids = array();
			foreach ( (array) $string_names as $string_name ) {
				if ( preg_match( '/^Group #(\d+) name$/', $string_name, $matches ) ) {
					$group_ids[] = (int) $matches[1];
				}
			}

			return array_values( array_unique( array_filter( $group_ids ) ) );
		}

		/**
		 * Adds the groups whose translated name matches the search term to the
		 * groups directory search.
		 *
		 * @param array $where The existing WHERE conditions.
		 * @param array $r     The search query arguments.
		 *
		 * @return array Modified WHERE conditions.
		 */
		public function bb_wpml_groups_dir_search_where_conditions( $where, $r ) {
			if ( empty( $r['search_terms'] ) || empty( $where['search'] ) ) {
				return $where;
			}

			$group_ids = self::bb_get_wpml_translated_group_ids( $r['search_terms'] );

			if ( ! empty( $group_ids ) ) {
				$where['search'] = '(' . $where['search'] . ' OR g.id IN (' . implode( ',', $group_ids ) . '))';
			}

			return $where;
		}

		/**
		 * Adds the groups whose translated name matches the search term to the
		 * network (global) search.
		 *
		 * @since BuddyBoss 3.8.3
		 *
		 * @param array  $where_conditions The WHERE conditions of the group search query.
		 * @param string $search_term      The search term.
		 *
		 * @return array Modified WHERE conditions.
		 */
		public function bb_wpml_groups_search_global_where_conditions( $where_conditions, $search_term ) {
			$name_search = '( g.name LIKE %s OR g.description LIKE %s )';

			if ( empty( $where_conditions['search_query'] ) || false === strpos( $where_conditions['search_query'], $name_search ) ) {
				return $where_conditions;
			}

			// The search term is HTML-encoded by the search component.
			$group_ids = self::bb_get_wpml_translated_group_ids( wp_specialchars_decode( $search_term, ENT_QUOTES ) );

			if ( ! empty( $group_ids ) ) {
				$where_conditions['search_query'] = str_replace(
					$name_search,
					'( g.name LIKE %s OR g.description LIKE %s OR g.id IN (' . implode( ',', $group_ids ) . ') )',
					$where_conditions['search_query']
				);
			}

			return $where_conditions;
		}

		/**
		 * Modifies the SQL query for searching BuddyPress groups.
		 *
		 * @deprecated BuddyBoss 3.8.3 Replaced by bb_wpml_groups_search_global_where_conditions().
		 *
		 * @param string $sql_query The original SQL query.
		 * @param array  $args      The search query arguments.
		 *
		 * @return string The unchanged SQL query.
		 */
		public function bb_wpml_groups_search_global_sql( $sql_query, $args ) {
			return $sql_query;
		}

		/**
		 * Prevents activity creation for WPML translated posts.
		 *
		 * @since BuddyBoss 2.8.80
		 */
		public function bb_prevent_translated_post_activities() {
			if ( ! bp_is_active( 'activity' ) ) {
				return;
			}

			// Store POST data early.
			if ( ! empty( $_POST['data']['icl_post_language'] ) && ! empty( $_POST['data']['wp-refresh-post-lock']['post_id'] ) ) { //phpcs:ignore
				set_transient( 'bb_wpml_posted_icl_post_language_' . intval( wp_unslash( $_POST['data']['wp-refresh-post-lock']['post_id'] ) ), sanitize_text_field( wp_unslash( $_POST['data']['icl_post_language'] ) ), 10 ); //phpcs:ignore
			}

			// Get all post types.
			$post_types = get_post_types( array( 'public' => true ), 'names' );
			if ( ! empty( $post_types ) ) {
				foreach ( $post_types as $post_type ) {
					add_filter( "bp_activity_{$post_type}_pre_publish", array( $this, 'bb_check_if_wpml_translation' ), 10, 4 );
				}
			}
		}

		/**
		 * Check if the post is a WPML translation and prevent activity creation if it is.
		 *
		 * @since BuddyBoss 2.8.80
		 *
		 * @param bool $return  Whether the post should be published to activity.
		 * @param int  $blog_id ID of the current site.
		 * @param int  $post_id ID of the current post being published.
		 * @param int  $user_id ID of the current user or post author.
		 *
		 * @return bool False if it's a translation, otherwise the original value.
		 */
		public function bb_check_if_wpml_translation( $return, $blog_id, $post_id, $user_id ) {
			global $wpdb, $sitepress;
			$post_id = (int) $post_id;

			// Continue only if WPML is active and we have the necessary components.
			if ( ! defined( 'ICL_SITEPRESS_VERSION' ) || ! $sitepress || empty( $post_id ) ) {
				return $return;
			}

			$default_lang = apply_filters( 'wpml_default_language', null );
			if ( empty( $default_lang ) ) {
				return $return;
			}

			// Get current language - if it's not the default language, we don't want to create an activity.
			$current_language = apply_filters( 'wpml_current_language', null );

			// Get the language from the transient if it exists for admin screens.
			if ( get_transient( 'bb_wpml_posted_icl_post_language_' . $post_id ) ) {
				$current_language = get_transient( 'bb_wpml_posted_icl_post_language_' . $post_id );
				delete_transient( 'bb_wpml_posted_icl_post_language_' . $post_id );
			}

			if ( ! empty( $current_language ) && $current_language !== $default_lang ) {
				return false;
			}

			// Not identified as a translation.
			return $return;
		}

		/**
		 * Capture the original old language of a post before update.
		 *
		 * @since BuddyBoss 2.8.80
		 *
		 * @param int   $post_id Post ID.
		 * @param array $data    Array of unslashed post data.
		 */
		public function bb_capture_original_language( $post_id, $data ) {
			if (
				empty( $_POST['icl_post_language'] ) || // phpcs:ignore
				( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) ||
				wp_is_post_revision( $post_id ) ||
				! defined( 'ICL_SITEPRESS_VERSION' )
			) {
				return;
			}

			// Get original language.
			$language_info = apply_filters( 'wpml_post_language_details', null, $post_id );
			if ( ! empty( $language_info['language_code'] ) ) {
				// Store the original language temporarily for later comparison.
				set_transient( 'bb_wpml_original_old_db_language_' . $post_id, $language_info['language_code'], 5 * MINUTE_IN_SECONDS );
			}
		}

		/**
		 * Process WPML language change after post has been updated.
		 *
		 * @since BuddyBoss 2.8.80
		 *
		 * @param int     $post_id      Post ID.
		 * @param WP_Post $post_after   Post object following the update.
		 * @param WP_Post $post_before  Post object before the update.
		 */
		public function bb_handle_wpml_language_change( $post_id, $post_after, $post_before ) {
			if (
				empty( $_POST['icl_post_language'] ) || // phpcs:ignore.
				( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) ||
				wp_is_post_revision( $post_id ) ||
				! defined( 'ICL_SITEPRESS_VERSION' )
			) {
				return;
			}

			// This WPML shim is loaded by bp-incompatible-plugins-helper.php
			// based on `class_exists( 'SitePress' )`, NOT on BP component
			// state. When activity is deactivated via Settings 2.0, the
			// `bp_activity_*` helpers are undefined — bail rather than
			// fatalling on every `post_updated` while WPML is installed.
			if ( ! bp_is_active( 'activity' ) ) {
				return;
			}

			$default_lang = apply_filters( 'wpml_default_language', null );
			if ( empty( $default_lang ) ) {
				return;
			}

			// Get original old db language from our transient.
			$old_language = get_transient( 'bb_wpml_original_old_db_language_' . $post_id );
			if ( ! empty( $_POST['icl_post_language'] ) ) { //phpcs:ignore
				$current_language = sanitize_text_field( wp_unslash( $_POST['icl_post_language'] ) ); //phpcs:ignore
			}

			// Delete activities only when changing from default language to non-default language.
			if (
				! empty( $old_language ) &&
				! empty( $current_language ) &&
				$old_language === $default_lang &&
				$current_language !== $default_lang
			) {
				// Get the post type tracking args.
				$activity_post_object = bp_activity_get_post_type_tracking_args( get_post_type( $post_id ) );
				if ( ! empty( $activity_post_object->action_id ) ) {
					// Delete the activity.
					bp_activity_delete(
						array(
							'component'         => $activity_post_object->component_id,
							'item_id'           => get_current_blog_id(),
							'secondary_item_id' => $post_id,
							'type'              => $activity_post_object->action_id,
						)
					);
				}
			}

			// Clean up transients.
			delete_transient( 'bb_wpml_original_old_db_language_' . $post_id );
			delete_transient( 'bb_wpml_posted_icl_post_language_' . $post_id );
		}


		/**
		 * Ajax handler for switching the language of a post in WPML
		 *
		 * @since BuddyBoss 2.8.80
		 */
		public function bb_handle_wpml_switch_post_language() {
			if ( ! defined( 'ICL_SITEPRESS_VERSION' ) || ! class_exists( 'WPML_Post_Edit_Ajax' ) ) {
				return;
			}

			// See note on `bb_handle_wpml_language_change()` above — this
			// AJAX handler is registered when WPML is installed, but its
			// body relies on the activity component being active.
			if ( ! bp_is_active( 'activity' ) ) {
				return;
			}

			$default_lang = apply_filters( 'wpml_default_language', null );
			if ( empty( $default_lang ) ) {
				return;
			}

			if (
				empty( $_POST['nonce'] ) ||
				empty( $_POST['wpml_from'] ) ||
				empty( $_POST['wpml_to'] ) ||
				empty( $_POST['wpml_post_id'] )
			) {
				return;
			}

			$nonce = sanitize_text_field( wp_unslash( $_POST['nonce'] ) );
			if ( ! wp_verify_nonce( $nonce, WPML_Post_Edit_Ajax::AJAX_ACTION_SWITCH_POST_LANGUAGE ) ) {
				wp_send_json_error();
			}

			$from_lang = sanitize_text_field( wp_unslash( $_POST['wpml_from'] ) );
			$to_lang   = sanitize_text_field( wp_unslash( $_POST['wpml_to'] ) );
			$post_id   = intval( $_POST['wpml_post_id'] );

			if ( ! empty( $post_id ) ) {
				if ( ! empty( $to_lang ) && ! empty( $from_lang ) ) {
					$post_type = get_post_type( $post_id );
					if ( $from_lang === $default_lang && $to_lang !== $default_lang ) {
						// Get the post type tracking args.
						$activity_post_object = bp_activity_get_post_type_tracking_args( get_post_type( $post_id ) );
						if ( ! empty( $activity_post_object->action_id ) ) {
							// Delete the activity.
							bp_activity_delete(
								array(
									'component'         => $activity_post_object->component_id,
									'item_id'           => get_current_blog_id(),
									'secondary_item_id' => $post_id,
									'type'              => $activity_post_object->action_id,
								)
							);
						}
					} elseif ( $default_lang === $to_lang ) {
						if ( 'publish' === get_post_status( $post_id ) ) {

							if ( has_filter( "bp_activity_{$post_type}_pre_publish", array( $this, 'bb_check_if_wpml_translation' ) ) ) {
								remove_filter( "bp_activity_{$post_type}_pre_publish", array( $this, 'bb_check_if_wpml_translation' ), 10, 4 );
							}

							bp_activity_post_type_publish( $post_id, get_post( $post_id ) );

							if ( has_filter( "bp_activity_{$post_type}_pre_publish", array( $this, 'bb_check_if_wpml_translation' ) ) ) {
								add_filter( "bp_activity_{$post_type}_pre_publish", array( $this, 'bb_check_if_wpml_translation' ), 10, 4 );
							}
						}
					}
				}

				// Clean up transients.
				delete_transient( 'bb_wpml_original_old_db_language_' . $post_id );
				delete_transient( 'bb_wpml_posted_icl_post_language_' . $post_id );
			}
		}
	}

	BB_WPML_Helpers::instance();
}
