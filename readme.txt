=== DropSlop Editorial Check ===
Contributors: dropslop
Tags: ai-detection, editorial, gutenberg, writing
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.2.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Check a draft inside the block editor: see whether it reads as AI-written and which phrases stand out.

== Description ==

DropSlop Editorial Check adds a panel to the block editor's post settings and to the Pre-Publish drawer. The check runs only when you click its button. Your `hk_live_...` API key stays on the WordPress server and is never sent to the browser.

* **X-Ray (`/v1/xray`):** one result for the whole post. It says whether the post reads as AI-written, partly reads as AI-written, or does not read as AI-written, shows DropSlop's own score for it, and lists the phrases that read as AI-written with suggested replacements. Drafts under about 50 words are too short to judge.

A mark is a signal, not a verdict on a person. X-Ray describes how the text reads; it cannot tell who or what wrote it.

The check never blocks publishing.

== External services ==

This plugin relies on the DropSlop API, a service run by DropSlop (https://dropslop.ai), to check your post draft. Without it the plugin does nothing.

* **What is sent, and when:** only when an author or editor clicks the check button in the block editor, the plain text of that post draft is sent to the DropSlop API (`POST /v1/xray`) at the endpoint set under **Settings -> DropSlop** (`https://dropslop.ai` by default), with your API key if you saved one and your site's address in the request's User-Agent. Nothing is sent on activation, on page views, or in the background. Neither the plugin nor this check fetches or scrapes any third-party websites.
* **What comes back:** the result of the check, shown in the editor. The draft text is checked and not stored, and nothing is added to your published pages.
* **Service terms and privacy:** https://dropslop.ai/terms/ and https://dropslop.ai/privacy/

== Installation ==

1. In WordPress Admin, open **Plugins -> Add New Plugin**, search for "DropSlop Editorial Check", click **Install Now**, then **Activate**. (Or download the zip from https://dropslop.ai/apps/wordpress/ and use **Upload Plugin**.)
2. No account is needed to try it; a free DropSlop account gives a key with a larger allowance.
3. Open **Settings -> DropSlop**, paste your `hk_live_...` API key from https://dropslop.ai/keys/, and click **Save Changes**. Without a key, checks run without an account and may hit a limit.
4. Open a post in the block editor and open the **DropSlop Editorial Check** panel in the post settings sidebar, or click **Publish** to use the same check in the Pre-Publish drawer.

== Frequently Asked Questions ==

= Do I need a DropSlop account? =

No. The check works without a key, with a small daily allowance. A free DropSlop account gives you an API key with a larger allowance; paste it under **Settings -> DropSlop**.

= Does it publish anything or add anything to my site's pages? =

No. The result is shown only in the editor. Nothing is added to your published pages, and the check never blocks publishing.

= Does it fetch other websites? =

No. It sends only the text of the post you are editing to the DropSlop API, and only when you click the check button.

= Does a mark mean a person used AI? =

No. A mark is a signal, not a verdict on a person. X-Ray describes how the text reads; it cannot tell who or what wrote it. Short drafts (under about 50 words) are too short to judge.

== Screenshots ==

1. The DropSlop Editorial Check panel in the post settings sidebar, with an X-Ray result: the whole-post reading and the phrases that read as AI-written, each with a suggested replacement.
2. The same check in the Pre-Publish drawer, before you click Publish.
3. Settings -> DropSlop, where an administrator saves the API key. The key stays on the server.

== Changelog ==

= 1.2.0 =
* Removed the Check links feature so the plugin checks only the author's own post draft via `https://dropslop.ai/v1/xray` and never fetches external websites.
* Drafts under about 50 words are treated as too short to judge.
* The editor panel's text can be translated (text domain `dropslop`).
* Tested up to WordPress 7.2.

= 1.1.0 =
* Removed the badge, certificates, skim check and voice field; X-Ray shows the whole-post result.
* The editor panels use the `wp.editor` panel components on WordPress 6.6 and later, which removes the deprecation warnings.

= 1.0.0 =
* First release.

== Upgrade Notice ==

= 1.2.0 =
Check links has been removed so the plugin checks only the author's own post draft.

= 1.1.0 =
The badge is gone. Any `[dropslop_verified ...]` shortcode left in a post now shows nothing on the page; you can delete those blocks after upgrading.
