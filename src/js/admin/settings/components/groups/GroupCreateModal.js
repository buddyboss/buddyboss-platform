/**
 * BuddyBoss Admin Settings 2.0 - Group Create Modal
 *
 * Simple modal with Name, Permalink, Description, Privacy fields for creating a group.
 *
 * @package BuddyBoss\Core\Administration
 * @since BuddyBoss [BBVERSION]
 */

import { useState, useRef, useEffect } from '@wordpress/element';
import {
	Modal,
	Button,
	TextControl,
	SelectControl,
} from '@wordpress/components';
import { __ } from '@wordpress/i18n';

import { createGroup } from '../../utils/ajax';
import { toSlug } from '../../utils/format';
import { RichTextEditor, getRichTextEditorContent } from '../common/RichTextEditor';

/**
 * Group Create Modal Component
 *
 * @param {Object}   props           Component props.
 * @param {boolean}  props.isOpen    Whether the modal is open.
 * @param {Function} props.onClose   Close handler.
 * @param {Function} props.onCreated Success handler (receives group_id).
 * @returns {JSX.Element|null} Modal component or null.
 */
export function GroupCreateModal( { isOpen, onClose, onCreated } ) {
	var nameState = useState( '' );
	var name = nameState[ 0 ];
	var setName = nameState[ 1 ];

	var permalinkState = useState( '' );
	var permalink = permalinkState[ 0 ];
	var setPermalink = permalinkState[ 1 ];

	var permalinkEditedState = useState( false );
	var permalinkEdited = permalinkEditedState[ 0 ];
	var setPermalinkEdited = permalinkEditedState[ 1 ];

	var descriptionState = useState( '' );
	var description = descriptionState[ 0 ];
	var setDescription = descriptionState[ 1 ];

	var statusState = useState( 'public' );
	var status = statusState[ 0 ];
	var setStatus = statusState[ 1 ];

	var isSavingState = useState( false );
	var isSaving = isSavingState[ 0 ];
	var setIsSaving = isSavingState[ 1 ];

	var errorState = useState( '' );
	var error = errorState[ 0 ];
	var setError = errorState[ 1 ];

	// Track mounted state so AJAX callbacks don't update state after unmount/close.
	var isMountedRef = useRef( true );
	useEffect( function () {
		isMountedRef.current = true;
		return function () {
			isMountedRef.current = false;
		};
	}, [] );

	if ( ! isOpen ) {
		return null;
	}

	/**
	 * Handle name change — auto-generate permalink if not manually edited.
	 *
	 * @param {string} val New name value.
	 */
	var handleNameChange = function ( val ) {
		setName( val );
		if ( ! permalinkEdited ) {
			setPermalink( toSlug( val ) );
		}
	};

	/**
	 * Handle permalink change — mark as manually edited.
	 *
	 * @param {string} val New permalink value.
	 */
	var handlePermalinkChange = function ( val ) {
		setPermalink( toSlug( val ) );
		setPermalinkEdited( true );
	};

	/**
	 * Handle group creation form submission.
	 *
	 * @since BuddyBoss [BBVERSION]
	 */
	var handleCreate = function () {
		if ( ! name.trim() ) {
			setError( __( 'Group name is required.', 'buddyboss-community-social-network-groups-forums' ) );
			return;
		}

		setIsSaving( true );
		setError( '' );

		// Pull latest content from the editor.
		var descriptionVal = getRichTextEditorContent( 'bb-admin-create-group-description', description );

		createGroup( {
			name: name.trim(),
			slug: permalink,
			description: descriptionVal,
			status: status,
		} ).then( function ( response ) {
			if ( ! isMountedRef.current ) {
				return;
			}
			setIsSaving( false );
			if ( response.success ) {
				// Reset form.
				setName( '' );
				setPermalink( '' );
				setPermalinkEdited( false );
				setDescription( '' );
				setStatus( 'public' );
				if ( onCreated ) {
					onCreated( response.data.group_id );
				}
			} else {
				setError( ( response.data && response.data.message ) || __( 'Failed to create group.', 'buddyboss-community-social-network-groups-forums' ) );
			}
		} ).catch( function () {
			if ( ! isMountedRef.current ) {
				return;
			}
			setIsSaving( false );
			setError( __( 'An error occurred. Please try again.', 'buddyboss-community-social-network-groups-forums' ) );
		} );
	};

	/**
	 * Handle modal close and reset form state.
	 *
	 * @since BuddyBoss [BBVERSION]
	 */
	var handleClose = function () {
		setName( '' );
		setPermalink( '' );
		setPermalinkEdited( false );
		setDescription( '' );
		setStatus( 'public' );
		setError( '' );
		onClose();
	};

	var privacyOptions = [
		{ value: 'public', label: __( 'Public', 'buddyboss-community-social-network-groups-forums' ) },
		{ value: 'private', label: __( 'Private', 'buddyboss-community-social-network-groups-forums' ) },
		{ value: 'hidden', label: __( 'Hidden', 'buddyboss-community-social-network-groups-forums' ) },
	];

	return (
		<Modal
			title={ __( 'Create New Group', 'buddyboss-community-social-network-groups-forums' ) }
			onRequestClose={ handleClose }
			className="bb-admin-settings-modal"
			shouldCloseOnClickOutside={ false }
		>
			<div className="bb-admin-settings-modal__body">
				{ error && (
					<p className="bb-admin-settings-modal__error">{ error }</p>
				) }

				<TextControl
					label={ __( 'Name', 'buddyboss-community-social-network-groups-forums' ) }
					value={ name }
					onChange={ handleNameChange }
					placeholder={ __( 'Enter group name', 'buddyboss-community-social-network-groups-forums' ) }
					__nextHasNoMarginBottom
				/>

				<TextControl
					label={ __( 'Permalink', 'buddyboss-community-social-network-groups-forums' ) }
					value={ permalink }
					onChange={ handlePermalinkChange }
					placeholder={ __( 'group-slug', 'buddyboss-community-social-network-groups-forums' ) }
					__nextHasNoMarginBottom
				/>

				<RichTextEditor
					id="bb-admin-create-group-description"
					label={ __( 'Description (Optional)', 'buddyboss-community-social-network-groups-forums' ) }
					value={ description }
					onChange={ setDescription }
				/>

				<SelectControl
					label={ __( 'Group Privacy', 'buddyboss-community-social-network-groups-forums' ) }
					value={ status }
					options={ privacyOptions }
					onChange={ setStatus }
					__nextHasNoMarginBottom
				/>
			</div>

			<div className="bb-admin-settings-modal__footer">
				<Button
					variant="secondary"
					onClick={ handleClose }
					disabled={ isSaving }
				>
					{ __( 'Cancel', 'buddyboss-community-social-network-groups-forums' ) }
				</Button>
				<Button
					variant="primary"
					onClick={ handleCreate }
					isBusy={ isSaving }
					disabled={ isSaving || ! name.trim() }
				>
					{ __( 'Save', 'buddyboss-community-social-network-groups-forums' ) }
				</Button>
			</div>
		</Modal>
	);
}
