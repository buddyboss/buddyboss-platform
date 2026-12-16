=== BuddyBoss – Community, Social Network, Groups, Forums & Private Messaging ===
Contributors: buddyboss
Tags: community, social network, groups, forums, messaging
Requires at least: 6.3
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 3.8.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Build your online community with member profiles, activity feeds, groups, forums and private messaging in one social network plugin.

== Description ==

BuddyBoss Community adds member profiles, activity feeds, groups, private messaging, notifications, media, forums and more to WordPress.

= Credits =

BuddyBoss Community began as a fork of [BuddyPress](https://buddypress.org/) and [bbPress](https://bbpress.org/), and still contains code from both. Both are free software released under the GPL, and we thank the BuddyPress and bbPress contributors for the work this plugin builds on. Copyright for that code remains with its original authors.

= Source code =

The full source code, including the uncompressed JavaScript and SCSS sources and the build configuration (`Gruntfile.js`, `package.json`, `composer.json`), is available at [github.com/buddyboss/buddyboss-platform](https://github.com/buddyboss/buddyboss-platform).

= Documentation =

- [Tutorials](https://www.buddyboss.com/resources/docs/)
- [Code Reference](https://www.buddyboss.com/resources/reference/)
- [Github](https://github.com/buddyboss/buddyboss-platform/wiki)

== Requirements ==

To run BuddyBoss Community, we recommend your host supports:

* PHP version 7.4 or greater.
* WordPress version 6.3 or greater.
* MySQL version 5.6 or greater, or, MariaDB version 10.0 or greater.
* HTTPS support.

== Installation ==

1. Visit 'Plugins > Add New'
2. Click 'Upload Plugin'
3. Upload the file 'buddyboss-community-social-network-groups-forums.zip'
4. Activate 'BuddyBoss – Community, Social Network, Groups, Forums & Private Messaging' from your Plugins page.

== Setup ==

1. Visit 'BuddyBoss > Components' and adjust the active components to match your community. (You can always toggle these later.)
2. Visit 'BuddyBoss > Pages' and setup your directories and registration pages. We create a few automatically, but suggest you customize these to fit the flow and verbiage of your site.
3. Visit 'BuddyBoss > Settings' and take a moment to match BuddyBoss Community's settings to your expectations. We pick the most common configuration by default, but every community is different.
4. Visit 'BuddyBoss > Help' for tutorials on further configuration.

== Frequently Asked Questions ==

= Can I use my existing WordPress theme? =

Yes! BuddyBoss Community works out-of-the-box with most generic WordPress themes.

= Will this work on WordPress multisite? =

Yes! If your WordPress installation has multisite enabled, BuddyBoss Community will support the global tracking of blogs, posts, comments, and even custom post types with a little bit of custom code.

Furthermore, BuddyBoss Community can be activated and operate in just about any scope you need for it to:

* Activate at the site level to only load BuddyBoss Community on that site.
* Activate at the network level for full integration with all sites in your network. (This is the most common multisite installation type.)
* Enable multiblog mode to allow your BuddyBoss Community content to be displayed on any site in your WordPress Multisite network, using the same central data.
* Extend BuddyBoss Community with a third-party multi-network plugin to allow each site or network to have an isolated and dedicated community, all from the same WordPress installation.

== External services ==

BuddyBoss Community connects to the services below only in the situations described. None of them is contacted unless the feature is in use.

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

* **What and when:** telemetry is **off by default**. Only if an administrator turns it on under BuddyBoss > Settings, the site periodically sends technical information to `https://analytics.buddyboss.com/wp-json/wp/v1/bb-telemetry`. The data is the site and admin URLs, the WordPress, PHP and database versions, the server software and operating system, multisite status, the installed plugins and themes with their versions, BuddyBoss component and feature settings, active integrations and admin tool usage, the number of activity topics, the status of earlier telemetry deliveries, and a random site ID. If a supported e-commerce or course plugin is active (for example WooCommerce, MemberPress, LearnDash or LifterLMS), aggregate totals of its sales are included. Other BuddyBoss products installed on the site, such as the BuddyBoss App, can add their own aggregate counts (for example devices and languages). No member content, member personal data, admin email address or licence key is sent.
* **Who provides it:** BuddyBoss. [Terms](https://buddyboss.com/terms/), [Privacy Policy](https://buddyboss.com/privacy-policy/).

= BuddyBoss help articles (admin only, on request) =

* **What and when:** the Help screen in BuddyBoss > Settings loads nothing by itself. Only after an administrator chooses to load help there, the site requests the help articles and search results from `https://buddyboss.com`. The request does not include the site's address, the plugin version or any user data.
* **Who provides it:** BuddyBoss. [Terms](https://buddyboss.com/terms/), [Privacy Policy](https://buddyboss.com/privacy-policy/).

= "Chat with Buddy" support assistant (admin only, on click) =

* **What and when:** the Help screen in BuddyBoss > Settings has a "Chat with Buddy" button. Nothing is loaded until an administrator clicks it; then the browser loads the chat widget script from `https://widget.docsbot.ai/chat.js` and the questions typed into the chat are sent to DocsBot AI to generate answers from the BuddyBoss documentation. No site data is sent automatically.
* **Who provides it:** DocsBot AI (Insight Studio LLC). [Terms of Service](https://docsbot.ai/legal/terms-of-service), [Privacy Policy](https://docsbot.ai/legal/privacy-policy).

= Emoji images (WordPress.org) =

* **What and when:** the emoji picker and emoji rendering use the bundled EmojiOne library, but the emoji artwork itself is not included in the plugin. When a page shows an emoji inserted with the picker, the visitor's browser requests that emoji's image from `https://s.w.org/images/core/emoji/`, the same address WordPress itself uses for emoji. The request carries only the image URL, as for any image on the page.
* **Who provides it:** WordPress.org. [Privacy Policy](https://wordpress.org/about/privacy/).

= Gravatar (profile photos) =

* **What and when:** for a member who has not uploaded a profile photo, and only while Gravatar is allowed as a fallback in the profile photo settings, the photo is requested from `https://www.gravatar.com/avatar/`. The address contains an MD5 hash of the member's email address and is requested by the visitor's browser; with the default "mystery person" setting the site itself also asks Gravatar, at most once every three hours per member, whether a photo exists for that hash.
* **Who provides it:** Automattic Inc. [Terms of Service](https://wordpress.com/tos/), [Privacy Policy](https://automattic.com/privacy/).

= YouTube and Vimeo (admin only, help panels and welcome windows) =

* **What and when:** some help panels and welcome windows in the BuddyBoss admin screens show a short video. Nothing is loaded until an administrator opens such a panel or window; then the browser loads the video player from `https://www.youtube-nocookie.com` or `https://player.vimeo.com`. No site data is sent by the plugin.
* **Who provides it:** Google LLC ([Terms of Service](https://www.youtube.com/t/terms), [Privacy Policy](https://policies.google.com/privacy)) and Vimeo.com, Inc. ([Terms of Service](https://vimeo.com/terms), [Privacy Policy](https://vimeo.com/privacy)).

= Share links on blog posts (Facebook, LinkedIn, X, WhatsApp) =

* **What and when:** if an administrator enables share buttons for blog posts, each button is a plain link to that network's own share page (`https://www.facebook.com/sharer/sharer.php`, `https://www.linkedin.com/sharing/share-offsite/`, `https://twitter.com/intent/tweet` or `https://api.whatsapp.com/send`). Nothing is loaded from these services and nothing is sent to them until a visitor clicks a button; the link then carries the title and the address of the post being shared, and the visitor continues on that network's website.
* **Who provides it:** Meta Platforms, Inc. for Facebook ([Terms of Service](https://www.facebook.com/terms.php), [Privacy Policy](https://www.facebook.com/privacy/policy/)) and WhatsApp ([Terms of Service](https://www.whatsapp.com/legal/terms-of-service), [Privacy Policy](https://www.whatsapp.com/legal/privacy-policy)); LinkedIn Corporation ([User Agreement](https://www.linkedin.com/legal/user-agreement), [Privacy Policy](https://www.linkedin.com/legal/privacy-policy)); X Corp. ([Terms of Service](https://x.com/en/tos), [Privacy Policy](https://x.com/en/privacy)).

== Changelog ==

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

= Earlier versions =

The changelog of every earlier release is at https://buddyboss.com/resources/buddyboss-platform-releases/
