/**
 * BuddyBoss Admin Settings 2.0 - Reaction post-save handler
 *
 * Handles reactions-specific behavior after bb_admin_save_feature_settings:
 * refetch when reaction_items were saved (to get real DB IDs), or inject
 * migration data when only mode/migration changed.
 *
 * @package BuddyBoss\Core\Administration
 * @since BuddyBoss [BBVERSION]
 */


/**
 * Apply reactions-specific post-save behavior.
 * Call only when featureId === 'reactions'; caller (FeatureSettingsScreen) performs that check.
 *
 * Cache reconciliation runs regardless of supersession or navigation — like
 * every other feature's cache write, it must happen even when the response was
 * superseded or the admin navigated away, or the reactions cache would serve
 * pre-edit values on the next cache-first render. The one exception is the
 * items branch when claimItemsRefetchWrite() returns false: a NEWER save's
 * refetch already wrote fresher data, so this older refetch is discarded whole
 * (writing it would be the bug). Screen state (feature/panels/settings) is
 * applied only when shouldApplyScreen() passes; it is re-evaluated after the
 * async refetch resolves so a navigation during the refetch round-trip is also
 * respected.
 *
 * @since BuddyBoss [BBVERSION] Added the `shouldApplyScreen`, `isLatestSave`, `claimItemsRefetchWrite` and `isFeatureDisplayed` parameters.
 *
 * @param {Object}   response          Save API response (response.data may have migration_data, migration_status)
 * @param {Object}   fieldsToSave      The payload that was saved (e.g. { reaction_items, reaction_checks, bb_reaction_mode })
 * @param {string}   featureId         Feature ID (used for refetch and cache keys)
 * @param {Object}   context           Helpers: ajaxFetch, getCachedFeatureData, setCachedFeatureData, invalidateFeatureCache, setFeature, setSidePanels, setSettings, setOriginalSettings
 * @param {Function} shouldApplyScreen Returns true when screen state may be applied (response not superseded, feature still displayed). Defaults to always-true.
 * @param {Function} isLatestSave      Returns true when this save is still the feature's newest dispatch. Gates how the ASYNC refetch writes the cache: the refetch runs outside the single-flight channel, so an earlier save's slower refetch must not overwrite a newer save's cache state. Defaults to always-true.
 * @param {Function} claimItemsRefetchWrite Atomically claims the right to write this items-refetch's result: returns false when a NEWER save's refetch already wrote. The caller backs this with state on the save channel so it shares the exact lifetime of the `channel.seq` counter it orders — the channel map is module-scoped, so both survive full screen remounts together and the ordering holds across grid round-trips. Keeping claim state and counter on the SAME object is load-bearing; splitting their lifetimes fails one of two ways: (a) claim state outliving the counter (e.g. module ledger + per-mount seq) leaves a stale high-water mark that wrongly rejects every refetch of a fresh session, so new item IDs never reach the cache; (b) the counter outliving the claim state (per-mount ledger + module seq) lets an OLDER save's slower refetch resolve after a newer one across a remount and full-replace the newer write with pre-save data. Defaults to always-true.
 * @param {Function} isFeatureDisplayed Returns true when this feature is the one currently mounted on screen. Used ONLY by the superseded items-refetch branch to land real DB IDs on the live screen: shouldApplyScreen() can't be reused there because it also requires the save to be the latest (false by definition when superseded), yet the ID reconciliation must still reach the screen the admin is looking at. Defaults to always-false so callers that omit it keep the pre-fix cache-only behavior.
 */
export function applyReactionPostSave(response, fieldsToSave, featureId, context, shouldApplyScreen = () => true, isLatestSave = () => true, claimItemsRefetchWrite = () => true, isFeatureDisplayed = () => false) {
	if ( process.env.NODE_ENV !== 'production' ) {
		const requiredContextKeys = [ 'ajaxFetch', 'getCachedFeatureData', 'setCachedFeatureData', 'invalidateFeatureCache', 'setFeature', 'setSidePanels', 'setSettings', 'setOriginalSettings' ];
		requiredContextKeys.forEach( ( key ) => {
			if ( typeof context[ key ] !== 'function' ) {
				// eslint-disable-next-line no-console
				console.error( `applyReactionPostSave: context.${ key } is missing or not a function` );
			}
		} );
	}


	// Fallback: no reaction_items save and no migration_data (e.g. user saved bb_reaction_mode with same value).
	// Keep originalSettings and cache in sync with what was sent so UI and cache stay consistent.
	const cachedData = context.getCachedFeatureData(featureId);
	if (cachedData) {
		context.setCachedFeatureData(featureId, {
			...cachedData,
			settings: { ...cachedData.settings, ...fieldsToSave },
		});
	}
	if (!shouldApplyScreen()) {
		return;
	}
	context.setOriginalSettings((prev) => ({ ...prev, ...fieldsToSave }));
}
