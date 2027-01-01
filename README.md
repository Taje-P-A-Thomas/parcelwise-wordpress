# Parcelwise Couriers (concept WordPress site)

![CI](https://github.com/Taje-P-A-Thomas/parcelwise-wordpress/actions/workflows/ci.yml/badge.svg)

Custom WordPress code for **Parcelwise Couriers**, a courier site with an instant price calculator, pickup booking and package tracking for deliveries across Jamaica and overseas. It is a concept site: the business, people and details are made up, and it runs on sample data.

**Live site:** https://parcelwise.42web.io

Designed and Developed by Tajé Pierre André Thomas.

## Screenshots

From the live site, January 2027.

| | |
| --- | --- |
| ![Home with parcel tracking](docs/screenshots/home.jpg)<br>Home with parcel tracking | ![Book a pickup with an instant price](docs/screenshots/book-a-pickup.jpg)<br>Book a pickup with an instant price |

## Features

- Instant quote calculator by parcel size, destination and delivery speed, with the same price worked out again on the server
- Quick-quote card on the home page that hands its choices to the booking form
- Pickup booking form with a reference number (PW-…), honeypot, nonce and server-side checks
- Package tracking by reference, with a status timeline
- Bookings managed in the WordPress dashboard; a status box (capability-checked) updates what customers see on the Track page
- Sample parcels PW-10231 (delivered) and PW-10234 (out for delivery) so tracking can be tried straight away
- Search description, social preview tags and a "Concept site" note on every page
- A dashboard widget, "at a glance": pickup bookings, with what is waiting in amber, what is done in green and what is closed in grey
- Colours with a clear meaning: the go-green buttons are one shade deeper (#16a34a to #15803d) so white text reads at 5:1, reference numbers in the same green, delivered steps green, and upcoming tracking steps in a readable grey

## Stack

WordPress · PHP 7.4+ · JavaScript (vanilla, inline) · CSS · MySQL · InfinityFree hosting

## What's custom and what's stock

- **Custom (in this repo):** `parcelwise-bookings/parcelwise-bookings.php`, the Parcelwise Bookings plugin (shortcodes `[pw_booking_form]`, `[pw_tracking]` and `[pw_quick_quote]`, the `pw_booking` post type and its status box), and `mu-plugins/parcelwise-enhancements.php` (sample parcels, search description, concept note, J$ prices).
- **Custom theme (in this repo):** `themes/parcelwise-express/`, the Parcelwise Express theme the site runs (see [Theme](#theme) below).
- **Stock (not in this repo):** WordPress itself and the other plugins installed on the host.

## Folder layout

```
parcelwise-bookings/
  parcelwise-bookings.php      Parcelwise Bookings plugin
mu-plugins/
  parcelwise-at-a-glance.php     the dashboard widget
  parcelwise-enhancements.php  site enhancements (loads on its own)
themes/
  parcelwise-express/          Parcelwise Express theme 1.0.3 (its own README, tests and zip script)
tests/                         PHP tests for the site code (php tests/run.php)
phpcs.xml.dist                 PHPCS rules (site code and theme)
composer.json, composer.lock   PHPCS and the WordPress standard
```

## Theme

The site runs its own classic theme, **Parcelwise Express** (slug `parcelwise-express`, version 1.0.3), in [`themes/parcelwise-express/`](themes/parcelwise-express/). It was made for **Parcelwise Couriers, a concept delivery and courier site**: a clean white sticky header and a navy and green palette, with Poppins headings and Inter for body text. It is built to carry the site's own plugin and page-builder content, so it fires every standard WordPress hook, renders page content full width and supports WooCommerce.

- **What's custom:** all of it. Every template, the stylesheet and the menu script were written for this site; there is no parent theme or theme framework. Only the Google Fonts it loads come from outside.
- **Build the upload zip:** `cd themes/parcelwise-express && npm run build:zip` (or `bash themes/parcelwise-express/scripts/build-zip.sh`) writes `themes/parcelwise-express/dist/parcelwise-express.zip` from the last commit, holding the theme files only (no checks, tests or tools).
- **Install it:** in WordPress go to **Appearance → Themes → Add New Theme → Upload Theme**, choose the zip and click **Install Now**; on the live site choose **Replace active with uploaded**. Menus, widgets, settings and content stay as they are.
- **More:** the theme's own [README](themes/parcelwise-express/README.md) lists its features, files and menu locations.

## Install

1. Copy `parcelwise-bookings/` into `wp-content/plugins/` and activate **Parcelwise Bookings** under Plugins.
2. Copy `mu-plugins/parcelwise-enhancements.php` into `wp-content/mu-plugins/` (and `mu-plugins/parcelwise-at-a-glance.php`, the dashboard widget); its one-time changes run on the next page load.
3. Put `[pw_booking_form]` on a page with the slug `book-a-pickup`, `[pw_tracking]` on the Track page and `[pw_quick_quote]` on the home page.
4. Build and upload the theme as described under [Theme](#theme).

## Checks

```bash
composer install         # PHP_CodeSniffer with the WordPress coding standard
vendor/bin/phpcs         # WordPress-Extra rules on the site code and the theme (see phpcs.xml.dist)
vendor/bin/phpcbf        # fixes formatting automatically
composer test            # the site code's tests (tests/) and the theme's (themes/parcelwise-express/tests/)
cd themes/parcelwise-express && npm ci && npm run lint && npm run format:check   # ESLint and Prettier on the theme's JavaScript and CSS
```

GitHub Actions runs a PHP syntax check (PHP 7.4 and 8.3), a JSON check, PHPCS, the site code's and the theme's tests, ESLint and Prettier on the theme, and a build of the theme's upload zip on every push to main and every pull request (the CI badge above). The tests check that every PHP file stops at once when it is opened directly (the theme's files included). The theme's tests also check that the version in style.css matches functions.php and every file loaded or linked by path exists, and that every menu location and widget area the templates use is registered.

## Licence

GPL-2.0-or-later (GNU General Public License v2 or later). Copyright (c) 2026 Tajé Pierre André Thomas for his own code; see [LICENSE](LICENSE). Third-party files keep their own licences.
