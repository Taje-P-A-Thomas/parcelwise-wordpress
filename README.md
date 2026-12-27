# Parcelwise Couriers (concept WordPress site)

![CI](https://github.com/Taje-P-A-Thomas/parcelwise-wordpress/actions/workflows/ci.yml/badge.svg)

Custom WordPress code for **Parcelwise Couriers**, a courier site with an instant price calculator, pickup booking and package tracking for deliveries across Jamaica and overseas. It is a concept site: the business, people and details are made up, and it runs on sample data.

**Live site:** https://parcelwise.42web.io

Built by Taje Thomas.

## Features

- Instant quote calculator by parcel size, destination and delivery speed, with the same price worked out again on the server
- Quick-quote card on the home page that hands its choices to the booking form
- Pickup booking form with a reference number (PW-…), honeypot, nonce and server-side checks
- Package tracking by reference, with a status timeline
- Bookings managed in the WordPress dashboard; a status box (capability-checked) updates what customers see on the Track page
- Sample parcels PW-10231 (delivered) and PW-10234 (out for delivery) so tracking can be tried straight away
- Search description, social preview tags and a "Concept site" note on every page

## Stack

WordPress · PHP 7.4+ · JavaScript (vanilla, inline) · CSS · MySQL · InfinityFree hosting

## What's custom and what's stock

- **Custom (in this repo):** `parcelwise-bookings/parcelwise-bookings.php`, the Parcelwise Bookings plugin (shortcodes `[pw_booking_form]`, `[pw_tracking]` and `[pw_quick_quote]`, the `pw_booking` post type and its status box), and `mu-plugins/parcelwise-enhancements.php` (sample parcels, search description, concept note, J$ prices).
- **Stock (not in this repo):** WordPress itself, the site's theme and the other plugins installed on the host.

## Folder layout

```
parcelwise-bookings/
  parcelwise-bookings.php      Parcelwise Bookings plugin
mu-plugins/
  parcelwise-enhancements.php  site enhancements (loads on its own)
tests/                         PHP tests (php tests/run.php)
phpcs.xml.dist                 PHPCS rules
composer.json, composer.lock   PHPCS and the WordPress standard
```

## Install

1. Copy `parcelwise-bookings/` into `wp-content/plugins/` and activate **Parcelwise Bookings** under Plugins.
2. Copy `mu-plugins/parcelwise-enhancements.php` into `wp-content/mu-plugins/`; its one-time changes run on the next page load.
3. Put `[pw_booking_form]` on a page with the slug `book-a-pickup`, `[pw_tracking]` on the Track page and `[pw_quick_quote]` on the home page.

## Checks

```bash
composer install         # PHP_CodeSniffer with the WordPress coding standard
vendor/bin/phpcs         # WordPress-Extra rules on the custom code (see phpcs.xml.dist)
vendor/bin/phpcbf        # fixes formatting automatically
php tests/run.php        # the tests in tests/
```

GitHub Actions runs a PHP syntax check (PHP 7.4 and 8.3), PHPCS and the tests on every push to main and every pull request (the CI badge above). The tests check that every PHP file stops at once when it is opened directly.
