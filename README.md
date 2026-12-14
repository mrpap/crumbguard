<img src=".github/crumbguard.svg" alt="" width="96" height="96">

# Crumbguard – Correct Cookie Consent

Self-hosted cookie consent for WordPress.

Crumbguard scans your site locally, builds a real cookie declaration in Swedish and English, shows a consent banner, and blocks scripts and embeds until the visitor has agreed. Nothing visitor-facing depends on an external service.

## Features

- **Local scan.** Crawls the site's own pages in the browser, before and after consent, and finds cookies, local storage and third-party domains. No data leaves the site. Only what genuinely cannot be identified is shown for a decision, with plain guidance.
- **Cookie declaration.** A bundled library of common services (Google Analytics, Tag Manager, Meta, LinkedIn, TikTok, Hotjar, Clarity, YouTube, Vimeo, Google Maps, reCAPTCHA, WooCommerce and more) fills in purpose, provider and duration in Swedish and English. Anything unknown is listed for review.
- **Real blocking.** Scripts, iframes and embeds stay inactive until the visitor consents to their category, both in the server-rendered HTML and for scripts added later by JavaScript. Embeds show a placeholder with a button to allow them.
- **Banner and preferences.** Accept all, reject all, or choose per category (necessary, preferences, statistics, marketing). The texts are written in plain Swedish and English. Choose a card (top, middle or bottom) or a full-width bar (top or bottom), set the accent colour, and show or hide the floating settings button in any corner; a link to `#cookie-settings` works as well.
- **Google Consent Mode v2** defaults and the **WP Consent API** are supported.
- **Gutenberg blocks and Elementor widgets** for the full cookie policy and the cookie table.
- **Multilingual sites.** WPML, Polylang and TranslatePress are detected; visitors get Swedish or English.
- **Consent log.** An anonymous record of each choice (no IP address or user agent), kept for 24 months and exportable as CSV.
- **Cache friendly.** Output is the same for every visitor, and common page caches are purged when the rules change.
- **Updates from GitHub releases.**

## Screenshots

| | |
|---|---|
| ![Consent banner](.wordpress-org/screenshot-1.png) The banner on a first visit | ![Cookie settings](.wordpress-org/screenshot-2.png) Choose per category |
| ![Blocked YouTube embed](.wordpress-org/screenshot-3.png) Embeds wait for consent | ![Admin overview](.wordpress-org/screenshot-4.png) Scan results in the admin |
| ![Banner settings](.wordpress-org/screenshot-5.png) Banner settings | ![Cookie declaration](.wordpress-org/screenshot-6.png) The generated cookie declaration |

## Requirements

- WordPress 6.9 or later
- PHP 7.4 or later

## Installation

1. Download `crumbguard.zip` from the [latest release](https://github.com/mrpap/crumbguard/releases/latest).
2. In WordPress, go to Plugins → Add New → Upload Plugin and upload the zip, then activate it.
3. Go to Cookies → Rescan website.
4. Add the Full page block or widget to your cookie policy page.

Later versions show up as normal plugin updates.

## For developers

Markup, JavaScript API, filters and actions are documented in the Developers section of [`readme.txt`](readme.txt).

```sh
composer install && npm install
bash bin/install-wp-tests.sh   # test WordPress and database
composer test                  # PHPUnit
composer lint                  # WordPress Coding Standards
npm test                       # JavaScript unit tests
bash bin/build-zip.sh          # GitHub build: build/crumbguard.zip
bash bin/build-zip.sh wporg    # WordPress.org build: build/crumbguard-wporg.zip
```

Development happens on `dev`; `main` holds releases, and every merge from `dev` into `main` is a release. Before merging, raise the version (plugin header, `CRUMBGUARD_VERSION`, readme `Stable tag` and changelog); `bash bin/check-version.sh origin/main` checks it, and the same check runs on every pull request into `main`.

On a merge into `main`, GitHub Actions runs the tests and publishes one version in two builds:

- a GitHub release `vX.Y.Z` with `crumbguard.zip`, which includes an update checker (and an `Update URI` header), so sites installed from GitHub keep updating from GitHub releases;
- the WordPress.org plugin directory, built without the update checker, so sites installed from WordPress.org update from there. This step runs once the repository secrets `SVN_USERNAME` and `SVN_PASSWORD` are set.

## Credits

The bundled cookie library was compiled with reference to the [Open Cookie Database](https://github.com/jkwakman/Open-Cookie-Database) (Apache-2.0).

## License

[GPL-2.0-or-later](LICENSE)
