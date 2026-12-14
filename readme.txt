=== Crumbguard – Correct Cookie Consent ===
Contributors: take0n
Tags: cookies, consent, gdpr, cookie banner, privacy
Requires at least: 6.9
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Cookie consent that scans your site locally, builds a real cookie declaration and blocks scripts and embeds until visitors agree.

== Description ==

Crumbguard scans your site locally, builds a real cookie declaration in Swedish and English, shows a configurable consent banner and blocks scripts and embeds until the visitor has consented. Nothing visitor-facing depends on an external service.

== Credits ==

The bundled cookie library was compiled with reference to the Open Cookie Database (Apache-2.0), https://github.com/jkwakman/Open-Cookie-Database.

== Installation ==

Upload, activate, Cookies → Rescan website, add the Full page widget to your cookie page.

== Frequently Asked Questions ==

= How do I open the cookie settings from a link? =

Give any link or button the class `crumbguard-open-settings`, or link to `#cookie-settings`. A page loaded with `#cookie-settings` in its address opens the settings too.

= What happens if another consent plugin is active? =

Crumbguard shows a warning on the Plugins screen and on its own pages until the other consent solution is deactivated. Two consent banners on one site give visitors conflicting choices, so use only one.

= Where is the consent log? =

Under Cookies → Consent log. Search by the start of a consent ID, export a date range as CSV, or download a single entry with the CSV link on its row.

== Screenshots ==

1. The consent banner on a visitor's first visit. Accept all and Reject all are equally prominent.
2. Cookie settings: choose per category and see exactly which cookies each one covers.
3. Blocked embeds show a placeholder until the visitor consents. The floating button reopens the settings.
4. The admin overview after a scan: every cookie and service found, sorted by category.
5. Banner settings: accent colour, layout, the floating settings button and the cookie policy page.
6. The generated cookie declaration on the site's cookie policy page.

== Developers ==

= Markup =

* `data-crumbguard-category="preferences|statistics|marketing"` on a `<script>` or `<iframe>` makes it wait for consent in that category. Matching ignores case; any other value is treated as if the attribute were absent. Add `data-crumbguard-label` to name the service in the placeholder (iframes fall back to the host name).
* `data-crumbguard-ignore` on a `<script>` or `<iframe>` leaves it untouched.
* The class `crumbguard-open-settings`, or `href="#cookie-settings"`, opens the cookie settings.

= JavaScript =

* `window.Crumbguard.open()` opens the settings.
* `window.Crumbguard.getConsent()` returns the current consent (`{ id, v, t, c }`, where `c` lists the allowed categories) or `null`.
* `window.Crumbguard.onChange( callback )` calls `callback` after every consent change.
* The `crumbguard:consent-changed` event fires on `document` after every consent change; `event.detail.categories` lists the allowed categories.

= Filters =

* `crumbguard_update_repo` (string): GitHub repository URL the updater checks.
* `crumbguard_scan_sslverify` (bool): verify TLS when the scanner fetches the site's own pages. Default true outside local environments.
* `crumbguard_scan_post_types` (string[]): post types the scanner samples (the latest three published entries of each).

= Actions =

* `crumbguard_rules_changed`: fires when blocking rules, categories or banner settings change. Common page caches are purged on it.

== Changelog ==

= 1.0.1 =
* New name: Crumbguard (slug crumbguard).
* Requires WordPress 6.9: script blocking uses the WordPress template output buffer.

= 1.0.0 =
* Initial release.
