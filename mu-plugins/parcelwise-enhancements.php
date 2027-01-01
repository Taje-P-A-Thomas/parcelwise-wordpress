<?php
/**
 * Plugin Name: Parcelwise enhancements
 * Description: A search description and a concept-site label. Sample tracking numbers that work (PW-10231 delivered, PW-10234 out for delivery) and no dead social links. Built by Taje Thomas.
 * Version: 2.0.0
 * Author: Taje Thomas
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
defined( 'TAJE_SITE_DESC' ) || define( 'TAJE_SITE_DESC', 'Parcelwise: same-day courier and parcel delivery across Jamaica, with instant quotes in J$ and live parcel tracking. A concept site. Designed and Developed by Tajé Pierre André Thomas.' );
defined( 'TAJE_SITE_IMG' ) || define( 'TAJE_SITE_IMG', '' );

/* ---- Shared portfolio extras: search description + concept label ---- */
if ( ! function_exists( 'taje_polish_meta' ) ) {
	function taje_polish_desc() {
		$d = TAJE_SITE_DESC;
		if ( is_singular() && ! is_front_page() ) {
			$p = get_queried_object();
			$t = '';
			if ( $p && ! empty( $p->post_excerpt ) ) {
				$t = $p->post_excerpt;
			} elseif ( $p && ! empty( $p->post_content ) ) {
				$t = $p->post_content;
			}
			$t = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( strip_shortcodes( $t ) ) ) );
			if ( strlen( $t ) > 60 ) {
				$d = wp_html_excerpt( $t, 155, '…' );
			}
		}
		return $d;
	}
	function taje_polish_meta() {
		if ( is_admin() ) {
			return;
		}
		$d     = esc_attr( taje_polish_desc() );
		$title = esc_attr( wp_get_document_title() );
		echo "\n" . '<meta name="description" content="' . esc_attr( $d ) . '">' . "\n";
		echo '<meta property="og:title" content="' . esc_attr( $title ) . '">' . "\n" . '<meta property="og:description" content="' . esc_attr( $d ) . '">' . "\n";
		echo '<meta property="og:type" content="website">' . "\n" . '<meta property="og:site_name" content="' . esc_attr( get_bloginfo( 'name' ) ) . "\">\n";
		if ( TAJE_SITE_IMG ) {
			echo '<meta property="og:image" content="' . esc_url( home_url( TAJE_SITE_IMG ) ) . "\">\n<meta name=\"twitter:card\" content=\"summary_large_image\">\n";
		}
	}
	add_action( 'wp_head', 'taje_polish_meta', 1 );

	function taje_polish_label() {
		if ( is_admin() ) {
			return;
		}
		echo '<div class="taje-concept-note" role="note"><span>Concept site</span> Designed and Developed by Tajé Pierre André Thomas as a portfolio piece. Names, prices and orders are samples; nothing here is a real business or takes real payments.</div>';
		echo '<style>.taje-concept-note{background:#14141a;color:#ececf1;font:500 13px/1.5 system-ui,-apple-system,"Segoe UI",sans-serif;text-align:center;padding:12px 16px;margin:0}.taje-concept-note span{display:inline-block;background:#ececf1;color:#14141a;font-weight:700;letter-spacing:.04em;text-transform:uppercase;font-size:11px;padding:2px 8px;border-radius:999px;margin-right:6px}</style>';
	// Dropdown parents that link to "#": point them at their first sub-page so tapping them goes somewhere.
		echo '<script>document.querySelectorAll(\'li.menu-item-has-children > a[href="#"]\').forEach(function(a){var s=a.parentNode.querySelector(".sub-menu a[href]:not([href=\\"#\\"])");if(s){a.setAttribute("href",s.getAttribute("href"));}});</script>';
	}
	add_action( 'wp_footer', 'taje_polish_label', 99 );

	// Status of the one-time clean-ups (counts only), for checking the changes went through.
	add_action(
		'template_redirect',
		function () {
			if ( ! isset( $_GET['taje_polish_report'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only query value used for display; nothing is saved.
				return;
			}
			global $wpdb;
			$rows = $wpdb->get_results( "SELECT option_name, option_value FROM {$wpdb->options} WHERE option_name LIKE 'taje\\_%\\_v1'", ARRAY_A );
			wp_send_json(
				array(
					'site'   => get_bloginfo( 'name' ),
					'polish' => '1.0.0',
					'runs'   => $rows,
				)
			);
		}
	);
}

/* ---- Shared site helpers (Taje Thomas portfolio) ---- */
if ( ! function_exists( 'taje_site_buffer' ) ) {
	// Page-level text fixes run on the finished HTML, so they reach content, menus and template parts alike.
	function taje_site_buffer( $html ) {
		if ( stripos( $html, '<html' ) === false ) {
			return $html;
		}
	// Footer social links that point at nothing (bare instagram.com, tiktok.com home): drop the list item.
		$html = preg_replace( '#<li\b[^>]*>\s*<a\b[^>]*href="https?://(?:www\.)?(?:instagram\.com/+|tiktok\.com/\?lang=en|facebook\.com/?)"[^>]*>.*?</a>\s*</li>#is', '', $html );
		$map  = apply_filters( 'taje_site_strtr', array() );
		if ( $map ) {
			$html = strtr( $html, $map );
		}
		foreach ( (array) apply_filters( 'taje_site_regex', array() ) as $re => $rep ) {
			$html = preg_replace( $re, $rep, $html );
		}
		return $html;
	}
	add_action(
		'template_redirect',
		function () {
			if ( is_admin() || wp_doing_ajax() || is_feed() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || isset( $_GET['taje_polish_report'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only query value used for display; nothing is saved.
				return;
			}
			ob_start( 'taje_site_buffer' );
		},
		1
	);
	// Jamaican dollars read as J$ with no cents, the way local shops price.
	function taje_site_jmd() {
		add_filter(
			'woocommerce_currency_symbol',
			function ( $s, $c ) {
				return $c === 'JMD' ? 'J$' : $s;
			},
			20,
			2
		);
		add_filter(
			'wc_get_price_decimals',
			function ( $d ) {
				return function_exists( 'get_woocommerce_currency' ) && get_woocommerce_currency() === 'JMD' ? 0 : $d;
			},
			20
		);
		add_filter(
			'woocommerce_price_format',
			function ( $f ) {
				return function_exists( 'get_woocommerce_currency' ) && get_woocommerce_currency() === 'JMD' ? '%1$s%2$s' : $f;
			},
			20
		);
	}
	// One-time jobs, logged in an option so ?taje_polish_report=1 shows they ran.
	function taje_site_once( $key, $callback ) {
		add_action(
			'init',
			function () use ( $key, $callback ) {
				if ( get_option( $key ) ) {
					return;
				}
				if ( ! add_option( $key, 'running', '', 'no' ) ) {
					return;
				}
				$log = call_user_func( $callback );
				update_option( $key, is_string( $log ) ? $log : wp_json_encode( $log ), false );
			},
			40
		);
	}
}

/* ---- Sample bookings, so the reference shown on the home page tracks ---- */
taje_site_once(
	'taje_pw_samples_v1',
	function () {
		if ( ! post_type_exists( 'pw_booking' ) ) {
			return 'no booking type';
		}
		$now     = current_time( 'timestamp' ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested -- the site works in local (Jamaica) time on purpose.
		$at      = function ( $h ) use ( $now ) {
			return gmdate( 'Y-m-d H:i:s', $now - $h * HOUR_IN_SECONDS );
		};
		$samples = array(
			array(
				'PW-10231',
				'Sample customer (Portmore)',
				'delivered',
				'express',
				'small',
				'near',
				array( array( 'received', $at( 30 ) ), array( 'picked_up', $at( 28 ) ), array( 'at_hub', $at( 26 ) ), array( 'out', $at( 6 ) ), array( 'delivered', $at( 3 ) ) ),
			),
			array(
				'PW-10234',
				'Sample customer (Montego Bay)',
				'out',
				'standard',
				'medium',
				'island',
				array( array( 'received', $at( 50 ) ), array( 'picked_up', $at( 46 ) ), array( 'at_hub', $at( 20 ) ), array( 'out', $at( 2 ) ) ),
			),
		);
		$log     = array();
		foreach ( $samples as $s ) {
			list($ref, $name, $status, $speed, $size, $zone, $hist) = $s;
			$have = get_posts(
				array(
					'post_type'   => 'pw_booking',
					'post_status' => 'any',
					'numberposts' => 1,
					'meta_key'    => 'ref',
					'meta_value'  => $ref,
					'fields'      => 'ids',
				)
			);
			$id   = $have ? (int) $have[0] : wp_insert_post(
				array(
					'post_type'   => 'pw_booking',
					'post_status' => 'publish',
					'post_title'  => $ref . ' · ' . $name,
				)
			);
			if ( is_wp_error( $id ) || ! $id ) {
				$log[] = $ref . ':fail';
				continue;
			}
			wp_update_post(
				array(
					'ID'          => $id,
					'post_status' => 'publish',
				)
			);
			$meta = array(
				'ref'     => $ref,
				'name'    => $name,
				'status'  => $status,
				'speed'   => $speed,
				'size'    => $size,
				'zone'    => $zone,
				'pickup'  => 'Sample pickup address, Kingston',
				'dropoff' => 'Sample delivery address',
				'phone'   => '(555) 010-0123',
				'email'   => 'sample@parcelwise.example',
				'history' => $hist,
				'price'   => ( $ref === 'PW-10231' ? 2100 : 2500 ),
			);
			foreach ( $meta as $k => $v ) {
				update_post_meta( $id, $k, $v );
			}
			$log[] = $ref . ':' . $id;
		}
		return implode( ' | ', $log );
	}
);
