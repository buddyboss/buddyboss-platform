=== BuddyBoss Platform ===
Contributors: buddyboss
Tags: community, social network, groups, forums, messaging
Requires at least: 6.3
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 3.8.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

BuddyBoss Platform helps site builders & developers add community features to their websites, with user profiles, activity feeds, and more!

== Description ==

BuddyBoss Platform adds member profiles, activity feeds, groups, private messaging, notifications, media, forums and more to WordPress.

= Credits =

BuddyBoss Platform began as a fork of [BuddyPress](https://buddypress.org/) and [bbPress](https://bbpress.org/), and still contains code from both. Both are free software released under the GPL, and we thank the BuddyPress and bbPress contributors for the work this plugin builds on. Copyright for that code remains with its original authors.

= Source code =

The full source code, including the uncompressed JavaScript and SCSS sources and the build configuration (`Gruntfile.js`, `package.json`, `composer.json`), is available at [github.com/buddyboss/buddyboss-platform](https://github.com/buddyboss/buddyboss-platform).

= Documentation =

- [Tutorials](https://www.buddyboss.com/resources/docs/)
- [Code Reference](https://www.buddyboss.com/resources/reference/)
- [Github](https://github.com/buddyboss/buddyboss-platform/wiki)

== Requirements ==

To run BuddyBoss Platform, we recommend your host supports:

* PHP version 7.4 or greater.
* WordPress version 6.3 or greater.
* MySQL version 5.6 or greater, or, MariaDB version 10.0 or greater.
* HTTPS support.

== Installation ==

1. Visit 'Plugins > Add New'
2. Click 'Upload Plugin'
3. Upload the file 'buddyboss-platform-plugin.zip'
4. Activate 'BuddyBoss Platform' from your Plugins page.

**Must-use plugin for presence:** to answer the "who is online" presence requests quickly, BuddyBoss Platform copies a small helper, `buddyboss-performance-api.php`, into `wp-content/mu-plugins/` the first time an administrator opens the dashboard after activation. The helper only loads Platform's presence class for those requests. If the folder is not writable, an admin notice offers the file to download and place there by hand; the plugin works without it, presence requests are just slower.

== Setup ==

1. Visit 'BuddyBoss > Components' and adjust the active components to match your community. (You can always toggle these later.)
2. Visit 'BuddyBoss > Pages' and setup your directories and registration pages. We create a few automatically, but suggest you customize these to fit the flow and verbiage of your site.
3. Visit 'BuddyBoss > Settings' and take a moment to match BuddyBoss Platform's settings to your expectations. We pick the most common configuration by default, but every community is different.
4. Visit 'BuddyBoss > Help' for tutorials on further configuration.

== Frequently Asked Questions ==

= Can I use my existing WordPress theme? =

Yes! BuddyBoss Platform works out-of-the-box with most generic WordPress themes.

= Will this work on WordPress multisite? =

Yes! If your WordPress installation has multisite enabled, BuddyBoss Platform will support the global tracking of blogs, posts, comments, and even custom post types with a little bit of custom code.

Furthermore, BuddyBoss Platform can be activated and operate in just about any scope you need for it to:

* Activate at the site level to only load BuddyBoss Platform on that site.
* Activate at the network level for full integration with all sites in your network. (This is the most common multisite installation type.)
* Enable multiblog mode to allow your BuddyBoss Platform content to be displayed on any site in your WordPress Multisite network, using the same central data.
* Extend BuddyBoss Platform with a third-party multi-network plugin to allow each site or network to have an isolated and dedicated community, all from the same WordPress installation.

== External services ==

BuddyBoss Platform connects to the services below only in the situations described. None of them is contacted unless the feature is in use.

= Google reCAPTCHA =

* **What and when:** if an administrator enables the reCAPTCHA integration and enters their own Google reCAPTCHA keys, the protected forms (for example login and registration) load Google's reCAPTCHA script from `www.google.com`. When such a form is submitted, the site sends the reCAPTCHA response token, your secret key and the visitor's IP address to Google's verification endpoint (`https://www.google.com/recaptcha/api/siteverify`).
* **Who provides it:** Google LLC. [Terms of Service](https://policies.google.com/terms), [Privacy Policy](https://policies.google.com/privacy).

= Link previews =

* **What and when:** when a member includes a link in an activity post, comment, message or discussion, the site fetches that web page from your server to build a preview (title, description and image). Only a normal HTTP request for the linked page is sent; no member data is included.
* **Who provides it:** the website that owns the linked page, under that website's own terms and privacy policy.

= Akismet (forums) =

* **What and when:** only if the separate Akismet plugin is active and configured, new discussions and replies are sent to Akismet for spam checking. That includes the content, the author's name, email address, IP address and user agent, and the page URL.
* **Who provides it:** Automattic Inc. [Terms of Service](https://akismet.com/tos/), [Privacy Policy](https://automattic.com/privacy/).

= BuddyBoss telemetry (opt-in) =

* **What and when:** telemetry is **off by default**. Only if an administrator turns it on under BuddyBoss > Settings, the site periodically sends technical information to `https://analytics.buddyboss.com/wp-json/wp/v1/bb-telemetry`. The data is the site and admin URLs, the WordPress, PHP and database versions, the server software and operating system, multisite status, the installed plugins and themes with their versions, BuddyBoss component and feature settings, active integrations and admin tool usage, the number of activity topics, the status of earlier telemetry deliveries, and a random site ID. If a BuddyBoss licence was entered on the site, its plan, whether a key is stored and its activation status are included (never the key itself). If a supported e-commerce or course plugin is active (for example WooCommerce, MemberPress, LearnDash or LifterLMS), aggregate totals of its sales are included. Other BuddyBoss products installed on the site, such as the BuddyBoss App, can add their own aggregate counts (for example devices and languages). No member content, member personal data, admin email address or licence key is sent.
* **Who provides it:** BuddyBoss. [Terms](https://buddyboss.com/terms/), [Privacy Policy](https://buddyboss.com/privacy-policy/).

= BuddyBoss help articles and integrations list (admin only) =

* **What and when:** when an administrator opens the Help screen or the Integrations list in BuddyBoss > Settings, the site requests the help articles or the list of available integrations from `https://buddyboss.com`. The request carries the site's URL and the Platform version in its user agent, and nothing else.
* **Who provides it:** BuddyBoss. [Terms](https://buddyboss.com/terms/), [Privacy Policy](https://buddyboss.com/privacy-policy/).

= BuddyBoss add-on and upgrade catalog (admin only) =

* **What and when:** when an administrator opens BuddyBoss > Settings, and once a day in the background after an administrator has used the WordPress dashboard, the site fetches two small JSON files from `https://bb-features-marketing.s3.amazonaws.com` (the list of BuddyBoss add-ons that are not installed, and the descriptions and images shown in the upgrade windows of settings that need a paid add-on). The result is cached for six hours. The request is a plain download and carries no information about your site. When BuddyBoss > Settings shows those add-ons and upgrade windows, the administrator's browser loads their icons and pictures from the same address; as for any image, that request carries the browser's IP address and user agent.
* **Who provides it:** BuddyBoss, hosted on Amazon S3. [Terms](https://buddyboss.com/terms/), [Privacy Policy](https://buddyboss.com/privacy-policy/).

= "Chat with Buddy" support assistant (admin only, on click) =

* **What and when:** the Help screen in BuddyBoss > Settings has a "Chat with Buddy" button. Nothing is loaded until an administrator clicks it; then the browser loads the chat widget script from `https://widget.docsbot.ai/chat.js` and the questions typed into the chat are sent to DocsBot AI to generate answers from the BuddyBoss documentation. No site data is sent automatically.
* **Who provides it:** DocsBot AI (Insight Studio LLC). [Terms of Service](https://docsbot.ai/legal/terms-of-service), [Privacy Policy](https://docsbot.ai/legal/privacy-policy).

= Emoji images (WordPress.org) =

* **What and when:** the emoji artwork is not included in the plugin, and the plugin sets no address for it. The emoji picker and emoji rendering use the emoji images WordPress itself is set up to use on the site, read from the settings WordPress prints for its own emoji script. By default that is `https://s.w.org/images/core/emoji/`, and it follows the WordPress `emoji_url` and `emoji_svg_url` filters. On a site that has turned WordPress emoji off, no emoji image is requested: the picker and the content show the device's own emoji. A request carries only the image URL, as for any image on the page.
* **Who provides it:** WordPress.org. [Privacy Policy](https://wordpress.org/about/privacy/).

= Gravatar (profile photos) =

* **What and when:** for a member who has not uploaded a profile photo, and only while Gravatar is allowed as a fallback in the profile photo settings, the photo is requested from `https://www.gravatar.com/avatar/`. The address contains an MD5 hash of the member's email address and is requested by the visitor's browser; with the default "mystery person" setting the site itself also asks Gravatar, at most once every three hours per member, whether a photo exists for that hash.
* **Who provides it:** Automattic Inc. [Terms of Service](https://wordpress.com/tos/), [Privacy Policy](https://automattic.com/privacy/).

= YouTube and Vimeo (admin only, help panels, welcome and upgrade windows) =

* **What and when:** some help panels, welcome windows and upgrade windows in the BuddyBoss admin screens show a short video. Nothing is loaded until an administrator opens such a panel or window; then the browser loads the video player from `https://www.youtube-nocookie.com` or `https://player.vimeo.com`. No site data is sent by the plugin.
* **Who provides it:** Google LLC ([Terms of Service](https://www.youtube.com/t/terms), [Privacy Policy](https://policies.google.com/privacy)) and Vimeo.com, Inc. ([Terms of Service](https://vimeo.com/terms), [Privacy Policy](https://vimeo.com/privacy)).

= Share links on blog posts (Facebook, LinkedIn, X, WhatsApp) =

* **What and when:** if an administrator enables share buttons for blog posts, each button is a plain link to that network's own share page (`https://www.facebook.com/sharer/sharer.php`, `https://www.linkedin.com/sharing/share-offsite/`, `https://twitter.com/intent/tweet` or `https://api.whatsapp.com/send`). Nothing is loaded from these services and nothing is sent to them until a visitor clicks a button; the link then carries the title and the address of the post being shared, and the visitor continues on that network's website.
* **Who provides it:** Meta Platforms, Inc. for Facebook ([Terms of Service](https://www.facebook.com/terms.php), [Privacy Policy](https://www.facebook.com/privacy/policy/)) and WhatsApp ([Terms of Service](https://www.whatsapp.com/legal/terms-of-service), [Privacy Policy](https://www.whatsapp.com/legal/privacy-policy)); LinkedIn Corporation ([User Agreement](https://www.linkedin.com/legal/user-agreement), [Privacy Policy](https://www.linkedin.com/legal/privacy-policy)); X Corp. ([Terms of Service](https://x.com/en/tos), [Privacy Policy](https://x.com/en/privacy)).

== Changelog ==

= 3.8.4 =
* Bug: Forums - Fixed permission checks for marking forum replies as spam
* Bug: Members - Fixed permission checks for member details in the members list
* Bug: Members - Fixed permission checks for member connection requests
* Bug: ReadyLaunch - Fixed an issue where formatting was lost when editing forum topics and replies

= 3.8.3 =
* Enhancement: Compatibility - Added minimum PHP and WordPress version requirements so the plugin cannot be activated on unsupported versions
* Enhancement: Core - Added extra security checks to several requests that change settings or data
* Enhancement: Core - Improved how member switching ("View As") handles the original user's session
* Enhancement: Core - Improved validation of webcam profile photo captures and folder permissions for avatars and covers
* Enhancement: Core - Replaced an outdated popup library with an accessible, maintained one
* Enhancement: Core - Stopped switching the active theme when the plugin is deactivated
* Enhancement: Core - Updated outdated third-party libraries
* Enhancement: LearnDash - Stopped deactivating the "LearnDash & bbPress Integration" plugin automatically and added an admin notice instead
* Enhancement: Security - Improved permission checks for group invites and group avatars in the REST API
* Bug: Activity - Fixed an issue where nested comment replies could appear as top-level comments
* Bug: Activity - Fixed an issue where shared posts appeared empty and forum activities could not be shared on the web
* Bug: Core - Fixed an issue where some pages could return a "page not found" error after plugin updates
* Bug: Groups - Fixed an issue where searching groups in a second language (WPML) missed some groups
* Bug: Members - Fixed an issue where @mention search still matched members by their old name after they changed it
* Bug: Performance - Fixed an issue where media, video and document actions and deleting a user cleared the entire site cache and slowed down large sites
* Bug: Profiles - Fixed an issue where profile field options were sorted incorrectly in English when English is not the site's default language (WPML)
* Bug: ReadyLaunch - Fixed an issue where a topic stayed selected in the activity feed after switching back to All
* Bug: ReadyLaunch - Fixed an issue where editing a News Feed post placed the cursor at the start of the text instead of the end
* Bug: Security - Fixed a privacy issue with comment media in private groups for signed-out visitors
* Bug: Security - Fixed a privacy issue with document actions on activity posts for logged-out visitors
* Bug: Security - Fixed a privacy issue with files attached to forum replies awaiting moderation
* Bug: Security - Fixed a privacy issue with the Read more link on activity posts for logged-out visitors
* Bug: Translations - Fixed an issue where the Settings 2.0 admin screens were not translated

= 3.8.2 =
* Enhancement: Videos - Added support for uploading videos in parts, so the Next Gen app can upload videos over 100 MB on sites behind Cloudflare
* Bug: Forums - Fixed an error that stopped forums from loading in the app on sites using WooCommerce
* Bug: Media - Fixed an issue where photos and file previews showed as broken on sites using ReadyLaunch with the blog page enabled
* Bug: Media - Fixed an issue where photos taken on an iPhone in HEIC format failed to upload or showed as broken posts
* Bug: Media - Fixed an issue where the default allowed file types were missing in the document and video settings
* Bug: Messages - Added a lighter inbox API response for faster loading, and archived threads no longer appear in the default inbox
* Bug: Moderation - Fixed an issue where report and block popups were added to every page for logged-out visitors
* Bug: Notifications - Fixed an issue where the app received an error when marking a notification as read after accepting a connection request or group invite
* Bug: ReadyLaunch - Fixed an issue where the More button in the activity topics bar overlapped the filters on member timelines
* Bug: ReadyLaunch - Fixed an issue where the Shop tab in member profiles was empty on sites using WooCommerce
* Bug: ReadyLaunch - Fixed an issue where uploaded images showed as broken links in activity posts
* Bug: Core - Fixed an issue where some community content could still be loaded by logged-out visitors on private websites
* Bug: Core - Strengthened permission checks for changing group member roles
* Bug: Core - Strengthened permission checks for editing albums
* Bug: Core - Strengthened privacy checks so private documents, photos and videos are only shown to members who can see them

= 3.8.1 =
* Bug: Activity - Fixed an issue where the close button on the discussion quick reply window did not work in the activity feed
* Bug: Activity - Fixed an issue where the Edit option disappeared from the activity More Options menu when commenting was turned off
* Bug: Activity - Fixed an issue where the emoji picker and topic dropdown were cut off on mobile and tablet screens in the post form
* Bug: Blog - Fixed an issue where Member Blog pagination links broke and ignored the selected sort order
* Bug: Core - Fixed a critical error that could make the website unavailable on the front end
* Bug: Email - Fixed an issue where custom links could not be added in the email template editor
* Bug: Email - Fixed an issue where WordPress system emails contained invalid markup around the user avatar
* Bug: Groups - Fixed an issue where group members did not load when editing a group in the admin while BuddyPress Group Email Subscription was active
* Bug: Groups - Fixed issues with the member search in group Manage > Members, including the reset button, the Enter key, and searches stopping after the first letter
* Bug: Media - Fixed an issue where PHP symlink warnings flooded the error log on every media page load
* Bug: Media - Fixed an issue where renaming a document or folder to an empty name appeared to succeed without showing an error
* Bug: Members Account - Fixed an issue where saving an unchanged email address containing an apostrophe or ampersand created a false pending email change
* Bug: Notifications - Fixed an issue where admins viewing another member's notification settings saw their own preferences instead
* Bug: Notifications - Fixed an issue where notification counts could show incorrect numbers
* Bug: Notifications - Fixed an issue where some notifications were incorrectly treated as read-only
* Bug: Security - Fixed a security issue related to access to private activity content
* Bug: Security - Fixed a security issue related to document privacy settings
* Bug: Security - Fixed a security issue related to member invitations in the REST API
* Bug: Security - Fixed a security issue related to renaming documents
* Bug: Security - Fixed several security issues in the REST API related to access permissions

= 3.8.0 =
* Enhancement: Members - Added an option to load member and group lists with infinite scroll
* Bug: Activity - Fixed an error message shown when pasting Google Maps links into an activity post
* Bug: Activity - Fixed an issue where link previews showed a member avatar instead of the page image
* Bug: Activity - Fixed an issue where link previews kept loading and never appeared
* Bug: Activity - Fixed an issue where older posts without a title could not be updated from the app after post titles were made required
* Bug: Activity - Fixed incorrect times shown on the admin Activity screen
* Bug: Core - Fixed an issue where regular pages could show a 404 error until permalinks were saved again
* Bug: Core - Fixed repeated database queries that slowed down page loads
* Bug: Elementor - Fixed an issue where Elementor global colors and fonts could stop showing on the site
* Bug: Email - Fixed an issue where the email digest did not work with some email sending plugins
* Bug: Forums - Fixed an issue where membership access settings on forums were not saved correctly
* Bug: Forums - Fixed PHP 8.3 errors when forum discussions are enabled
* Bug: Groups - Fixed an issue where group email notifications were not sent for some groups
* Bug: Groups - Fixed an issue where line breaks in group descriptions were removed when editing from the dashboard
* Bug: Groups - Fixed an issue where the group type list did not appear on the group settings page with ReadyLaunch enabled
* Bug: Media - Fixed an issue where video thumbnails were missing in comments and small videos slowed down page loads
* Bug: Members - Fixed incorrect joined dates on member cards for sites in other languages
* Bug: Messages - Fixed an issue where delayed email notifications for new messages were not sent after turning on Private Messaging
* Bug: Moderation - Fixed an issue where reports for hidden posts with multiple images showed an unknown reporter and a broken link
* Bug: Notifications - Fixed an issue where notification preferences could save unexpected values
* Bug: ReadyLaunch - Fixed an issue where the Messages and Notifications quick links in the mobile menu could not be tapped
* Bug: ReadyLaunch - Fixed issues with error messages and post status not updating correctly when managing media in pop-up windows
* Bug: ReadyLaunch - Fixed the description placeholder text shown when uploading photos, videos and documents
* Bug: Translations - Fixed an issue where profile field section labels were not translated in the Profile Completion widget
* Bug: Translations - Fixed an issue where translated gender values did not show on the profile page

= 3.7.2 =
* Bug: Activity - Fixed an issue where an activity post containing only an emoji could not be posted
* Bug: Core - Fixed a limitation in the API cache so the app can store separate cached responses for each app language
* Bug: Elementor - Fixed an issue where the Elementor activity widget lost its custom layout after deleting media from a post
* Bug: Media - Fixed an issue where choosing Move on an activity document opened the wrong popup when the feed had several document posts
* Bug: Messages - Fixed an issue where messages that had been read still appeared in bold like unread messages
* Bug: Moderation - Fixed an issue where long reasons were cut off when viewing a report on reported content
* Bug: Profiles - Fixed an issue where the profile photo options could not be reached using the keyboard
* Bug: Translations - Fixed an issue where formatting options in the rich text editor could not be translated

= 3.7.1 =
* Bug: Activity - Fixed a slowdown caused by activity post drafts with pasted images taking up too much storage
* Bug: Activity - Fixed an issue where long links in activity post titles did not wrap on mobile and desktop
* Bug: Core - Fixed a broken Roadmap link in the plugin description
* Bug: Core - Fixed an issue where some scheduled background cleanup tasks for media, videos and documents were not running
* Bug: Core - Fixed an issue where the settings page layout did not expand to full width when a meta box was visible
* Bug: Elementor - Fixed an issue where the activity feed layout broke after deleting media in the Elementor activity widget
* Bug: Groups - Fixed a security issue related to comments on private and hidden group posts
* Bug: Media - Fixed an issue where saving a photo or video description caused an unnecessary failed request in the background
* Bug: Media - Fixed an issue where video uploads over 100 MB failed in forum discussions on sites behind Cloudflare
* Bug: ReadyLaunch - Fixed a display issue with the radio buttons in the ReadyLaunch onboarding wizard

= 3.7.0 =
* Enhancement: Core - Moved Videos, Documents, Animated GIFs and Group Subscription to the Addons plugin, with existing customers keeping access
* Bug: Activity - Fixed an issue where the app's "Only Me" activity filter showed posts from other members
* Bug: Activity - Fixed several issues with activity topics, including required-topic checks, topic links and cleanup when topics are deleted
* Bug: Core - Fixed an issue where emoji images did not display correctly
* Bug: Groups - Fixed an issue where group names containing double quotes were cut off and lost when saved
* Bug: Groups - Fixed an issue where group organizers who are not site administrators could not add topics to their own group
* Bug: Groups - Fixed an issue where the group name was missing from the delete confirmation and cut off in the groups list
* Bug: Groups - Fixed an issue where WP Fusion settings boxes were missing from group edit screens
* Bug: Members - Fixed an issue where admins could not manually activate pending users when Google reCAPTCHA was enabled
* Bug: Notifications - Fixed an issue where mention notifications for comments on event activities did not link to the right page

= 3.6.2 =
* Bug: Activity - Fixed an issue where comment reactions stopped working when reactions were turned off for activity posts
* Bug: Activity - Fixed an issue where editing an activity comment wrongly increased the comment count
* Bug: Core - Fixed an issue where the app could not load profile forum topics when a security plugin's username protection was turned on
* Bug: Core - Strengthened permission checks for media previews, video thumbnails, invites, drafts and private messages
* Bug: Email - Fixed an issue where message emails sent together could show the wrong sender avatar and profile link
* Bug: Forums - Fixed an issue where logged-out visitors could not reply to existing replies in public discussions with anonymous posting enabled
* Bug: Forums - Fixed an issue where videos in discussions and replies did not show a preview in the app
* Bug: Translations - Fixed an issue where some Report text in the Turkish translation was worded incorrectly

= 3.6.1 =
* Bug: Activity - Fixed PHP warnings in activity feed caused by invalid cached activity data
* Bug: Core - Fixed a security issue in how activity post drafts are saved
* Bug: Core - Fixed an issue where Private Website protection did not fully cover some restricted content
* Bug: Core - Fixed an issue where Private Website protection did not fully cover file download links
* Bug: Groups - Fixed a permissions issue with creating folders in group documents
* Bug: Groups - Fixed an out-of-memory error that could occur when uploading media in very large groups
* Bug: LearnDash - Fixed an issue cached API responses, causing the app's course screen to show placeholder content instead of the actual course curriculum
* Bug: Media - Fixed an issue where profile completion did not recognize avatars and cover photos when media offloading was enabled
* Bug: Messages - Fixed a slowdown that made pages load very slowly on large sites with many members and unread message notifications
* Bug: Messages - Fixed an issue where some conversations in the app incorrectly showed that new messages could not be sent
* Bug: ReadyLaunch - Fixed an issue where a stray divider line appeared in the group header for logged-out visitors
* Bug: ReadyLaunch - Fixed an issue where discussion tags overflowed their container when a discussion had many tags

= 3.6.0 =
* Enhancement: Social Login - Added frontend Two-Factor Authentication management under Account - Security, allowing members to securely set up and manage 2FA and use it seamlessly with BuddyBoss Social Login
* Bug: Groups - Fixed an issue where group members could not move documents into a group folder created by another member
* Bug: Media - Fixed a display issue where the page layout broke after deleting all photos, videos or documents in comment and media pop-ups
* Bug: Media - Fixed an issue where the empty album message was not shown after deleting the last photo or video in an album
* Bug: Members - Fixed an issue where using the browser's back button after searching members showed a "Confirm Form Resubmission" error instead of the members list
* Bug: ReadyLaunch - Fixed an issue where the comment box appeared inside the activity post and the layout broke after editing an activity or deleting its media

= 3.5.1 =
* Bug: Activity - Fixed an issue where a blocked member's posts and activity were still visible in the activity feed
* Bug: Activity - Fixed an issue where the activity post editing time limit could become invalid, causing the settings page to show the wrong value and editing to stop working correctly
* Bug: Core - Fixed an issue where administrators were unable to edit other users’ profile settings
* Bug: Groups - Fixed an issue where the group invite member list took a long time to load
* Bug: Login - Fixed an issue where the login security check (reCAPTCHA) could expire before a form was submitted, incorrectly locking out legitimate users
* Bug: ReadyLaunch - Fixed a display issue where the password show/hide icon appeared above the password field instead of inside it in ReadyLaunch
* Bug: Translations - Fixed an issue where translated text for the post reporting options did not appear on the site

= 3.5.0 =
* New Feature! Notification - Turn a flood of notification emails into a single daily or weekly Email Digest, with each member choosing their own frequency
* Bug: Core - Fixed an issue that could cause the app to crash when the BuddyBoss Addons plugin was not activated
* Bug: Core - Fixed an issue where clicking "View details" on the BuddyBoss products not showing update details
* Bug: Core - Fixed inconsistencies where member hover cards were not appearing correctly in some areas like groups, forums, and activity feeds
* Bug: Core - Updated the BuddyBoss products compatibility version with the latest WordPress version as unknown
* Bug: Forums - Fixed an issue where changing a forum discussion's visibility to private was silently reverted back to public after saving
* Bug: Group - Fixed an issue where group album edit options were incorrectly visible to non-members and logged-out users
* Bug: Groups - Fixed an issue where the group type shortcode did not display groups when added to a WordPress page
* Bug: Media - Fixed an issue where the "no photos or videos found" message disappeared after renaming an empty album
* Bug: Profiles - Fixed a privacy issue where a member's full name could still appear in page source code and social sharing previews even when only their first name was set to display
* Bug: Profiles - Fixed a security issue where new users could be granted incorrect account permissions during self-registration
* Bug: Profiles - Fixed an issue where using a Biography field inside a repeater field set could duplicate the field and overwrite a member's WordPress biography
* Bug: Profiles - Fixed an issue where visibility and requirement options,were missing for the Last Name profile field
* Bug: ReadyLaunch - Fixed a display issue with reaction icons on activity comments in ReadyLaunch
* Bug: ReadyLaunch - Fixed a styling issue with the "Sent from [Group]" label shown in group message threads in ReadyLaunch
* Bug: ReadyLaunch - Fixed a styling issue with the guest information fields shown when starting a discussion anonymously in ReadyLaunch
* Bug: ReadyLaunch - Fixed an issue where the Courses link did not work correctly when a custom course URL slug was set
* Bug: ReadyLaunch - Fixed an issue where the Forum menu icon was missing from the group admin sidebar when a custom forum URL was used
* Bug: Translations - Fixed an issue where interface text could appear in the wrong language on multilingual sites

= 3.4.4 =
* Enhancement: Members - Added Member Directory settings to the REST API, allowing apps to access configured directory elements, profile actions, and primary actions
* Bug: Core - Fixed an issue where the Profile Visibility API ignored enforced visibility settings, allowing users to select and save visibility options restricted by administrators

= 3.4.3 =
* Bug: Access Controls - Fixed Access Control settings not saving when only the restriction type or membership provider was changed
* Bug: Login - Fixed reCAPTCHA login verification blocking sign-ins on third-party login forms such as MemberPress; verification now applies only to the WordPress and BuddyBoss login forms it is rendered on

= 3.4.2 =
* Bug: Activity - Added two new objects to the Activity REST API
* Bug: Core - Fixed the issue where the addon plugin was not installing and activating automatically according to the active plan
* Bug: Login - Fixed a server-side verification bypass that allowed CAPTCHA validation to be skipped when the response field was missing

= 3.4.1 =
* Enhancement: Core - Updated add-on listing in settings and improvements

= 3.4.0 =
* Enhancement: Improved plan and feature management, laying the groundwork for plan options

= 3.3.0 =
* Enhancement: Profiles - Added a new "Bio" profile field mapped to the WordPress biographical info field

= 3.2.0 =
* New Feature! - Added the Blogs feature with post bookmarking and blog category subscriptions, plus support for the Member Blogging add-on

= 3.1.2 =
* Enhancement: Notification - Added notification cleanup support to remove orphaned notification metadata

= 3.1.1 =
* Bug: Activity - Fixed an issue where clicking a mention notification wouldn’t open the feed post if the Activity tab was hidden from profile navigation
* Bug: Activity - Fixed an issue where site admins could see private/hidden group activity in the activity feed but couldn’t open the individual activity post
* Bug: Core - Fixed a fatal error that could prevent members from logging in when the Imagick PHP extension isn’t installed on the server
* Bug: Core - Fixed an issue in the WordPress Dashboard where the original group creator couldn’t be removed from a group’s member list
* Bug: ReadyLaunch - Fixed an issue where renaming or saving a document folder incorrectly showed a “special characters not supported” error and prevented saving

= 3.1.0 =
* New Feature! - Introduced a new Help & Support Center page in the BuddyBoss admin, providing site administrators with quick access to documentation and the ability to grant site access to the support team by attaching support tickets
* New Feature! - Introduced a new PeepSo Migration Tool to simplify the migration process from PeepSo to BuddyBoss platform and redesigned the Tools page in the BuddyBoss admin for improved usability
* New Feature! - The Integrations page in BuddyBoss admin has been redesigned with a new grid layout, making it easier to browse, search, and install available third-party add-ons directly from your admin settings
* Bug: Activity - Fixed an issue in the BuddyBoss App where the ‘Report Comment’ option was appearing multiple times for the same blog post comment
* Bug: Activity - Fixed an issue where post and comment reactions were not working correctly
* Bug: Activity - Fixed an issue where the emoji picker was not opening in the activity comment form when using ReadyLaunch
* Bug: Core - Added backward compatibility so third-party plugin metaboxes now properly display and save in the new BuddyBoss backend settings modals
* Bug: Core - Fixed a security vulnerability in the member search functionality by properly sanitizing search input to prevent potential SQL injection
* Bug: Core - Fixed a UI display issue with the New Settings side panel that was affecting users on Mac Safari browser
* Bug: Core - Fixed an issue where drag-and-drop reordering of profile fields between sections was not working in the BuddyBoss admin
* Bug: Core - Fixed an issue where long usernames were not wrapping correctly on mobile, causing the last character to appear on a separate line
* Bug: Core - Fixed an issue where reCAPTCHA could not be disabled through the BuddyBoss Settings and would re-enable itself after an update
* Bug: Core - Fixed multiple UI alignment and display issues in the New Settings interface, including the search loader, search result icons, and reaction button icon picker
* Bug: Forums - Fixed the Forum Feature Image picker to now include the WordPress Media Library, allowing you to select existing images instead of always uploading a new one
* Bug: Groups - Fixed an issue where clearing a group activity title would automatically restore the previously saved title instead of leaving it empty
* Bug: Groups - Fixed an issue where moving files between folders in the Group Documents section was not functioning correctly
* Bug: Groups - Fixed an issue where the ‘Move’ button in the Group Documents section was not working and caused a JavaScript error
* Bug: Login - Fixed a JavaScript error that occurred on the registration page when the email confirmation field was disabled in settings
* Bug: Messages - Fixed a regression where subscribers were unable to send private messages to other subscribers even when the messaging access settings allowed it
* Bug: Messages - Fixed an issue where the private messages dropdown was not showing messages when accessed from the activity detail page
* Bug: Profiles - Fixed a security vulnerability in Advanced Profile Search where a search filter value was not properly sanitized before use in a database query
* Bug: ReadyLaunch - Fixed a styling issue with the profile photo upload section on the mobile Edit Profile page in ReadyLaunch
* Bug: ReadyLaunch - Fixed a UI issue in ReadyLaunch where navigation items with sub-menus were not displaying correctly when placed under the ‘More’ menu
* Bug: ReadyLaunch - Fixed an issue in ReadyLaunch where the mentions dropdown in the activity post form was hidden behind the modal and not accessible
* Bug: ReadyLaunch - Fixed an issue in ReadyLaunch where the privacy option was not properly disabled and the group avatar was not displaying in the group activity post form
* Bug: ReadyLaunch - Fixed an issue where WooCommerce profile tabs were not visible on member profiles when ReadyLaunch was enabled
* Bug: ReadyLaunch - Fixed the display of deleted messages in ReadyLaunch so they now appear visually distinct from normal message text
* Bug: ReadyLaunch - Fixed the notifications dropdown in the admin bar to display correctly when ReadyLaunch is enabled
* Bug: ReadyLaunch - Resolved ReadyLaunch issues including navigation flow, icons, console errors on the comment, and various UI issues

= 3.0.5 =
* Bug: Core - Enhanced xProfile REST API data handling to prevent object deserialization
* Bug: ReadyLaunch - Resolved an issue where Activity Feed sidebar widget settings in ReadyLaunch could not be saved, resulting in a validation error and failed settings update

= 3.0.4 =
* Enhancement: Activity - Added Activity Sharing REST API support

= 3.0.3 =
* Bug: Core - General bug fixes, performance & stability improvements
* Bug: MemberPress - Fixed an error on MemberPress lesson pages caused by ReadyLaunch sidebar rendering

= 3.0.2 =
* Bug: Profiles - Fixed an issue where the Extended Profile tab was empty when admins viewed a user's profile

= 3.0.1 =
* Bug: Core - General bug fixes, performance & stability improvements

= 3.0.0 =
* New Feature! - Introduces the new React-based Backend Settings 3.0 interface with instant actions, reorganized navigation, and a unified design system for a cleaner, more user-friendly admin experience

= 2.21.1 =
* Bug: Profiles - Fixed an issue where users could not accept friend requests due to missing friendship ID in the markup
* Bug: ReadyLaunch - Fixed nested comments UI issues when ReadyLaunch is enabled
* Bug: ReadyLaunch - Fixed on-screen notifications not working and UI inconsistencies when ReadyLaunch is active

= 2.21.0 =
* Bug: Activity - Fixed an issue where deleting a single media item from an activity with multiple media temporarily removed the entire activity
* Bug: Activity - Fixed an issue where replies to spammed activity comments were not displayed while still being counted
* Bug: Core - Fixed incorrect API documentation by updating the method from GET to POST
* Bug: Media - Fixed a security issue by enforcing proper permission checks to prevent unauthorized album edits
* Bug: Media - Fixed duplicate AJAX calls for document folder and media album views when using the move action with page request setting enabled
* Bug: Messages - Fixed a PHP 8+ fatal error in Messages caused by invalid message data handling in avatar rendering
* Bug: Notifications - Fixed an issue where activity push notifications were not sent when a blog post was published
* Bug: ReadyLaunch - Fixed an issue where document folder and file privacy could not be changed when ReadyLaunch was enabled
* Bug: ReadyLaunch - Fixed an issue where ReadyLaunch styles loaded on login and registration pages even when disabled
* Bug: ReadyLaunch - Fixed Connections and My Network widgets to hide when no data is available, show correct user data, and resolved ReadyLaunch sidebar settings mismatch

= 2.20.0 =
* Bug: Activity - Fixed an issue where the Reply button was missing on comments that reached the maximum nesting level, preventing users from continuing the conversation in the thread
* Bug: Core - Fixed an issue where Help page cards displayed full article content instead of a short preview when an excerpt was not available, breaking the card layout
* Bug: Core - Fixed an issue where long forum discussion titles without spaces were breaking the search results page layout
* Bug: Forums - Fixed an issue where the GIF picker popup was cut off and partially hidden when used inside the New Discussion or Topic Reply modal in forums
* Bug: Giphy - Fixed a fatal error that could occur when the site was unable to connect to the Giphy service due to network or firewall issues
* Bug: Media - Fixed an issue where the photo and video count in albums was not updating immediately after adding or removing items
* Bug: Media - Fixed an issue where video thumbnails would disappear and a duplicate "Generating Thumbnail" spinner appeared when attempting to change a video thumbnail
* Bug: ReadyLaunch - Fixed an issue where creating a subfolder inside an empty folder was incorrectly placing it at the root level instead of within the selected folder
* Bug: ReadyLaunch - Fixed an issue where posting only emojis in a discussion reply was not working when ReadyLaunch was enabled
* Bug: ReadyLaunch - Fixed an issue where the comment button was not working on the single activity page when ReadyLaunch was enabled
* Bug: ReadyLaunch - Fixed an issue where the Reply button on forum posts was not responding when ReadyLaunch enabled.
* Bug: ReadyLaunch - Fixed an issue where the Send Invite button was incorrectly greyed out on the Members page when either the Email Subject or Email Content option was unchecked in Invite settings
* Bug: ReadyLaunch - Fixed inconsistent dropdown styling across media, video, document, album, and forum modals
* Bug: ReadyLaunch - Fixed the misaligned and duplicated "Move Document" modal that appeared when moving a document from the activity view more comments popup
* Bug: ReadyLaunch - Fixed UI issues with broken icons and misaligned layout in the Media Security & Performance settings page when ReadyLaunch was enabled

= 2.19.0 =
* Bug: Activity - Fixed a fatal error on the Activity admin edit screen when Akismet is enabled
* Bug: Activity - Fixed an issue where moved documents still appeared in the original folder until the activity page was refreshed
* Bug: Core - Resolved a vulnerability that allowed unauthenticated access to document folder views
* Bug: Media - Fixed an issue where videos in the activity feed were not playing correctly on macOS Safari and iOS devices
* Bug: Media - Updated album permissions and server-side validation so members can no longer upload, edit, or delete photos/videos in other users’ group albums, ensuring consistent and secure behavior across app and web
* Bug: MemberPress - Fixed UI inconsistencies in MemberPress Courses by aligning icons, colors, and spacing with the BuddyBoss Platform design
* Bug: ReadyLaunch - Fixed an issue where the Group Leave confirmation modal in ReadyLaunch was misaligned and displayed incorrectly
* Bug: ReadyLaunch - Fixed an issue where the loader was not displayed while fetching subscription data in Notification Settings
* Bug: ReadyLaunch - Fixed search filter dropdown options being cut off on smaller screen sizes
* Bug: ReadyLaunch - Fixed the Members listing page loader to maintain a proper 1:1 aspect ratio in ReadyLaunch Grid view
* Bug: ReadyLaunch - Resolved dropdown positioning issue for the last message threads in ReadyLaunch
* Bug: ReadyLaunch - Resolved icon flicker and incorrect state display for the group subscription button in ReadyLaunch
* Bug: ReadyLaunch - Resolved Show More button misalignment on ReadyLaunch media pages for small screens

= 2.18.0 =
* Enhancement: Translations - Added new hooks to extend BuddyPress Multilingual 1.8.3 compatibility with BuddyBoss Platform components
* Bug: Activity - Fixed a fatal error where the Activity Feed block caused pages to load empty when Platform Pro was not installed
* Bug: Activity - Fixed an issue where newsfeed filter labels were incorrectly lowercased
* Bug: Blog - Resolved an issue where the Report action was missing on comments at the maximum threading depth
* Bug: Core - Fixed a critical security issue that allowed unauthorized users to delete media attachments belonging to other users
* Bug: Core - Fixed issues where uploaded document size showed as 0 when Remove Local Media was enabled and videos were not immediately playable after upload
* Bug: Core - Improved Share Posts experience with UI enhancements & post preview support
* Bug: Core - Resolved PHP notice related to early translation loading
* Bug: Core - Resolved security vulnerabilities that allowed unauthorized users to modify video and media privacy and descriptions
* Bug: Media - Fixed a security issue by adding proper permission checks to prevent unauthorized video moves between albums
* Bug: Media - Fixed incorrect album video counts and visibility when moving videos with Redis cache enabled
* Bug: Messages - Resolved a server-specific issue causing the Messages right sidebar not to load when the Media component was active
* Bug: ReadyLaunch - Fixed an issue where the Move button for photos and videos did not work from the activity feed in ReadyLaunch
* Bug: ReadyLaunch - Fixed ReadyLaunch My Network to display only the 10 most recent users and corrected the ‘See All’ link behavior
* Bug: ReadyLaunch - Resolved ReadyLaunch issue where removed media remained attached after being removed from the dropzone
* Bug: Translations - Fixed an issue where the ‘More’ button in the Activity Topic filter was not translatable using Loco Translate
* Bug: Translations - Fixed an issue where Topics were not translated when using WPML

= 2.17.0 =
* Bug: Activity - Fixed an issue where apostrophes  in activity post titles were displayed incorrectly in the BuddyBoss App for activities posted from the web
* Bug: Activity - Fixed an issue where embed link previews were unnecessarily refreshed when changing the activity topic
* Bug: Activity - Fixed an issue where GIF posts were not visible to non-logged-in users across Activity Feed
* Bug: Activity - Fixed an issue where links on activity pages could not be opened in a new window on iPhone devices
* Bug: Activity - Fixed an issue where multiple videos could play at the same time in the news feed; starting a new video now automatically pauses the previous one
* Bug: Activity - Fixed an issue where users were unable to edit group-related posts from the news feed
* Bug: Core - Fixed a security vulnerability that allowed unauthorized access to protected or paid media files via document preview URLs
* Bug: Core - Fixed an issue where both Profile and Members menus were incorrectly highlighted at the same time when viewing the logged-in user’s profile
* Bug: Core - Fixed an issue where link previews were not displaying correctly for private communities, ensuring previews now work properly across all pages
* Bug: Core - Fixed an issue where the “Select All” checkbox on the WordPress Plugins page did not work when BuddyBoss Platform was active
* Bug: Core - Fixed an issue where the “Settings Saved” admin notice appeared twice on non-BuddyBoss settings pages
* Bug: Email - Fixed an issue where password reset emails were not sent when ReadyLaunch was enabled
* Bug: Forums - Fixed a visual alignment issue with the “Notify me of new replies” checkbox in forum discussion modals
* Bug: Forums - Fixed an issue where forum topic order was incorrect when sticky or super-sticky discussions were enabled
* Bug: Forums - Fixed an issue where Super Sticky forum discussions were not working properly
* Bug: Groups - Fixed an issue where group organizers were unable to reply to sub-forum topics when the parent forum was associated with a hidden group
* Bug: Groups - Improved Group Filters styling to fix layout and UI issues when using default WordPress themes like Twenty Twenty-One
* Bug: Media - Fixed an issue where Dubb video links did not generate previews in activity posts
* Bug: Media - Fixed issues with album, including adding items via the Select Album option and deleting newly added media without page reload
* Bug: Messages - Improved the notice UI on the Send Message screen for groups with zero members to match consistent styling across the platform
* Bug: Profiles - Fixed an issue where Advanced Profile Search returned incorrect results when the Date Range field was present but not selected
* Bug: ReadyLaunch - Fixed album UI and messaging issues in ReadyLaunch, ensuring correct display on Profile and Group album pages
* Bug: ReadyLaunch - Fixed an issue where Google reCAPTCHA did not appear on the Registration, Login, and Forgot Password pages when ReadyLaunch was enabled
* Bug: ReadyLaunch - Fixed an issue where ReadyLaunch message and notification menus were visible to non-logged-in users
* Bug: ReadyLaunch - Fixed an issue where the discussion reply form displayed an empty warning message
* Bug: ReadyLaunch - Fixed an issue where updated video thumbnails in group and member video tabs did not reflect immediately in ReadyLaunch and required a page reload
* Bug: ReadyLaunch - Fixed an issue where users were unable to create or edit albums in ReadyLaunch
* Bug: ReadyLaunch - Fixed notice styling issues to align with the ReadyLaunch design system, including improved colors, spacing, and dark theme consistency
* Bug: ReadyLaunch - Fixed UI issues on the Group Pending Invitations page in ReadyLaunch, ensuring the loader and pagination display correctly
* Bug: Social Login - Fixed an issue where Google SSO registration failed with Japanese nicknames by adding proper validation and handling during username generation
* Bug: Widget - Fixed an issue where the Profile Cover Photo option appeared in the Profile Completion widget even when cover photo upload was disabled

= 2.16.1 =
* Bug: Core - Enhanced the license activation system with improved rate limiting and stability fixes to strengthen security

= 2.16.0 =
* Enhancement: Core – Improved the licensing service to reduce interruptions and increase the grace period when a license is not initially detected
* Bug: Activity - Added a tooltip on the Post button to indicate when a post title is required
* Bug: Activity - Fixed an issue where the topics section appeared clunky during initial page load
* Bug: Core - Corrected a malformed CSS transition property to restore proper hover and transition effects across the platform
* Bug: Forums - Fixed an issue where email notifications were not sent for discussions created or scheduled from the backend
* Bug: Groups - Fixed an issue where the Group List View automatically refreshed and redirected to the group feed instead of displaying sub-groups
* Bug: LearnDash - Fixed an issue where pagination disappeared for LearnDash quiz listings with more than 20 items when Platform was active
* Bug: MemberPress - Fixed a PHP fatal error when accessing locked MemberPress lessons/quizzes and improved the UI styling for the lessons list on course pages
* Bug: Messages - Fixed a playback conflict where YouTube videos would auto-play when a Video.js clip was played in picture-in-picture mode, ensuring only the active Video.js video plays
* Bug: Profiles - Fixed an issue where profile details fields became non-editable on the frontend when a “no self-select” profile type field was assigned to a user
* Bug: ReadyLaunch - Fixed a layout issue causing the activity privacy dropdown to appear oversized when ReadyLaunch was enabled
* Bug: ReadyLaunch - Fixed an issue where emoji reactions were not appearing in forums when ReadyLaunch was enabled with another theme
* Bug: ReadyLaunch - Improved mobile responsiveness in ReadyLaunch by fixing submenu overflow, activity sorting dropdown issues, and restoring emoji picker functionality
* Bug: Translation - Fixed an issue where certain text strings across the platform were not translatable

= 2.15.3 =
* Bug: Giphy - Fixed GIFs not auto-playing on page load in messages and activity feeds
* Bug: WPML - Fixed an issue where hover cards failed to load data when WPML was active due to home URLs ending with a trailing slash

= 2.15.2 =
* Enhancement: Core - Implemented a notice for media privacy change handling

= 2.15.1 =
* Enhancement: Core - Improved reliability of license status checks by optimizing API requests to prevent delays experience

= 2.15.0 =
* New Feature! - Added support for the new Gamification, Offload Media, and Sharing features, enabling seamless integration and enhanced functionality across the BuddyBoss Platform

= 2.14.4 =
* Bug: Core - Fixed an issue where theme updates were not being received

= 2.14.3 =
* Bug: Core - Fixed an issue where Polls, Scheduled Posts, and Reactions were not working correctly on site

= 2.14.2 =
* Bug: Core - Fixed the license rate limit error and proper error handling

= 2.14.1 =
* Bug: Core - Fixed a fatal error causing the Zoom integration to break

= 2.14.0 =
* New Feature! Core - Implemented a new licensing system for BuddyBoss plugins and theme

= 2.13.1 =
* Bug: LearnDash - Fixed BuddyBoss Theme compatibility with LearnDash Modern UI templates to ensure lessons, topics, and courses display correctly

= 2.13.0 =
* New Feature! Activity - Added Featured Image above post content in activity and group posts, making feeds more visual and engaging
* New Feature! Activity - Added support for Post Titles and H3/H4 text formatting in activity feeds, helping communities stay organized and posts easier to read

= 2.12.0 =
* Bug: Activity - Fixed issue where activity filters still applied a removed topic filter instead of working independently
* Bug: Activity - Fixed issue where activity topic settings remained visible when the main topic setting was disabled
* Bug: Activity - Removed incorrect tooltip "Please select a Topic" from the Post button when no group topics exist
* Bug: Fixed an issue where network search displayed private forum replies to non-group members
* Bug: Forums - Fixed an issue where code snippets in forum discussions and replies broke when added from the backend editor
* Bug: Groups - Fixed an issue where subscribers were able to upload media in groups despite restrictions set in group settings
* Bug: Moderation - Added search functionality to moderation admin pages
* Bug: ReadyLaunch - Fixed UI issues with pre and code blocks in forum content when ReadyLaunch is enabled
* Bug: WooCommerce - Fixed WooCommerce order confirmation page UI conflict between ReadyLaunch and Theme

= 2.11.0 =
* Enhancement: Activity - Added a new “Unanswered” option to the Activity Feed filter, allowing users to view posts without comments or replies
* Bug: ReadyLaunch - Fixed an issue in ReadyLaunch where editing a discussion did not correctly remove previously uploaded media, causing old and new files to display together
* Bug: ReadyLaunch - Fixed an issue in ReadyLaunch where the Edit Activity modal appeared behind the Activity modal
* Bug: ReadyLaunch - Fixed an issue where the ReadyLaunch group sticky header overlapped the activity post form in the group feed

= 2.10.0 =
* New Feature! ReadyLaunch - Introduced a ReadyLaunch onboarding setup to guide users through initial configuration
* Bug: Activity - Added new hooks in Activity Topics to provide extensibility support
* Bug: Activity - Fixed an issue where replies to cached activity comments showed undefined instead of the correct user
* Bug: Core -  Fixed accessibility issues across Platform and Theme for improved usability
* Bug: Core - Enhanced advanced search to support flexible date formats and multiple languages for accurate member search on date fields
* Bug: Core - Fixed PHP 8.4 warnings and removed extra database queries for better stability and performance
* Bug: Groups - Fixed issue where the 'Send Request' button appeared for users allowed to join groups without approval
* Bug: Media - Fixed a critical security vulnerability in the document download function to prevent unauthorized file access
* Bug: Moderation - Fixed an issue where reported media from group feeds was still visible in group and media directories
* Bug: Moderation - Fixed incorrect media counts in groups when moderation and content reporting settings were enabled
* Bug: Profiles - Fixed default avatar initials showing incorrectly by using nickname instead of the selected display name format
* Bug: Profiles - Fixed issue where the default Gender filter in profile fields did not work correctly when the option order was changed

= 2.9.30 =
* Bug: Activity - Fixed issue where the "More" label in topics was not translatable
* Bug: Core - Fixed broken cross (X) icon UI in tag selectors across multiple screens, ensuring proper display even with the Modern Events Calendar plugin active
* Bug: Core - Fixed critical accessibility issues, including missing labels and empty anchor tags
* Bug: Forums - Fixed an issue where lead discussion content was missing on single discussion pages, ensuring compatibility with WP 6.8+ query changes.
* Bug: Forums - Fixed issue where discussions couldn't be posted with only a title and media when GIFs were disabled in forum settings
* Bug: Groups - Improved album creation UX to prevent partial photo uploads when "Create Album" is clicked before all images finish uploading.
* Bug: Messages - Added support for URL embed preview in messaging
* Bug: ReadyLaunch - Fixed minor UI and functional issues

= 2.9.20 =
* Bug: Activity - Fixed an issue where the schedule post dropdown menu was not fully visible, causing options to overflow or become inaccessible
* Bug: Forums - Fixed a 404 error when using a custom slug on forum discussion edit links with the BuddyBoss theme
* Bug: Groups - Fixed an issue where only one video was visible after editing a comment with multiple videos in the Group Media section
* Bug: Groups - Fixed misalignment of the Zoom integration field style in group settings when vertical group navigation is enabled in the latest BuddyBoss theme

= 2.9.11 =
* Enhancement: Improved code structure for better performance and maintainability

= 2.9.10 =
* Bug: Forums - Fixed issue where image uploads were blocked when using Forum shortcode on a page with document uploads disabled
* Bug: Forums - Fixed search results displaying password entry forms instead of a proper message for password-protected posts
* Bug: Header - Fixed issue where the top row of member cards was partially hidden under the sticky header after pagination in the Members directory
* Bug: Messages - Fixed pagination issue in group messages where banned members caused incorrect member listing
* Bug: ReadyLaunch - Fixed minor design and functional bugs in ReadyLaunch

= 2.9.00 =
* New Feature! ReadyLaunch - launch your community with our new built in page template
* Bug: Forums - Fixed an issue where forum reply and topic media were not being deleted upon deletion

= 2.8.90 =
* Bug: Groups - Fixed an issue where deleting activity topics removed them from group-level topics
* Bug: Groups - Fixed an issue where uploading default cover images slowed down sites with many group subscriptions
* Bug: Notifications - Fixed an issue where user hover info was not displaying in notifications after sending a connection request

= 2.8.80 =
* New Feature! – Added Activity Topics for categorizing and filtering posts in activity feeds and groups
* Bug: Activity - Fixed an issue where the activity feed showed duplicate job posts across multiple WPML site languages
* Bug: Core - Fixed an issue where translating the “BuddyBoss” admin menu title caused moderation features to stop working
* Bug: Groups - Fixed an issue where the recipient count in group messages didn’t update after members were deleted
* Bug: Widgets - Fixed issue where the BB Latest Update widget wasn’t showing activity comments or blog comments

= 2.8.70 =
* Bug: Activity - Fixed issue where changing the activity post’s privacy incorrectly updated the posting date. The original date now remains unchanged
* Bug: Activity - Fixed issue where emoji functionality wasn’t working in all areas due to JS files
* Bug: Activity - Fixed issue where Follow/Unfollow functionality did not work when accessing user profiles from the Activity Feed
* Bug: Groups - Fixed @mention issue in Hidden and Private groups, only group members can now be tagged
* Bug: Groups - Fixed issue with the "Select Multiple Videos" feature, enabling associated actions like delete on the user's profile page and group page
* Bug: Media - Fixed issue where video count showed as undefined when videos page, group videos, or user videos page were opened directly via URL

= 2.8.61 =
* Bug: Groups - Fixed an issue where regular group post activity headers incorrectly displayed post content instead of showing only basic activity details

= 2.8.60 =
* Bug: Activity - Fixed an issue where the Activity “Load More” button wrapper was being triggered even when clicking outside the button
* Bug: Core - Added a check to ensure opendir() succeeds before calling closedir() to prevent potential errors, following PHP best practices for high-security environments like WordPress VIP
* Bug: Moderation - Fixed an issue where activating the Moderation component incorrectly created a component page
* Bug: Moderation API - Fixed an issue where admins or organizers couldn’t delete suspended members’ posts in groups on the app, while it worked on the web
* Bug: Reactions - Fixed an issue in the WP Admin where a backslash was being added after an apostrophe in the Reactions button text each time it was saved
* Bug: WPML - Fixed an issue where search results were incorrect for the Jobs post type from WP Job Manager when WPML Multilingual CMS was activated

= 2.8.51 =
* Bug: Core - Fixed Vulnerability issues

= 2.8.50 =
* Bug: Activity - Fixed an issue allowing site admins to pin posts in groups without needing to be a group member
* Bug: Activity - Fixed an issue that caused problems when saving large videos as drafts
* Bug: Activity - Fixed an issue where hover-over popups were not closing properly
* Bug: Forums - Resolved a media display issue in edited forum topics and replies when the Redis cache was active
* Bug: Learndash - Fixed an issue where admin quiz email notifications were not sent in the latest version of the LearnDash plugin
* Bug: Members - Fixed an issue where member profiles displayed single and double quotes incorrectly
* Bug: Notifications - Fixed an issue where double notifications were sent when someone was mentioned in replies

= 2.8.41 =
* Bug: Notifications - Fixed an issue where unwanted paragraph tags appeared in notifications

= 2.8.40 =
* Bug: Activity - Resolved a UI issue with the "Read More" link
* Bug: Core - Disabled hover popups on mobile and touch devices to improve user experience and prevent unintended interactions
* Bug: Core - Fixed an issue in the admin where the timestamp in a user's extended profile did not correctly reflect the selected timezone
* Bug: Core - Fixed invalid HTML tags in templates
* Bug: Core - Fixed Vulnerability issues
* Bug: Core - Resolved an issue where duplicated activity form templates were being loaded.
* Bug: Forum - Resolved an issue where the pagination for sticky and super sticky forum discussions did not work correctly based on the settings
* Bug: Media - Corrected the filter name for the function {{bp_get_media_parent_activity_id}}
* Bug: Media - Fixed a UI issue related to Directory Count on the Profile > Photos page
* Bug: Media - Fixed an issue where photos were partially uploaded
* Bug: Messages - Resolved console errors on the message screen.
* Bug: Notifications - Improved message handling by showing messages only to logged-in users and enhancing security

= 2.8.30 =
* Bug: Activity - Fixed an issue where the checkbox in Report options was not selectable when the feed opened in a popup
* Bug: Activity - Improved the Activity Filter by hiding the dropdown when only one option is available, displaying it as a label instead
* Bug: Core - Updated “Select2” and “jQuery Validation” libraries in the latest BuddyBoss Plugin/Theme to ensure compatibility and improved functionality
* Bug: Media - Fixed an issue where the “Group” column on the “All Documents” tab table did not load after refreshing the page in the Documents directory.

= 2.8.20 =
* Enhancement: Activity - Added hover pop-ups for improved interaction—hovering over a user's avatar now displays a user pop-up, and hovering over a group link in the feed shows a group pop-up
* Enhancement: Activity - Enhanced the user experience with improved activity sorting and filtering functionality
* Enhancement: Members - Introduced a new Followers page, allowing users to view a list of people following them
* Bug: Core - Fixed an issue where display names showed as nicknames in wp-admin and caused inconsistencies between the member directory on mobile and web
* Bug: Core - Fixed an issue where moderation component texts appeared during browser print of a LearnDash lesson with non-BuddyBoss themes
* Bug: Elementor - Resolved an issue where the BuddyBoss Platform was restricting the display of Elementor maintenance mode content
* Bug: Email - Resolved an issue with the recipient name token in the Activation Email Template
* Bug: Forums - Resolved an issue where incomplete HTML tags in forum replies were breaking the page layout
* Bug: Moderation - Resolved incorrect counts for "My Connections" and "Following" when a member is suspended

= 2.8.10 =
* Enhancement: Added new settings to allow admins to enable or disable member and group counts on the Members and Groups directory pages
* Bug: Activity - Fixed an issue where email notifications were not being sent for second, third, and fourth-tier replies, ensuring all reply levels trigger email notifications
* Bug: Activity - Fixed an issue where the "Abort" link was incorrectly displayed in comments
* Bug: Activity - Fixed issues with the pin post functionality in the media theatre and activity "view more comments" popup
* Bug: Activity - Removed extra question mark-like symbols around mentioned usernames in the Comments API
* Bug: Core - Fixed an API issue where the privacy checkbox was not displayed in the app
* Bug: Events Calendar - Fixed an issue where the “Latest Updates” widget did not display any activity when the Events Calendar plugin was activated.
* Bug: Groups - Fixed an issue where the Groups widget displayed the "See All" button even when all groups were already listed
* Bug: Members - Fixed an issue where the wrong display name was shown to non-connected users
* Bug: Moderation - Optimised the query for suspended users to prevent crashes on sites with a large number of users
* Bug: Notifications - Fixed an issue where the sort-by-date option on the notifications screen displayed a duplicated icon on the initial load
* Bug: PM Pro - Fixed an error that occurred when deleting a user with a 'Paid Memberships Pro' membership
* Bug: Profile - Fixed an issue in the Edit Profile > Biography section where incorrect validation messages were displayed while editing social links
* Bug: WPML - Fixed an issue where the Group Directory search was not working in other languages

= 2.8.00 =
* Bug: Core- Fixed an issue with the invites table sorting
* Bug: Core - Fixed Vulnerability issues
* Bug: Groups - Fixed an issue where groups with the “Hide all groups of this type from Groups Directory” setting were also hidden from the backend Groups Directory

= 2.7.91 =
* Bug: Translations - Fixed an error caused by the latest French translations

= 2.7.90 =
* Bug: Courses - Fixed an issue where the member directory page displayed incorrect users when filtering by the Course option
* Bug: Forums - Fixed a pagination issue for forum discussions
* Bug: Members - Fixed an issue where deleting a user account from the app disrupted pagination on the members page
* Bug: Translations - Fixed a bug causing “PHP Notice” in the debug log after WordPress 6.7 and 6.7.1 updates

= 2.7.80 =
* Bug: Core - Fixed color functionality and spacing issues in the WordPress Customizer when using a default theme
* Bug: Profiles - Fixed an issue where adding or removing repeater fields in a repeater fieldset was not functioning correctly
* Bug: Performance - Removed an unused variable from class-bboss-search.php and ensured network search functionality works as expected

= 2.7.70 =
* Enhancement: Forums - Added a new hook to control forum-related notifications
* Enhancement: Social Login - Enhanced the web social login registration process to auto-populate fields with data from the social account, allowing users to manually complete any remaining mandatory fields
* Bug: Activity - Fixed an issue where the “Add More” media button was not working correctly in the activity modal popup
* Bug: Activity - Fixed an issue where the “Read More” link in the new topic activity entry did not redirect to the correct discussion page
* Bug: Activity - Fixed an issue where the “Who Reacted” pop-up on the newsfeed did not update to reflect a user’s most recent reaction change
* Bug: Core - Fixed an issue where the grunt uglify command encountered errors due to strict mode argument handling
* Bug: Email - Fixed an issue where media file previews in email notifications did not display correctly in Gmail
* Bug: Groups - Fixed an issue where documents uploaded to discussions within private groups were downloadable and are now restricted
* Bug: Groups - Fixed an issue where the “Hide all groups of this group type from Groups Directory” setting was not functioning correctly
* Bug: Groups - Fixed the issue where some groups were not showing in activity post selection due to incorrect filtering
* Bug: Media - Fixed an issue where changing the video thumbnail required a page reload; it now updates automatically upon clicking the change button
* Bug: Media - Fixed an issue where the “Select” option in the Photos tab of group/user profile pages was missing functionality for deleting multiple selected images
* Bug: Members - Fixed an issue where the member status UI was not displaying properly with the default theme enabled
* Bug: Styling - Fixed an issue where the box style for icon file export displayed incorrectly when the icon style was set to filled
* Bug: Translations - Fixed an issue where French translation strings were not updated correctly

= 2.7.60 =
* Bug: Activity - Fixed a security issue where private or connections-related activity post comments could be exposed using inspection tools
* Bug: Activity - Fixed an issue where the reaction tab was still displayed after the activity tab was disabled on the news feed page
* Bug: Activity - Fixed cursor placement issue in the draft activity form popup on Safari browsers
* Bug: Core - Fixed a error that occurred when clicking the link in the confirmation email to change the admin email id
* Bug: Core - Fixed an issue where copying text on mobile devices (Android and iOS) was not working as expected
* Bug: Core - Fixed an issue where member’s last activity time did not align with the timezone selected
* Bug: Core - Fixed an issue where non-English pages/URLs could not be added as public content, they now work correctly when site privacy is enabled
* Bug: Core - Fixed UI spacing issues in the General Settings admin card on smaller screens within BuddyBoss settings
* Bug: Core - Code refactoring to improve security and fix vulnerabilities
* Bug: Elementor - Fixed an issue where the page count in search results was incorrect for pages edited with Elementor
* Bug: Forum - Fixed an issue where disabling autocomplete in the forum search bar caused the page to reload with search results after typing a character
* Bug: Forums - Fixed a JavaScript error on the Forums > Discussions page caused by the BuddyBoss Platform plugin, ensuring compatibility with Yoast SEO features like meta descriptions and readability analysis
* Bug: Groups - Fixed an issue where a Private Group incorrectly displayed a message indicating it was a subgroup, even when it was a parent group
* Bug: Members - Fixed spacing issue with the display name separator when the first name contains multiple names and no last name, in the member list API for logged-out users
* Bug: Messages - Fixed an issue where the “More Options” button remained active after closing the dropdown
* Bug: Messages - Fixed the alignment issue with the upload media button on the message screen
* Bug: Profiles - Fixed an issue where profile avatars were distorted on the Members index page when using default WordPress themes like Twenty Twenty One
* Bug: Translations - Fixed an issue where the title of the “Like/Likes” modal was not translatable

= 2.7.50 =
* Enhancement: Core - Updated all “View Tutorial” links across the platform to open in a new tab
* Enhancement: Core- Updated Telemetry configuration to be anonymous by default
* Bug: Translations - Addressed translation compatibility issues for BuddyBoss with WordPress 6.7, 6.7.1, and ensured support for future WordPress updates.

= 2.7.40 =
* Enhancement: MemberPress - We have added full integration of MemberPress into Buddyboss including their most recent Courses feature
* Bug: Core - Fixed accessibility issues on the platform and theme
* Bug: Members - Fixed issue where the Follow option appeared in the primary action dropdown when the Follow feature was disabled
* Bug: Messages - Fixed overlapping issue with the ellipsis button on the messaging sidebar
* Bug: Notifications - Fixed issue with notifications to mentioned moderators in Group Forum discussions/replies
* Bug: Translation - Fixed translation issue that occurred after WordPress 6.7 update
* Bug: Translations - Fixed ordering of translated dropdown options

= 2.7.31 =
* Bug: Moderation - Resolved missing wp_bp_suspend table causing frontend pages to fail loading

= 2.7.30 =
* Enhancement: Moderation - Optimized moderation for improved performance
* Bug: Activity - Fixed an issue where the “View x replies” popup was not displaying correctly in iOS mobile view
* Bug: Activity - Fixed an issue with translation strings in the Activity news feed related to profile photo updates
* Bug: Members - Fixed an issue where the member search feature on the member directory page was not functioning correctly for non-admin users

= 2.7.20 =
* Bug: Discussion - Fixed an issue where replying to a GIF in a discussion disappeared after restoring it from the trash
* Bug: Learndash - Removed the Course tab from the Group Creation process on the front end when Social Group to LearnDash Group sync is disabled
* Bug: The Events Calendar - Fixed the insecure connection prompt when opening Events in iCalendar

= 2.7.10 =
* Enhanced: Activity - Enhanced the ability to generate link previews when the BuddyBoss Platform is set to Private mode
* Bug: Activity - Fixed an issue where embedded videos were not displaying in blog custom posts on the activity feed
* Bug: Activity - Resolved the emoji icon inconsistency when adding comments or replies
* Bug: Activity - Resolved the issue with adding reactions to comments
* Bug: Activity - Resolved the issue with the “Read more” link in Polls
* Bug: Core - Resolved issues with the “Load More” button on the Photo page
* Bug: Core - Resolved the search error with Divi Builder
* Bug: Performance - Improvement on Members, Groups, and News Feed pages
* Bug: Profiles - Fixed an issue where Profile Type visibility set to “Only me” was still visible to non-admin users
* Bug: Profiles - Resolved an issue with profile search when using first and last names.

= 2.7.00 =
* Enhancement: Coding Standards - Fixed all warnings and errors for PHP versions 7.3 to 8.3
* Bug: Activity - Fixed an issue where notifications were incorrectly triggered when editing posts or adding/updating media in activity feeds
* Bug: Activity - Fixed the issue where user names from the custom post type were not displaying after disabling the custom post setting in the backend
* Bug: Core - Code improvements completed for the activity feed
* Bug: Core - Fixed a fatal error caused by the Normalizer
* Bug: Core - Fixed the inconsistency in search result counts between the backend and frontend
* Bug: Email - Fixed the issue where last name privacy was not honored in email notifications when the delayed email notification setting was enabled.
* Bug: Styling - Resolved UI issues in the Mutual Connection tab

= 2.6.90 =
* New Feature! - In this update we have introduced Polls. Polls is a highly requested feature that allows Admins and group Owners & Moderators make use use of Polls either in the main activity feed or group activity feed.
* Bug: Activity - UI issues in the activity feed model updated
* Bug: Core - A fatal error occurred when using the SureCart plugin and running the WP plugin list command

= 2.6.80 =
* Enhancement: Activity - When replying to a comment we have added in the users tag to whom the reply is to to start the reply
* Bug: Activity - When using the news feed that was added through the iframe, the tagging display was not properly displayed
* Bug: Core - No Fatal error warning while the GD library and Imagick are disabled gets triggered
* Bug: Core - Saving changes from the Appearance - Customize screen was not working while the Query monitor was enabled
* Bug: Core - The fatal error has now been resolved when deleting the active_plugins from the Database
* Bug: Core - The Georgian Unicode character numeric value is now correct, If the value reaches the maximum limit it will trigger an error, while if it's under 32 characters, it will be accepted
* Bug: Groups - After suspending a group creator then trying to edit the group details with an admin it led to a 404 error page
* Bug: TutorLMS - TutorLMS login widget is now working while reCAPTCHA is enabled

= 2.6.72 =
* Bug: Coding Standards - Security issue located when users are uploading documents, we have updated our code to solve this issue

= 2.6.71 =
* Bug: Activity - When viewing a comment with many replies that paginate on scroll then the replies where starting to show duplicates of earlier replies

= 2.6.70 =
* Bug: Activity - Removed moderator access to be able to delete organizer posts
* Bug: Activity - When saving a draft post that has an emoji in would show a Wordpress link preview to Wordpress
* Bug: Core - GIPHY key logic updated to check valid keys monthly and invalid keys weekly
* Bug: Core - Image and videos would not showing post comments if redirecting to them from clicking a notification
* Bug: Core - Pressing on the reactions menu in mobile view would trigger the app browser menu
* Bug: Core - The .wp-link-embed class value was showing when adding a user to a group in the backend settings
* Bug: Core - The cursor stopped showing in the text form after publishing or editing a post when using Safari browser
* Bug: Core - The Move photo modal is now showing up after clicking the move option from the very first uploaded photo in the photos tab
* Bug: Core - Turn off the notification icon on a single post page with the attached media file was not aligning correctly
* Bug: Core - When entering the Confirm Email on the signup form, case sensitivity detected between emails would create an error
* Bug: Core - “Right now in forums“ wp-admin dashboard widget was not showing correct numbers for Forum discussions
* Bug: GIF picker was being cut off in mobile view for activity feed pages
* Bug: LearnDash - The New Course Activity update that contained a multiple list block with an indent, no longer breaks the UI in the newsfeed

= 2.6.60 =
* Enhancement: Styling - We have updated to show a modal instead of dropdown for ellipsis in responsive view across the network
* Bug: Activity - Multilevel activity replies graph is now displayed for betting viewing in the mobile view
* Bug: Activity - The large space above a Gif post has now been reduced for better post styling
* Bug: Core - Using reactions from a ‘View as’ account was showing an undefined error
* Bug: MemberPress - The moderation content is no longer showing in the MemberPress single/archive course page
* Bug: Profiles - The conditional profile fields were no longer being cleared when submitting the registration form while the entered data on the profile fields was invalid
* Bug: Styling - Link preview images were showing too large in some cases
* Bug: Styling - Removed the extra spacing after Group Visibility from the Group cards

= 2.6.51 =
* Bug: Core - Count was not loading correctly on Members page on the initial page load due to the performance tab page load option set to 2

= 2.6.50 =
* Enhancement: Members - Updated the member directory loading & filtering filtering logic to provide a much faster loading experience
* Bug: Activity - GIF on multi level comment could not be posted without text
* Bug: Activity - The Pin to feed option for published blog posts was not working correctly
* Bug: Core - The Send button in the messaging screen is now showing when using a default WP Theme
* Bug: Groups - The request option found on the group’s manage tab was not loading when the page request from Performance settings was set to 1
* Bug: Messages - Messages were incorrectly sent to new registered users after account setup
* Bug: Moderation - The Blocked/Reported member is no longer getting automatically suspended without the auto-suspend being configured
* Bug: Profiles - Paragraph text profile field was not centering the text correctly

= 2.6.41 =
* Bug: Core - Security Issue for the Forum component updated

= 2.6.40 =
* Bug: Activity - When creating a group post via the news feed page, the user was unable to create another post to the same group as the last post
* Bug: Core - Fatal error occurred when GD and Imagick libraries were disabled from the servers
* Bug: Core - Logs from the background process when migrating reactions were showing on the debug log even without turning on DEBUG in the wp-config file
* Bug: Core - Profile details fields have now been given a maximum of 32 character validation limit
* Bug: Email Invites - Users can now send multiple invites multiple times to a single email address
* Bug: Groups - Group header title would change to show the first subgroup title even it was not selected
* Bug: Integration - AffiliateWP was encountering a critical error when activating BuddyBoss
* Bug: Messages - Updated the text in messages to show Shift+Return to add new line
* Bug: Styling - The emoji/gif picker was cropped in mobile view and was not displaying properly on the view more comments modal

= 2.6.30 =
* Enhancement: Core - We have added a new namespace (BuddyBossPlatform) in the composer library (vendor folder) so if existing plugins use the same composer library, it will work fine with our new namespace
* Enhancement: Platform - We have added a new Platform plugin menu option called upgrade, where you can now more easily access and track, Platform, Server and Integrations knowledge
* Bug: Activity - User timeline URL was redirected users to the main activity feed once WPML plugin was activated
* Bug: Activity - When setting the page request from performance to option 1, the posts on the user timeline were being duplicated
* Bug: Core - The Favicon was not displaying on the Messages page
* Bug: Core - When using Windows inbuilt emoji’s in Edge or Chrome browser was causing the emoji to duplicate
* Bug: Email - Mention email was not showing correct content which meant the View post button then also redirected to the wrong location
* Bug: Email - Play icon on videos within a transactional email notification was broken
* Bug: Forums - The GIF picker and preview in the Forum Discussion and replies are now showing properly on mobile responsive view
* Bug: Platform - When the Media Uploading component was not enabled then the 3 dots (ellipses) drop-down menu on activity posts was not clickable
* Bug: Styling - The mobile view display of multiple images uploaded on the activity feed was not displaying correctly

= 2.6.21 =
* Bug: Performance - When page load is set to 1 this caused the members page in groups to stop loading

= 2.6.20 =
* Enhancement: Core - Buddyboss default posts description have all been checked and updated to show correct information in the post
* Enhancement: Platform - Removed app preview options in BuddyBoss - Settings - Groups due to the new group header design in the app this is no longer available
* Bug: Activity - The GIF search was not working on multi-level comments
* Bug: Activity - The reactions displayed on the mobile view were overlapping on the displayed screen
* Bug: Activity - When page request was set to 1 in the new performance tab setting posted activity was delayed
* Bug: Core - The conditional profile fields did not display error when the requirement fields were not filled
* Bug: Core - The GIF picker was incorrect height which distorted the GIF previews slightly
* Bug: Core - The scheduled posts modal will now open to the specific feed in the specific group where the scheduled post was originally created from
* Bug: Forums - Removing tags on forum discussion was not working correctly after a user removed them tags were still showing
* Bug: Groups - The More Options when opening a document was not clickable and there for did not display the content
* Bug: Media - The photo preview was now showing when editing an activity or activity comment/reply while the WP offload plugin was enabled
* Bug: Styling - Long comments did not break to a new line and was being displayed continuously in a straight line
* Bug: Styling - Pasting long links in to an activity post comment broke the UI design which then the link overlapped
* Bug: Translations - The word 'Uploading' when users are uploading media is now available for translation
* Bug: WooCommerce - When mentioning users in a product description, the mentioned link lead to a 404 error page instead of the user profile

= 2.6.11 =
* Bug: Core - Updated Schedule posts logic for Group organisers and owners

= 2.6.10 =
* New Feature! Admins and Groups organizers and moderators now have the ability to use scheduling posts
* Enhancement: Core - Updated REST API caching and purging business logic
* Bug: Core - The "Like/Reaction" button in the newsfeed was causing a redirection when using an iOS device when holding the button to choose from the reactions menu
* Bug: Core - When improper texts are added to the social network profile field, it would show ‘Array' error message
* Bug: Core - When the emoji setting was disabled, the pop up modal display when clicking view more comments was not closable causing an error
* Bug: Groups - Added new functionality that when suspending a group creator site admin then become the owner of the group
* Bug: Integration - Error was showing on Homepage when Rank Math installed with BuddyBoss platform
* Bug: Moderation - The Blocked/Reported member is no longer getting automatically suspended without the auto-suspend being configured
* Bug: Multisite - The default profile fields repair tool was not working correctly in multisite
* Bug: Platform - Updated media to add file type suffix so that Symlinks will work with offloading and CDN’s
* Bug: Styling - Giphy panel would fall behind the buddy bar when expanded and no left sidebar widgets were used
* Bug: Styling - Improved the UI to handle some inconsistencies for the activity comment forms when viewing in mobile web view
* Bug: Styling - Removed the blue hover effect of the text formatting on the message form

= 2.6.00 =
* Enhancement: Groups - The group feed displays the group avatar and the users avatar overlayed we have removed the group avatar from posts within said groups
* Bug: Activity - Elementor Activity feed widget would not allow the upload of gif images
* Bug: Core - Network Search from Default 2022 Theme was showing a blank results page
* Bug: Core - The _transient_timeout_bb_presence_api_mu_download now only called once a week
* Bug: Core - Users are now prohibited from commenting on or liking posts if the post's privacy setting is set to ‘only me' or 'my connections’.
* Bug: Core - When enabling repeater fields in profile field sets the values were not showing individually on the backend
* Bug: Core - When using the WPML plugin the search result count number on the page and post was incorrect due to a conflict
* Bug: Email - The image preview from the BuddyBoss email notification did not fit properly when using the Google App on mobile
* Bug: Groups - Group forum discussion/replies which were also posted in News Feed, showed link preview in the News Feed even if the link preview is disabled for both Activity and Forum
* Bug: Styling - Removed "0 Comments" text When there are no comments on an activity post

= 2.5.91 =
* Enhancement: Activity - Made small UI adjustments to the new activity pop-up modal

= 2.5.90 =
* Bug: Activity - Creating a new post was highlighting the recent media file button that was used in a previous post
* Bug: Activity - When selecting a single image from a post that had a multiple image uploads to pin then this would not work
* Bug: Core - If a social link fails validation on the frontend then this would stop all network links from working
* bug: Core - Last name privacy was not being reflected in the email if the users were not connected
* Bug: Core - When an email invitee registers using the sent link that had a profile type already suggested this now does not show the profile type field required error notice when submitting
* Bug: Core - When using Profile Type shortcode the list/grid toggle did not work when viewing in the frontend
* Bug: Core: The default profile type was not working and the newly registered users were showing as Member
* Bug: LearnDash - Buddyboss groups were getting created when a LearnDash group was created even if the LearnDash associated setting was off
* Bug: Message - Send message button redirection was not working properly from both Member and Profile connections additionally, the filter in the connection tab on the logged-in member's profile was displaying incorrectly

= 2.5.81 =
* Bug: Activity - Fixed a memory allocation issue which was affecting the activity loading function which had added a significant delay

= 2.5.80 =
* New Feature! - Close comments allows post authors and admins to turn of commenting on any specific post which gives users and admins another great way to maintain control and moderation
* New Feature! - To make the activity feed more streamlined we have introduced the View more comments and View more replies which will allow users to expand the threads they are interested in rather than showing the full expanded user interactions
* New Feature! - We have added a new tab in the settings dedicated to performance settings with a new page load count setting which lets you select whether to load the page in 1 or 2 calls
* New Feature! - We have updated our Activity feed design to now open selected posts into its own modal which provides a more focused experience for users when interacting with posts
* New Feature! - Users now have the ability to Turn off Notifications on specific posts they have interacted with that they no longer have interest in
* Enhancement: Activity - We have added new settings to allow for more granular control on our new Activity feed update that lets you select thread count, load count, default comment visibility and even the ability to turn off commenting all together
* Enhancement: Performance - Converted the current phase loading approach with a single request by default to improve performance
* Bug: Activity - When updating the post with link preview and there were comments, meta value for comments was filled based from Preview
* Bug: Core - The phone Number profile field was displaying “//” within the link when hovering over it
* Bug: Core - When users added a Dot to the end of their nickname this broke the link, we have now added this functionality
* Bug: Forums - The BuddyBoss Forum login widget was showing a typographical error
* Bug: Groups - Subscription option in the backend setting is now removed after disabling
* Bug: LearnDash - Switching from grid to list view from the LearnDash course grid using the LearnDash Course List block was showing a JS error
* Bug: Profiles - Profile types were not showing or retaining previous settings
* Bug: Styling - When searching member on the members page there was an issue with text spacing
* Bug: Translations - When selecting German language there were spacing issues showing for author names on activity posts

= 2.5.71 =
* Bug: Core - Media files were being removed when running the cron bp_document_delete_orphaned_attachments_hook

= 2.5.70 =
* Bug: Core - Create Account button and privacy policy checkbox were showing in the confirm email address notice screen and have now been removed
* Bug: Core - Reactions migration tool was taking too long when migrating large numbers of Likes
* Bug: Core - Updated background process log logic to maintain the log table size between 500MB or less and no larger than 1GB
* Bug: Forums - Discussions and replies in secondary languages were not displayed on the users profile page discussions tab
* Bug: Groups - When promoting a member in the the group to co-organizer or moderator the users were losing course access

= 2.5.61 =
* Bug: Core - reCaptcha update fixing issues with verifying on Login, Register, Reset password, Account Activation pages
* Bug: Core - When disabling the Group component in BuddyBoss settings, when then visiting the photos tab in the user profile, this was causing a fatal error

= 2.5.60 =
* New Feature! - We now officially support Google reCAPTCHA, this is a great feature to help mitigate risk of bot and spam accounts being created and login in to your site
* Enhancement: Core - Performance improvement by introducing a Batch REST API endpoint that will allow the App to request multiple endpoints in a single REST API request
* Enhancement: Rapyd - Now generating background process Logs for the app on the server
* Bug: Core - Broken class found and fixed in the background code due to a typo
* Bug: Forums - When Instructor role plugin was active, the forum title was not showing on forums page
* Bug: Notifications - REST API endpoints updated to show the standard WordPress headers

= 2.5.52 =
* Bug: Activity - Updated the call to an undefined function that was causing an error in the profile page if the Activity component was deactivated

= 2.5.51 =
* Bug: Core - A fatal error occurred on the profile page when the Activity Feed component was deactivated

= 2.5.50 =
* New Feature! - The Profile Avatar User Initials is a new setting to allow site owners to set the default user avatar to use display name initials with different background colors. We have also added this feature to group avatars.
* Enhancement: Core - Code refactoring to improve performance within the Activity Feed with object caching support
* Enhancement: Core - Updates and code refactoring for the Activity structure to provide scalability to upcoming features
* Enhancement: Groups - Added a search option within Manage Group - Members page to search members easier
* Bug: Core - Added xprofile field ID validation from the cache data to avoid unexpected error
* Bug: Core - Default Theme 2023 Notification Preference was not showing the lists of subscribed groups, forums and discussion
* Bug: Core - Links were getting clipped due to the ‘Read more’ text which was then redirected users to wrong url
* Bug: Custom Development - A deprecated error was showing when updating or creating new LearnDash groups while social group integration was enabled
* Bug: Elementor - Group pages was showing an error while editing with Elementor
* Bug: Forums - Forum search results was not showing the same result between autocomplete and the search page
* Bug: Messages - Issues with group messaging when new user joined or left a group
* Bug: Translations - Translation strings for posts that had 3 or more reactions were not working as it was missing on the LocoTranslate plugin

= 2.5.40 =
* Enhancement: Core - Code Refinement for background jobs in the platform complete
* Enhancement: Groups - New tab has been added to BuddyBoss - Groups backend called ‘No Members’ so that you can now filter and pickup groups with no members in automations
* Bug: Activity - Images were not deleted on the server when the activity post was edited and the image removed
* Bug: Core - Migrating sites from vBulletin to BuddyBoss was giving a fatal error when user logged in with the same username
* Bug: Core - Previous custom posts on the news feed page from group discussions and replies were not reflecting the updated translation from LocoTranslate plugin
* Bug: Core - While typing a longer reply or comment in a pinned post on the Activity Feed the feed would refresh while typing which then clearing the text
* Bug: Forums - URL link embedded into a forum page would not show
* Bug: Platform - On a fresh WP install, after activating the BuddyBoss Platform it triggered a WordPress Database error in the debug log
* Bug: Styling - Notification settings tabs under the user Account Settings page did not display correctly

= 2.5.31 =
* Bug: Access controls - When restricting subscribers from posting to the Activity Feed, this has also restricted subscribers posting to the Group activity feed

= 2.5.30 =
* Bug: Core - Account settings was not updating correctly to only display notifications of components that are active instead of showing all settings options
* Bug: Core - Activity feed options within group settings was showing even if the Activity Fee component had not been activated
* Bug: Core - Blocking a user then disabling other BuddyBoss components except moderation lead to an infinite loading and a fatal error within the debug log
* Bug: Core - Enabling the Network Search component while using the default Wordpress theme stopped the search page working correctly
* Bug: Core - Removed Reactions lower icon upload limit of 200px to allow for smaller icons to be uploaded
* Bug: Core - Updated the CRON process so that all group messages will not send all at once causing a 500 server error
* Bug: Core - When switching languages in WordPress some words were not translated from backend to frontend due to translation path issues
* Bug: Forums - If two discussions have the exact same name then a tag is allocated, the tag would not use the original tag but instead would create a new tag
* Bug: Groups - Courses that were created via Elementor were not properly displaying on Social Group’s course tab
* Bug: Groups - Group avatars were still showing even if the Show Group Avatar setting was disabled
* Bug: Groups - If you select multiple users to send a group invite to, the Send button would allow you keep clicking it and sending multiple invites
* Bug: Media - Creating a photo album created an infinite loading state when all other BuddyBoss Components were disabled except for Media Uploading
* Bug: Media - Email notifications from activity post that had images did not display properly in the Gmail app for iOS devices
* Bug: Media - Video player UI was not working correctly when switching language in TranslatePress
* Bug: Platform - In the default WP theme 2024, if the Activity Access is restricted in the BuddyBoss platform by Profile Type, then restricting permissions would not work as the WP theme does not use Profile Types
* Bug: Styling - Buttons from the videos and photos page were overlapping the content when viewing on mobile view or by resizing the page to a smaller view
* Bug: The subscription icon was showing on social groups even though other components were disabled such as the forum discussion component

= 2.5.20 =
* New Feature! - Introducing reaction into the platform, where your members will now have the ability to react with different emotions to posts, comments and replies. As an added feature you will be able to customise your emotions to suite your brand.
* Enhancement: Core - Reactions settings updated to include REST API’s

= 2.5.11 =
* Bug: Core - Changed directory layout view, switching logic, such as ‘Grid' and 'List’ for pages that utilize the the change view options so on page refresh will maintain the default settings

= 2.5.10 =
* Bug: Forums - Creating a new post when there was an existing discussion showed the previous discussion title
* Bug: Groups - Document tab within a group would load slowly with groups with thousand or more members
* Bug: Groups - When adding a LearnDash course to a group within the settings, previously this then would alter the groups permalink and alter the group invite settings
* Bug: Styling - The & sign when used within a label for a Profile Type would show &AMP code on user profile and member directory

= 2.5.00 =
* New Feature! - TutorLMS settings added to BuddyBoss integration page for adding courses to groups and choosing course activity posts into group feeds depending in user interactions

= 2.4.90 =
* Enhancement: Core - Priority profile slug performance optimized
* Bug: Activity - Link previews disappeared after editing the activity in the backend activity page
* Bug: Core - Fatal error fix with the Presence PHP file
* Bug: Core - Link embeds styling disappeared from the more recent versions
* Bug: Core - Network search page was not working correctly with Block theme
* Bug: Core - Pinned post pop up has been updated to a toast message
* Bug: Core - Recently active, most members, newly created, and alphabetical filters are now showing up on the Group Directory page using Block theme
* Bug: Core - When downloading folders on MacOS were showing empty

= 2.4.80 =
* Bug: Activity - Could not select any other media to upload to a new reply in the thread after previously uploading a GIF
* Bug: Activity - When a user tried to edit a post, the Read More option was shown as part of the post
* Bug: Core - The Last Name field did not work properly with the "Only Me" option when the "Allow members to override" setting was selected
* Bug: Core - The search functionality and UI within our core pages are now working correctly
* Bug: Core - When debug log was enabled in PHP 8.2 this then caused an error
* Bug: Forums - Validation message is now working when the “Forums” setting of the Group is updated.
* Bug: Groups - The member's single activity in Groups now shows correctly once group members leave that group
* Bug: Media - Removing one of the added file extension on documents/videos also removed the rest of the extensions also
* Bug: Media - The rename option within folders created under the group’s document tab has been added
* Bug: Styling - Extra spacing added when removing URLs from posts with link preview
* Bug: Styling - MemberPress Pro mode template pages UI breaks fixed

= 2.4.71 =
* Bug: Core - Refactored the unique identifier profile slug character length so that there are no more duplications

= 2.4.70 =
* New Feature! - Login Logout Redirect, redirects users on login and logout as a global setting and by profile type
* Bug: Activity - The post button was not enabled when using only emojis without any accompanying text entered directly from the keyboard
* Bug: Activity - When copying and pasting a post that included a tagged member, it would generate a preview thumbnail
* Bug: Core - Code refactoring of background processes updated to use options instead of transients
* Bug: Core - The social network on the profile header did not update when removing a social network in the settings
* Bug: Core - Videos text showing lower case in Global Search result
* Bug: Forums - Enabling the Forums component results in a 500 error on the site when using Avada.
* Bug: Forums - Lead topic tags automatically appear in inner reply form
* Bug: Forums - When trying to import a forum with categories it appeared as empty on the front end
* Bug: Groups - Moving groups into subgroups did not automatically add the members to the parent group hierarchy
* Bug: Members - Connection count still showing in emails even with Member Connections component disabled
* Bug: Messages - Console errors occurred when uploading videos and documents in Live Messaging
* Bug: Notifications - When the notification component is disabled, the Group Subscription option was not visible
* Bug: Performance - Posting was taking too long when user had a lot of followers
* Bug: Profiles - The conditional profile field was not displaying correctly for email invites

= 2.4.63 =
* Hotfix: Activity - Fixed vulnerability where any user could pin posts

= 2.4.62 =
* Bug: Forums - Adding content to Wordpress settings comment moderation, this was causing a critical error when adding a new discussion or replying to discussions

= 2.4.61 =
* Bug: Groups - When forum discussions was inactive this caused a conflict with loading group feeds when enabling pinned posts

= 2.4.60 =
* New Feature! - Pin to Activity feed also know as Pin to Posts
* Enhancement: Groups - Updated Groups Tab Creator Pro plugin support
* Bug: Core - Background process update for migrating friend counts, enabling fewer queries and providing faster results.
* Bug: Core - Page contents that were added on the Documents page were not showing
* Bug: Core - Search Results was not returning posts from custom post type
* Bug: Core - The scheduled task handling orphaned videos mistakenly deleted video content uploaded through the API in the messaging feature.
* Bug: Core - Wordfence was blocking link embeds when the post had iframe content in the link description
* Bug: Email - Emails were being incorrectly sanitised during signup
* Bug: Email - Installing email templates while activating the component.
* Bug: Forums - Video & Document content was not showing when you tried to edit content within a group or standalone forum discussion
* Bug: Groups - Group Albums, album count did not update after a new album was created while uploading media
* Bug: Groups - When the "Restrict Invitations" feature is enabled, leaving a parent group results in unintentionally leaving the associated subgroups.
* Bug: LearnDash - When the author was mentioned in the comments, the mention notification directed users to the commenters profile instead of the course
* Bug: Platform - "Add new" button in profile types and group types was showing incorrect text
* Bug: Platform - Implemented support for profile search translation compatibility using WPML.
* Bug: Platform - The Profile Images and Group images view tutorial buttons redirected to incorrect tutorials
* Bug: Profiles - User profile photos/videos load more pagination was not working correctly when all items from the first page were deleted
* Bug: Styling - Link previews for certain links were not showing the previews correctly

= 2.4.50 =
* Enhancement: Core - Background process logic for reactions updated
* Enhancement: Media - Provide mechanism to search media by description in the directory and global search
* Enhancement: Profiles - Added TikTok to Social Network Links
* Bug: Activity - Issues were found with tagging more than 1 member in activity post's comments
* Bug: Activity - When activity tabs and the relevant activity setting was turned on, users were unable to see their own posts on the activity feed.
* Bug: Core - Adding a photo was not working from the user profile, Select Photo tab in Albums
* Bug: Core - Changing passwords from the account page was not working
* Bug: Core - Remove connection confirmation pop up was showing twice one after another
* Bug: Forums - Changing a Forums privacy setting from public to private, the forum would automatically revert back to public
* Bug: Forums - If a Forums page was not set then Forums content was populating the Blog page
* Bug: Forums - When moving a discussion from group forum back to standalone forum, the discussion remained in the group
* Bug: Forums - Youtube links were not shown correctly in forum topic replies with / without additional text
* Bug: Messages - Emoji on messaging were not working properly
* Bug: Messages - When sending a group message, the recipient text box was clickable and showed the text box
* Bug: Multisite - BuddyBoss default users import is causing a Fatal error in MultiSite
* Bug: Notifications - Notification were being sent when user created a reply even after the user had then left a hidden or private group
* Bug: Platform - New notification message added to Media settings Direct access when direct access to media is blocked by Offload Media
* Bug: Profiles - shortcode: [group type=”competition”], from BuddyPress User Profile Tab Creator Pro the cover image on the profile was not displaying
* Bug: Report - Typo error in Report/Block member menu in the message sidebar for single private message
* Bug: Styling - Search Form reset button styling issue when inviting users during group creation process on the frontend
* Bug: Translations - Translation issue in Loco Translate with translations switching back to English
* Bug: Widgets - Some strings were not able to translate dashboard widget

= 2.4.41 =
* Bug: Activity - When commenting or replying to a comment on a post some users were seeing “Server error or connection is lost. Please try again later." message
* Bug: Core - When selecting to generate members unique identifier (profile url), the process was causing a crash due to a background code issue which has now bee refactored

= 2.4.40 =
* New Feature! - Allow users to Edit Activity Comments
* Bug: Activity - Activity search : Search results are getting incorrect.
* Bug: Activity - Video uploading issue on Activity feed due to missing video thumbnail
* Bug: Core - "Relaxed" Emoji is not showing correctly
* Bug: Core - Added a 'Successfully Saved' message in the plugin when saving settings
* Bug: Core - Fatal error when registering users with Magyar language selected
* Bug: Core - Profile, photos tab was showing delete and select all buttons even with no uploaded media
* Bug: Core - Text Smilies were not converting to emojis when first added in discussions reply.
* Bug: Core - Wordpress dashboard shown in mobile size, profile dropdown arrow in admin bar would position incorrectly
* Bug: Custom Development - 'groups_join_group' hook not called when member is added to BuddyBoss Group via LearnDash sync
* Bug: Forums - Changing the parent forum from backend was not working for the forums that is associated with groups
* Bug: Forums - Discussion shortcodes not returning the correct results
* Bug: Groups - Subscription emails were delayed when saving the new group feed and updating the group details in frontend
* Bug: Groups - When subgroup restrict access setting is active a new message alerting users to first request access to the parent group will appear if a user tries to access a subgroup first
* Bug: LearnDash - Undefined variable $post warning in LearnDash topics removed
* Bug: Messages - Image link was broken for Messages in Email
* Bug: Multisite - Profile search page is not working in admin area if platform is network activated
* Bug: The Events Calendar - When the private website option is enabled from the BuddyBoss platform, the filters in the Events Calendar was not working
* Bug: Widgets - Who’s Online widget was not accurately showing members online status

= 2.4.30 =
* Enhancement: Activity - database alterations made in preparations for future activity features
* Enhancement: Core - Allow options within the new blacklist/whitelist feature so that user can block the email plus aliases.
* Enhancement: Forums - Automatically reconnect an existing forum when reenabling the forum within a group
* Bug: Core - API issues addressed when activating BuddyBoss platform plugin
* Bug: Core - Design issue when posting a discussion when using Firefox browser
* Bug: Core - Pagination problem occurred on pages where the group type shortcode was used
* Bug: Core - Paging was disabled when fetching media, videos and documents based on specific ids
* Bug: Forums - Add direct link for the grouped forum instead on the Discussions links to removed the unnecessary redirect
* Bug: Forums - Discussions pagination was not working when setting the forum page as the home page
* Bug: Forums - Forum was not importing from Invision
* Bug: Groups - When Group Message feature is disbaled, existing messages associated to groups are now removed from users inbox
* Bug: Messages - Attached media in a group message sent by a group member was not viewable by other members
* Bug: Messages - Messages thread order was not staying in the correct order when paginating
* Bug: Multisite - BuddyBoss component pages were not assigned correctly across the subsites
* Bug: Profiles - Pending signup user profile were visible on the frontend in some cases
* Bug: Profiles - Removed Google+ from 'Social Networks' profile field
* Bug: Profiles - Update Twitter name to X on all Social Links
* Bug: Tools - SMF forum import tool could not keep the hierarchical relationships between forum > discussion > reply

= 2.4.20 =
* Enhancement: Core - The Background Process working when suspending and un-suspending users got stuck creating an infinite loop
* Enhancement: Custom Development - Add the missing hooks into the Activity Comments
* Bug: Activity - New Activity Post ‘Privacy’ option had white spacing above the options
* Bug: Activity - When editing a posts Giff within Discussion or Discussion reply, the Giff still remained in the Activity Feed.
* Bug: Core - Add default parameters and documentation to media, documents and videos "get" functions
* Bug: Core - Display name setting code correction
* Bug: Core - Fix typo in the core template
* Bug: Core - Hyperlink was not working in the Safari browser on Activity feed posts
* Bug: Core - Profile field "website" did not check for URL validation
* Bug: Core - Removed the unsupported URL preview that WordPress Embed shows when not supporting to just showing the link in this case
* Bug: Core - When WP DEBUG is turned on with Error Display on, this displayed warning on the "Admin" Profile page
* Bug: Forums - When adding YouTube link before text caused the preview to glitch
* Bug: Forums - Forum and discussion Image Missing in Email
* Bug: Forums - Multilevel Forums were not displaying correctly on BB Forums List widget.
* Bug: Forums - Topic in hidden/private forum is still visible within the users profile
* Bug: Forums - URL previews were not showing correctly for both topics and replies.
* Bug: Forums - When going back to a draft post then the ‘Post’ button would be greyed out
* Bug: Media - When leaving a Private or Hidden groups, users stall had permissions to upload and download media from that group
* Bug: Messages - Message inbox the mark as Unread/Read option was showing different in the message to the sidebar ellipses option
* Bug: Notifications - Deleted group posts still showed the Notification and return Not Found

= 2.4.11 =
* New Feature! - This new 'Restrict Registration' feature allows you to restrict or allow specific email or domains from registering on your site

= 2.4.10 =
* Bug: Activity - If a link contains a @user mention, the rest of the link was being cut off
* Bug: Activity - Web fall back pages were showing a warning if it contains a link preview
* Bug: Core - Identified filters refinement and bugs by taking reference from BBPress recent releases
* Bug: Core - Removed the unnecessary "!important" tags in the Theme
* Bug: Email - Unsubscribe Link not redirecting when a user logs in after clicking the link
* Bug: Groups - Group Invites were being sent even if it was restricted by the user
* Bug: Groups - Groups were not being reassigned to another user if the Organizer was deleted
* Bug: Media - Incorrect icon was shown for image files when uploaded to Documents from a user profile
* Bug: Messages - New line (Shift+Enter) was not working correctly and lists were not formatted appropriately on Notification emails
* Bug: Notifications - Web Push Notifications were not sending notifications for Group Activity feed posts.
* Bug: Profiles - Embedding a TikTok link that had the same username as another member caused the link to redirect the users profile
* Bug: Translations - Icons were not showing for File Extensions when RTL was enabled

= 2.4.00 =
* Enhancement: Core - Identified code improvements across different components by taking reference from BBPress recent releases
* Enhancement: Core - Improved the handling of data migration when switching between release versions
* Bug: Activity - Link previews were not displaying when referencing the same site
* Bug: Elementor - Profile Type shortcodes caused layout conflicts when used within columns
* Bug: Forums - Private forums were redirecting to 404 page instead of login for logged out users
* Bug: Forums - Shortcode compatibility when using multiple Forums, Topics, and Replies on a single page
* Bug: Forums - UI improvements to media upload modal for Safari browser on iOS devices
* Bug: Groups - Subgroups could not invite Organizers of the parent group
* Bug: LearnDash - Updated the ‘Topic Search > Enrolled Only’ setting to ensure search results are only returned if a member is enrolled into the course
* Bug: Messages - AM/PM in private messages list was showing different results due to timezone differences
* Bug: Widgets - Groups widget returned zero results to users who were not a member of any group

= 2.3.91 =
* Bug: Groups - Mentioning users inside a group didn’t show all members
* Bug: MemberPress - Fixed conflict for user registration where ‘username is required’ error was shown

= 2.3.90 =
* New Feature! Allow specific profiles types to send messages without being connected
* Enhancement: Core - Identified code improvements across different components by taking reference from BuddyPress recent releases
* Enhancement: Tools - New repair option to recalculate group member count for each group
* Bug: Activity - Deleting only the 'activity post' of a discussion or any post from other component was also deleting the attachment from the original discussion
* Bug: Activity - Twitter link previews UI resolved to not return a console error
* Bug: Activity - Videos on lessons were showing double in the news feed when the lesson was automatically fetched after creation
* Bug: Core - Fatal error resolved when applying "the_title" filter
* Bug: Core - Identified filters refinement and bugs by taking reference from BuddyPress most recent releases
* Bug: Core - Identified security issues by taking reference from BBPress most recent releases
* Bug: Core - Identified security Issues by taking reference from BuddyPress most recent releases
* Bug: Core - Resolved fatal error whenever bbp_db() function was called
* Bug: Core - Site notice appears twice on subgroup overview page
* Bug: Core - Unnecessary use of "!important" tag in message component
* Bug: Core - Unnecessary use of "!important" tag in theme related to social groups component
* Bug: Core - When clicking the unsubscribe link while logged in as different user, a success error message was displayed instead of alert error message
* Bug: Core - Wrong translation string for "You will no longer receive emails of new discussions in groups you are subscribed to"
* Bug: Forums - Could not add a hyperlink to text that began with italic/bold formatting
* Bug: Forums - Data was not accurate when using specific forum shortcodes on a single page
* Bug: Geodirectory - Fixed compatibility issue with a profile’s Reviews tab showing incorrect stars
* Bug: Groups - Comments were not visible to logged in users viewing a public group whilst not being a group member
* Bug: Groups - Courses tab was not working whenever the courses slug was changed into a different language
* Bug: Groups - Subgroups were not displaying whenever going to User > Profile > Groups
* Bug: Media - Documents for public groups were not showing in the app for logged out users
* Bug: Media - Wrong icon style was used for the Create album button
* Bug: MemberPress - Upload file now compatible when using custom registration or checkout forms
* Bug: Multisite - Database error for user activity on Multisite Network Installation after updating to v 2.3.1
* Bug: Multisite - Members page previously displayed 404 error whenever Profile Link's Link Format was configured to be a "Unique Identifier"
* Bug: Profiles - Profile type filter was not showing plural labels on the Members directory

= 2.3.81 =
* Bug: Core - Fixed access to public pages as a logged out user so that it no longer redirects to the login form

= 2.3.80 =
* Bug: Activity - Post button was inconsistent when trying to reply to activity post.
* Bug: Activity - Unable to click the activity comments from group search when a member was tagged using "@" function
* Bug: Activity - While posting a link directly from the app with www, no link preview is shown
* Bug: Core - Node version issue on `npm install` script after a repo was cloned
* Bug: Core - Platform main components page showed incorrect count for "All" and "Active" components
* Bug: Email Invites - Revoking the email invite from admin was redirecting the user to post list page
* Bug: Forums - Private forum were redirecting to 404 instead of login screen for logged out users
* Bug: Groups - Child group was displaying parent group description from subgroup page
* Bug: Groups - Super Sticky was incorrectly showing on the admin panel for discussions within a Group
* Bug: Gutenberg - Discussions on editor added extreme spacing between lines
* Bug: LifterLMS - Deleting an user who is a Course Participant did not remove the user from Participants list
* Bug: Media - Next/Previous navigation on media modal accessible even while commenting
* Bug: Media - "Create new album" translation was missing on the photos page
* Bug: Media - Document folder meta was not being saved in the database using bp_document_folder_add_meta function
* Bug: Media - Move file tooltip not clear and inconsistent
* Bug: Media - Unable to download folders due to size constraints
* Bug: Media - When uploading media, we will now handle the error messaging dynamically
* Bug: Messages - Error in POST API endpoint when creating a message
* Bug: Messages - Mark as unread was not working when object cache is enabled
* Bug: Moderation - Clear API cache when member blocked/unblocked
* Bug: Notifications - Follow notification still shows in dropdown after being unfollowed
* Bug: Notifications - Group subscriptions page was broken on iOS Safari mobile browser
* Bug: Notifications - Replied with GIF Notification were showing as empty
* Bug: Profiles - Deleting a field in the fieldset was not reflected and when refreshing the page an error was displayed
* Bug: The Events Calendar - Events page was showing blank instead of the login screen when visited from the guest user on a private site

= 2.3.70 =
* Enhancement: Network Search - Extended search results to only show LearnDash lessons from a course that a user has enrolled into. This is configured in the LearnDash Settings > Lesson Search
* Enhancement: Performance improvements to the followers and following feature by adding pagination to the background process when notifications are being sent
* Bug: Blog - Logged out users on private networks could had an unresponsive ‘Load More’ when attempting to load additional articles
* Bug: Core - Code refactoring of the Activity and Forums by removing unnecessary !important tags
* Bug: Forums - Pagination loading issue when forum was set to homepage
* Bug: Forums - Using forum shortcodes whilst having a forum widget on the sidebar removed the ability to subscribe or create new discussions
* Bug: Forums - Resolved performance issue where discussions took longer to load as users subscribed to many discussions
* Bug: Groups - Cleaned PHP notice when multiple groups were selected as part of the 'groups_get_group_members' function
* Bug: Media - New albums created from the Videos page were not displaying due to Redis Cache compatibility
* Bug: Media - Images and video thumbnails were not being cache when not using Symlinks
* Bug: Media - Image previews of documents after being renamed were not available
* Bug: Media - Updated edit buttons to use correct case sensitive
* Bug: Members - Search results returned incorrect values if a standard profile field was switched to a repeater field
* Bug: Messages - Search terms were being removed from the search box when a search returned multiple results and was scrolled down
* Bug: Multisite - Database error related to an unknown column ‘meta_id’
* Bug: Network Search - Improved compatibility with Object Caching when searching for Groups
* Bug: Notifications - Updated dropdown labels to use correct case sensitive
* Bug: Profile - Improved support for uploading Profile photos using the built in Safari browser webcam capture
* Bug: Widgets - Recent Topics and Recent Replies widgets for Forums were not loading content if custom prefixes were applied to the database table
* Bug: Widgets - Sell All link on the Recent Active Members widget was unresponsive
* Bug: Widgets - Group widget not showing hidden members of the same group when applied to Members Page
* Bug: Elementor - Improved compatibility with the Elementor Maintenance mode
* Bug: Elementor - Activity block content and excerpt conflicted with replies whenever multiple mentions were added
* Bug: Geodirectory - Dropdown menu on Favorites and Listings tab was unresponsive
* Bug: MemberPress - New error message if a user attempts to use an email address as a username/nickname, this resolves issues where @mentions cannot be sent due to invalid character
* Bug: Rankmath - Fixed an issue where titles and meta details were not being applied to forum or discussions

= 2.3.60 =
* Notifications - Optimized the performance of the default notification preference workflow for members
* Groups - Addressed the member count issue in groups when one of the members is suspended
* Forums - Introduced link preview support for Forums discussions and replies
* Forums - Resolved the issue where the shortcode for hidden group discussions would throw permission errors for group members
* Forums - Fixed the issue with the discussion reply 'post' button not being enabled in the responsive view on Android
* Forums - Resolved the layout issue with the 'Recent Replies' widget when using third-party Themes
* Forums - Fixed the layout issue with discussion replies pagination when the page number is out of range
* Activity - Handled the issue where the 'post' button was not accessible in the responsive view when the post content is significant
* Media - Updated the media database table schema by adding indexing
* Media - Addressed a UI issue with the search form in the documents sub-folder screen
* Messages - Enhanced the upload and send media workflow performance in private messages. This improvement optimizes the way media data is stored and deleted, resulting in a faster and smoother messaging experience
* Moderation - Resolved the issue of suspended member group activity single screen throwing a 404 error
* Network Search - Refactored the code to allow for easy extension of the feature
* Core - Provided an option to retain link previews and embeds even after deleting the associated links in activity, forum discussions, and replies
* Core - Improved the user experience by displaying a loading icon when a search form is submitted or reset
* Core - Improved the user experience of the GIPHY option in the dashboard by hiding sensitive text. Users can now toggle the visibility of sensitive content with an eye icon
* Core - Handled a critical issue with the Presence PHP file, ensuring correct detection of active and inactive member status even on non-English language sites
* Core - Handled a critical conflict with the 'BuddyBoss App' plugin build screen
* REST API - Added API support for link previews in forums discussions and replies
* REST API - Updated API support to align with the messages media workflow improvement
* REST API - Handled the issue where the photos and videos reply option was disabled in the API
* Learndash - Addressed the issue with social group members roles when sync is enabled for the Learndash group and social group

= 2.3.50 =
* Profiles - Addressed the issue where the password updated email was triggered when the account email is updated in the profile
* Profiles - Resolved the incorrect last active stats issue on Members and profile pages
* Notifications - Introduced new notification type to trigger when members create a reply to a blog post comment
* Notifications - Improved the business logic for notification preferences, now loading from admin default if not updated
* Notifications - Improved to send @mention email for blog post comments
* Groups - Resolved the hidden group not showing issue for WP CLI commands
* Groups - Resolved the activity not getting created issue for WP CLI commands
* Groups - Handled the forum option not showing issue while creating a group when the forums slug is updated
* Forums - Handled create discussion UX issue when selecting auto-generated tags
* Activity - Improved the @mention dropdown by providing load more pagination
* Activity - Fixed the multiple @mention option not working issue
* Activity - Resolved the post form GIF search option UX issue
* Media - Resolved the video thumbnail issue for videos with portrait orientation or a small-sized
* Media - Fixed the documents search not working issue when the document is in the folder
* Media - Addressed the media modal issue that was not showing the option to like and comment
* Messages - Fixed the duplicate text issue when copy-pasting in the send message editor
* Moderation - Improved the logic for handling suspended and blocked members content in Social groups, Network Search, Forums, Activity, and Widgets
* Moderation - Handled the report member option UX issue, preventing multiple reports
* Moderation - Addressed a minor accessibility issue with the 'report group' option
* Network Search - Addressed the incorrect count issue when modifying search results using a hook
* Core - Improvement by loading minified JS and CSS for third-party libraries
* Core - Fixed the 'Repair user nicknames' tool that was not working as expected
* REST API - Provided API support for social groups, activity, and forums moderation related updates
* REST API - Handled the Forum discussion images URL issue in the API
* REST API - Addressed the selected profile type not returning issue in the users endpoint
* REST API - Resolved the join group action not working issue in the API for private and hidden groups when auto-approval is enabled
* REST API - Fixed the read more option not working issue in the API for activity when it contains a link

= 2.3.42 =
* Registration - Resolved invited users can't register issue when registration option is disabled for non-members

= 2.3.41 =
* Profiles - Improved members profile link by reducing the length auto-generated unique identifier

= 2.3.4 =
* Profiles - Resolved formatting issues with paragraph type fields in profile fields
* Groups - Handled incorrect group count issue on the directory screen when the sub-groups option is enabled
* Forums - Enhanced performance of forum discussion favorites by restructuring their data
* Forums - Resolved performance issues with discussions having a large number of replies through efficient pagination
* Forums - Fixed a database error that occurred when updating a forum reply with attached media
* Forums - Introduced a new parameter for the [bbp-reply-form] shortcode to pass the discussion ID
* Forums - Fixed the issue where an auto-generated discussion would have preceding empty space
* Activity - Fixed the problem with the discard draft option in the activity form
* Activity - Handled the issue with auto-generated activity for comments links on custom post types not being clickable
* Activity - Addressed the formatting issue where highlighted text did not maintain proper formatting when a link was applied
* Media - Addressed the issue where the 'move photos' option was not functioning as expected
* Media - Provided hooks to modify privacy options for media files
* Registration - Enhanced invite flow to prevent multiple registrations using the same email invite
* Core - Updated performance API MU plugin file name for improved consistency
* Core - Improved code to load templates with block themes
* REST API - Resolved the problem where the profile avatar was not returning in the notification endpoint
* REST API - Fixed the issue where the group privacy option was being removed when updated using the group settings endpoint

= 2.3.3 =
* Profiles - Resolved critical issue of duplicate unique identifiers
* Profiles - Handled 'Social Network' field with multiple types shows random modal issue when redirected to the profile
* Notifications - Handled small notification read/unread issue when newly registered members login for the first time
* Forums - Handled forum discussion uploaded text file preview issue
* Forums - Handled forum discussion and reply tags suggestions dropdown layout issue
* Forums - Handled create discussion and reply formatting issues when an option is disabled from the settings
* Forums - Handled broken layout on the single forum reply screen
* Activity - Handled activity comment form, post button disabled issue when specific steps followed
* Messages - Handled message screen and dropdown 'sent a video' label inconsistency
* Emails - Resolved UI issue in group and blog post emails when view group/post button labels were translated to non-English languages
* Core - Improved the search form across the network by adding an option to clear the search field
* Core - Provided hooks to update activities pagination and number of entries to process in the background process
* Core - Handled messages and notification dropdown specific performance issues by refactoring code
* REST API - Handled profile fields endpoint returns HTML entity name for special characters
* REST API - Handled group settings endpoint permission issue for the group organizer

= 2.3.2 =
* Profiles - Handled non-selectable profile types not showing issue in Edit Profile even when configured from the admin dashboard
* Profiles - Handled profile types field validation issue for administrator and editor role members
* Profiles - Small improvement for the 'add user' action in the admin dashboard by assigning a selected role instead of the default profile type role configured
* Profiles - Handled small performance issue for member search action with the help of cache
* Groups - Handled delete activity post permission issue in the social group for the group organizer
* Forums - Handled forums search not working issue when search by 'discussion tag' option enabled in network search
* Forums - Handled quick reply form formatting option not working issue on forum discussion auto-generated activity
* Activity - Handled empty markup getting added issue when editing activity post with @mention
* Media - Small improvements to media link by removing trailing slash when symlink is disabled
* Media - Handled uploaded video default thumbnail issue in Safari browser
* Messages - Handled error notice on messages screen when visiting triggered push notification
* Emails - Handled email template layout issue for the iOS email app
* Moderation - Handled newly registered member display name shows as 'Unknown Member' when moderation component is enabled
* Network Search - Handled network search page results content showing shortcode issue
* Registration - Handled register page validation issue when paragraph and profile type fields were added together
* Login - Handled small typo issue when only the 'Terms of Service' page is configured
* Core - Small performance and security improvement by updating a bunch of JS libraries

= 2.3.1.2 =
* Forums - Handled forum discussion and reply form disabled post button cache issue

= 2.3.1.1 =
* Profiles - Small icon fix for 'Profile Links' option in the dashboard

= 2.3.1 =
* Profiles - Provided the option to replace usernames with unique IDs to secure member profile URLs
* Profiles - Handled profile field instructions small formatting issue
* Profiles - Handled profile search issue with profile fields configured as 'only me' privacy
* Profiles - Handled members count formatting issues across the network as well as APIs
* Groups - Handled group message with unsupported media format, error message not closing issue
* Groups - Handled group documents pagination issue
* Activity - Handled activity posts liked members tooltip formatting issue
* Media - Handled media modal 'Download' button UI issue when 'BuddyBoss Theme' is not active
* Messages - Small improvement for shared socket connection update for multiple browser tabs using Pusher
* Messages - Handled selected member in compose message is not appearing when the mention name is updated and a message is composed of the profile
* Messages - Handled video embed not showing properly in messages
* Connections - Provided option to auto-follow when members connect
* Moderation - Handled critical issues in the settings API when all moderation options are disabled
* Core - Improved and optimized presence API performance for online/offline status using MU Plugin and independent PHP file
* Core - Small improvement for Activity, Activity comment, media description, forums discussion, and reply form by not allowing to submit when no text or media uploaded
* Coding Standards - Small code refactoring to fix PHP warnings for non-logged-in users
* Events Calendar Pro - Handled events page not working conflict when private site enabled
* REST API - Handled incorrect replies order in the profile issue in the API
* REST API - Handled group types in a non-English language not returning in the API
* REST API - Handled update sub-group privacy using API removes parent group settings
* REST API - Handled invited organizer returns in the API before accepting the request

= 2.3.0 =
* Profiles - Handled a small UX issue in the profile fields screen in the dashboard
* Notifications - Small improvements to not trigger multiple notifications for forum discussion and reply when members are mentioned
* Groups - Handled group header description alignment UI issues
* Groups - Handled groups directory and single group SEO title and description not rendering issue
* Forums - Handled forum discussions and replies uploaded image sequence issue
* Forums - Handled forum discussion and replies pagination not working issue on other members profiles for logged-in member
* Forums - Handled search forum critical issue when the network search component is disabled
* Forums - Handled social group associated forum and its child forums visibility issue based on group privacy
* Forums - Handled missing fields in the replies tab when a logged-in member is viewing other members profile
* Forums - Handled 'XenForo' import not working issue
* Activity - Provided option to show relevant activities in the 'Latest Activities' widget
* Messages - Handled send message editor formatting toolbar layout issue when the media component is disabled
* Messages - Handled UI issue when a new thread is created from the messages screen
* Core - Small performance update for non-logged-in users
* Core - Small improvements for selected page/tab class logic
* Core - Icon Pack updated with latest icons
* Coding Standards - Significant code refactoring to fix PHP 8 warnings and notices
* Coding Standards - Significant code refactoring to fix PHP 8.2 deprecation errors, warnings, and notices
* REST API - Code refactoring to fix PHP 8 and 8.2 warnings and notices in the API
* REST API - Handled profile type endpoint text format issue when it has special characters
* REST API - Handled forum replies endpoint not returning excerpt issue in the response
* Learndash - Handled social group privacy settings getting updated issue when the 'LearnDash Group Sync' option is enabled and the learndash group is updated
* Learndash - Handled URL query var not working issue on lesson and topic screen when 'Nested URLs' option is enabled
* Compatibility - Handled Jetpack plugin widget visibility option not showing conflict

= 2.2.9.1 =
* Notifications - Handled repeated email notification issues by removing duplicate forum subscription entries
* Notifications - Handled triggering notification when an activity post is updated in a social group
* Notifications - Handled notification broken template issue when media uploaded in a social group
* Notifications - Handled 'subscriptions' page 404 conflict with the 'WooCommerce Subscriptions' plugin
* Notifications - Handled defaults disabled issue for force enabled notifications types

= 2.2.9 =
* Profiles - Handled incorrect connection count shows in profile when any connected member is suspended
* Groups - Handled group description small formatting issue on render
* Groups - Handled update group details notification not working as expected
* Groups - Handled critical issues when updating groups from the dashboard and the forums component is disabled
* Forums - Handled forum discussion and reply tags field dropdown not working as expected
* Forums - Handled new discussion form validation UI issue on submit
* Forums - Handled discussion tags not showing issues in a group forum when it has an image
* Forums - Handled 'Recent Discussions' widget small floating content UI issue
* Forums - Handled reply editor lagging issue while typing at normal speed
* Forums - Handled discussion email notification for subscribed members, the link doesn't take to the discussion on login
* Emails - Handled group email notification template UI issue in the responsive view
* Moderation - Improved the suspended and blocked members content logic in the messaging module
* Network Search - Handled course layout issue in the search results by handling excerpt formatting
* Network Search - Handled search blog post by tag not working issue
* Network Search - Handled activity posts and comments in private/hidden groups not showing for group members
* Network Search - Handled non-members can search hidden group associated forums
* Core - Small code refactoring to pull and render the Icon Pack
* Core - Small improvement to allow translation for all icon names from the Icon Pack
* Core - Small improvement to not show specific options in the dashboard when relevant modules are disabled
* Coding Standards - Small code refactoring to fix PHP 8 warnings and notices
* REST API - Handled activity feed endpoint missing timeline filters in the API
* REST API - Handled group description small formatting issue in the API
* REST API - Handled courses related strings translation not working issue
* REST API - Small API updates for the latest moderation changes in the messaging module
* REST API - Handled learndash disable comment option not working issue in the API for relevant activity posts
* REST API - Handled profile types endpoint menu order not working issue in the API
* REST API - Handled profile types visibility settings not working issue in the API
* REST API - Handled group details endpoint critical issue in the API
* Learndash - Handled password rest link not working issue when member registered purchasing the course as a guest using Paypal
* Compatibility - Handled news feed page restriction not working issue

= 2.2.8 =
* Notifications - Provided option to subscribe to group notifications from a single group screen
* Notifications - Provided new notification types to trigger when members create new activity or discussion in a group
* Core - Handled migration for new subscription workflow for groups and associated forums
* REST API - Provided API support for new subscription workflow for groups

= 2.2.7.1 =
* Network Search - Handled network search not working critical issue for database table with custom prefix

= 2.2.7 =
* Notifications - Improved members active/inactive presence logic for Push Notifications
* Activity - Handled activity post with exact 4 media fails to follow right sequence order selected
* Login - Handled 'Terms of Service' and 'Privacy Policy' inline JS not working issue
* Messages - Improved group thread join/left notices for their members
* Emails - Handled private messages email template reply button label layout issue when a translated string is long
* Moderation - Improved the suspended and blocked members @mention logic in the network
* Moderation - Improved the suspended and blocked members notifications logic for both new and existing
* Moderation - Handled activity feed comment notification, redirection URL not working issue
* Network Search - Handled search results improvements to not show groups, forums, discussions, replies, and photos if not accessible
* Core - Handled active/inactive member presence logic returning console error issue in the background
* Core - Handled small formatting issue in the editor for multiple new lines
* Core - Handled translation issue for dropzone uploader across the network
* Core - Provided medium editor placeholder texts available to be translatable
* REST API - Improved the suspended and blocked members notification logic in the API
* REST API - Small improvement for members presence active/inactive logic for push notifications in the API
* REST API - Handled deleted and suspended members names to show 'Unknown Member' across the network in the API
* REST API - Provided join/left group thread notices small update API support
* REST API - Provided API support for improved moderation @mention logic
* REST API - Handled profile field and Album name with '&' character shows HTML entity in the API response
* REST API - Handled profile search not working issue with the '&' character in the API
* REST API - Handled photos order issue when description updated with the endpoint
* REST API - Small improvement in the API to fetch group specific files using the documents endpoint
* Elementor - Handled 'BB Forum Search form' widget alignment and UI issues on the RTL language site

= 2.2.6.1 =
* Learndash - Handled update group critical issue for php version < 8.0

= 2.2.6 =
* Profiles - Improved profile and account settings UI and layout in the responsive view
* Profiles - Handled a small UX issue by not allowing multiple selections for Profile and Cover photo upload
* Notifications - Handled 'posts from members following' email template unsubscribe link issue
* Groups - Handled group types dropdown doesn't consider the 'dropdown order' issue
* Forums - Improved subscription workflow for forums and discussion by providing a dedicated screen under notification preferences
* Activity - Handled activity with just media getting deleted issue on multiple edits
* Activity - Handled activity form gets submitted issue on selecting formatting options in the responsive view
* Activity - Small performance code refactoring for activity action buttons
* Activity - Handled single activity small layout issue with media in responsive view
* Messages - Improved send message UX in the messages sidebar when Pusher is enabled
* Messages - Improved UX to show archived message screen
* Moderation - Improved the suspended and blocked members media access logic specific to groups
* Network Search - Handled search results page pagination issue when per page count updated using hook
* REST API - Provided support for new subscription workflow for forums and discussions
* REST API - Handled activity with media getting deleted on multiple edits in the API

= 2.2.5 =
* Notifications - Provided new notification type to trigger when members on the network follow other members
* Profiles - Handled duplicate profile fieldset issue when updated from the dashboard
* Profiles - Handled fieldset saving empty fields and not getting deleted issues
* Forums - Handled 'Recent Replies' widget layout and alignment issue
* Forums - Handled edit reply option not working critical issue
* Forums - Handled auto-generated activity for discussion issues when comments were added from the dashboard
* Forums - Handled auto-generated activity for discussion backslash not showing issue when it exists
* Forums - Handled forum widget 'Parent forum ID' not working issue
* Private Network - Handled private website 'Public Website Content' not working as expected
* Media - Handled upload photos modal in album, 'select photos' load more not working issue
* Media - Handled media upload textarea not showing issue when forum component is disabled
* Messages - Small improvements to show restrict icon for members not allowed to send a message based on access control rules
* Messages - Handled exact time not showing issue next to the avatar in a single message thread
* Messages - Handled compose message search recipient small UX issue
* Messages - Handled 'blockquote' formatting UX issue on message send action
* Moderation - Improved the suspended and blocked members comments content logic on blog posts and comments widget
* Moderation - Small performance improvement by removing multiple moderation queries
* Network Search - Handled search performance issues for posts in a big network
* Network Search - Handled forum replies issue in search results not linking to the main content
* Core - Handled emoji picker modal layout issue in the responsive view
* Core - Handled plugin editor not working issue in the dashboard
* Coding Standards - Small code refactoring to handle template issues with third-party themes
* REST API - Provided API support for improved suspended and blocked members blog comments content logic

= 2.2.4 =
* Activity - Handled activity form not showing issue when media options are disabled
* Profiles - Handled profile completion widget count UI issue for the RTL language site
* Profiles - Small improvement to not show unsupported files when uploading profile and cover photo
* Profiles - Handled the activity feed edit not working issue in the profile > groups tab
* Profiles - Handled warning and notices issues when gravatar is enabled and profile updated
* Groups - Handled group member count issue in the dashboard when members get deleted from the network
* Forums - Small improvements to show pagination for sub-forums on a single forum screen
* Forums - Handled forum discussion and reply attached documents getting deleted issue after edit
* Forums - Handled invalid links issue for Forum discussion and replies post author in the profile
* Media - Small improvements to giphy picker UI and layout
* Media - Handled video thumbnail not showing issue
* Media - Handled move document action not working issue when group component is disabled
* Media - Handled small translation issue for group status on the documents directory screen
* Messages - Handled join/leave group marks the group message thread unread for all group members
* Messages - Small improvements to show the loading icon on performing any action on the thread from the messages sidebar
* Messages - Small formatting improvements for the last message in the messages sidebar and header dropdown
* Messages - Handled small layout issue when the site URL was posted in the message
* Messages - Small improvement for external links to open in a new tab
* Email Invites - Small improvement to allow all invites by email id in the dashboard
* Moderation - Improved the 'block member' logic for member's profile and directory screen
* Network Search - Handled search forum discussions by tag not working issue in the search results screen
* Core - Small improvements for logged-in member's online/offline status
* LearnDash - Small code refactoring to fix warnings and notices on group courses screen
* Compatibility - Handled email conflict issue with the 'Instructor Role for LearnDash' plugin

= 2.2.3 =
* Notifications - Provided new notification type for new activity posts by someone member is following

= 2.2.2 =
* Activity - Handled draft activity UI issue in the responsive view
* Groups - Handled invalid notice shows in frontend when group updated from the dashboard
* Forums - Handled discussion tags option in the dashboard not showing compatibility issue with the 'BuddyBoss App' plugin
* Forums - Handled forum listing with image and big description UI issue in the dashboard
* Forums - Handled discussion spam option removes document critical issue
* Media - Handled add video form small draft content issue
* Messages - Handled the 'Return to send' message issue by removing the option for mobile devices
* Messages - Handled newline option not working issue after photo selected in the editor
* Messages - Handled performance issues on a big network when creating a thread for multiple recipients
* Messages - Handled 'send message' action from members directory UX issue in the responsive view
* Core - Handled 'BuddyBoss' string translation critical issue in the Dashboard theme options screen from 'BuddyBoss Theme'
* Core - Handled medium editor duplicate text issue for android devices across the network
* REST API - Handled send individual message endpoint in group API issues

= 2.2.1 =
* Activity - Handled forum reply auto-generated activity minor formatting issue
* Activity - Handled @mention name not updating issue when edited from the dashboard
* Activity - Handled minor translation issue for string 'comment'
* Profiles - Handled display name format issue in member profile screen title
* Groups - Handled group not working issue for non-English language slug
* Groups - Handled single group minor tooltip UI issue when the cover image is disabled
* Forums - Small improvement to show descriptions on a single forum screen
* Forums - Handled Forums widget not showing child forums correctly when parent forum id specified
* Forums - Handled hidden forums associated with the group not showing for group members
* Media - Handled uploaded document text file with the incorrect content issue
* Messages - Handled Group thread join/left invalid notice when members are blocked
* Moderation - Handled blocked member notifications doesn't show issue for all members on the network
* Core - Small code refactoring to fix PHP warnings and notices while saving pages in the dashboard
* REST API - Handled group photo description endpoint issue returns HTML entity for special characters
* Compatibility - Handled 'Gravity Form - User Registration' add-on activation email conflict

= 2.2 =
* Notifications - Improved Web Push Notification support based on members active status
* Core - Improved online status for members throughout the network
* REST API - Provided Pusher Integration API support from BuddyBoss Platform Pro
* REST API - Provided online status updates support in the API

= 2.1.7.2 =
* Messages - Handled messages table name prefix

= 2.1.7.1 =
* Messages - Handled SQL queries performance critical issue

= 2.1.7 =
* Activity - Handled edit activity with documents not working as expected
* Activity - Handled auto-generated forum discussion, quick reply giphy option not working issue
* Activity - Handled post activity to a specific group issue even when not allowed
* Profiles - Handled a small UI issue for the repeater fieldset in the profile edit screen
* Media - Handled video doesn't show seek forward/backward option issue in the modal
* Media - Handled media upload not working issue in group messages when option disabled for private messages only
* Tools - Handled 'clear default data' critical issue when the forums component is disabled
* Updater - Improvements to updater logic and performance
* REST API - Handled post activity to a specific group endpoint permission issue
* Compatibility - Handled group zoom meeting date & time picker broken UI conflict with TutorLMS plugin

= 2.1.6.2 =
* REST API - Handled discussion reply endpoint not working critical issue

= 2.1.6.1 =
* Messages - Handled compose message action critical issue on network with a lot of concurrent members

= 2.1.6 =
* Activity - Handled group description update auto-generated activity content overflow UI issue
* Activity - Handled activity post word break formatting issue for list style text format
* Activity - Handled group type 'hidden' auto-generated forum discussion activity, quick reply not working issue
* Activity - Handled registration pages getting self-assigned issue when the activity setting is changed in the dashboard
* Profiles - Handled Profile completion progress doesn't update issue when member updates profile type
* Profiles - Small update in profile types settings in the dashboard renaming 'Post Attributes' to 'Dropdown Order'
* Profiles - Handled 'gender' field 'is on of' specific search mode not working issue
* Groups - Handled send group message upload photos option not working consistently
* Groups - Handled group header elements option not working correctly when group cover image is disabled
* Media - Handled media upload spacing UI issue in the profile
* Media - Handled media 301 error before rendering when symlink disabled
* Media - Handled media description multi-line text not working issue
* Messages - Handled copy paste link from the web displays unwanted markup issue
* Updater - Small code refactoring for the 'Release Notes' modal
* Core - Handled slug option not showing issue for posts quick edit in the dashboard
* REST API - Small notification endpoint improvement for legacy support
* REST API - Small performance improvement to not send 'embed' additional information for media endpoint
* Events Calendar Pro - Handled plugin conflict with tooltip UI in forum discussion and reply

= 2.1.5.1 =
* Notifications - Removed 'Notification Preferences' from labs to enable notification updates for all

= 2.1.5 =
* Messages - Handled small time formatting issue
* REST API - Provided API support for updated messages UI/UX
* REST API - Provided caching support for the API updates

= 2.1.4.1 =
* Moderation - Handled critical issue when Forum component disabled

= 2.1.4 =
* Messages - Improved UI/UX for the Private Messaging screen significantly
* Messages - Provided option to mark conversation archive/unarchive by refactoring hide conversation flow
* Messages - Improved single message thread by splitting conversations by date
* Messages - Provided email digest option for messages with the option to delay
* Messages - Improved the experience of joining/leaving a group for a group messages thread
* Messages - Improved UI/UX for message dropdown in the header
* Moderation - Small improvement for blocked and suspended members names and avatars

= 2.1.3 =
* Media - Improved media uploading layout and styling
* Activity - Handled post privacy update UX issues
* Activity - Handled follower widget not showing accurate members count issue
* Connections - Handled connection request not working issue without 'BuddyBoss Theme'
* Moderation - Handled member showing as blocked issue when the member is reported and blocked by other members
* Moderation - Handled reported content screen 'Unhide' action deletes entries for the content
* Core - Handled a bunch of alignment and styling issues for the RTL language site
* Core - Handled core pages not working in conflict with WordPress themes
* Core - Small improvements for toast messages
* Core - Handled emails not showing RTL content for the RTL language site
* REST API - Handled blog post comments endpoint caching issue
* REST API - Handled create group endpoint default group privacy issue
* WooCommerce - Handled 'WooCommerce Memberships' conflict unable to restrict core videos page
* Compatibility - Handled 'Query Monitor' UI compatibility issue on the Email customizer screen

= 2.1.2 =
* Activity - Handled empty activity post issue when group description updated for the first time
* Activity - Handled create post media upload issue when member switches post visibility from public to group
* Profiles - Handled message member action issue that does not take to the relevant thread when username contains a dot character
* Groups - Handled parent group label tooltip UI issue on single group screen header
* Forums - Handled forums shortcodes medium editor toolbar styling issues
* Media - Improved handling of GIPHY API keys in the dashboard
* Media - Small GIPHY styling improvements in the frontend
* Messages - Handled send message action triggers wrong notification type issue
* Messages - Handled member name showing special character issue in the new message screen
* Emails - Handled email invites template formatting issues when it contains a single quote
* Moderation - Handled block member action not working issue when Activity component disabled
* Core - Icon Pack updated with latest icons
* Elementor - Handled view saved template not working conflict when BuddyBoss pages configured as homepage
* Elementor - Handled activity block UI issue for video modal download button
* Compatibility - Handled Affiliate WP compatibility issues

= 2.1.1.1 =
* Core - Handled updater critical issue by reverting the latest refactored code

= 2.1.1 =
* Moderation - Provided members option to report other members
* Moderation - Improvements to the moderation module settings, categories, and reports in the Dashboard
* Core - Icon Pack updated with latest icons
* REST API - Provided 'Report member' option API support
* REST API - Handled blogs 'Report comment' endpoint issue in the API

= 2.1.0 =
* Forums - Handled forum discussion and reply right click and paste action issue, adds duplicate copies from the clipboard
* Activity - Handled activity comment not showing attachment issue when read more is clicked
* Activity - Handled broken preview issue when adding a new line with the link
* Activity - Handled preview issues for URL shortener sites
* Profiles - Handled course tab not working issue for non-English language slug
* Profiles - Handled profile type and social link profile fields value not showing issue in the profile
* Core - Icon Pack updated with latest icons
* Core - Code refactoring by using transients to optimize the check updates logic for the plugin
* REST API - Handled invalid API response for report content categories with special characters
* Elementor - Handled view template not taking to the right page issue
* WPML - Handled a bunch of languages compatibility issues

= 2.0.9 =
* Notifications - Handled notification content backslash issue for specific special characters
* Notifications - Handled notification count issue after marking notifications read
* Profiles - Handled profile completion widget, profile photo status logic with gravatar
* Emails - Handled new member confirmation email not working issue in multisite
* Emails - Handled password change email notification not working issue when updated in the admin dashboard
* Core - Small improvement in @mention logic when searching for members with a common username and first name
* Core - Icon Pack updated with latest icons
* REST API - Handled group organizer permission issue in the API for performing actions on discussion replies in forums
* REST API - Handled group members endpoint missing 'Block' status issue in the API
* LearnDash - Handled LearnDash shortcode [ld_registration] registration conflict

= 2.0.8 =
* Notifications - Handled save notification preferences issue in multi-site
* Forums - Small improvement to allow creating tags with space at the time of adding discussion
* Forums - Small improvement by providing filter hook to change discussion dropdown format when moving reply to a specific discussion
* Activity - Improved link preview and embeds layout and styling
* Activity - Handled embed preview issue for forum discussion auto-generated activity
* Media - Handled group video not playing issue when members are not allowed to upload
* Core - Small improvements to plugin updates logic by reducing the number of requests to check updates
* Core - Handled draft issue for activity, forum discussion, and replies when uploaded media removed
* Coding Standards - Small code refactoring to fix PHP 8 warnings and notices
* REST API - Handled media symlink issue in the API when uploaded from the App
* REST API - Handled auto-generated forum discussion activity embed iframe issue

= 2.0.7 =
* Notifications - Handled Activity comment auto-generated notification incorrect text issue
* Forums - Handled small Forums widget issue shows wrong discussion count
* Activity - Handled activity comment @mention issue gets converted into HTML markup on post
* Media - Handled document upload double extension issue on document directory screen
* Media - Handled symlink option gets enabled issue when activity settings updated
* Media - Small improvement to fix console JS error when video popup is closed
* Messages - Handled private messages right click and paste action issue, adds duplicate copies from the clipboard
* Core - Icon Pack updated with latest icons
* REST API - Handled get activity videos API endpoint issue
* Compatibility - Handled 'GeoDirectory' broken listing layout compatibility issue

= 2.0.6 =
* Forums - Handled forum reply notification wrong pagination URL issue
* Activity - Handled activity modal @mention RTL language support issue
* Profiles - Handled other member's profile sub-tabs taking to logged-in members profile tabs issue
* Profiles - Handled activate account issue when registration is disabled
* Profiles - Small improvement to show 'See all' for the 'Recently Active Members' widget
* Groups - Handled HTML tags not working issue for group description
* Groups - Handled Group videos not showing issues for non-logged-in members
* Groups - Handled 'Enable Album in groups' option not working issue
* Media - Handled issue for moving photos into album action and not creating separate activity
* Media - Handled upload/delete photos action not updating count issue in profile and directory page
* Media - Handled edit privacy dropdown issue on documents directory screen
* Messages - Handled messages thread UI issue when switching between multiple threads quickly
* Network Search - Handled search results not showing issue even when search string exists in repeater fieldsets value
* Network Search - Handled search results pagination issue for blog posts and pages
* Core - Updated styling for toolbars and pickers across all content types editor
* Core - Handled a bunch of styling issues for Theme 2.0 updates
* Core - Small improvement to not close modal on discard draft for Activity, Forum discussion, and Forum replies
* REST API - Handled member connections cache purge not working issue
* REST API - Small notification endpoint improvement to redirect to specific reply considering pagination
* REST API - Handled wrong API response for discussion replies when discussion created in the admin dashboard
* REST API - Handled members endpoint critical issue when activity component is not active
* LearnDash - Handled js conflict on edit course screen when there are a huge number of members in the network
* LearnDash - Handled Learndash Group slug update issue on plugin activation
* WPML - Handled Social Groups tabs not working issue when switched to a different language

= 2.0.5 =
* Groups - Handled Group Parent settings removed issue when member deleted from the parent group
* Groups - Handled Group permission issue allowing members with no access to post activity
* Forums - Handled forum [bbp-search] shortcode not showing issue
* Forums - Handled Forum discussion tags getting deleted issue on reply update
* Activity - Handled Activity form text color issue when @mention added and removed
* Activity - Small improvement to show user-friendly validation message from dropzone uploader
* Activity - Small improvement to restrict media upload for post types auto-generated activity
* Activity - Handled post types auto-generated activity long comment read more issue
* Media - Handled symlink not working issue on private page excluded URL for non-logged-in member
* Media - Handled media upload not showing thumbnail issue for media size more than 10MB
* Media - Handled media popup layout issue for a specific set of device sizes
* Messages - Handled iPhone device message thread UX issue
* Network Search - Provided support to search members by email id
* Core - Handled a bunch of important styling issues for Theme 2.0 updates
* Core - Small layout improvement for popup in the admin Dashboard
* Core - Icon Pack updated with latest icons
* Core - Handled critical issue on fresh Platform plugin installation
* Coding Standards - Code Refactoring replacing wp_parse_args functions with custom
* Coding Standards - Code refactoring to support different notification types for custom development
* REST API - Group Document cannot be renamed if the same file is uploaded more then once
* REST API - Restrict media upload for post types auto-generated activity in the API
* REST API - Handled read more issue for blog posts auto-generated activity in the API

= 2.0.4.1 =
* Activity - Fixed critical issue when ‘Forum Discussions’ component is not active

= 2.0.4 =
* Notifications - Provided support for Web Push Notification from BuddyBoss Platform Pro
* Forums - Added support to save forum Discussion and replies content in the draft on accidental close or refresh
* Forums - Handled member unsubscribed automatically issue when discussion edited from admin Dashboard
* Forums - Handled discussion alignment formatting for RTL language site
* Activity - Added support to save Post activity content in the draft on accidental close or refresh
* Activity - Provided draft support for activity directory, profile timeline, members profile timeline, and groups timeline
* Activity - Small improvement to show embed preview for blog auto-generated activity
* Profiles - Handled profile repeater field issue not getting saved properly
* Groups - Handled group name with apostrophe not showing correctly across the network
* Groups - Handled group URL not working issue in the email
* Media - Handled video not playing issue in the popup on other member's timeline
* Media - Fixed issue to search emoji with uppercase string in messaging, activity, forums, etc
* Messages - Handled critical issue of sharing same thread when multiple members create thread at the same time
* Messages - Small code refactoring to not save entity code in the DB for empty messages with just media
* Coding Standards - Menu and sub-navigation CSS Code refactoring
* REST API - Provided raw group name parameter in the group API
* REST API - Handled edit activity critical issue in the activity API
* REST API - Provided create album parameter for a specific group in the group API
* REST API - Small improvement to send message thread sender details in the message thread API
* REST API - Handled emojis inconsistent response issue
* REST API - Handled critical issue of sharing same thread in the API
* Compatibility - Fixed 'WP Offload Media' plugin compatibility issues
* Documentation - Small code refactoring to stop sending resources documentation requests on every page load

= 2.0.3.1 =
* Compatibility - Fixed 'WP Offload Media' plugin critical topics issue attached with documents

= 2.0.3 =
* Profiles - Handled repeater set title issue showing dropdown value instead of text
* Profiles - Handled wrong date value for empty date Profile fields
* Groups - Small improvement in groups directory filter dropdown to show Group types in alphabetical order
* Forums - Handled single discussion display name privacy issue
* Activity - Handled @mention not working issue in activity comments for blog post activities
* Activity - Small improvement to redirect to specific activity comment from notification
* Activity - Small improvement to allow searching Unicode characters in directory screen
* Activity - Handled URL embed not working issue with the space
* Activity - Handled link preview getting deleted issue when updating privacy
* Activity - Small improvement to show a relevant error when not allowed to edit activity after a specified duration
* Activity - Handled disabled auto-refresh option not working issue
* Media - Handled document upload in a folder not showing without refresh issue in the Profile
* Media - Small improvement to show uploaded portrait media in the right size across the network
* Media - Small improvement to hide action buttons when no videos are found
* Messages - Handled gif not playing issue in the message thread
* Moderation - Small improvement to not receive an email notification from blocked members
* REST API - Handled wrong date value for empty Profile fields in the API
* REST API - Handled members directory send message action not taking to a right thread issue
* LifterLMS - Handled critical issue in the profile screen
* Events Calendar Pro - Handled past events not showing issue in search results
* Yoast SEO - Handled update profile critical conflict in the admin dashboard and API
* Compatibility - Code refactoring to fix a bunch of PHP 8 compatibility issues

= 2.0.2 =
* Notifications - Added icon support for notification avatar based on the notification type
* Profiles - Handled members profile takes to wrong recipient issue when clicking on send message
* Forums - Handled @mention dropdown not showing issue for Forum discussion and reply editor
* Forums - Handled profile subscription tab members profile link issue
* Activity - Handled activity comment empty content validation issue
* Activity - Handled activity comment enter new line lag UX issue
* Activity - Handled hidden gif issue on read more click
* Activity - Handled read more not working issue for specific server
* Activity - Handled documents performance issue when symlink disabled
* Activity - Handled gif deletion issue when post edited
* Media - Handled temporary junk files issue on the server when folder downloaded
* Messages - Handled multiple-member thread, all members not showing issue
* Moderation - Handled critical issue on block user action when connection component is disabled
* Network Search - Handled discussion search issue when media attached
* Registration - Handled small UI issues
* BuddyPanel - Handled small UI issues when BuddyPanel disabled and group type shortcode added
* BuddyPanel - Handled 'my group' menu wrong link issue
* Coding Standards - Code refactoring to update all icon images with a new icon pack in the dashboard
* Coding Standards - Small code refactoring to fix hook and added icon CSS file version query string
* REST API - Handled activity comment empty content validation issue in the API
* REST API - Handled member type issue for certain members in the API
* REST API - Handled hidden group activity media privacy issue
* REST API - Handled block member action critical issue when connections component disabled in the API
* REST API - Handled activity end-point media issue in the response

= 2.0.1.1 =
* Messages - Fixed send message critical security issue

= 2.0.1 =
* Profiles - Small code refactoring to stop triggering multiple hooks
* Profiles - Handled profile header social network links issue when Profile type not enabled
* Forums - Fixed PHBB import issues
* Moderation - Handled single forum report modal not working issue
* REST API - Handled blog comments count issue in the API
* REST API - Handled newly created Group caching issue
* REST API - Provided is_admin user parameter in the API

= 2.0.0 =
* BuddyBoss Theme - Provided Theme 2.0 style new options support
* BuddyBoss Theme - Provided Theme 2.0 overall styling support
* BuddyBoss Theme - Provided Theme 2.0 with new color support
* BuddyBoss Theme - Provided Theme 2.0 new icons pack support
* BuddyBoss Theme - Provided Theme 2.0 new header style support
* Profiles - Provided option to select a custom color for Profile type label
* Profiles - Restructured the profile data in multiple sections for each profile fieldsets
* Groups - Provided option to select a custom color for Group type label
* Forums - Provided 'BuddyBoss Theme' 2.0 style support
* Forums - Provided support for the featured image in the forum header
* Forums - Converted Forum discussion and reply post forms into modals
* Forums - Improved cover image logic for Forums directory screen
* Forums - Handled discussion reply count issue
* Activity - Handled embed link preview issue when privacy changed
* Activity - Handled 'Latest Activities' widget privacy issue
* Messages - Handled multiple recipients message performance issue
* Messages - Handled wrong message count issue for Group messages
* Network Search - Provided template and markup support for the search results screen
* Network Search - Improved search logic for Blog posts
* Widgets - Provided template and markup support for widgets
* Coding Standards - Code refactoring to handle warnings and notices
* REST API - Provided Profile type custom color API support
* REST API - Handled media rendering issue when file not directly accessible
* REST API - Handled API issue to post activity with just video
* Compatibility - Fixed 'WP Offload Media' plugin compatibility issues

= 1.9.3 =
* Notifications - Provided notification updates as a Lab feature
* Notifications - Provided options for members to manage all Notification Preferences for all devices in one place
* Notifications - Provided options in the admin to disable a specific notification type
* Notifications - Provided options in the admin to manage default notification preferences for new members
* Notifications - Provided options in the admin to hide Messages notifications from notification dropdown
* Notifications - Refactored notifications types for Lab feature enabled
* Notifications - Refactored emails for Lab feature enabled
* Notifications - Improved code to allow to register new notification types easily
* Profiles - Handled profile field type paragraph formatting issue to allow HTML target attribute
* Profiles - Small improvement to show confirm popup before deleting profile field in the admin
* Groups - Handled add user issue in admin edit group screen when username and nickname are different
* Groups - Handled my group nav issue in the menu for logged-in member
* Forums - Handled forum merge discussions and reply split issue
* Activity - Handled attached GIF issue in Activity Form
* Activity - Handled activity comment duplicate string issue on paste
* Messages - Handled last message hidden issue when new member join/left group
* Network Search - Handled sub-forums search compatibility issue with MariaDB
* Emails - Provided option to install missing emails templates
* Documentation - Handled tutorial articles images layout issue
* REST API - Provided notification updates API support
* REST API - Handled forum discussions merge and reply split issues in the APIs
* Compatibility - Handled WP 5.9 compatibility issue causing false alerts on post types edit screen

= 1.9.2 =
* Profiles - Handled critical issue in Profile when forum component not enabled
* Groups - Handled group invitation screen UI issue in profile
* Groups - Handled memory issue for a non-logged-in member for group with a large number of invitations
* Groups - Handled hidden group activity privacy issue
* Activity - Handled activity form, privacy selection issue
* Media - Handled photo and document update privacy issue in the popup
* Performance - Improved @mention performance to query for right usernames on page and post
* REST API - Small improvement in group details API endpoint
* REST API - Handled message API caching issue
* Compatibility - Handled WordPress 5.8 compatibility issue on save profile action

= 1.9.1.1 =
* Private Network - Handled private site ‘Public Website Content’ not working critical issue

= 1.9.1 =
* Profiles - Provided support to customize Profile header and directory layouts on settings enabled with BuddyBoss Platform Pro
* Profiles - Provided support to change Profile cover image sizes on settings enabled with BuddyBoss Platform Pro
* Groups - Provided support to customize Group header and directory layouts on settings enabled with BuddyBoss Platform Pro
* Groups - Provided support to change Profile cover image sizes on settings enabled with BuddyBoss Platform Pro
* Groups - Handled Group type direct URL issue when Group type and its label name is same
* Forums - Handled forum discussion js error for non-English language
* Activity - Handled activity formatting issue for auto-generated discussion replies
* Activity - Improved responsiveness of activity form
* Coding Standards - Refactored since time output across all components
* Updater - Provided 'Release Notes' modal to show information about the release
* REST API - Handled API performance table column size issue for specific server
* REST API - Handled Forum APIs wrong permissions issue
* REST API - Update to send activity with embed in the API as a separate object

= 1.9.0.1 =
* Media - Fixed critical API caching purge issue on symlink delete cron

= 1.9.0 =
* Performance - Optimized core functions, loops, and SQL queries
* Performance - Extended object caching support
* Performance - Removed duplicate SQL queries significantly
* Performance - Optimized a bunch of specific page and functionality performance
* Forums - Provided edit option for forums and discussion in the WordPress toolbar
* Activity - Show preview when link added with text
* Activity - Improved embedded video width and UI
* Activity - Improved activity form upload media UI
* Profiles - Handled profile completion widget string translation issue
* REST API - Handled caching issues in the API to improve performance
* REST API - Provided order by and include options in the API
* REST API - Provided moderation can report parameters in the API
* Compatibility - Show title properly when RankMath plugin is active

= 1.8.7 =
* Groups - Fixed default avatar issue in messages and notifications screen when group avatar is disabled
* Groups - Fixed group title and description critical security issue
* Activity - Fixed critical issue to restrict photos and videos privacy update when uploaded to a specific album
* Activity - Fixed small UI issue showing text close to ellipsis icon
* Activity - Fixed @mention issue with space when user created from the dashboard
* Activity - Fixed activity form upload UX issue with preview
* Activity - Fixed activity form preview URL issue not rendered on paste
* Media - Fixed documents directory screen small UI issues
* Media - Fixed videos directory screen small UI issues
* Media - Fixed edit action not working issue in media popup
* Media - small improvement for video upload progress logic
* Moderation - Fixed moderation markup issue in email customizer
* REST API - Fixed group message thread permission issue in the API
* REST API - Fixed media edit issue in the API
* REST API - Fixed default avatar issue in the API when group avatar is disabled
* Compatibility - Fixed 'WP Offload Media' plugin compatibility issues

= 1.8.6 =
* Profiles - Provided WordPress, BuddyBoss, and Custom option to change default profile avatar image
* Profiles - Provided BuddyBoss and Custom option to change default profile cover image
* Groups - Provided BuddyBoss and Custom option to change default group avatar and cover image
* Activity - significantly enhanced activity form interface with modal layout
* Private Network - Provided option to restrict REST APIs and RSS feed public access
* Media - Fixed generating thumbnail infinite loading issue for uploaded video
* Media - Fixed portrait video thumbnail wrong size issues
* Network Search - Fixed search issue with ampersand character in group and activities
* REST API - Provided default cover and avatar image API support for profile and group
* REST API - Provided caching support in the APIs for restrict Rest API and RSS feed option
* REST API - Fixed activity like and comment parameter issue in the API
* REST API - Fixed forum reply permission issue in the API

= 1.8.5 =
* Profiles - Fixed profile type search settings to show when the Network Search component is active
* Profiles - Fixed exported data to show profile type field value to name instead of id
* Groups - Fixed changing group photo updates user avatar temporarily in the header
* Forums - Fixed discussion reply notification issue showing wrong member name
* Activity - Fixed public URL link preview issue for private network
* Media - Fixed bunch of non-translatable strings related to the media component
* Media - Fixed missing 'video-js-rtl.min.css' file error when a site using RTL language
* Text Editor - Fixed HTML copy paste issue
* LearnDash - Code refactoring to fix warnings and notices
* REST API - Fixed sign up user exists endpoint error message status code in the API
* REST API - Fixed activity uploaded media order in the API

= 1.8.4 =
* Groups - Fixed group private messages screen, members load more issue on scroll
* Groups - Fixed sub-group issue where parent get unassigned on description update
* Groups - Fixed hidden group email invite issue takes to 404
* Groups - Fixed @mention issue not working when user mention name updated
* Groups - Fixed @mention issue using wrong user mention name
* Forums - Fixed discussion title tag issue to be consistent with or without group
* Forums - Fixed discussion reply formatting issue in the email
* Forums - Fixed activity 'Read more' link issue not taking to a specific reply
* Forums - Fixed discussion notification issue on reply
* Forums - Fixed discussion email notification invalid links issue
* Activity - Fixed @mention double space issue
* Activity - Fixed @mention duplicate queries performance issues
* Activity - Fixed inconsistent video preview issue for a forum reply
* Profiles - Fixed members count format issue on load
* Media - Fixed undefined png image issue with emojis dropdown
* Messages - Fixed critical issue on messages screen when connection component disabled
* Notifications - Fixed invalid notification title issue on the discussion page
* REST API - Added component pages details in the API
* REST API - Fixed group type with special character issue in the API
* REST API - Fixed custom profile tab link issue in the API

= 1.8.3 =
* Messages - Improved logic to send group messages by processing members and notifications in the background
* Moderation - Improved moderation module core logic to hide content in the background batches on Report, Block, and Suspend
* Media - Fixed video playing issue on upload in Safari browser
* Media - Fixed Album feature option avail even when disabled in the settings
* Coding Standards - Code refactoring to handle when PHP system function disabled
* Coding Standards - Code refactoring to fix warnings and deprecated functions
* Elementor - Fixed templates builder popup settings compatibility issue with Forums discussion and replies
* REST API - Added Group messages improvements in the APIs
* REST API - Fixed cache issue on password change to fix a critical issue

= 1.8.2 =
* Forums - Fixed Forums directory page search issue
* Profiles - Fixed WordPress role sync issue on Members Profile type update
* Media - Improved symlink auto-detection logic for server compatibility
* REST API - Fixed member default avatar issue in the API
* REST API - Fixed wrong content issue in the message thread API

= 1.8.1 =
* Groups - Added support to Send emails in Batches in the Background to Group members on details update
* Forums - Added support to Send emails in Batches in the Background to Forum and Topics subscribers
* Forums - Fixed Forum discussion apostrophe slash issue on validation error
* Forums - Fixed PHBB import issues
* Profiles - Cross-browser compatibility added for profile picture image quality
* Profiles - Fixed Profile field apostrophe slash issue on save
* Media - Fixed video popup unable to close the issue in profile
* Messages - Added support to Send emails in Batches in the Background for Group and Private Messages thread
* Moderation - Fixed background process infinite loop critical issue
* Notifications - Fixed notification read/unread status issue when multiple group access request notifications were received and followed
* Emails - Small compatibility fix to show avatar in Outlook
* Elementor - Minor fix to load right size profile picture on the dashboard template
* REST API - Added API support to Send emails in Batches in the Background
* REST API - Fixed delete custom thumbnail API issue on selecting auto-generated video thumbnail
* REST API - Fixed API performance issue when many profile fields data added

= 1.8.0 =
* Profiles - Fixed Cross-Site Scripting vulnerability issue on edit and view profile
* Groups - Fixed group type roles label 'an' and 'a' prefix issue
* Groups - Code improvements to stop direct URL access when group tab removed using hooks
* Forums - Fixed error on forum replies listing screen in the admin when reply moved to draft
* Forums - Fixed forum search issue with the empty string
* Media - Fixed symlink error on plugin activation when symlink not supported on the server
* Media - Fixed Document popup download and edit description not showing issue
* Messages - Fixed messages members list to not show suspended members
* LearnDash - Fixed Learndash sub-groups sync issue with Social sub-groups
* REST API - Fixed Media Privacy and Move option permission issue in the API
* Compatibility - Fixed 'WP Offload Media' plugin compatibility issue to show both local and offloaded media properly
* Compatibility - Fixed media access notice in admin to not show when Media offloaded fully using 'WP Offload Media' plugin
* Compatibility - Fixed 'GeoDirectory' plugin compatibility issue with Messages screen
* Compatibility - Fixed 'TranslatePress' compatibility UI issue with News Feed
* Translations - Updated German (formal) language files

= 1.7.9 =
* Profiles - Provided option to hide specific profile type members in search results
* Profiles - Fixed profile type issue to not hide members in Group manage members screen
* Groups - Fixed 'Visit Group' button UI issue in the Group invite email
* Forums - Fixed group organizer permission issue to allow adding a discussion and reply tags
* Forums - Fixed Forum discussion and reply editor formatting issue
* Forums - Fixed Forum reply widget wrong date issue
* Forums - Fixed text formatting issue for Email tokens
* Activity - Fixed URL preview issue when creating Activity post
* Activity - Fixed Activity feed comment issue when popup opened in a specific order
* Activity - Fixed issue with browser performance when @mention used many times in activity post
* Messages - Fixed Email notification preference settings for Group messages
* Network Search - Fixed search issue when all Forums deleted
* Coding Standards - Added Security patch for SQL injections vulnerability
* Elementor - Provided WordPress Widgets support in Elementor pages
* WooCommerce - Fixed critical registration conflict on Private network
* REST API - Provided endpoint to send hidden group details
* REST API - Fixed mention API endpoint to return a response for empty string
* REST API - Profile type new option support added in the API
* REST API - Video thumbnail endpoint improvements in the API
* REST API - Fixed videos count issue in Group details endpoint
* Compatibility - Fixed SEOPress media compatibility issue

= 1.7.8 =
* Forums - Fixed forums logic by not allowing multiple Forum to be associated with a single Group
* Forums - Fixed Forums and it's sub-forums to have the same privacy as Group when associated
* Forums - Fixed Forums and it's sub-forums to link to Group URL when associated
* Forums - Fixed forum discussion tag conflict with same term slug
* Forums - Fixed forum discussion documents not showing on edit
* Forums - Fixed forum discussion js error with the Korean language
* Forums - Fixed forum reply with gif media duplicate error on submit
* Activity - Fixed issue to stop showing Activity comment Photos and Documents anywhere else on the network
* Activity - Fixed issue to stop further activity on Photos and Documents added in activity comments
* Activity - Fixed Activity Feed connection tab to not show logged-in member posts
* Profiles - Fixed profile field line break not working for Paragraph field
* Media - Fixed Media download security issue
* Media - Fixed Video thumbnail UI issue
* Messages - Fixed big multiple members thread load more UI issue
* Messages - Fixed Block member listing popup to not show blocked members
* Messages - Fixed single quote issue in display name not showing correctly
* Messages - Fixed invalid messages count issue on hiding message thread action
* Network Search - Fixed Forum replies issue not showing in the search results page
* Network Search - Fixed search dropdown UI issue on the search results page
* Network Search - Fixed Cross-Site Scripting issue with search query string
* Coding Standards - Fixed bunch of non-translatable strings
* Coding Standards - Fixed bunch of notices and warnings
* Elementor - Fixed [bbp-topic-form] shortcode compatibility issue
* REST API - Forums and Groups association logic API changes
* REST API - Activity comment media logic API changes
* REST API - Forum discussion logic updates API changes
* REST API - Fixed signup endpoint issue to not return activation code in response
* REST API - Fixed signup endpoint to activate member using activation key only
* REST API - Fixed hidden/private group Activity post critical issue on update
* Compatibility - Fixed 'WishList Member' plugin compatibility issue on exporting personal data
* Compatibility - Fixed login 'Privacy Policy' popup compatibility issue with custom js script
* Compatibility - Fixed network search issue with PHP 8.0

= 1.7.7.1 =
* Activity - Fixed @mention not working critical issue

= 1.7.7 =
* Profiles - Fixed wrong 'Nickname' after migrating from BuddyPress
* Forums - Fixed discussion pagination issue on Forums directory
* Forums - Fixed forum discussion invalid count to make it consistent
* Activity - Fixed post form GIF highlight UI issue on close
* Activity - Fixed URL preview empty markup issue
* Activity - Fixed duplicate queries issue to improve performance
* Media - Fixed .htaccess Apache 2.4 and OpenLiteSpeed compatibility issue
* Moderation - Improved reporting based on the content in the Activity feed
* Notifications - Fixed duplicate notifications issue on blog post reply on a comment
* Text Editor - Fixed HTML copy-paste issue
* Elementor - Fixed media preview compatibility issue with Elementor Pro
* REST API - Provided endpoint to move Photos/Videos into Album
* REST API - Fixed activity comment invalid data in response
* REST API - Added API support for moderation improvements

= 1.7.6 =
* Profiles - Fixed change password critical issue
* Forums - Fixed issue with discussion tags not getting saved on update
* Activity - Fixed forum discussion activity > quick reply > upload media access control issue
* Activity - Fixed activity permission issue when group privacy changes from Public to Private and vice versa
* Activity - Fixed URL preview attachment deletion issue on deleting activity
* Activity - Fixed activity comment more options dropdown UI issue
* Media - Fixed video issue on specific servers by handling symbolic link file extension
* Media - Fixed photos directory create album popup UI issue
* Media - Fixed profile upload photos minor UI issue
* Media - Fixed video thumbnail issue for iPhone device
* Media - Small code enhancement to check if symlink function disabled on the server
* Messages - Fixed message thread performance issue by not loading all members at once
* Connections - Fixed members widget issue when connection component disabled
* Member Access Controls - Fixed notification email issue getting sent to the suspended members
* Network Search - Fixed members count in search results when profile type set to hidden
* Registration - Fixed forgot password issue when Group component disabled
* Widgets - Fixed 'Members I am Following' and 'Members Following Me' widget settings issue
* Coding Standards - Improved SQL queries
* Coding Standards - Small improvement to escape attribute in the network search template
* Elementor - Fixed Elementor conflict with forums parent option in admin
* REST API - Fixed long thread performance issue in messages endpoint
* REST API - Fixed messages thread members performance issue in API
* Compatibility - Fixed 'WP Offload Media' plugin PDF document preview not generated issue
* Compatibility - Fixed 'WP Offload Media' plugin general compatibility issues
* Compatibility - Fixed 'Events Manager' plugin conflict
* Compatibility - Fixed 'ACF Frontend Pro' plugin critical issue

= 1.7.5 =
* Moderation - Added moderation support for the Video module
* Moderation - Improvements to report media instead of reporting activity post internally
* Moderation - Fixed issue showing hidden media on edit activity post
* Profiles - Fixed edit profile repeater field issue not allowing to add new instance
* Profiles - Fixed duplicate fields issue in the admin when adding too many at once from the edit profile screen
* Groups - Fixed issue to not show My Group tab in Videos and Photos directory page when Group component disabled
* Forums - Fixed discussion pagination issue when 'Discussions by Last Post' configured
* Media - Fixed minor issue with .m4v video support
* GamiPress - Fixed gamipress badges UI issue in the activity feed
* Compatibility - Fixed moderation conflict with Avada Builder Plugin
* REST API - Fixed Repeater field issue in the API endpoint
* REST API - Fixed API issue when Push Notification component disabled
* REST API - Provided embeddable report link for media, document, and video in the API endpoint
* REST API - Fixed Group type issue in the Groups endpoints showing HTML markup
* REST API - Fixed API compatibility issue also with Avada Builder Plugin

= 1.7.4 =
* Member Access Controls - Added support to restrict Video upload based on Access Control settings provided in BuddyBoss Platform Pro
* Profiles - Fixed issue with Repeater date field value on changing the order
* Groups - Fixed critical parse syntax error in the template
* Activity - Small improvement to show activity blog post excerpt in a wrapper
* Media - Fixed video popup JS error on edit
* Media - Fixed unwanted mystery-man files getting created issue
* Media - Fixed JS error for .flv format videos uploaded
* Media - Fixed critical issue for photos not showing
* Network Search - Fixed search result order for members listing
* REST API - Added API Support for Video Access Control
* REST API - Added Report text API related changes
* REST API - Fixed Profile field description formatting issue in the API
* REST API - Fixed videos API param issue
* REST API - Small API improvements in Moderation
* REST API - Fixed Profile Nickname update issue in the API

= 1.7.3 =
* Moderation - Improvement to show Report button less prominent in the dropdown for all content types
* Groups - Fixed group description HTML formatting issue
* Activity - Improvement to hide Forum activities when Forum component disabled
* Media - Fixed minor issue with .mov video support
* REST API - Fixed activity endpoint group related issue
* REST API - Fixed Video thumbnail generate endpoint issue
* LearnDash - Fixed avatar issue on Courses, Lessons, and Topics
* Translations - Updated German (formal) language files

= 1.7.2.2 =
* Activity - Fixed critical error on plugin update

= 1.7.2.1 =
* Activity - Fixed critical error when Forums component disabled

= 1.7.2 =
* Activity - Provided option to disable comments in the activity feed for blog posts and custom post types
* Activity - Improved forum discussion and replies activity workflow to handle redundant comments data
* Activity - Improved blog posts and custom post types layout in the activity feed
* Activity - Moved activities action button other than Like and Comment to ellipsis dropdown
* Activity - Fixed comment JS issue when Edit Activity disabled
* Media - Fixed media preview fallback logic by using WP URL instead of the PHP file
* Media - Fixed documents mp3 file issue when symbolic link settings enabled
* Media - Fixed video playing issue when symbolic link settings disabled
* Media - Fixed video playing issue in Safari browser
* Groups - Fixed group navigation tabs order issue in the customizer
* Text Editor - Fixed text copy-paste issue
* REST API - Added comments options support in the activity feed for blog posts and custom post types
* REST API - Added activity feed forum discussion quick reply support
* Compatibility - Fixed WP Offload Media plugin compatibility issue when 'Remove files from server' enabled
* Compatibility - Fixed WordPress 8.0 compatibility issues
* Translations - Updated German (formal) language files

= 1.7.1 =
* Videos - Fixed video tab issue not allowing to re-order in Groups
* Videos - Fixed video player controls styling to handle white background videos
* Groups - Fixed issue with Group type on Group settings update
* Text Editor - Copy Paste image restricted for all frontend text editor

= 1.7.0.1 =
* Media - Added settings to enable/disable symbolic link for medias
* Media - Fixed document PDF file preview issue
* Media - Fixed photos size issue to improve quality in the activity feed
* Videos - Fixed video not playing issue in Safari browser
* Videos - Fixed video symbolic signed URL download issue
* Moderation - Fixed issue to hide activity photos and documents on report
* REST API - Fixed symbolic link issue in the APIs

= 1.7.0 =
* Videos - Added Videos support for Activity, Profiles, Groups, Messages, Forums
* Videos - Added central Videos page for showing all site Videos
* Videos - Added functionality to move and organized Videos into Albums
* Videos - Added settings page for customizable Video File Extensions
* Videos - Added support to auto-generate Video cover images
* Videos - Added Video Player support
* Videos - Added Video support for Documents
* Notifications - Added On-Screen Notifications support
* Notifications - Added On-Screen Notifications controls
* Media - Major security & performance improvements for Photos, Documents, and Videos preview
* Groups - Media permission improvements
* REST API - Added Videos API support
* REST API - Media permission and Media performance Code refactoring

= 1.6.4 =
* Profiles - Fixed profile photo not showing issue when 'Avatar display' not enabled in discussion WordPress settings
* Profiles - Fixed profile photo cropping issue for RTL languages
* Activity - Code refactoring and API improvements specific to activity avatar
* Text Editor - Fixed numbered list formatting issue
* REST API - API endpoints code refactoring to improve security and fix vulnerabilities
* REST API - Small improvement for custom profile and group tabs endpoints

= 1.6.3 =
* Profiles - Fixed issue to handle special character in profile field type - dropdown
* Profiles - Fixed irrelevant members name issue in private message search
* Forums - Provided forum discussion first level replies pagination support
* Forums - Fixed bug by escaping Html in forum discussion and reply
* Forums - Fixed hidden reply issue on restore
* Forums - Fixed Organizer and Moderator sync issue with social groups
* Network Search - Fixed issue with sub-forum discussion not showing in search results
* REST API - Provided API support for forum replies pagination
* Compatibility - small improvement for profile and group custom tab screen

= 1.6.2 =
* Moderation - Improved module to optimize performance
* Icons - Added new font icons for TikTok, Telegram, and ClubHouse

= 1.6.1 =
* Activity - Small improvement to stop saving zero width space html entity with post update
* Activity - Fixed minor button text for edit activity popup
* Media - Fixed media link embed issue in Activity, Comments, Private message, Forums, etc
* Messages - Fixed issue to stop triggering multiple messages on frequent clicks
* REST API - Code refactoring

= 1.6.0 =
* Profiles - Added validation to restrict duplicate Nicknames in the dashboard
* Profiles - Fixed issue when trying to search members using courses
* Media - Fixed media preview issue for specific server configuration
* Notifications - Fixed notification issue with blog post comments and replies
* Registration - Small improvement to show relevant validation message on the account activation
* REST API - Provided customer profile/group tab details in relevant endpoints
* REST API - Improved caching for menu and settings
* REST API - Fixed issue with hiding subgroups option not working on groups endpoint
* REST API - Fixed issue with forum screen in settings endpoint when forum slug updated
* REST API - Fixed messages issue by providing media objects in the bulk URL details endpoint
* REST API - Fixed empty profile type issue in the member endpoint
* REST API - Fixed notification wrong 'from' field parameter issue
* Translations - Updated German (formal) language files

= 1.5.9 =
* Profiles - Improvements to reflect uploaded profile and cover photo instantly
* Profiles - Small bug fix to show only published profile type and group type in the dashboard options
* Groups - Small improvement to show 404 screen when group type is invalid
* Groups - Fixed issue with group members logic to improve performance
* Groups - Fixed issue with a hidden group create a discussion to redirect to the discussion
* Forums - Provided Email Preference option to stop receiving forum replies and discussion email
* Forums - Fixed issue with duplicate reply notification generated
* Activity - Fixed activity comment box scroll issue
* Media - Fixed issue with Redis cache when photos moved into an album
* Messages - Fixed iPhone bug when sending Private Messages
* Messages - Fixed infinite loading issue on delete messages action
* Network Search - Small code improvement
* Moderation - Small bug fix to improve performance
* REST API - Fixed issue with notification marked read/unread
* REST API - Fixed notification endpoint invalid data issue
* REST API - Email Preference forum options support added
* REST API - Fixed registration label special character issue
* REST API - Cache improvements to fix group issues
* REST API - Fixed activity feed issue when activity tab disabled
* REST API - Fixed activity endpoint edit issue
* LearnDash - Fixed Courses slug compatibility issue
* Translations - Updated German (formal) language files

= 1.5.8.3 =
* Registration - Provided Legal Agreement checkbox option
* Login - Showing 'Terms of Service' and 'Privacy Policy' on WordPress Login page
* REST API - Provided Legal Agreement option in settings endpoint

= 1.5.8.2 =
* REST API - Fixed course access and course count caching issue
* REST API - Fixed emoji size issue in private message
* REST API - Fixed Profile Social Network field update issue
* REST API - Small Performance Improvements

= 1.5.8.1 =
* REST API - Provided 'placeholder' parameter in settings endpoint
* REST API - Provided 'success' parameter on account settings update
* REST API - Fixed favorite activity endpoint critical issue
* REST API - Fixed add/edit discussion endpoint invalid response
* REST API - Fixed deep linking issue by purging cache on component activate/deactivate
* REST API - Fixed photo count issue in the media endpoint
* REST API - Fixed group activity feed not showing anything
* REST API - Fixed API issue in group activity screen
* REST API - Fixed date field not getting saved on registration
* REST API - Fixed messages issue to delete a conversation
* REST API - Fixed settings parameter for Advance Search
* REST API - Fixed Activity comment content issue
* REST API - Fixed empty subgroups issue in the endpoint

= 1.5.8 =
* Profiles - Fixed issue with the hidden groups showing in other members profile
* Profiles - Fixed issue with the delete account button
* Profiles - Small improvements in profile photo and cover photo dropzone style
* Profiles - Small improvements in privacy visibility settings to sync with repeater fields
* Groups - Fixed send messages screen, members not loading on scroll for big resolution screen
* Groups - Fixed issues with the group type pages
* Activity - Fixed activity comments read more issue
* Activity - Fixed a bunch of issues with @mention
* Activity - Fixed Youtube video embed issue in activity comments on edit activity
* Media - Small improvements in documents query
* RTL - Fixed select2 library rtl issue
* REST API - Cache improvements to fix BuddyBoss App deep linking and Web fallback bugs
* REST API - Fixed many API issues related to member connection, message media upload, search recipients in a message, etc
* REST API - Fixed API Vulnerability
* REST API - Fixed mu-plugin download issue to provide caching support
* LearnDash - Fixed compatibility issues with LearnDash 3.4
* WooCommerce - Fixed 'WooCommerce Memberships' plugin restrictions rules not working with components pages
* Elementor - Fixed maintenance mode settings compatibility issue
* Compatibility - Fixed document privacy option for MySQL 8.0.22
* Compatibility - Fixed 'Yoast SEO' plugin title and description meta tag not working with components pages
* Compatibility - Fixed critical issue with 'WPMU DEV' plugin on deleting members from the dashboard

= 1.5.7.3 =
* Groups - Fixed redirection issue when member leave the hidden social group
* REST API - Performance Improvements

= 1.5.7.2 =
* Messages - Provided 'select all' option in Group Send Private Message screen
* Messages - Improved and Fixed UI issues related to Group Message and Private Message screen
* REST API - Code refactoring
* Translations - Updates to refactor Hungarian, French, German, and German (formal) language files

= 1.5.7.1 =
* Messages - Fixed critical issue with sending a message when Social Groups component is not active
* REST API - Code refactoring

= 1.5.7 =
* Member Access Controls - Added support to restrict list of social interaction based on Access Control settings provided in BuddyBoss Platform Pro
* Activity - Fixed blog post activity showing Gutenberg block code issue
* Activity - Fixed issue with comments disappearing when blog post updated
* Messages - Fixed message threads listing scroll issue in the private message screen
* Media - Fixed 'select album' option shows even when it is disabled in the settings
* Media - Fixed media dropdown and popup layout issues
* Groups - Fixed send invite members listing scroll issue at the time of creating and managing group
* Groups - Fixed cover image layout issue at the time of creating a group
* Groups - Fixed group status not translatable issue in the email
* Forums - Fixed issue with Forum and Discussion non-English slug
* Profiles - Fixed issue with radio and checkbox fields in Profile Search
* LearnDash - Fixed issue with group name not synced on update
* Moderation - Fixed Reporting Category taxonomy showing in nav menu issue
* Compatibility - Fixed group roles label not working with 'Instructor Role for LearnDash' plugin
* Compatibility - Fixed issue registration issue with 'Google Captcha Pro' plugin
* Compatibility - Fixes for WordPress 5.6 and PHP 8.0
* REST API - Provided support and new endpoints added for the 'Access Control' feature
* REST API - Added caching support for all REST APIs

= 1.5.6 =
* Moderation - New Moderation Component added
* Moderation - Added option to allow members Block each other
* Moderation - Added option to allow members Report other members content
* Groups - Fixed activity access for hidden social groups
* Groups - Fixed send message members listing scroll issue
* Forums - Fixed forum reply copy-paste content formatting
* Forums - Fixed Forum directory search option not working as expected
* Forums - Fixed discussion and reply, photos documents attachment issue
* Activity - Fixed member profile, friend activity scope
* Media - Improved photos directory page
* Media - Provided option to Create Album and Move Photos while uploading
* Media - Provided option to Create Folder and Move Document while uploading
* Media - Provided option to Move Photos into Album from Activity
* Media - Provided option to limit the number of Photos/Documents uploaded per batch
* Messages - Code refactoring
* REST API - New endpoints added for 'Moderation' feature
* REST API - New endpoints added for 'Relevant Activity' feature

= 1.5.5.1 =
* Messages - Fixed message threads critical security bug
* Messages - code refactoring

= 1.5.5 =
* Groups - Fixed group message media shows in the photos tab
* Groups - Fixed group message private bcc thread bug
* Forums - Fixed GIPHY play button alignment issue in discussions
* Activity - Added 'Relevant Activity' support
* Activity - Improved Edit Activity popup layout
* Activity - Improved 'read more' link logic for blog posts activity
* Media - Fixed create album popup, title becomes empty on a validation error message
* Media - Improved GIPHY media logic to render from GIPHY server
* Media - Fixed download issue with signed media
* Network Search - Fixed Media search results layout issues
* Email Invites - Fixed recipients profile type not assigned issue
* REST API - Fixed media API privacy issue
* REST API - Fixed API issues in media and activity
* WPML - Fixed private network enabled public content issue

= 1.5.4 =
* Profiles - Improved Profile completion module caching logic
* Notifications - Fixed custom notification blank text issue
* Notifications - Fixed forum reply notification incorrect timestamp
* Notifications - Fixed notification issue when a user comments on a blog post
* Groups - Private groups documents security issue fixed
* Groups - Fixed forums permission issue for non-members
* Forums - Fixed forum reply image repost issue
* Activity - Fixed invalid avatar on the activity post form
* Activity - Fixed blog post activity video embed issue
* Messages - code refactoring
* Network Search - Provided option to search for photos and albums
* REST API - Fixed many API issues in activity, media, messages, members, and social groups
* Compatibility - Fixed password reset email layout issue with 'Paid Memberships Pro' plugin

= 1.5.3 =
* Profiles - Improved profile and Groups cover photo upload
* Profiles - Fixed fieldset caching issue based on profile types
* Groups - Fixed issue to show hidden groups in the group directory page
* Groups - Fixed group tooltip UI issue when cover photo settings disabled
* Groups - Fixed group invite message do not show
* Groups - Fixed groups parent setting issue in the dashboard
* Forums - Fixed forums tab in profile when configured Forums directory as a child page
* Forums - Fixed forums reply editor formatting issue
* Activity - Fixed issue to show 'read more' link for blog posts activity
* Media - Updated Dropzone 5.7.2 library
* Media - Improved security
* Photos - Fixed photo description editing issue in the popup
* Messages - Fixed messages thread formatting
* Network Search - Fixed minor network search issue
* BuddyPanel - Fixed selected profile tab issue
* Performance - Improved DB queries
* Translations - Updated German (formal) language files

= 1.5.2 =
* Profiles - Provided option to re-order profile action buttons, visible when viewing other member's profiles
* Profiles - Fixed profile completion widget issue when first or last name field disabled
* Profiles - Fixed registration duplicate field issue when profile type enabled
* Forums - Fixed forums 404 issue when configured as a child page
* Activity - Fixed URL preview for Cloudflare sites not allowing default 'user-agent'
* Activity - Fixed activity editor, formatting toolbar focus issue
* Activity - Fixed activity update in other member's profile
* Photos - Fixed add photos popup layout issues
* Documents - Fixed document sub-folder download issue
* Messages - Fixed invalid gravatar issue in private messages module
* Messages - Allowing admin always to send private messages to all members on the site
* Compatibility - Fixed profile cropping compatibility issue with Jetpack plugin
* Translations - Updated German (formal) language files

= 1.5.1.1 =
* Photos - Fixed private messages photos and documents attachments security issue

= 1.5.1 =
* Profiles - Provided 'Cover Photo Repositioning' support in Profiles and Groups
* Profiles - Fixed profile completion widget profile photo issue to consider gravatar
* Profiles - Fixed profile completion widget social network field count issue
* Profiles - Fixed display name format, field visibility, and field requirement logical issue
* Groups - Provided options to Hide subgroups from Groups Directory & Group Type Shortcode
* Groups - Fixed invites module to allow sending invites to group members in bulk
* Forums - Fixed forums page not working when configured as a child page
* Forums - Fixed reply editor HTML formatting issue
* Activity - Fixed 'Edit Activity' module related critical bugs
* Activity - Fixed activity form focus issue on click
* Activity - Fixed activity form @mention delete issue
* Activity - Fixed 404 Page issue when activity settings are updated
* Media - Fixed issue to allow sending just emoji in messaging, activity, forums, etc
* REST API - Small API fixes and code enhancement in media
* REST API - New endpoints added for 'Edit Activity' feature

= 1.5.0 =
* Activity - Provided 'Edit Activity' support
* Activity - Provided settings to allow members to edit their activity posts for a duration specified
* Activity - Provided 'Edit Activity' compatibility with photos, documents, permissions, emoji, giphy, etc
* Profiles - Provided option to setup Custom Profile dropdown
* Profiles - Provided option to Hide Profile navigation
* Profiles - Fixed profile completion issue with Repeater Field Set
* Forums - Fixed discussion nested replies notification issue
* Forums - Fixed discussion reply editor formatting issue
* Media - Fixed album edit/save/cancel button layout issue
* Documents - Fixed document download link privacy issue
* Documents - Fixed document sub-folder download issue
* Messages - Improved message thread delete logic
* Messages - Fixed deleted message thread count issue
* Templates - Profile navigation template enhancement for new profile navigation hide feature
* REST API - Fixed API issues in profile, media, and social groups
* LearnDash - Fixed Social groups and LearnDash groups sync conflict
* Compatibility - Fixed frontend page conflict with Elementor plugin
* Compatibility - Fixed activity date conflict with TranslatePress plugin
* Compatibility - Fixed document layout issues with Wallstreet Theme

= 1.4.9 =
* Profiles - Fixed profile completion logic to reuse the same feature in Elementor
* Media - Fixed logic to delete GIF attachments when entry deleted
* Documents - Improved the logic to support BuddyBoss REST API
* Compatibility - Fixes for WordPress 5.5 and PHP 7.*

= 1.4.8 =
* Media - New settings to set maximum file upload size for Photos and Documents
* Media - Improved media popup code to work inside our new Elementor 'Activity' widget
* Media - Improved the logic to support BuddyBoss REST API

= 1.4.7 =
* Profiles - Fixed profile field type Gender default options unable to re-order
* Profiles - Fixed profile completion widget does not update with object caching ON
* Profiles - Fixed profile repeater fieldset, delete repeater field not working
* Groups - Fixed documents and folders add/edit/delete/move permissions for group organizer/moderator/member
* Groups - Fixed performance issue when group members increases
* Groups - Fixed hidden groups not showing for group type shortcode
* Forums - Fixed discussion reply text formatting validation
* Activity - Fixed photo comment email notification on the activity feed
* Activity - Fixed Privacy for activity attached photo
* Activity - Fixed activity preview to allow German characters
* Activity - Fixed activity post update formatting issues
* Documents - Fixed document rename does not allow non-English characters
* Messages - Improved the avatar display for multi-user message threads
* Network Search - Fixed search members based on members profile field-specific privacy
* Multisite - Fixed repair and import tools inaccessible/broken in multi-site
* REST API - Fixed API issues in activity, private messages, connection, and site permissions
* REST API - New endpoints added for Email invites profile types changes
* Compatibility - Fixed register and activate page title when RankMath plugin is active
* Compatibility - Fixed social groups and LearnDash group slug conflict
* Compatibility - Fixed courses access based on membership expiry from MemberPress plugin
* Translations - Fixed 'TB, GB, MB, KB' text not translatable for memory unit
* Translations - Fixed text for document file extension descriptions not available for translation
* Translations - Fixed admin dashboard text not translatable
* Translations - Added Hungarian language files
* Translations - Updated German (formal) language files

= 1.4.6 =
* Groups - Fixed 'Pending Invites' page unable to display more than 20 invites
* Media - Fixed photo attachments in messages not always displaying for recipients
* Messages - Fixed unable to delete a conversation if Notifications is disabled
* Activity - Fixed very long URLs unable to be entered into activity feed posts
* Private Network - Fixed homepage being visible when using 'Custom URL' for Registration
* REST API - Fixed conflict on some servers, with creating and editing posts and pages
* LearnDash - When courses are connected to groups, fixed incorrect 'Lessons' count
* LearnDash - Fixed error notices on group 'Courses' tab when 'WP_DEBUG' is enabled
* Translations - Fixed 'his, her, their' text not translatable for 'Gender' profile field
* Translations - Fixed layout issues on profile page when language set to Hungarian

= 1.4.5 =
* Profiles - Now allowing underscores in 'Nickname' field for registration and @mentions
* Activity - Fixed small images in activity feed getting scaled up and distorted
* Media - Fixed certain document types not always uploading into Forum replies
* Media - Improved the formatting of media popups in Forum replies
* REST API - Fixed API issues in private messages, activity privacy, and site permissions
* Compatibility - Fixed conflicts with Private Network settings on Memcached servers

= 1.4.4 =
* Profiles - Improved the user experience when adding a new Repeater field on frontend
* Profiles - Fixed certain profile fields types preventing Repeater fields from saving
* Forums - Fixed disabling 'Subscriptions' should remove Subscriptions from member profile
* Forums - Fixed disabling 'Favorites' should remove Favorites from member profile
* Forums - Restrict @mentions dropdown to list only members who have access to the forum
* Groups - Restrict @mentions dropdown to list only members who have joined the group
* Groups - When viewing group invitations page, fixed invitations showing incorrect dates
* Groups - Improved the experience for accepting an invite into a private group
* Media - Added media popups for all Documents and Photos posted into Forums and Messages
* Media - Added 'Download' link to media popups for all Document types and Photos
* Media - Fixed private group Documents visibility, when uploading to profiles is disabled
* Activity - Fixed comments not displaying in activity feed for blog posts and custom post types
* Activity - Fixed media attachments not displaying when commenting on a group update
* Compatibility - Fixed default Profile Type not being assigned when registering via MemberPress
* Compatibility - Fixed text icon conflict with plugin 'BuddyPress User Blog' in Forum replies
* Compatibility - Fixed missing locator icon when using plugin 'BP xProfile Location'
* Compatibility - Fixed conflicts between Documents feature and plugin 'BP Group Documents'
* Compatibility - Fixed notices adding a + symbol between words in PHP 7.4.2 and higher
* Translations - Fixed text 'Invited by' for group invites not available for translation

= 1.4.3 =
* Activity - Fixed some activity posts hidden from logged out users, and new members
* Activity - Fixed 'All Updates' tab not displaying updates from joined private groups
* Documents - Fixed 404 error on profile breadcrumbs when Documents directory is custom page
* Documents - Fixed download links not working when using various SEO plugins
* Documents - Fixed issues with playing and downloading MP3 file uploads
* Documents - Added media popups for documents uploaded into forums and messages
* Documents - Improved the styling of media popups when Activity component is disabled
* Documents - When clicking 'Edit Folder Privacy' we now auto-display the Edit Folder popup
* Documents - When opening the Edit Folder popup, privacy dropdown now displays correct privacy
* Documents - Improved the file upload previews in the WordPress Media Library
* Photos - In Photos directory, fixed group photos displaying when performing any search query
* Emails - Added option to 'Skip Cropping' for logo, to display any logo dimension
* Compatibility - Fixed PHP 7.4 errors when using WP Engine hosting

= 1.4.2 =
* Documents - Added 'Download' link to Image and PDF file preview popups
* Documents - Fixed search results for content set to 'Only Me' and 'My Connections'
* Documents - Fixed timeline of followers for content set to 'Only Me' and 'My Connections'
* Documents - Fixed content set to 'Only Me' being hidden from my sitewide activity feed
* Documents - Newly added Image and PDF protected files display an icon in Media Library
* Security - Added index.html into 'uploads/bb_documents' for enhanced file protection
* WC Vendors - Fixed products added from Vendor Dashboard not showing in activity feed
* WC Vendors - Fixed products displayed in activity feed not showing featured image

= 1.4.1 =
* Forums - Fixed attached images getting removed after editing forum replies
* Media - Set maximum amount of files uploaded per batch at 10 files
* Security - Preventing executable file uploads from running in browser
* Security - New file uploads go into 'uploads/bb_documents' with .htaccess protection

= 1.4.0 =
* Documents - Added documents for Activity, Profiles, Groups, Messages, Forums
* Documents - Added central Documents page for showing all site documents
* Documents - Added live previews for PDF, MP3, CSS, JS, HTML, Text, Image
* Documents - Added functionality to move and organized Documents into Folders
* Documents - Added settings page for customizable Document File Extensions
* Media - Added enhanced privacy controls for uploaded Photos and Documents
* Media - Added functionality to enter 'Description' in Photo and Document popups
* Media - Comments in single Photo and Document popups now sync with activity comments
* Activity - Added enhanced privacy controls for user-created activity posts
* REST API - New endpoints added for Activity privacy changes
* Groups - Improved performance for groups with many thousands of members
* Groups - Fixed 'Send Message' and 'Edit Group Discussion' not translatable
* Forums - Fixed pagination when using shortcode [bbp-topic-index]
* Forums - Fixed issues when using many levels of threaded replies
* Forums - Fixed empty Forums page displaying with Private Network enabled
* Forums - Fixed HTML elements displaying when pasting content as subscriber
* Forums - Merged in security patches from bbPress 2.6.5
* Profiles - Fixed 'Nickname' field privacy when set as other than 'Public'
* Network Search - Fixed results title when using apostrophe or blank entry
* Emails - Fixed email not sending for site admin changing a user's password
* Icons - Switched the default font iconset from 'dashicons' to 'bb-icons'
* Icons - Added new font icons to represent all common file types
* LearnDash - Fixed 'Hidden' social groups not appearing in backend for LD groups
* MemberPress - Fixed JavaScript conflicts with Stripe credit card field
* WPML - Fixed menu links missing when viewing Groups, Photos, Forums in profile

= 1.3.5 =
* REST API - Added official BuddyBoss REST API
* Activity - Fixed website link previews not all using the same formatting
* Activity - Fixed some websites not properly fetching link preview content
* Text Editor - Fixed text formatting buttons overlapping with media uploader
* Forums - When viewing another user's forums, fixed 'My' text displaying in subtabs
* WooCommerce - Fixed 'Lost Password' link redirecting to WooCommerce 'My Account' area
* Compatibility - Fixed deprecated code errors when using PHP 7.4
* Translations - Updated German (formal) language files

= 1.3.4 =
* Activity - Fixed certain link previews displaying doubled in activity posts
* Profiles - Fixed 'Profile Type' filter not working when any Profile Type is hidden
* Widgets - Improved formatting structure of activities in '(BB) Latest Activities' widget
* Tools - Added 'Repair Community' tool for running 'Update activity favorites data'
* Performance - Optimized code when activating plugin on site with 60,000 or more users
* Translations - Updated German (formal) language files

= 1.3.3 =
* Text Editor - Fixed content formatting reset issues when switching edit buttons
* Forums - Fixed 404 error when paginating 'My Discussions' on user profile page
* Forums - Fixed URL conflict between 'Subscriptions' tab and plugin 'WooCommerce Subscriptions'
* Groups - Fixed 'New Group' and 'Delete Group' not working from admin in multisite
* Groups - Fixed organizer of sub-group unable to send invites if not organizer of parent group
* Groups - Fixed subgroups not in 'Subgroups' tab if group type is hidden from Groups Directory
* LearnDash - Fixed creating a LearnDash group with a social group with Messages disabled

= 1.3.2 =
* Text Editor - New text formatting interface in Messages, Activity, Forums
* Text Editor - New text formatting option for adding a code block
* Profiles - Added 'Telegram' and 'WhatsApp' as options in 'Social Networks' field
* Activity - Allow for commenting on activity posts from custom post types
* Activity - Improved formatting of images in activity posts from custom post types
* Activity - Fixed @mentions moving the cursor position when no results are found
* Activity - Fixed link embeds from Chinese websites displaying broken text characters
* Activity - Fixed link embeds not always fetching the best image and description
* Activity - Fixed group members without access posting into group from sitewide activity
* Notifications - Fixed notification for rejected group join request not clearing
* LearnDash - Fixed alignment of Certificate banner for group with single course
* LearnDash - Code optimization and performance improvements for Grid View ajax
* Multisite - Fixed duplicate BuddyBoss menus when enabling 'BP_ENABLE_MULTIBLOG'
* Translations - Added French language files, credits to Jean-Pierre Michaud
* Translations - Updated German (formal) language files

= 1.3.1 =
* Compatibility - Updated a file that was causing false alerts from Windows Defender

= 1.3.0 =
* Messages - New dropdown option to 'Mark unread' in inbox
* Messages - New dropdown option to 'Hide Conversation' in inbox
* Messages - New dropdown option to 'Delete Conversation' for admins only
* Messages - Display number bubble for conversations with 2+ other people
* Group Messages - Hiding bulk sent messages in inbox, until recipients reply back
* Group Messages - Improved the sent message confirmation screen
* Activity - Fixed photo popup not opening on single activity permalink
* Profiles - Added 'VK' as option in 'Social Networks' profile field
* Translations - Added German (formal) language files

= 1.2.9.1 =
* Groups - Fixed emoji in message content
* Forums - Fixed forum/topic create/edit screen issue

= 1.2.9 =
* Groups - Added new option to send messages to group members from the group
* Messages - Improved the logic for deleting your messages from a conversation
* Messages - When a member is deleted, notifications about their messages are removed
* Profiles - Added 'Twitch' as option in 'Social Networks' profile field
* Profiles - Fixed issue when saving 'Date' field to the date January 1, 1970
* Forums - Fixed minor issues when @mentioning other members in forums
* Forums - Fixed settings for 'Disallow editing after' time limit not working
* Activity - Fixed link preview image not always displaying in activity posts
* Activity - Fixed video embeds not displaying after editing the post in admin
* Connections - Display 'More' button on Connections widget when list is maxed out
* Connections - Fixed inconsistent display of Connections based on profile type
* Widgets - Fixed the member counts showing incorrect in 'Who's Online' widget
* Email Invites - Added ability to invite between 1 to 20 members at once
* Emails - Now sending emails through the WordPress core wp_mail function
* Admin - Fixed 'Screen Options > Pagination' not saving in admin for Activity and Groups
* Developers - Added code filter to extend DropzoneJS image resize options
* Compatibility - Fixed minor code issues with PHP 7.4

= 1.2.8 =
* Registration - New option to use any Custom URL as your registration form
* Forums - New feature to support @mentions in forums, with notifications
* Forums - Fixed video URL embeds not displaying as playable videos in forum replies
* Forums - Fixed forum reply popup not displaying when 'Post Formatting' is disabled
* Forums - Fixed searching for GIFs in GIPHY panel not working in forum reply popup
* Groups - Fixed groups with & symbol displaying as &amp; in activity feed dropdown
* Groups - Fixed 'a' vs 'an' logic for displaying your group role in English language sites
* Profiles - Fixed 'Dropdown' field type not saving when adding hundreds of options
* Profiles - Fixed 'Profile Type' field type not saving when WordPress role is set to (none)
* Activity - Fixed occasional double posting of Youtube videos with embed URLs
* Messages - Fixed new photos attached to messages displaying in member's Photos tab
* Messages - Fixed maintaining formatting when copying and pasting text into the editor
* Compatibility - Fixed incorrect message URLs with LearnDash and WPML both activated
* Compatibility - Fixed conflict with plugin 'LearnDash Ratings, Reviews and Feedback'
* Translations - Fixed text instances that could not be translated

= 1.2.7 =
* Activity - Fixed error on Mentions tab, when 'Activity tabs' option is enabled
* Registration - Fixed false validation on registration page, when using required fields

= 1.2.6 =
* Widgets - Added option to hide '(BB) Profile Completion' widget when progress hits 100%
* Activity - Fixed issue with deleted users leaving 'Unknown' likes in activity
* Notifications - Fixed certain notifications not clearing after clicking in Notifications dropdown
* Network Search - Added icons for search results coming from plugin LifterLMS
* Developers - Added hooks for adding your own options into all Component Settings pages

= 1.2.5 =
* Messages - Fixed message list not loading more after scrolling down on mobile devices
* Messages - Fixed the conversation start date not matching WordPress timezone settings
* Notifications - Fixed issues with toggling Bulk selection of Notifications
* Groups - Fixed links in group description set to 'open in a new tab' loading in the same tab
* Groups - Fixed buttons for Join/Leave Group not working in Group Type shortcodes
* Groups - When posting a photo from sitewide activity into a group, fixed photo not appearing in group
* Forums - Fixed issues on Forums index page when Gutenberg content is added into the page editor
* Forums - Fixed non-admins not seeing their own replies for Hidden groups, in 'My Discussions' tab
* Forums - Fixed 'Unsubscribe' link in forum subscription emails redirecting to 'Email Preferences'
* Forums - Fixed 'Description' input not displaying correctly for 'Create New Forum' shortcode
* Forums - Fixed custom 'CSS Classes' added to Forums menu not displaying on Forums link
* Forums - Fixed text in forum replies displaying as HTML markup in certain situations
* Activity - Consistent styling for default WordPress embeds and our custom preview embeds
* Activity - Fixed the setting to allow activity stream commenting on forum discussions and replies
* Profiles - Fixed assigning 'Photos' as the default profile tab resulting in 404 error
* Privacy - Fixed issue with Privacy and Terms of Service pages occasionally getting 404 errors
* Emails - Fixed formatting of BuddyBoss emails when viewed in Microsoft Outlook
* Registration - Fixed incorrect 'Mismatch' notice appearing on registration page in certain situations
* Widgets - Added new '(BB) Profile Completion' widget for showing profile completion progress
* Widgets - Fixed logic for '(BB) Members Following Me' widget when displayed on other member profiles
* Widgets - Fixed logic for '(BB) Members I'm Following' widget when displayed on other member profiles
* Widgets - Fixed logic for '(BB) My Connections' widget when displayed on other member profiles
* Multisite - Fixed PHP errors displaying while creating a new site in WordPress Multisite dashboard
* Multisite - Fixed Forum Discussions, Tags, Replies links not working in WordPress Multisite dashboard
* Compatibility - Global fix for all radio and checkbox conflicts with various plugins
* Compatibility - Added settings link at Settings > BuddyPress for third party BuddyPress add-ons
* Compatibility - Fixed membership rules for page restriction not working correctly in 'MemberPress'
* Compatibility - Fixed errors in BuddyBoss > Pages, with plugin 'WPML' (WordPress Multilingual)
* Compatibility - Fixed errors in WordPress dashboard when activating 'WP Mail Logging by MailPoet'
* Translations - Fixed text instances in JavaScript files that could not be translated

= 1.2.4 =
* Errors - Fixed PHP fatal error in certain situations

= 1.2.3 =
* Groups - Updated the 'Send Invites' interface to be more intuitive
* Groups - Added proper formatting for ordered and bulleted lists added into group description
* Groups - Added pagination to Manage Members screen when there are more than 15 group members
* Groups - Fixed 'Screen Options' in admin area not toggling 'Description' option properly
* Groups - Fixed 'Restrict Invitations' logic for invites into subgroups before joining the parent group
* Groups - Fixed issues with not being able to select a group type when editing a group
* Activity - Fixed issue with certain links displaying two embeds; fancy embed and fallback embed
* Activity - Improved the slide down animation when clicking 'Read more' on long activity posts
* Activity - Fixed clicking 'Comment' or 'Reply' on an activity post not scrolling down to the comment box
* Profiles - Fixed issue when trying to follow multiple members in a row on Members directory
* Profiles - Fixed extra space when adding a profile type shortcode to a page while BuddyPanel is disabled
* Profiles - Fixed drag and drop issues with field sets, when there are many field sets with long names
* Profiles - Fixed incorrect date ranges when 'Date' profile field type is added to Profile Search form
* Profiles - Fixed issues with selecting 'Profile Type' profile field and getting incorrect error notices
* Profiles - Fixed 'First Name' and 'Last Name' appearing in Account Privacy settings when they are disabled
* Profiles - Fixed 'Last Name' visibility options when Display Name Format is set to 'First Name & Last Name'
* Profiles - Added proper formatting for lists and underline when using 'Paragraph Text' profile field type
* Forums - Fixed issues when adding multiple forum shortcodes onto the same WordPress page
* Forums - When receiving a notification about a forum reply, the link now scrolls down to the specific reply
* Messages - Fixed the Back button not working right after composing a message, on mobile devices
* Media - Fixed GIF not working when replying to a single activity post on its permalink screen
* Network Search - Added an option to search forums based on their Discussion Tags
* Email Invites - Fixed shortcode {{{inviter.url}}} not working in invitation email template
* Email Invites - Fixed 404 error when trying to log out right after sending email invites
* Widgets - Fixed '(BB) Connections' widget sorting members incorrectly when added to Activity Feed
* Privacy - Fixed issue with extra 'Privacy Policy' pages being created when activating components
* LearnDash - Fixed scheduled courses, lessons and topics incorrectly posting into Activity Feed
* LearnDash - Fixed emails not sending to users registering to the site via enrollment into a Free course
* Compatibility - Fixed conflict when enabling 'Private Network' while allowing account creation in 'WooCommerce'
* Compatibility - Fixed conflict with Email Invites email link when using plugin 'Paid Memberships Pro'
* Compatibility - Fixed Network Search displaying results that are restricted via plugin 'Paid Memberships Pro'
* Compatibility - Fixed verified badge not showing in forums with plugin 'Verified Member for BuddyPress'
* Compatibility - Fixed redirect issues for Forums, Photos and Groups tabs with plugin 'WPML'
* Compatibility - Fixed conficts with plugin 'WordPress SEO Plugin - Rank Math'
* Compatibility - Fixed conficts with plugin 'Hide My WP'
* Translations - Fixed text instances that could not be translated

= 1.2.2 =
* Activity - Fixed certain link embeds URLs not rendering proper results
* Profiles - Fixed member type not displaying in profile cards in 'My Connections' tab
* Profiles - Fixed the 'Mutual Connections' tab incorrectly showing all members
* Profiles - Fixed pagination of members when using [profile type=""] shortcode
* Groups - Fixed pagination of groups when using [group type=""] shortcode
* Groups - Fixed 'Read more' in group activity feed not working when Media component is disabled
* Groups - Added ability to re-order Photos and Albums tabs in customizer
* Forums - Fixed issue when posting a forum reply using only a GIF, with no text
* Forums - Fixed issue with pagination through forums in Forums index
* Notices - Fixed site notices not clearing after closing them, for non-admin members
* Registration - Fixed data not saving on register form when validating incomplete fields
* Widgets - Changed 'More' link in 'Users I'm Following' widget to redirect to 'Following' tab
* Compatibility - Fixed conflict with WP Ultimo while Network Search is enabled
* Compatibility - Added support for 'bp_embed_oembed_html' filter in code
* Documentation - Now syncing all docs in real time from BuddyBoss Resources website

= 1.2.1 =
* Profiles - Fixed field sets not editable on some profile types when Repeater Set is enabled
* Profiles - Fixed pagination of members directory not scrolling back to top of page in mobile
* Groups - Fixed pagination of groups directory not scrolling back to top of page in mobile
* Groups - Fixed option to 'Restrict Invites' into sub-groups, to only members of the parent group
* Forums - Fixed marking discussion as Favorite not always saving after page refresh
* Forums - New settings section to customize 'Forum Profile Slugs'
* Media - Fixed photos added into newly created group album not saving

= 1.2.0 =
* Groups - When logged out users visit a private group, now redirects to Login instead of 404 error
* Groups - New option to display group directories in Grid View, List View, or both with a toggle
* Profiles - New option to display profile directories in Grid View, List View, or both with a toggle
* Profiles - Fixed display of 'Phone' profile field type when added into a Repeater set
* Profiles - Fixed issue with saving international numbers in 'Phone' profile field type
* Profiles - Fixed issue with saving Visibility when editing 'Profile Type' profile field type
* Forums - Added full support for all bbPress forum shortcodes
* Forums - Fixed issue with restoring trashed discussions in WordPress admin
* Forums - Fixed pagination issues when viewing the last page of discussions
* Forums - Fixed displaying original text formatting when editing a forum post
* Media - Now displaying the number of photos in social group 'Photos' tabs
* Media - Fixed syncing of photo deletion between frontend and admin Media Library
* Media - Fixed photo lazy loading when selecting from existing photos to add into an album
* Notices - Now displaying site notices on all WordPress pages
* Notices - Added support for entering shortcodes into site notices
* Email Invites - Removed the avatar and name from email template sent to invited recipients
* Widgets - Added tooltips to display the name of each member in both 'Following' widgets
* Akismet - Improved styling for 'Spam' icon in activity feed when Akismet is configured
* LearnDash - New option to display 'My Courses' menu for logged in members
* LearnDash - Fixed 'Courses' tab on groups not applying custom label for 'Courses' text
* Compatibility - Improved support for many plugins that 'Require bbPress' and 'Require BuddyPress'
* Coding Standards - General code refactoring, validated through PHP_CodeSniffer
* Translations - Added Hungarian language files, credits to Tamas Prepost
* Documentation - Profile Grid vs List View
* Documentation - Group Grid vs List View
* Documentation - Forum Shortcodes
* Documentation - New Forum Shortcode
* Documentation - My Courses Profile Menu

= 1.1.9 =
* Performance - Lazy load iframes (video embeds) in Activity
* Activity - New option to display activity in separate tabs based on activity type
* Activity - New widget '(BB) Users Following Me' to display all members following the logged-in user
* Activity - When embedding links with no additional text, show the content preview and hide link URL
* Activity - When embedding a Youtube link that cannot fetch a video preview, fall back to image preview
* Activity - Fixed link previews when embedding links from a Facebook url
* Activity - Fixed link previews when embedding links from an AMP url
* Profiles - When hiding members of a profile type from Members Directory, hide from '(BB) Members' widget
* Groups - Fixed issue with deleting members from a group, when LearnDash is enabled
* Groups - Fixed filtering group types set to be hidden from Groups directory, in all scenarios
* Groups - When a group member changes their Name, now updates their name in previous group activity feeds
* Groups - When editing groups from backend, fixed dropdown list of available Group Types
* Groups - When auto-creating a group from a LearnDash group, the group members now show correct join date
* Forums - When adding tags to a discussion or reply, now showing suggested tags as you type
* Forums - When replying to a sub-forum in a group, now displaying an activity post in the group feed
* Media - Fixed issue with deleting albums from groups
* Media - Fixed displaying photos uploaded into groups in the global Photos page, based on group privacy
* Media - When deleting an image from activity, fixed auto-deleting the image from photos tab
* Email Invites - If an invited email is already a member, providing proper validation now
* Email Invites - Fixed 'Email Invites' tab showing on other member profiles, when viewing as Admin
* Email Invites - Fixed WordPress error when sending invites, on some servers
* Registration - Reduced character minimum for 'Nickname' to 3 characters, previously was 4
* Registration - Added validation telling users that underscores are not allowed for 'Nickname'
* Registration - Fixed validation when 'Profile Type' field is required and in a non-signup field set
* Registration - Nicer 'Mismatch' validation when Email and Confirm Email do not match
* Registration - Fixed activation email not sending in multisite, in some servers
* MemberPress + BuddyPress Integration - Fixed Name fields when registering to a member level
* MemberPress + BuddyPress Integration - Added the 'Membership' links into profile dropdown
* Compatibility - Improved support for plugins that 'Require bbPress' and 'Require BuddyPress'
* Documentation - Forum Settings
* Documentation - Activity Tabs
* Documentation - Registration Confirm Email/Password
* Documentation - Theme Header (Mobile)

= 1.1.8 =
* Profiles - Allow Uppercase letters in Nicknames, and auto-convert them to lowercase for Usernames
* Profiles - Fixed display of name fields that include unicode characters
* Profiles - Fixed empty results in Profile Search form for 'Date' field type
* Groups - When adding a photo, an activity post will now show in the group feed
* Groups - Fixed loading of group members, when Activity Feeds and Network Search are both disabled
* Groups - Fixed loading of 3rd party plugin options added to 'Manage > Details' group page
* Blog - Fixed conflict with WordPress 'Categories' widget on blog archive
* Tools - 'Repair Community' tool now runs in batch processes via AJAX
* Tools - 'Repair Forums' tool now runs in batch processes via AJAX
* Compatibility - Improved support for 'BuddyPress for LearnDash' plugin

= 1.1.7 =
* Profiles - Fixed issues with duplicate Name fields in some installations
* Forums - Fixed media not displaying in replies, due to Lazy Load issues
* Forums - Fixed formatting displaying as HTML when replying as non-admin
* Forums - Fixed emoji displaying too big, for new forum replies only
* Forums - Fixed GIFs not working, unless Photos was also enabled in Media settings
* Groups - When using Group Types with custom role labels, using correct label now in discussions
* Activity - When '(BB) Connections' widget was used on Activity page, it was not working correctly
* Login - Fixed layout of login page, when 'Privacy' is enabled with Privacy page used
* Messages - Fixed issues with invalid usernames while sending messages
* Registration - When using Profile Type, and hiding First Name and Last Name, fixed conditional logic
* Registration - When using Profile Type, and validation show errors, conditional fields remain now
* Registration - Added validation telling users to use lowercase or number characters for 'Nickname'
* WooCommerce - When purchasing while logged out, and creating a new account, we now send account activation email
* Compatibility - Improved support for 'Google Captcha (reCAPTCHA) Pro' plugin

= 1.1.6 =
* Performance - Lazy load images in Activity, Forums, Photos and Albums
* Profiles - Added the ability to re-order First Name, Last Name, and Nickname profile fields
* Activity - When a member changes their Nickname, the auto-suggest for mentions now uses the updated Nickname
* Activity - When a member changes their Nickname, the 'Email Preferences' page now uses the updated Nickname
* Activity - Fixed 'Link Previews' failing when pasting URLs from certain websites
* Forums - Fixed Private and Hidden forum discussion access on the Forums index, for logged out users
* Forums - Consistent styling of site notices in Forums tabs on member profiles
* Registration - New option to require Email confirmation on the register form
* Registration - New option to require Password confirmation on the register form
* Registration - Fixed conditional logic to display profile fields that depend on a Profile Type
* Toolbar - Display the correct name format in admin Toolbar, as used in frontend Toolbar
* BuddyPanel - When using the 'Email Invites' menu in the BuddyPanel, it was missing when switching users
* MemberPress - Fixed redirect issues with the MemberPress custom login page
* Compatibility - Added settings at BuddyBoss > Integrations > BuddyPress Plugins, for BuddyPress add-on options

= 1.1.5 =
* Performance - Faster loading of Gravatar images on Members directory
* Performance - Reduced number of CSS and Javascript files loaded per page
* Performance - Removed Heartbeat API from all pages besides Activity, reduces requests to server
* Performance - Improved PHP caching for Media, Albums and Activity
* Profiles - Added 'Snapchat' as option in 'Social Networks' profile field
* Profiles - Fixed profile name field syncing between WordPress admin and BuddyBoss profiles
* Profiles - Fixes issue with 'Reset' filter not always working
* Profiles - Fixed 'Profile Types' filter showing wrong label, and not displaying if type has no members
* Activity - External links added in activity posts now open in a new tab/window
* Messages - Fixed issue with message thread loading, now doing one thread fetch request at a time
* Forums - Fixed issue with editing forum posts that include media attachments
* Forums - Fixed Edit and Merge links for all forum roles
* Groups - Display group member role in singular format, if only 1 member of that role
* Media - Fixed issue with creating an album set to 'My Connections' privacy
* Registration - Added validation notice if Nickname added is less than 4 characters
* Compatibility - Improved support for 'GEO my WordPress' plugin
* Compatibility - Improved support for Keap (Infusionsoft) API in plugins
* Translations - Fixed text instances that were not available for translation
* Errors - Fixed various PHP errors in certain situations
* Documentation - Membership Plugins

= 1.1.4 =
* Profiles - Fixed issue with member profile recognizing existing Profile Type
* Forums - Improved database query performance for Forums component
* Forums - Removed non-functional Edit and Merge links from some forum roles
* Errors - Fixed various PHP errors in certain situations

= 1.1.3 =
* Profiles - Allow users to self-select 'Profile Type' via new profile field
* Activity - Fixed issue with commenting on activity after clicking 'Load More' multiple times
* Activity - Fixed media posted in activity feed not always displaying
* Activity - Fixed photos added to group feed not displaying in group photos tab
* Activity - Fixed clicking 'Read more' link hiding the media attachment
* Messages - Fixed members without First Name displaying in messages as 'Deleted User'
* Groups - Status button said "You're an Member" instead of "You're a Member"
* Compatibility - Allow 'Events Manager' and other plugins to activate properly with Platform
* Migration - Fixed 'Nickname' field not displaying after migrating from BuddyPress
* Errors - Fixed various PHP errors in certain situations

= 1.1.2 =
* Activity - Fixed media popup showing no image with Groups component enabled
* Activity - Fixed word-wrapping when long sentences are posted in activity
* Activity - Fixed crop ratio for wide/landscape media images
* Activity - Fixed media disappearing when clicking 'Read more' in activity feed
* Activity - Show admin notice when 'Heartbeat API' is disabled, for 'auto-refresh'
* Media - Improved the image rotation script for photos uploaded in mobile browsers
* Media - Improved experience for media migrations, and ability to re-migrate
* Profile Types - When creating new type, fixed issue when selecting 'None' as WordPress role
* Multisite - Fixed issue with names not displaying in sub-sites
* LearnDash - Fixed conflict with 'Memberium' protected content in Lesson sidebar
* LearnDash - Now using WordPress 'Date Format' for dates in LearnDash
* Compatibility - Fixed default avatar conflict with 'WP User Avatar' plugin
* Compatibility - Fixed registration field syncing with 'WooCommerce Memberships' plugin
* Errors - Fixed various PHP errors in certain situations

= 1.1.1 =
* Profiles - New option to remove First and Last Name, depending on Display Name Format
* Groups - Activity posted in private groups now displays in activity feed
* Media - Fixed image rotation issues for photos uploaded in mobile browsers
* Activity - Allow activity to load when 'Heartbeat API' is disabled, for WPEngine hosting
* Cover Photos - Display validation message when cover photo was uploaded successfully
* Date Format - Now using WordPress 'Date Format' for dates throughout the network

= 1.1.0 =
* Profiles - Fixed profile dropdown not appearing with some plugins
* Toolbar - New option to show/hide Toolbar for admin users vs members
* Messages - Nicer text preview when message contains only an image or gif
* Media - When migrating from BuddyBoss Media plugin, fixed migration issues
* Multisite - Fixed issue with Name fields duplicating in new sub-sites
* Performance - Made functions less likely to timeout on shared hosting
* Translations - Fixed text instances that were not available for translation
* Dashboard - Moved 'BuddyBoss' menu higher up for accessibility

= 1.0.9 =
* Profiles - Fixed profile dropdown not working with Toolbar disabled
* Profiles - New option for 'Last Name' field to be set as optional
* Profiles - New option for 'gravatars' to be used as profile avatars
* Private Network - Improved logic for Public URLs
* Multisite - Fixed logic for new signups registering sub-sites
* Search - Exclude HTML meta data from search results
* Documentation - LearnDash Course Grid

= 1.0.8 =
* Updater - Improvements to updater code

= 1.0.7 =
* Messages - Fixed issues with media tooltips in messages
* Translations - Fixed text instances that were not available for translation
* Updater - Fixed issues with platform not pinging for updates

= 1.0.6 =
* Forums - Fixed issues with forum role assignment to new users
* Forums - Automatically inherit forum status from group status
* Profile Fields - Fixed issues with 'Gender' field validation
* Activity - Automatically load newest posts, without clicking a button
* Compatibility - Improved support for plugin 'Rank Math SEO'
* Compatibility - Improved support for plugin 'MemberPress + BuddyPress Integration'
* Compatibility - Improved support for plugins that 'Require BuddyPress'

= 1.0.5 =
* Forums - Discussion/topic URL slugs from bbPress auto-migrate now
* Forums - Fixed issues with replying to discussions on mobile
* Activity - Fixed comment issues on new activity posts
* Activity - Display video embeds and link previews in different styles
* Media - When migrating from BuddyBoss Media plugin, add media to activity, forums, messages
* Compatibility - Fixed conflict with BadgeOS plugin
* Compatibility - Fixed conflict with BuddyPress Follow plugin
* Documentation - How to migrate from Boss Theme

= 1.0.4 =
* Multisite - Fixed various issues
* Photos - Show photos count when viewing other member's profile
* Compatibility - Improved support for plugins that 'Require bbPress'

= 1.0.3 =
* Multisite - Fixed various issues
* Forums - Tagging improvements in replies
* Documentation - How to migrate from Social Learner
* Documentation - How to use the Resources website

= 1.0.2 =
* Forums - allow Forums page to be set as Homepage
* Forums - added nicer tagging interface when replying
* Messages - inline editor fixes
* Media - fix issues with emoji not displaying
* Documentation - Events Calendar Pro
* Documentation - WooCommerce
* Documentation - WP Job Manager

= 1.0.1 =
* Documentation fixes

= 1.0.0 =
* Initial Release - fork of BuddyPress
* Forum Discussions - merged in bbPress and re-factored as a native forum component
* Media Uploading - Photos, Albums, Emoji, Animated GIFs
* Email Inivites - members can invite outside users to your community
* Network Search - search content across the entire network
* Private Network - restrict access to all of your content with a single click
* Profiles - new 'Repeater Fields' options
* Profiles - new 'Profile Types' manager
* Profiles - new 'View As' button to toggle between members
* Profiles - new profile fields for 'Gender' and 'Social Networks'
* Profiles - new option to set display name as First, First & Last, or Nickname
* Groups - new Group Types manager
* Groups - new Group Heirarchies manager
* Messages - combined all messages into single threads, like Facebook and LinkedIn
* Messages - significantly enhanced messaging interface
* Activity - combined all activity into single feed, like Facebook and LinkedIn
* Activity - new 'Likes' option
* Activity - new 'Follow' option
* Activity - new option to add any custom post types into activity feed
* Default Data - new tool to easily install default data
* LearnDash - ability to connect one or more courses with social groups
* LearnDash - ability to run group reports on course progress
* Many more features and improvements!


