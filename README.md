# Parcelwise

![CI](https://github.com/Taje-P-A-Thomas/parcelwise-wordpress/actions/workflows/ci.yml/badge.svg)

WordPress plugin code for the Parcelwise site.

## Contents

- `parcelwise-bookings/` - the Parcelwise Bookings plugin

## Install

Copy the `parcelwise-bookings` folder into `wp-content/plugins/`, then activate **Parcelwise Bookings** under Plugins in WordPress.

## Site enhancements (mu-plugin)

`mu-plugins/parcelwise-enhancements.php` adds a search description and social preview tags, and a short "Concept site" note in the footer saying the site is a portfolio piece with sample names and prices. It also adds two sample parcels, PW-10231 (delivered) and PW-10234 (out for delivery), so tracking can be tried straight away. Copy it into `wp-content/mu-plugins/`; its one-time changes run on the next page load.
