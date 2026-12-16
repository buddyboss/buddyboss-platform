/**
 * BuddyBoss Admin Settings 2.0 - Settings Form Component
 *
 * @package BuddyBoss\Core\Administration
 * @since BuddyBoss [BBVERSION]
 */

import { useState, useMemo, useEffect, useRef } from '@wordpress/element';
import {
	ToggleControl,
	TextControl,
	TextareaControl,
	SelectControl,
	RadioControl,
	CheckboxControl,
} from '@wordpress/components';
import { __ } from '@wordpress/i18n';
// @bbwt-com-start emotions
import {
	ReactionModeField,
	useReactionCallbacks,
	ReactionMigration,
	ReactionNotice,
	ReactionInfo,
	MigrationModal,
	MigrationWizardModal,
	ReactionButtonField,
} from './reaction';
// @bbwt-com-end emotions
import { decodeEntities } from '@wordpress/html-entities';
import { sanitizeHtml, safeUrl } from '../utils/sanitize';
import { ajaxFetch } from '../utils/ajax';
import { TopicListField } from './activity/topics/topic-list';
import { SharePlatformsField } from './activity/sharing';
import { SsoProvidersField } from './fields/SsoProvidersField';
import { ProfileTypeRedirectsField } from './fields/ProfileTypeRedirectsField';
import { AccessControlField } from './access-control/AccessControlField';
import { NotificationTypesField } from './notifications';
import { CheckboxListField } from './fields/CheckboxListField';
// @bbwt-com-start remote-upsell-features
import { AddonActivateButton } from './fields/AddonActivateButton';
// @bbwt-com-end remote-upsell-features
import { ImageRadioField } from './fields/ImageRadioField';
import { DimensionsField } from './fields/DimensionsField';
import { ConfirmToggleModal } from './modals/ConfirmToggleModal';
import { AsyncSelectField } from './fields/AsyncSelectField';
import { ExtensionListField } from './fields/ExtensionListField';
import { DocumentExtensionsField } from './fields/DocumentExtensionsField';
import { InputButtonField } from './fields/InputButtonField';
import { DomainRestrictionsField } from './fields/DomainRestrictionsField';
import { EmailRestrictionsField } from './fields/EmailRestrictionsField';
import { PasswordField } from './fields/PasswordField';
import { StatusCheckField } from './fields/StatusCheckField';
import { ImageUploadField } from './fields/ImageUploadField';
import { MediaPickerField } from './fields/MediaPickerField';
import { SortableToggleList } from './fields/SortableToggleList';
import { EditableLinkList } from './fields/EditableLinkList';
import { RecaptchaBypassField } from './recaptcha/RecaptchaBypassField';
import { VerifyPopupField } from './fields/VerifyPopupField';
import { SEOPreviewField } from './fields/SEOPreviewField';
import { SocialPreviewField } from './fields/SocialPreviewField';
import { TagsReferenceField } from './fields/TagsReferenceField';
import { ColorPickerField } from './fields/ColorPickerField';
import { useFetchOnChange } from '../hooks/useFetchOnChange';
import { evaluateConditional } from '../utils/conditional';

// Pinned options for the After Login / After Logout async selects on the
// Login Redirects panel. Listed in the same order as the legacy <select>
// (Default → Custom URL → ...pages) so the React render order matches the
// legacy admin pixel-for-pixel. Mirrors the per-row REDIRECT_STATIC_OPTIONS
// in components/fields/ProfileTypeRedirectsField.js:29 — kept inline rather
// than shared so the two surfaces (global redirects vs profile-type rows)
// can evolve independently.
var REDIRECT_STATIC_OPTIONS = [
	{ value: '', label: __( 'Default', 'buddyboss' ) },
	{ value: '0', label: __( 'Custom URL', 'buddyboss' ) },
];

/**
 * Create-Page button used inside the page-dropdown field variant.
 *
 * Pulled into its own component so it can hold in-flight state without
 * breaking the rules of hooks inside SettingsForm's field iterator.
 * Blocks double-submits and surfaces AJAX errors to the console instead of
 * silently swallowing them.
 *
 * @param {Object}   props
 * @param {Object}   props.field      Field descriptor (needs page_create_args).
 * @param {boolean}  props.disabled   Whether the parent field is disabled.
 * @param {Function} props.onCreated  Invoked as `onCreated(id, title)` with
 *                                    the created page ID (string) and its
 *                                    title — so callers can seed the dropdown
 *                                    label without a follow-up resolve AJAX.
 * @returns {JSX.Element} Create Page button.
 */
function PageCreateButton( { field, disabled, onCreated } ) {
	const [ isCreating, setIsCreating ] = useState( false );

	// Tracks whether the component is still mounted when the create AJAX
	// resolves. Without it, clicking Create Page and then navigating away
	// before the request returns leaves React with a setState call against
	// an unmounted instance — React 18 silences the warning but the work
	// is still wasted and can hide real bugs.
	const isMountedRef = useRef( true );
	useEffect( function () {
		return function () {
			isMountedRef.current = false;
		};
	}, [] );

	const handleClick = function () {
		if ( isCreating ) {
			return;
		}
		setIsCreating( true );
		ajaxFetch( field.page_create_args.action, {
			slug:  field.page_create_args.slug,
			label: field.page_create_args.label || '',
		} )
			.then( function ( response ) {
				if ( response && response.success && response.data && response.data.id ) {
					// Pass BOTH id and title up so the caller can seed the
					// dropdown's label without firing a separate label-resolve
					// AJAX — the create endpoint already returned the title.
					onCreated( String( response.data.id ), response.data.title || '' );
				}
			} )
			.catch( function ( err ) {
				// Log without throwing so the UI stays responsive — the
				// finally() block below re-enables the button regardless.
				if ( window && window.console && typeof window.console.warn === 'function' ) {
					window.console.warn( 'Create Page failed:', err );
				}
			} )
			.finally( function () {
				if ( isMountedRef.current ) {
					setIsCreating( false );
				}
			} );
	};

	return (
		<button
			type="button"
			className="bb-admin-settings-form__page-dropdown-create components-button is-secondary"
			disabled={ disabled || isCreating }
			onClick={ handleClick }
			// `aria-busy` signals the in-flight state to assistive tech.
			// `aria-disabled` is set explicitly because `disabled={true}` on
			// its own removes the button from the tab order on some AT
			// configurations — setting the ARIA attribute too makes the
			// "unavailable right now" state discoverable while keeping the
			// DOM node itself navigable if a keyboard user tabs onto it
			// mid-request. Paired with the visual "Creating…" label, this
			// is the standard WAI-ARIA busy-button affordance.
			aria-busy={ isCreating }
			aria-disabled={ disabled || isCreating }
		>
			{ isCreating ? __( 'Creating…', 'buddyboss' ) : __( 'Create Page', 'buddyboss' ) }
			<i className="bb-icons-rl-plus"></i>
		</button>
	);
}

/**
 * Settings Form Component (matching Figma settingsSection)
 *
 * @param {Object}   props                  Component props
 * @param {Array}    props.fields           Fields array
 * @param {Object}   props.values           Current field values
 * @param {Function} props.onChange         Change handler
 * @param {boolean}  props.disabled         When true, every field control
 *                                          rendered by the form is forced
 *                                          into its disabled state. Used by
 *                                          section-level `action: 'disable'`
 *                                          conditionals (e.g. OneSignal /
 *                                          reCAPTCHA "not connected") so
 *                                          the controls dim while the
 *                                          surrounding chrome (heading,
 *                                          description, labels) stays at
 *                                          full intensity.
 * @returns {JSX.Element} Settings form component
 */
export function SettingsForm({
	fields,
	values,
	onChange,
	// @bbwt-com-start remote-upsell-features
	// onProBadgeClick: badge click handler. onUpgradeClick: empty-state button
	// handler, called with the field when it carries an `upgrade_modal` payload.
	onProBadgeClick,
	onUpgradeClick,
	// @bbwt-com-end remote-upsell-features
	disabled: formDisabled = false,
}) {
	// @bbwt-com-start emotions
	// Use reaction callbacks hook for jQuery emotion picker integration
	const { defaultEmotionsRef } = useReactionCallbacks(onChange, values);
	// @bbwt-com-end emotions

	// Fetch-on-change: watches fields and triggers AJAX to refresh select options dynamically.
	const fetchOnChange = useFetchOnChange( fields, values );

	// Track which fetched defaultValue we have already applied per field, so we
	// only auto-apply once per AJAX response. Without this guard the effect
	// would re-apply the default whenever the user cleared the field, fighting
	// the user's input.
	const appliedFetchDefaultsRef = useRef( {} );

	// Labels for pages created via PageCreateButton in the current session,
	// keyed by field.name → `{ id: <created-page-id>, label: <title> }`.
	// Merged into `initialLabel` when rendering the field's AsyncSelectField
	// so the newly created page's title appears immediately — without firing
	// a separate `bb_admin_search_pages_list` resolve round-trip (the create
	// endpoint already returned the title).
	//
	// The entry is invalidated whenever the current field value no longer
	// matches the stored id. Without that guard, a user who clicks Create
	// Page and then picks a different page from the dropdown would see the
	// just-created title flash back in place of the actual selection because
	// the cached label would shadow the fresh server-provided one.
	const createdPageLabelsRef = useRef( {} );

	// Auto-apply defaultValue returned by fetch_on_change when the current value is empty.
	// Runs in an effect (not during render) to avoid "setState during render" warnings/loops.
	// `fetchOnChange` is a memoized wrapper that only changes when fetched
	// overrides actually update, so this effect fires when the AJAX response
	// arrives and after any value/fields change. The per-field ref guards
	// against re-applying the same default if the user later clears the field.
	useEffect( () => {
		fields.forEach( ( field ) => {
			if ( 'select' !== field.type ) {
				return;
			}
			const overrides = fetchOnChange.getFieldOverrides( field.name );
			if ( ! overrides || ! overrides.defaultValue ) {
				// Reset the applied marker so a later fetch can re-apply.
				if ( appliedFetchDefaultsRef.current[ field.name ] ) {
					delete appliedFetchDefaultsRef.current[ field.name ];
				}
				return;
			}
			if ( appliedFetchDefaultsRef.current[ field.name ] === overrides.defaultValue ) {
				return; // Already applied this exact default value.
			}
			if ( ! values[ field.name ] ) {
				appliedFetchDefaultsRef.current[ field.name ] = overrides.defaultValue;
				onChange( field.name, overrides.defaultValue );
			}
		} );
	}, [ fetchOnChange, values, fields, onChange ] );

	// Track migration modal state
	// @bbwt-com-start emotions
	const [isMigrationModalOpen, setIsMigrationModalOpen] = useState(false);
	const [currentMigrationData, setCurrentMigrationData] = useState(null);
	// @bbwt-com-end emotions

	// Track confirm toggle modal state (for fields with confirm_message).
	const [confirmModalState, setConfirmModalState] = useState({
		isOpen: false,
		message: '',
		fieldName: '',
		saveValue: 0,
		title: '',
		confirmLabel: '',
		cancelLabel: '',
		isDestructive: false,
	});

	// Memoize sanitized HTML to avoid DOMParser overhead on every re-render.
	const sanitizedHtml = useMemo( () => {
		const cache = {};
		fields.forEach( ( field ) => {
			if ( field.description && 'string' === typeof field.description ) {
				cache[ field.name + '__desc' ] = sanitizeHtml( field.description );

				// Pre-split and sanitize parts for fields with inline description controls.
				// Accepts both `%s` and positional `%1$s` / `%2$s` placeholders so translators
				// can reorder the substitutions without breaking the inline controls.
				if ( /%(?:\d+\$)?s/.test( field.description ) && field.description_controls && field.description_controls.length > 0 ) {
					cache[ field.name + '__parts' ] = field.description.split( /%(?:\d+\$)?s/ ).map( function ( part ) {
						return sanitizeHtml( part );
					} );
				}
			}
			if ( field.help_text ) {
				cache[ field.name + '__help' ] = sanitizeHtml( field.help_text );
			}
			if ( field.label_description && 'string' === typeof field.label_description ) {
				cache[ field.name + '__label_desc' ] = sanitizeHtml( field.label_description );
			}
			if ( field.empty_state_title && 'string' === typeof field.empty_state_title ) {
				cache[ field.name + '__empty_title' ] = sanitizeHtml( field.empty_state_title );
			}
			// Pre-sanitize per-option descriptions for fields with option_descriptions.
			if ( field.option_descriptions && 'object' === typeof field.option_descriptions ) {
				Object.keys( field.option_descriptions ).forEach( function ( key ) {
					cache[ field.name + '__optdesc__' + key ] = sanitizeHtml( field.option_descriptions[ key ] );
				} );
			}
		} );
		return cache;
	}, [ fields ] );

	/**
	 * Check if a field should be visible based on its conditional logic.
	 *
	 * Fields with `action: 'disable'` stay visible — they get disabled
	 * instead, handled by `isFieldConditionallyDisabled`. Condition semantics
	 * (single vs multi, AND/OR, loose scalar equality) live in the shared
	 * `evaluateConditional` util so this component and the side-panel /
	 * section filters can't drift.
	 *
	 * @since BuddyBoss [BBVERSION]
	 *
	 * @param {Object} field Field config with optional conditional property.
	 * @return {boolean} True when the field should be rendered.
	 */
	const isFieldVisible = (field) => {
		if ( ! field.conditional ) {
			return true;
		}
		if ( 'disable' === field.conditional.action ) {
			return true;
		}
		return evaluateConditional( field.conditional, values );
	};

	/**
	 * Check if a field should be disabled based on its conditional logic
	 * when action is 'disable' instead of 'hide'.
	 *
	 * @since BuddyBoss [BBVERSION]
	 *
	 * @param {Object} field Field config with optional conditional property.
	 * @return {boolean} True when the field should be disabled.
	 */
	const isFieldConditionallyDisabled = (field) => {
		if ( ! field.conditional || 'disable' !== field.conditional.action ) {
			return false;
		}
		return ! evaluateConditional( field.conditional, values );
	};

	/**
	 * Check if a field should be disabled based on its parent toggle
	 */
	const isFieldDisabled = (field) => {
		if (!field.parent_field) {
			return false;
		}

		const parentValue = values[field.parent_field];

		// Find parent field to check if it's inverted
		const parentField = fields.find(f => f.name === field.parent_field);

		// Hidden parents are label-only groupings — never disable their children.
		if ( 'hidden' === parentField?.type ) {
			return false;
		}

		const isParentInverted = true === parentField?.invert_value;

		// If parent_value is specified, check for exact match
		if (field.parent_value !== undefined && field.parent_value !== null) {
			return parentValue !== field.parent_value;
		}

		// For inverted parent: enabled when parent actual value is falsy (display is truthy)
		// For normal parent: enabled when parent value is truthy
		if (isParentInverted) {
			// Parent is inverted: child is enabled when parent's actual value is falsy
			return !!parentValue;
		}

		// Default: disabled if parent is falsy (for toggles)
		return !parentValue;
	};

	/**
	 * Render the field input control
	 */
	const renderFieldControl = (field, disabled = false) => {
		const value = values[field.name] !== undefined ? values[field.name] : field.default;

		switch (field.type) {
			case 'toggle':
				// Handle inverted values (e.g., "disable" options shown as "enable" toggles)
				const isInverted = true === field.invert_value;
				const displayValue = isInverted ? !value : !!value;
				return (
					<div className="bb-admin-settings-form__toggle-wrapper">
						<ToggleControl
							key={field.name}
							label={ field.description_controls && field.description_controls.length > 0 ? '' : decodeEntities( field.description || '' ) }
							checked={displayValue}
							onChange={(checked) => {
								// If inverted, save the opposite of what's displayed
								const saveValue = isInverted ? !checked : checked;

								// Show confirm modal when turning ON and field has confirm_message.
								if ( checked && field.confirm_message ) {
									setConfirmModalState({
										isOpen: true,
										message: field.confirm_message,
										fieldName: field.name,
										saveValue: saveValue ? 1 : 0,
										title: field.confirm_title || '',
										confirmLabel: field.confirm_ok || '',
										cancelLabel: field.confirm_cancel || '',
										isDestructive: !!field.confirm_destructive,
									});
									return;
								}

								onChange(field.name, saveValue ? 1 : 0);
							}}
							disabled={disabled}
							__nextHasNoMarginBottom
						/>
					</div>
				);

			case 'checkbox':
				// Render as actual checkbox (square) control.
				const cbIsInverted = true === field.invert_value;
				const cbDisplayValue = cbIsInverted ? !value : !!value;
				return (
					<CheckboxControl
						key={field.name}
						label=""
						checked={cbDisplayValue}
						onChange={(checked) => {
							const saveValue = cbIsInverted ? !checked : checked;
							onChange(field.name, saveValue ? 1 : 0);
						}}
						disabled={disabled}
						__nextHasNoMarginBottom
					/>
				);

			case 'checkbox_list':
				return (
					<CheckboxListField
						field={field}
						value={value}
						onChange={onChange}
						disabled={disabled}
						sanitizedDescription={sanitizedHtml[ field.name + '__desc' ]}
					/>
				);

			case 'share_platforms':
				// Delegate to SharePlatformsField component (same pattern as the other card fields).
				return (
					<SharePlatformsField
						field={field}
						value={value}
						onChange={onChange}
					/>
				);

			case 'sso_providers':
				// SSO provider cards (Google, Facebook, X, LinkedIn, Apple).
				return (
					<SsoProvidersField
						field={field}
						value={value}
						onChange={onChange}
						disabled={disabled}
					/>
				);

			case 'profile_type_redirects':
				// Profile type redirect list with per-type login/logout dropdowns.
				return (
					<ProfileTypeRedirectsField />
				);

			case 'input_button':
				return (
					<InputButtonField
						field={field}
						value={value}
						onChange={onChange}
						disabled={disabled}
						values={values}
					/>
				);

			case 'status_check':
				return (
					<StatusCheckField
						field={field}
						values={values}
						disabled={disabled}
					/>
				);

			case 'recaptcha_bypass':
				return (
					<RecaptchaBypassField
						field={field}
						value={value}
						values={values}
						onChange={onChange}
						disabled={disabled}
					/>
				);

			case 'password':
				return (
					<PasswordField
						key={field.name}
						field={field}
						value={value}
						onChange={onChange}
						disabled={disabled}
					/>
				);

			case 'text':
			case 'email':
			case 'url': {
				var hasCopy = field.field_class && -1 !== field.field_class.indexOf( 'bb-admin-settings-form__field--copy' );

				return (
					<div className={ ( field.maxlength > 0 ? 'bb-admin-settings-form__field-text-wrapper' : '' ) + ( hasCopy ? ' bb-admin-settings-form__field-text-copy' : '' ) }>
						<TextControl
							key={field.name}
							label=""
							value={value || ''}
							onChange={function( newValue ) {
								if ( field.maxlength && newValue.length > field.maxlength ) {
									newValue = newValue.substring( 0, field.maxlength );
								}
								onChange( field.name, newValue );
							}}
							type={ 'email' === field.type ? 'email' : 'url' === field.type ? 'url' : 'text' }
							disabled={disabled}
							placeholder={field.placeholder || ''}
							maxLength={ field.maxlength > 0 ? field.maxlength : undefined }
							__nextHasNoMarginBottom
						/>
						{ hasCopy && (
							<button
								type="button"
								className="bb-admin-settings-form__copy-btn"
								title={ __( 'Copy to clipboard', 'buddyboss' ) }
								onClick={ function() {
									if ( ! navigator.clipboard || ! value ) {
										return;
									}
									navigator.clipboard.writeText( value ).then( function () {
										window.dispatchEvent( new CustomEvent( 'bb-settings-toast', {
											detail: { status: 'success', message: __( 'Copied to clipboard.', 'buddyboss' ) },
										} ) );
									} ).catch( function () {
										window.dispatchEvent( new CustomEvent( 'bb-settings-toast', {
											detail: { status: 'error', message: __( 'Failed to copy to clipboard.', 'buddyboss' ) },
										} ) );
									} );
								} }
							>
								<i className="bb-icons-rl bb-icons-rl-copy" />
							</button>
						) }
						{ field.maxlength > 0 && (
							<span className="bb-admin-settings-form__textarea-counter">
								{ ( value || '' ).length + '/' + field.maxlength }
							</span>
						) }
					</div>
				);
			}

			case 'textarea':
				return (
					<div className="bb-admin-settings-form__textarea-wrapper">
						<TextareaControl
							key={field.name}
							label=""
							value={value || ''}
							onChange={function( newValue ) {
								if ( field.maxlength && newValue.length > field.maxlength ) {
									newValue = newValue.substring( 0, field.maxlength );
								}
								onChange( field.name, newValue );
							}}
							disabled={disabled}
							placeholder={field.placeholder || ''}
							__nextHasNoMarginBottom
						/>
						{ field.maxlength > 0 && (
							<span className="bb-admin-settings-form__textarea-counter">
								{ ( value || '' ).length + '/' + field.maxlength }
							</span>
						) }
					</div>
				);

			case 'select': {
				// Apply fetch_on_change overrides (dynamic options from AJAX).
				// Auto-apply of defaultValue happens in a top-level useEffect (see above).
				const selectOverrides = fetchOnChange.getFieldOverrides( field.name );
				const selectOptions   = ( selectOverrides && selectOverrides.options ) ? selectOverrides.options : ( field.options || [] );
				const selectDisabled  = disabled || ( selectOverrides ? selectOverrides.disabled : false );
				const selectLoading   = selectOverrides && selectOverrides.loading;

				if ( selectLoading ) {
					return (
						<SelectControl
							key={field.name}
							label=""
							value=""
							options={ [ { value: '', label: selectOverrides.loadingText || __( 'Loading...', 'buddyboss' ) } ] }
							disabled
							__nextHasNoMarginBottom
						/>
					);
				}

				// Wrap the SelectControl so we can mutate the inner <select>'s name
				// attribute on mount — related-field lookups (e.g. VerifyPopupField)
				// find the control by its `name`. Markup is preserved from the
				// original implementation to avoid any CSS breakage.
				return (
					<div key={field.name} ref={ function ( el ) {
						if ( ! el ) {
							return;
						}
						const selectEl = el.querySelector( 'select' );
						if ( selectEl && selectEl.getAttribute( 'name' ) !== field.name ) {
							selectEl.setAttribute( 'name', field.name );
						}
					} }>
						<SelectControl
							label=""
							value={value != null ? String(value) : ''}
							options={selectOptions}
							onChange={(newValue) => onChange(field.name, newValue)}
							disabled={selectDisabled}
							__nextHasNoMarginBottom
						/>
					</div>
				);
			}

			case 'async_select': {
				// Appearance → Pages dropdowns enrich their field data with
				// `page_view_url` (when a page is already selected) and
				// `page_create_args` (AJAX action + directory slug for the
				// "Create Page" button when empty). Rendered alongside the
				// async_select so admins don't have to leave the screen to
				// create or preview a directory page — matches what the
				// legacy bp-pages screen offered via jQuery.
				var hasPageViewUrl    = !! field.page_view_url;
				var hasPageCreateArgs = !! ( field.page_create_args && field.page_create_args.action && field.page_create_args.slug );
				var isPageDropdown    = hasPageViewUrl || hasPageCreateArgs;

				// Prefer an in-session created label over the server-provided one
				// so the dropdown reflects a just-created page without a follow-up
				// resolve AJAX. The cache entry is id-keyed so that picking a
				// different page from the dropdown (which changes `value`)
				// correctly invalidates the cached title and falls through to
				// the fresh `initial_label` shipped on the next feature GET.
				var cachedCreated       = createdPageLabelsRef.current[ field.name ];
				var currentValueStr     = value != null ? String( value ) : '';
				var cachedStillMatches  = cachedCreated && cachedCreated.id === currentValueStr;
				if ( cachedCreated && ! cachedStillMatches ) {
					// Drop stale entry so subsequent renders don't keep checking.
					delete createdPageLabelsRef.current[ field.name ];
				}
				var effectiveInitialLabel = cachedStillMatches
					? cachedCreated.label
					: ( field.initial_label || '' );

				// Pinned options for the Login/Logout redirect dropdowns. Without
				// these, AsyncSelectField treats value '0' as the "no selection"
				// sentinel and short-circuits to the placeholder — see the
				// `'' === valueStr || '0' === valueStr` branch in
				// AsyncSelectField.js. Same shape and intent as the per-row
				// REDIRECT_STATIC_OPTIONS const at
				// components/fields/ProfileTypeRedirectsField.js:29; kept inline
				// here to match how the Profile Types panel hardcodes its
				// pinned options rather than driving them from PHP.
				var staticOptions;
				if (
					'bb-login-redirection' === field.name ||
					'bb-logout-redirection' === field.name
				) {
					staticOptions = REDIRECT_STATIC_OPTIONS;
				}

				var selectEl = (
					<AsyncSelectField
						key={field.name}
						value={value != null ? String(value) : ''}
						onChange={(newValue) => onChange(field.name, newValue)}
						asyncAction={field.async_action || ''}
						placeholder={field.placeholder || ''}
						disabled={disabled}
						initialLabel={effectiveInitialLabel}
						staticOptions={staticOptions}
					/>
				);

				if ( ! isPageDropdown ) {
					return selectEl;
				}

				// Show View when a page is set; Create when not. Mutually
				// exclusive — mirrors legacy's per-row button placement.
				return (
					<div key={field.name} className="bb-admin-settings-form__page-dropdown">
						{ selectEl }
						{ hasPageViewUrl && (
							<a
								className="bb-admin-settings-form__page-dropdown-view components-button is-secondary"
								href={ safeUrl( field.page_view_url ) }
								target="_blank"
								rel="noopener noreferrer"
							>
								{ __( 'View', 'buddyboss' ) }
								<i className="bb-icons-rl-arrow-up-right"></i>
							</a>
						) }
						{ ! hasPageViewUrl && hasPageCreateArgs && (
							<PageCreateButton
								field={ field }
								disabled={ disabled }
								onCreated={ function ( id, title ) {
									// Cache BEFORE onChange so the next render picks
									// up the effective label on the same pass.
									// AsyncSelectField's value-change effect sees a
									// fresh initialLabel and skips the resolve AJAX.
									// Store as { id, label } so the cache can be
									// invalidated on the read side when the user
									// later picks a different page.
									if ( title ) {
										createdPageLabelsRef.current[ field.name ] = {
											id:    String( id ),
											label: title,
										};
									}
									onChange( field.name, id );
								} }
							/>
						) }
					</div>
				);
			}

			case 'radio': {
				var radioOptions = field.options || [];
				var disabledOptionValues = radioOptions
					.filter( function ( opt ) { return !! opt.disabled; } )
					.map( function ( opt ) { return String( opt.value ); } );

				return (
					<div key={field.name} ref={ function ( el ) {
						if ( ! el ) {
							return;
						}
						// Apply field-level and per-option disabled states to radio inputs.
						el.querySelectorAll( 'input[type="radio"]' ).forEach( function ( input ) {
							var optionWrap = input.closest( '.components-radio-control__option' );
							if ( disabled || ( disabledOptionValues.length && -1 !== disabledOptionValues.indexOf( input.value ) ) ) {
								input.disabled = true;
								if ( optionWrap ) {
									optionWrap.style.opacity = '0.5';
									optionWrap.style.pointerEvents = 'none';
								}
							} else {
								input.disabled = false;
								if ( optionWrap ) {
									optionWrap.style.opacity = '';
									optionWrap.style.pointerEvents = '';
								}
							}
						} );
					} }>
						<RadioControl
							label=""
							selected={value != null ? String(value) : ''}
							options={radioOptions}
							onChange={ function ( newValue ) {
								if ( disabledOptionValues.length && -1 !== disabledOptionValues.indexOf( newValue ) ) {
									return;
								}
								onChange( field.name, newValue );
							} }
							disabled={disabled}
						/>
					</div>
				);
			}

			case 'number':
				return (
					<TextControl
						key={field.name}
						label=""
						value={value || 0}
						onChange={(newValue) => onChange(field.name, newValue)}
						type="number"
						min={field.min}
						max={field.max}
						__nextHasNoMarginBottom
					/>
				);

			case 'color':
				return (
					<ColorPickerField
						value={ value }
						onChange={ ( newColor ) => onChange( field.name, newColor ) }
						fallback={ field.default || '#3E34FF' }
						disabled={ disabled }
					/>
				);

			case 'image_radio':
				return (
					<ImageRadioField
						field={field}
						value={value}
						onChange={onChange}
						disabled={disabled}
						descriptionHtml={ sanitizedHtml[ field.name + '__desc' ] || '' }
					/>
				);

			case 'toggle_list':
			case 'toggle_list_array':
				// Multiple stacked toggle switches (like Group Header Elements)
				// toggle_list: each option stored as separate WP option
				// toggle_list_array: stored as single array of enabled values

				// Extension list fields with "Add Extension" button use dedicated component.
				if ( field.allow_add && field.extension_data ) {
					return (
						<ExtensionListField
							field={field}
							value={value}
							onChange={onChange}
							disabled={disabled}
							sanitizedDescription={sanitizedHtml[ field.name + '__desc' ]}
						/>
					);
				}

				const listValue = typeof value === 'object' ? value : {};
				return (
					<div className="bb-admin-settings-field__toggle-list">
						{(field.options || []).map((option) => (
							<div key={option.value} className="bb-admin-settings-field__toggle-list-item">
								<ToggleControl
									label={option.label}
									checked={!!listValue[option.value]}
									onChange={(checked) => {
										const newValue = { ...listValue, [option.value]: checked ? 1 : 0 };
										onChange(field.name, newValue);
									}}
									disabled={disabled || !!option.disabled}
									__nextHasNoMarginBottom
								/>
							</div>
						))}
					</div>
				);

			case 'dimensions':
				return (
					<DimensionsField
						field={field}
						values={values}
						onChange={onChange}
					/>
				);

			// @bbwt-com-start emotions
			case 'reaction_mode':
				// Delegate to ReactionModeField component. The pro-badge click
				// handler is plumbed through so the per-option PRO play button
				// can open UpgradeModal in-page when a catalog match exists,
				// matching the behavior of the generic field-level badge.
				return (
					<ReactionModeField
						field={field}
						value={value}
						values={values}
						onChange={onChange}
						defaultEmotionsRef={defaultEmotionsRef}
						onProBadgeClick={onProBadgeClick}
					/>
				);

			case 'reaction_button':
				return (
					<ReactionButtonField
						field={field}
						value={value}
						onChange={onChange}
					/>
				);

			// @bbwt-com-end emotions
			case 'notice':
				// Notice field: displays an informational/warning/error notice banner.
				// Uses notice_type (info, warning, error, success) for styling.
				// Content is wrapped in a <span> so the icon (:before pseudo) and text
				// are two flex items — preventing <a> tags from creating extra columns.
				return (
					<div
						key={field.name}
						className={`bb-admin-notice bb-admin-notice--${field.notice_type || 'info'}`}
					>
						<span dangerouslySetInnerHTML={{ __html: sanitizedHtml[ field.name + '__desc' ] || '' }} />
					</div>
				);

			case 'empty_state':
				// Reusable empty state card: centered icon + title + description + optional button.
				// Used for placeholder states (e.g., an integration that is switched off
				// or a requirement that is not met).
				//
				// PHP registration example:
				//   'type'                    => 'empty_state',
				//   'icon'                    => 'bb-icons-rl bb-icons-rl-warning-circle', // optional, default warning icon
				//   'empty_state_title'       => 'Title Text',
				//   'empty_state_description' => 'Description text (supports HTML via description field)',
				//   'button_label'            => 'Button Text',       // optional
				//   'button_url'              => 'https://...',        // optional
				//   'button_target'           => '_blank',             // optional, default '_self'
				//   'notice_type'             => 'warning',            // optional, adds modifier class
				return (
					<div key={field.name} className={ 'bb-admin-empty-state' + ( field.notice_type ? ' bb-admin-empty-state--' + field.notice_type : '' ) }>
						{ ( field.icon !== false ) && (
							<div className="bb-admin-empty-state__icon">
								<i className={ field.icon || 'bb-icons-rl bb-icons-rl-warning-circle' }></i>
							</div>
						) }
						{ field.empty_state_title && (
							<h3
								className="bb-admin-empty-state__title"
								dangerouslySetInnerHTML={{ __html: sanitizedHtml[ field.name + '__empty_title' ] || '' }}
							/>
						) }
						{ field.empty_state_description && (
							<p className="bb-admin-empty-state__description">
								{ decodeEntities( field.empty_state_description ) }
							</p>
						) }
						{ ( ! field.empty_state_description && field.description ) && (
							<div
								className="bb-admin-empty-state__description"
								dangerouslySetInnerHTML={{ __html: sanitizedHtml[ field.name + '__desc' ] || '' }}
							/>
						) }
						{
							// @bbwt-com-start remote-upsell-features
							field.button_label && field.addon_action && field.addon_slug ? (
							// Install or activate the add-on in place via AJAX.
							// `addon_nonce_key` picks which bbAdminData nonce the
							// handler expects (Mothership vs Platform-owned) —
							// see AddonActivateButton for the two families.
							//
							// FIRST in the chain, ahead of the upgrade modal below: an
							// in-place install/activate is always more specific than a
							// marketing upsell. Member Blogs' `not_installed` /
							// `installed_inactive` states set `addon_action` for a customer
							// whose plan already includes the add-on, and offering them
							// "Upgrade" instead of "Install & Activate" would be wrong.
							<AddonActivateButton
								action={ field.addon_action }
								slug={ field.addon_slug }
								label={ field.button_label }
								nonceKey={ field.addon_nonce_key }
								busyLabel={ field.addon_busy_label }
								className="bb-admin-empty-state__button"
							/>
						) : field.button_label && field.upgrade_modal && onUpgradeClick &&
							( 'registered' === field.upgrade_modal.source ||
								field.button_url === field.upgrade_catalog_url ) ? (
							// Upsell with modal content: open UpgradeModal in-page rather
							// than sending the admin off to pricing, matching the
							// field-level pro badge. Rendered as a <button> because it
							// performs an in-page action — an <a href> here would be a
							// lie to keyboard and screen-reader users, and middle-click
							// would open a dead tab.
							//
							// Gated on the payload's PROVENANCE (`source`, set by the AJAX
							// formatter), not on whether a catalog URL happens to exist.
							// A CATALOG payload is content the marketing feed imposed on
							// this panel, so it may only replace the marketing link the
							// catalog itself supplied — a `bb_admin_settings_format_field_data`
							// callback that swapped the button per runtime state (Member Blogs
							// sends its no-license state to the license screen) must win, and
							// `button_url === upgrade_catalog_url` is what proves the button
							// is still the catalog's own.
							//
							// A REGISTERED payload is the panel asking for its own modal, so
							// there is nothing to override and it is always allowed; such a
							// panel controls the modal by registering the payload only in the
							// states that should show it.
							//
							// Everything else falls through to the plain link below.
							<button
								type="button"
								onClick={ () => onUpgradeClick( field ) }
								className="bb-admin-empty-state__button"
							>
								{ field.button_label }
							</button>
						) :
							// @bbwt-com-end remote-upsell-features
							field.button_label && field.button_url ? (
							<a
								href={ safeUrl( field.button_url ) }
								className="bb-admin-empty-state__button"
								target={ field.button_target || '_self' }
								rel={ '_blank' === field.button_target ? 'noopener noreferrer' : undefined }
							>
								{ field.button_label }
							</a>
						) : null }
					</div>
				);

			// @bbwt-com-start emotions
			case 'reaction_migration': {
				// Reaction migration: warning notice for pending migration with "Start Conversion" button.
				// Check conditions here to avoid rendering empty wrapper div.
				const migrationData = field.migration_data || {};
				const migrationStatus = field.migration_status || '';
				// Don't show pending notice if migration is running or completed
				const isMigrationRunning = 'inprogress' === migrationStatus || 'running' === migrationData.status;
				const isMigrationCompleted = 'completed' === migrationStatus;
				const hasPendingMigration =
					migrationData.action &&
					migrationData.total_reactions > 0 &&
					!isMigrationRunning &&
					!isMigrationCompleted;

				if ( ! hasPendingMigration ) {
					return null;
				}

				return (
					<ReactionMigration
						key={field.name}
						field={field}
						onStartConversion={(migrationData) => {
							// Notice "Start Conversion" goes through the switch wizard
							// endpoint (`bb_pro_reaction_migration_start_conversion`),
							// matching legacy Settings 1.0 behaviour where the notice
							// fires the migration-specific AJAX (simple "Convert Likes"
							// / "Convert Reactions" modal) rather than the broader
							// footer wizard. The inline "migration wizard" link below
							// keeps using `wizardType: 'footer'`.
							setCurrentMigrationData({ ...migrationData, wizardType: 'switch' });
							setIsMigrationModalOpen(true);
						}}
					/>
				);
			}

			case 'reaction_notice': {
				// Reaction notice: status display for in-progress or completed migrations.
				// Check conditions here to avoid rendering empty wrapper div.
				const noticeStatus = field.migration_status || '';
				const noticeMigrationData = field.migration_data || {};
				// Also check migration_data.status === 'running' as fallback for in-progress
				const isNoticeInProgress = 'inprogress' === noticeStatus || 'running' === noticeMigrationData.status;
				const isNoticeCompleted = 'completed' === noticeStatus;

				if ( !isNoticeInProgress && !isNoticeCompleted ) {
					return null;
				}

				return (
					<ReactionNotice
						key={field.name}
						field={field}
					/>
				);
			}

			case 'reaction_info':
				// Reaction info: informational text with inline link
				// Opens migration modal on click instead of navigating to separate page
				return (
					<ReactionInfo
						key={field.name}
						field={field}
						onOpenMigrationWizard={() => {
							setCurrentMigrationData({ wizardType: 'footer' });
							setIsMigrationModalOpen(true);
						}}
					/>
				);

			// @bbwt-com-end emotions
			case 'topic_list':
				return (
					<TopicListField
						field={field}
						value={value}
						values={values}
						onChange={onChange}
					/>
				);

			case 'access_control':
				return (
					<AccessControlField
						field={field}
						value={value}
						onChange={(newValue) => onChange(field.name, newValue)}
					/>
				);

			case 'static_text':
				// Description-only field: renders the field row with label + description,
				// no input control. Used for informational text like OneSignal image hint.
				// Return empty string (truthy) so the field row renders, but no visible element.
				return '';

			case 'hidden':
				// With description_controls: render hidden span so the field row shows
				// and description_controls handles the inline select/input.
				// Without description_controls: return null to skip the entire field (true hidden).
				if ( field.description_controls && field.description_controls.length > 0 ) {
					return <span className="bb-admin-settings-field__control--hidden" aria-hidden="true" />;
				}
				return null;

			case 'document_extensions':
				return (
					<DocumentExtensionsField
						field={field}
						value={value}
						onChange={onChange}
						disabled={disabled}
					/>
				);

			case 'image_upload':
				return (
					<ImageUploadField
						uploadConfig={ field.upload_config || {} }
						uploadUrl={ value || '' }
						onUpload={ function ( newUrl ) {
							onChange( field.name, newUrl );
						} }
						onRemove={ function () {
							onChange( field.name, '' );
						} }
						disabled={ disabled }
					/>
				);

			case 'media_picker':
				return (
					<MediaPickerField
						value={ value }
						onChange={ function ( newValue ) {
							onChange( field.name, newValue );
						} }
						disabled={ disabled }
						config={ field.media_picker_config || {} }
					/>
				);

			case 'sortable_toggle_list':
				return (
					<SortableToggleList
						value={ value }
						onChange={ function ( newValue ) {
							onChange( field.name, newValue );
						} }
						availableItems={ field.available_items || [] }
						disabled={ disabled }
					/>
				);

			case 'editable_link_list':
				return (
					<EditableLinkList
						value={ value }
						onChange={ function ( newValue ) {
							onChange( field.name, newValue );
						} }
						disabled={ disabled }
						config={ field.editable_link_list_config || {} }
					/>
				);

			case 'seo_preview':
				return (
					<SEOPreviewField field={ field } values={ values } />
				);

			case 'social_preview':
				return (
					<SocialPreviewField field={ field } values={ values } />
				);

			case 'tags_reference':
				return (
					<TagsReferenceField field={ field } />
				);

			case 'manage_link':
				return (
					<button
						type="button"
						className="bb-admin-settings-field__manage-btn"
						onClick={ function() {
							if ( field.manage_url ) {
								window.location.href = safeUrl( field.manage_url );
							}
						} }
						disabled={ disabled }
					>
						{ field.manage_icon && (
							<i className={ field.manage_icon } />
						) }
						<span>{ field.manage_label || __( 'Manage', 'buddyboss' ) }</span>
					</button>
				);

			case 'notification_types':
				// Delegate to NotificationTypesField component.
				return (
					<NotificationTypesField
						field={field}
						value={value}
						onChange={function( newValue ) { onChange( field.name, newValue ); }}
					/>
				);

			case 'domain_restrictions':
				return (
					<DomainRestrictionsField
						field={field}
						value={value}
						onChange={onChange}
						disabled={disabled}
					/>
				);

			case 'email_restrictions':
				return (
					<EmailRestrictionsField
						field={field}
						value={value}
						onChange={onChange}
						disabled={disabled}
					/>
				);

			case 'bb_verify_popup':
				return (
					<VerifyPopupField
						field={field}
						values={values}
						disabled={disabled}
					/>
				);

			default: {
				// Allow external plugins to render custom field types via wp.hooks.
				var customFieldComponent = wp.hooks.applyFilters(
					'bb_admin_settings_custom_field',
					null,
					field,
					value,
					function ( newValue ) {
						onChange( field.name, newValue );
					},
					disabled,
					values
				);

				if ( customFieldComponent ) {
					return customFieldComponent;
				}

				return (
					<p className="bb-admin-settings-field__unsupported">
						{__('Field type not yet supported in React UI.', 'buddyboss')}
					</p>
				);
			}
		}
	};

	/**
	 * Render a child field inline (without full row layout)
	 */
	const renderChildField = (field, parentDisabled = false) => {
		// Check visibility (for conditional fields)
		if (!isFieldVisible(field)) {
			return null;
		}

		const disabled = formDisabled || parentDisabled || !!field.disabled || isFieldDisabled(field) || isFieldConditionallyDisabled(field);

		// Checkbox children: render CheckboxControl with inline label (no separate label element).
		// When description_controls are present (e.g., "Auto hide after %s reports"),
		// render the checkbox with inline controls replacing %s placeholders.
		if ( 'checkbox' === field.type ) {
			const cbInverted = true === field.invert_value;
			const cbVal = values[ field.name ] !== undefined ? values[ field.name ] : field.default;
			const cbDisplay = cbInverted ? ! cbVal : !! cbVal;
			const cbDesc = field.description || '';
			const cbControls = field.description_controls;
			// Accept both `%s` and positional `%1$s` / `%2$s` placeholders.
			const cbPlaceholderRe = /%(?:\d+\$)?s/;
			const cbHasControls = cbPlaceholderRe.test( cbDesc ) && cbControls && cbControls.length > 0;

			if ( cbHasControls ) {
				const cachedParts = sanitizedHtml[ field.name + '__parts' ];
				const parts = cachedParts || cbDesc.split( /%(?:\d+\$)?s/ ).map( function ( part ) {
					return sanitizeHtml( part );
				} );
				const cbControlDisabled = disabled || ! cbDisplay;

				return (
					<div key={field.name} className={`bb-admin-settings-form__child-field bb-admin-settings-form__child-field--checkbox bb-admin-settings-form__child-field--has-controls ${disabled ? 'bb-admin-settings-form__child-field--disabled' : ''}`}>
						<CheckboxControl
							checked={ cbDisplay }
							onChange={ function( checked ) {
								var saveVal = cbInverted ? ! checked : checked;
								onChange( field.name, saveVal ? 1 : 0 );
							} }
							disabled={ disabled }
							__nextHasNoMarginBottom
						/>
						<span className="bb-admin-settings-form__child-field-inline-desc">
							{ parts.map( function ( part, index ) {
								var control = index < cbControls.length ? cbControls[ index ] : null;
								var controlName = control ? control.name : null;
								var controlDefault = control ? ( control.value ?? control.default ?? '' ) : '';
								var controlVal = controlName && values[ controlName ] !== undefined
									? values[ controlName ]
									: controlDefault;

								return (
									<span key={ index }>
										<span dangerouslySetInnerHTML={ { __html: part } } />
										{ control && 'number' === control.type && (
											<input
												type="number"
												name={ controlName }
												className="bb-admin-settings-form__inline-number"
												value={ controlVal }
												min={ control.min }
												max={ control.max }
												step={ control.step }
												aria-label={ controlName }
												onChange={ function ( e ) { onChange( controlName, parseInt( e.target.value, 10 ) || 0 ); } }
												disabled={ cbControlDisabled }
											/>
										) }
										{ control && 'select' === control.type && (
											<select
												name={ controlName }
												className="bb-admin-settings-form__inline-select"
												value={ controlVal }
												onChange={ function ( e ) { onChange( controlName, e.target.value ); } }
												disabled={ cbControlDisabled }
											>
												{ ( control.options || [] ).map( function ( opt ) {
													return <option key={ opt.value } value={ opt.value }>{ decodeEntities( String( opt.label ) ) }</option>;
												} ) }
											</select>
										) }
									</span>
								);
							} ) }
						</span>
					</div>
				);
			}

			return (
				<div key={field.name} className={`bb-admin-settings-form__child-field bb-admin-settings-form__child-field--checkbox ${disabled ? 'bb-admin-settings-form__child-field--disabled' : ''}`}>
					<CheckboxControl
						label={ field.label || cbDesc }
						checked={ cbDisplay }
						onChange={ function( checked ) {
							var saveVal = cbInverted ? ! checked : checked;
							onChange( field.name, saveVal ? 1 : 0 );
						} }
						disabled={ disabled }
						__nextHasNoMarginBottom
					/>
				</div>
			);
		}

		// Toggle children: render ToggleControl with inline label (toggle + label on same row).
		if ( 'toggle' === field.type ) {
			const tgInverted = true === field.invert_value;
			const tgVal = values[ field.name ] !== undefined ? values[ field.name ] : field.default;
			const tgDisplay = tgInverted ? ! tgVal : !! tgVal;
			return (
				<div key={field.name} className={`bb-admin-settings-form__child-field bb-admin-settings-form__child-field--toggle ${disabled ? 'bb-admin-settings-form__child-field--disabled' : ''}`}>
					<ToggleControl
						label={ field.label || field.description || '' }
						checked={ tgDisplay }
						onChange={ function( checked ) {
							var saveVal = tgInverted ? ! checked : checked;
							onChange( field.name, saveVal ? 1 : 0 );
						} }
						disabled={ disabled }
						__nextHasNoMarginBottom
					/>
				</div>
			);
		}

		var childClasses = [
			'bb-admin-settings-form__child-field',
			disabled ? 'bb-admin-settings-form__child-field--disabled' : '',
		].filter( Boolean ).join( ' ' );

		return (
			<div key={field.name} className={childClasses}>
				{field.label && (
					<label className="bb-admin-settings-form__child-field-label">{field.label}</label>
				)}
				<div className="bb-admin-settings-form__child-field-control">
					{renderFieldControl(field, disabled)}
				</div>
				{field.description && 'toggle' !== field.type && 'checkbox' !== field.type && (
					<p className="bb-admin-settings-form__child-field-description">{field.description}</p>
				)}
			</div>
		);
	};

	/**
	 * Render a single field row with optional prefix/suffix text
	 */
	const renderField = (field, isChild = false) => {
		// Check visibility (for conditional fields)
		if (!isFieldVisible(field)) {
			return null;
		}

		// Check if field should be disabled (parent toggle is OFF, field-level disabled flag, or conditional disable).
		// `formDisabled` propagates a section-level `action: 'disable'` conditional down to every control.
		const disabled = formDisabled || isFieldDisabled(field) || !!field.disabled || isFieldConditionallyDisabled(field);

		// Render the control first — if it returns null, skip the entire field row
		// unless the field has child fields (e.g., hidden parent used as a label-only grouping).
		const controlOutput = renderFieldControl(field, disabled);
		const childFields = fields.filter(f => f.parent_field === field.name);
		if ( null === controlOutput && 0 === childFields.length ) {
			return null;
		}

		// Notice fields and fields with explicit full_width render without the label column.
		// This includes standard notices, custom migration/info notice components,
		// and status checks marked as full_width (e.g., a library check).
		let isFullWidthField = 'notice' === field.type || field.full_width;
		// @bbwt-com-start emotions
		// Note: reaction_migration and reaction_notice handle their own wrapper internally
		// so they can return null without leaving an empty wrapper div.
		isFullWidthField = isFullWidthField || 'reaction_info' === field.type;
		// @bbwt-com-end emotions
		if ( isFullWidthField ) {
			// Grouped notices render inline within their group (no full-width).
			if ( ! field.group?.key ) {
				return (
					<div key={field.name} className="bb-admin-settings-form__field bb-admin-settings-form__field--full-width">
						{controlOutput}
					</div>
				);
			}
		}

		// @bbwt-com-start emotions
		// reaction_migration and reaction_notice return their own wrapper or null
		if ( 'reaction_migration' === field.type || 'reaction_notice' === field.type ) {
			return controlOutput;
		}
		// @bbwt-com-end emotions

		// Check if this is a toggle with children (special layout)
		const isToggleWithChildren = ( 'toggle' === field.type || 'checkbox' === field.type ) && childFields.length > 0;

		// Build field class names
		const fieldClasses = [
			'bb-admin-settings-form__field',
			isChild ? 'bb-admin-settings-form__field--child' : '',
			field.parent_field ? 'bb-admin-settings-form__field--nested' : '',
			disabled ? 'bb-admin-settings-form__field--disabled' : '',
			isToggleWithChildren ? 'bb-admin-settings-form__field--has-children' : '',
			field.group?.key ? 'bb-admin-settings-form__field--grouped' : '',
			field.group?.key && groupLastNames[ field.group.key ] === field.name ? 'bb-admin-settings-form__field--group-last' : '',
			field.field_class || '',
		].filter(Boolean).join(' ');

		// For grouped fields, only the first visible field in the group renders
		// the left-column label (shared label across the group per Figma spec).
		const isNonFirstInGroup = field.group?.key && groupFirstNames[ field.group.key ] && groupFirstNames[ field.group.key ] !== field.name;
		const hasLabel = field.label && field.label.trim() !== '' && ! isNonFirstInGroup;

		let noticeClass = '';
		// @bbwt-com-start remote-upsell-features
		noticeClass = 'reaction_mode' !== field.type && field.pro_notice?.show ? ' bb-admin-settings-form__field--pro-locked' : '';
		// @bbwt-com-end remote-upsell-features

		return (
			<div key={field.name} className={fieldClasses + ( ! hasLabel ? ' bb-admin-settings-form__field--no-label' : '' ) + noticeClass} data-field-name={field.name} data-group={field.group?.key || undefined} data-group-inline={ field.group && field.group.inline ? 'true' : undefined }>
				{ hasLabel && (
					<div className="bb-admin-settings-form__field-label">
						<label htmlFor={ 'bb-field-' + field.name }>
							<span className="bb-admin-settings-form__field-label-text">{field.label}</span>
							{/* @bbwt-com-start remote-upsell-features */}
							{ 'reaction_mode' !== field.type && field.pro_notice?.show && (
								<>
									<span className={`bb-pro-badge${ field.pro_notice.tier ? ' bb-pro-badge--' + field.pro_notice.tier : '' }`}>
										<i className={field.pro_notice.badge_icon || ''} />
										<span>{field.pro_notice.badge_text || 'LAUNCH'}</span>
									</span>
									{/* When a modal payload is present (delivered by the
									    field-upgrades catalog), the play icon opens
									    UpgradeModal in-page. Without a modal payload
									    we fall back to the original behavior of opening
									    pro_notice.link_url in a new tab so existing
									    pro_notice consumers (Reactions docs, etc.) keep
									    working unchanged. */}
									{ field.pro_notice.modal && onProBadgeClick ? (
										<button
											type="button"
											onClick={ () => onProBadgeClick( field ) }
											className="bb-pro-badge__play-link"
											aria-label={ __( 'Learn more', 'buddyboss' ) }
										>
											<i className={field.pro_notice.link_icon || 'bb-icons-rl bb-icons-rl-play'} />
										</button>
									) : field.pro_notice.link_url && (
										<a
											href={safeUrl(field.pro_notice.link_url)}
											target="_blank"
											rel="noopener noreferrer"
											className="bb-pro-badge__play-link"
											aria-label={__('Learn more about PRO', 'buddyboss')}
										>
											<i className={field.pro_notice.link_icon || ''} />
										</a>
									)}
								</>
							)}
							{/* @bbwt-com-end remote-upsell-features */}
						</label>
						{ field.label_description && (
							<p className="bb-admin-settings-form__field-label-description">
								<span dangerouslySetInnerHTML={{ __html: sanitizedHtml[ field.name + '__label_desc' ] || '' }} />
							</p>
						)}
					</div>
				)}
				<div className={ 'bb-admin-settings-form__field-content' + ( ( 'toggle' === field.type || 'checkbox' === field.type ) && field.description && ! isToggleWithChildren ? ' bb-admin-settings-form__field-content--inline' : '' ) }>
					{/* Group sub-label (e.g. "Width", "Height" within a grouped field) */}
					{ field.group?.label && (
						<label className="bb-admin-settings-form__field-group-label">{field.group.label}</label>
					) }
					{/* Field with optional prefix/suffix — skip wrapper when control is null (e.g., hidden parent fields). */}
					{ null !== controlOutput && false !== controlOutput && (
						<div className="bb-admin-settings-form__field-input-wrapper">
							{field.prefix && (
								<span className="bb-admin-settings-form__field-prefix">{field.prefix}</span>
							)}
							{controlOutput}
							{field.suffix && (
								<span className="bb-admin-settings-form__field-suffix">{field.suffix}</span>
							)}
						</div>
					) }

					{/* Description: skip for notice type (rendered by notice component itself).
				    Also skip for access_control — that component renders the description
				    above its own controls per Figma (see AccessControlField.js).
				    When description contains %s and field has description_controls,
				    render inline controls (select, text, number) in place of each %s placeholder. */}
					{ field.description && -1 === [ 'notice', 'checkbox_list', 'share_platforms', 'topic_list', 'image_radio', 'access_control' ].indexOf( field.type ) && ! ( field.allow_add && field.extension_data ) && ( 'toggle' !== field.type || ( field.description_controls && field.description_controls.length > 0 ) ) && ( () => {
						const desc = field.description;
						const controls = field.description_controls;
						// Accept both `%s` and positional `%1$s` / `%2$s` placeholders.
						const hasControls = /%(?:\d+\$)?s/.test( desc ) && controls && controls.length > 0;

						if ( hasControls ) {
							const cachedParts = sanitizedHtml[ field.name + '__parts' ];
							const parts = cachedParts || desc.split( /%(?:\d+\$)?s/ );
							const isToggleOff = ( 'toggle' === field.type || 'checkbox' === field.type ) && ! values[ field.name ];

							return (
								<p className="bb-admin-settings-form__field-description bb-admin-settings-form__field-description--has-controls">
									{ parts.map( ( part, index ) => {
										const control = index < controls.length ? controls[ index ] : null;
										// 'self' type: use the field's own name, options, and value.
										const isSelf = control && 'self' === control.type;
										const controlName = isSelf ? field.name : ( control ? control.name : null );
										const controlOptions = isSelf ? field.options : ( control ? control.options : [] );
										const controlDefault = isSelf ? field.default : ( control ? ( control.value ?? control.default ?? '' ) : '' );
										const controlVal = controlName && values[ controlName ] !== undefined
											? values[ controlName ]
											: controlDefault;
										const controlDisabled = disabled || isToggleOff;

										return (
											<span key={ index }>
												<span dangerouslySetInnerHTML={{ __html: cachedParts ? part : sanitizeHtml( part ) }} />
												{ control && ( control.type === 'select' || control.type === 'self' ) && (
													<select
														name={ controlName }
														className="bb-admin-settings-form__inline-select"
														value={ controlVal }
														onChange={ ( e ) => onChange( controlName, e.target.value ) }
														disabled={ controlDisabled }
													>
														{ ( controlOptions || [] ).map( ( opt ) => (
															<option key={ opt.value } value={ opt.value }>{ decodeEntities( String( opt.label ) ) }</option>
														) ) }
													</select>
												) }
												{ control && 'text' === control.type && (
													<input
														type="text"
														name={ controlName }
														className="bb-admin-settings-form__inline-text"
														value={ controlVal }
														onChange={ ( e ) => onChange( controlName, e.target.value ) }
														disabled={ controlDisabled }
													/>
												) }
												{ control && 'number' === control.type && (
													<input
														type="number"
														name={ controlName }
														className="bb-admin-settings-form__inline-number"
														value={ controlVal }
														min={ control.min }
														max={ control.max }
														step={ control.step }
														aria-label={ controlName }
														onChange={ ( e ) => onChange( controlName, parseInt( e.target.value, 10 ) || 0 ) }
														disabled={ controlDisabled }
													/>
												) }
											</span>
										);
									} ) }
								</p>
							);
						}

						// For fields with option_descriptions, use the description
						// matching the currently selected value (dynamic swap on change).
						var descKey = field.name + '__desc';
						var currentVal = values[ field.name ];
						if ( field.option_descriptions && currentVal != null ) {
							var optDescKey = field.name + '__optdesc__' + String( currentVal );
							if ( sanitizedHtml[ optDescKey ] ) {
								descKey = optDescKey;
							}
						}

						return (
							<p
								className="bb-admin-settings-form__field-description"
								dangerouslySetInnerHTML={{ __html: sanitizedHtml[ descKey ] || '' }}
							/>
						);
					} )() }

					{/* Help text: lighter sub-description below the main description. */}
					{ field.help_text && (
						<p
							className="bb-admin-settings-form__field-help-text"
							dangerouslySetInnerHTML={{ __html: sanitizedHtml[ field.name + '__help' ] || '' }}
						/>
					) }

					{/* Render child fields inline/nested */}
					{childFields.length > 0 && (
						<div className="bb-admin-settings-form__child-fields">
							{childFields.reduce(function (acc, childField, idx) {
								var groupLabel = childField.child_group_label || null;
								var prevLabel  = idx > 0 ? ( childFields[ idx - 1 ].child_group_label || null ) : null;

								// Insert a group heading when the label changes.
								if ( groupLabel && groupLabel !== prevLabel ) {
									acc.push(
										<div key={ 'group-label-' + groupLabel + '-' + idx } className="bb-admin-settings-form__child-group-label">
											{ groupLabel }
										</div>
									);
								}

								acc.push( renderChildField( childField, disabled ) );
								return acc;
							}, [])}
						</div>
					)}
				</div>
			</div>
		);
	};

	// Filter out child fields from top level (they'll be rendered inside their parents).
	// Memoized so the group first/last memo below has a stable dep — otherwise
	// `fields.filter()` would produce a fresh array every render and the memo
	// would recompute on every keystroke.
	const topLevelFields = useMemo( function () {
		return fields.filter( function ( field ) {
			return ! field.parent_field;
		} );
	}, [ fields ] );

	// Compute in a single pass which field is the FIRST and the LAST visible
	// field in each group. Used so shared-label groups render the left-column
	// label on the first row only (Figma) and apply the group-last CSS border
	// modifier on the last row.
	//
	// Uses the shared `evaluateConditional` helper (same util the side-panel
	// and section filters use). Keeping visibility semantics in one place
	// prevents drift between this memo, `isFieldVisible`, and the panel/section
	// filters — in particular the loose-equality comparison needed when the DB
	// stores booleans but React holds them as "1"/"0" strings (e.g.
	// `bb_rl_enabled` after the Appearance normalization filter).
	const { groupFirstNames, groupLastNames } = useMemo( function () {
		var firstMap = {};
		var lastMap  = {};

		for ( var i = 0; i < topLevelFields.length; i++ ) {
			var field = topLevelFields[ i ];
			var key   = field.group?.key;
			if ( ! key ) {
				continue;
			}

			// Fields with action:'disable' stay visible (mirrors `isFieldVisible`).
			var cond      = field.conditional;
			var isVisible = ! cond || 'disable' === cond.action || evaluateConditional( cond, values );
			if ( ! isVisible ) {
				continue;
			}

			if ( ! firstMap[ key ] ) {
				firstMap[ key ] = field.name;
			}
			lastMap[ key ] = field.name;
		}
		return { groupFirstNames: firstMap, groupLastNames: lastMap };
	}, [ topLevelFields, values ] );

	return (
		<>
			<div className="bb-admin-settings-form">
				{topLevelFields.map((field) => renderField(field))}
			</div>
			{/* @bbwt-com-start emotions */}
			{isMigrationModalOpen && (
				// Pro-side flag (localized via `bbReactionAdminVars.use_react_wizard`)
				// decides which migration UI to mount. New Pro sets the flag to
				// true and gets the React-driven `MigrationWizardModal`; older
				// Pro versions (release branch without the flag) fall through
				// to the legacy `MigrationModal` (sanitized via `sanitizeHtml`).
				// @todo: Remove after 3 release — drop the legacy branch and
				//        the conditional once the flag is everywhere.
				( window.bbReactionAdminVars && window.bbReactionAdminVars.use_react_wizard )
					? (
						<MigrationWizardModal
							isOpen={isMigrationModalOpen}
							onClose={() => setIsMigrationModalOpen(false)}
							migrationData={currentMigrationData}
						/>
					) : (
						<MigrationModal
							isOpen={isMigrationModalOpen}
							onClose={() => setIsMigrationModalOpen(false)}
							migrationData={currentMigrationData}
						/>
					)
			)}
			{/* @bbwt-com-end emotions */}
			<ConfirmToggleModal
				isOpen={confirmModalState.isOpen}
				message={confirmModalState.message}
				title={confirmModalState.title}
				confirmLabel={confirmModalState.confirmLabel}
				cancelLabel={confirmModalState.cancelLabel}
				isDestructive={confirmModalState.isDestructive}
				onConfirm={() => {
					onChange(confirmModalState.fieldName, confirmModalState.saveValue);
					setConfirmModalState({ isOpen: false, message: '', fieldName: '', saveValue: 0, title: '', confirmLabel: '', cancelLabel: '', isDestructive: false });
				}}
				onCancel={() => {
					setConfirmModalState({ isOpen: false, message: '', fieldName: '', saveValue: 0, title: '', confirmLabel: '', cancelLabel: '', isDestructive: false });
				}}
			/>
		</>
	);
}
