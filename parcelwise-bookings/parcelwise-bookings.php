<?php
/**
 * Plugin Name: Parcelwise Bookings
 * Description: Courier booking form with a live price calculator, booking management and real package tracking.
 * Version: 1.0.0
 * Author: Taje Thomas
 * Text Domain: parcelwise-bookings
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Parcelwise_Bookings {
	const CPT      = 'pw_booking';
	const STATUSES = array(
		'received'  => 'Order received',
		'picked_up' => 'Picked up by courier',
		'at_hub'    => 'At Parcelwise hub',
		'out'       => 'Out for delivery',
		'delivered' => 'Delivered',
		'cancelled' => 'Cancelled',
	);
	// Prices in Jamaican dollars.
	const SIZES  = array(
		'envelope' => array( 'Envelope / documents', 600 ),
		'small'    => array( 'Small parcel (up to 2 kg)', 900 ),
		'medium'   => array( 'Medium parcel (2–10 kg)', 1400 ),
		'large'    => array( 'Large parcel (10–25 kg)', 2200 ),
	);
	const ZONES  = array(
		'local'  => array( 'Same parish', 0 ),
		'near'   => array( 'Neighbouring parish', 500 ),
		'island' => array( 'Anywhere in Jamaica', 1100 ),
		'intl'   => array( 'International', 6500 ),
	);
	const SPEEDS = array(
		'standard' => array( 'Standard (2–3 days)', 1.0 ),
		'express'  => array( 'Express (next day)', 1.5 ),
		'sameday'  => array( 'Same day', 2.0 ),
	);

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_shortcode( 'pw_booking_form', array( __CLASS__, 'form_shortcode' ) );
		add_shortcode( 'pw_tracking', array( __CLASS__, 'tracking_shortcode' ) );
		add_shortcode( 'pw_quick_quote', array( __CLASS__, 'quick_quote_shortcode' ) );
		add_action( 'admin_post_nopriv_pw_book', array( __CLASS__, 'handle_booking' ) );
		add_action( 'admin_post_pw_book', array( __CLASS__, 'handle_booking' ) );
		add_action( 'wp_ajax_nopriv_pw_track', array( __CLASS__, 'ajax_track' ) );
		add_action( 'wp_ajax_pw_track', array( __CLASS__, 'ajax_track' ) );
		add_action( 'add_meta_boxes', array( __CLASS__, 'meta_boxes' ) );
		add_action( 'save_post_' . self::CPT, array( __CLASS__, 'save_status' ), 10, 2 );
		add_filter( 'manage_' . self::CPT . '_posts_columns', array( __CLASS__, 'columns' ) );
		add_action( 'manage_' . self::CPT . '_posts_custom_column', array( __CLASS__, 'column_value' ), 10, 2 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	public static function register() {
		register_post_type(
			self::CPT,
			array(
				'labels'          => array(
					'name'          => 'Bookings',
					'singular_name' => 'Booking',
					'edit_item'     => 'Booking details',
					'search_items'  => 'Search bookings',
					'not_found'     => 'No bookings yet',
				),
				'public'          => false,
				'show_ui'         => true,
				'menu_icon'       => 'dashicons-car',
				'menu_position'   => 25,
				'supports'        => array( 'title' ),
				'capability_type' => 'post',
				'map_meta_cap'    => true,
				'capabilities'    => array( 'create_posts' => 'do_not_allow' ),
			)
		);
	}

	public static function quote( $size, $zone, $speed ) {
		if ( ! isset( self::SIZES[ $size ], self::ZONES[ $zone ], self::SPEEDS[ $speed ] ) ) {
			return null;
		}
		if ( $zone === 'intl' && $speed === 'sameday' ) {
			return null;
		}
		return (int) round( ( self::SIZES[ $size ][1] + self::ZONES[ $zone ][1] ) * self::SPEEDS[ $speed ][1], -1 );
	}

	public static function assets() {
		wp_register_script( 'pw-bookings', false, array(), '1.0', true );
		wp_register_style( 'pw-bookings', false, array(), '1.0' );
	}

	private static function options( $items, $name ) {
		$h   = '';
		$pre = isset( $_GET[ $name ] ) ? sanitize_key( wp_unslash( $_GET[ $name ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only query value used for display; nothing is saved.
		foreach ( $items as $k => $v ) {
			$h .= '<option value="' . esc_attr( $k ) . '"' . selected( $pre, $k, false ) . '>' . esc_html( $v[0] ) . '</option>';
		}
		return '<select name="' . esc_attr( $name ) . '" id="pw_' . esc_attr( $name ) . '" required>' . $h . '</select>';
	}

	public static function form_shortcode() {
		wp_enqueue_style( 'pw-bookings' );
		wp_add_inline_style( 'pw-bookings', self::css() );
		if ( isset( $_GET['pw_ref'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only query value used for display; nothing is saved.
			$ref = sanitize_text_field( wp_unslash( $_GET['pw_ref'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only query value used for display; nothing is saved.
			$b   = self::find( $ref );
			if ( $b ) {
				$tp    = get_page_by_path( 'track-your-package' );
				$track = add_query_arg( 'tn', rawurlencode( $ref ), $tp ? get_permalink( $tp ) : home_url( '/' ) );
				return '<div class="pw-confirm pw-card"><div class="pw-tick">&#10003;</div><h2>Booking confirmed</h2>'
				. '<p>Your reference is <strong class="pw-ref">' . esc_html( $ref ) . '</strong>. A courier will collect your parcel on '
				. esc_html( date_i18n( 'l j F', strtotime( get_post_meta( $b->ID, 'pickup_date', true ) ) ) ) . '.</p>'
				. '<p>Total due on pickup: <strong>J$' . number_format( (int) get_post_meta( $b->ID, 'price', true ) ) . '</strong></p>'
				. '<p><a class="wp-block-button__link" href="' . esc_url( $track ) . '">Track this booking</a></p></div>';
			}
		}
		$err    = isset( $_GET['pw_err'] ) ? '<p class="pw-error">Please check the highlighted details and try again.</p>' : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only query value used for display; nothing is saved.
		$prices = wp_json_encode(
			array(
				'sizes'  => self::SIZES,
				'zones'  => self::ZONES,
				'speeds' => self::SPEEDS,
			)
		);
		wp_enqueue_script( 'pw-bookings' );
		wp_add_inline_script( 'pw-bookings', 'window.PW_PRICES=' . $prices . ';' . self::js() );
		$min = esc_attr( gmdate( 'Y-m-d', current_time( 'timestamp' ) ) ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested -- the site works in local (Jamaica) time on purpose.
		ob_start(); ?>
	<form class="pw-booking pw-card" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" novalidate>
		<?php echo wp_kses_post( $err ); ?>
		<input type="hidden" name="action" value="pw_book">
		<?php wp_nonce_field( 'pw_book', 'pw_nonce' ); ?>
		<p class="pw-hp" aria-hidden="true"><label>Leave empty<input type="text" name="pw_website" tabindex="-1" autocomplete="off"></label></p>
		<fieldset><legend>1. Your parcel</legend>
		<div class="pw-grid">
			<label>Parcel size<?php echo self::options( self::SIZES, 'size' ); /* phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from esc_attr()/esc_html() parts. */ ?></label>
			<label>Destination<?php echo self::options( self::ZONES, 'zone' ); /* phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from esc_attr()/esc_html() parts. */ ?></label>
			<label>Delivery speed<?php echo self::options( self::SPEEDS, 'speed' ); /* phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from esc_attr()/esc_html() parts. */ ?></label>
			<label>Pickup date<input type="date" name="pickup_date" min="<?php echo esc_attr( $min ); ?>" value="<?php echo esc_attr( $min ); ?>" required></label>
		</div>
		</fieldset>
		<fieldset><legend>2. Addresses</legend>
		<div class="pw-grid">
			<label>Pickup address<textarea name="pickup" rows="2" required placeholder="Street, town, parish"></textarea></label>
			<label>Delivery address<textarea name="dropoff" rows="2" required placeholder="Street, town, parish or country"></textarea></label>
		</div>
		</fieldset>
		<fieldset><legend>3. Your details</legend>
		<div class="pw-grid">
			<label>Full name<input type="text" name="name" required autocomplete="name"></label>
			<label>Phone<input type="tel" name="phone" required autocomplete="tel" placeholder="(876) 555-0100"></label>
			<label class="pw-span">Email<input type="email" name="email" required autocomplete="email"></label>
			<label class="pw-span">Notes for the courier (optional)<textarea name="notes" rows="2"></textarea></label>
		</div>
		</fieldset>
		<div class="pw-summary">
		<div><span>Estimated price</span><strong id="pw_price">J$0</strong><small id="pw_note">Pay on pickup &middot; cash or card</small></div>
		<button type="submit">Book pickup</button>
		</div>
	</form>
		<?php
		return ob_get_clean();
	}

	public static function quick_quote_shortcode() {
		wp_enqueue_style( 'pw-bookings' );
		wp_add_inline_style( 'pw-bookings', self::css() );
		wp_enqueue_script( 'pw-bookings' );
		$prices = wp_json_encode(
			array(
				'sizes'  => self::SIZES,
				'zones'  => self::ZONES,
				'speeds' => self::SPEEDS,
			)
		);
		wp_add_inline_script( 'pw-bookings', 'window.PW_PRICES=' . $prices . ';' . self::quick_js() );
		$book  = get_page_by_path( 'book-a-pickup' );
		$url   = $book ? get_permalink( $book ) : home_url( '/' );
		$chips = function ( $items, $name, $first ) {
			$h = '<div class="pw-chips" role="radiogroup" data-name="' . esc_attr( $name ) . '">';
			foreach ( $items as $k => $v ) {
				$label = preg_replace( '/\s*\(.*\)$/', '', $v[0] );
				$h    .= '<button type="button" role="radio" class="pw-chip' . ( $k === $first ? ' is-on' : '' ) . '" aria-checked="' . ( $k === $first ? 'true' : 'false' ) . '" data-v="' . esc_attr( $k ) . '">' . esc_html( $label ) . '</button>';
			}
			return $h . '</div>';
		};
		return '<form class="pw-qq" action="' . esc_url( $url ) . '" method="get">'
		. '<div class="pw-qq-row"><span class="pw-qq-label">What are you sending?</span>' . $chips( self::SIZES, 'size', 'small' ) . '</div>'
		. '<div class="pw-qq-row"><span class="pw-qq-label">Where is it going?</span>' . $chips( self::ZONES, 'zone', 'near' ) . '</div>'
		. '<div class="pw-qq-row"><span class="pw-qq-label">How fast?</span>' . $chips( self::SPEEDS, 'speed', 'standard' ) . '</div>'
		. '<input type="hidden" name="size" value="small"><input type="hidden" name="zone" value="near"><input type="hidden" name="speed" value="standard">'
		. '<div class="pw-qq-foot"><div><span>Your price</span><strong id="pw_qq_price">J$0</strong></div><button type="submit">Book this delivery &rarr;</button></div></form>';
	}

	private static function quick_js() {
		return <<<'JS'
(function(){var f=document.querySelector('.pw-qq');if(!f)return;var P=window.PW_PRICES,o=document.getElementById('pw_qq_price'),cur=0;
function v(n){return f.elements[n].value}
function anim(to){var from=cur,t0=null;cur=to;function step(t){if(!t0)t0=t;var k=Math.min(1,(t-t0)/350);o.textContent='J$'+Math.round(from+(to-from)*(1-Math.pow(1-k,3))).toLocaleString('en-JM');if(k<1)requestAnimationFrame(step)}requestAnimationFrame(step)}
function calc(){var sd=f.querySelector('[data-name=speed] [data-v=sameday]');sd.disabled=v('zone')==='intl';if(sd.disabled&&v('speed')==='sameday'){pick(f.querySelector('[data-name=speed] [data-v=express]'))}
anim(Math.round(((P.sizes[v('size')][1]+P.zones[v('zone')][1])*P.speeds[v('speed')][1])/10)*10)}
function pick(b){var g=b.parentNode;[].forEach.call(g.children,function(c){c.classList.remove('is-on');c.setAttribute('aria-checked','false')});b.classList.add('is-on');b.setAttribute('aria-checked','true');f.elements[g.getAttribute('data-name')].value=b.getAttribute('data-v')}
f.addEventListener('click',function(e){var b=e.target.closest('.pw-chip');if(!b||b.disabled)return;pick(b);calc()});calc()})();
JS;
	}

	public static function handle_booking() {
		$back = ( wp_get_referer() ? wp_get_referer() : home_url( '/' ) );
		$back = remove_query_arg( array( 'pw_err', 'pw_ref' ), $back );
		if ( ! isset( $_POST['pw_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['pw_nonce'] ) ), 'pw_book' ) ) {
			wp_safe_redirect( add_query_arg( 'pw_err', 1, $back ) );
			exit;
		}
		if ( ! empty( $_POST['pw_website'] ) ) {
			wp_safe_redirect( $back );
			exit;
		} // spam trap
		$f = array();
		foreach ( array( 'size', 'zone', 'speed', 'pickup_date', 'name', 'phone' ) as $k ) {
			$f[ $k ] = sanitize_text_field( wp_unslash( $_POST[ $k ] ?? '' ) );
		}
		foreach ( array( 'pickup', 'dropoff', 'notes' ) as $k ) {
			$f[ $k ] = sanitize_textarea_field( wp_unslash( $_POST[ $k ] ?? '' ) );
		}
		$f['email'] = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
		$price      = self::quote( $f['size'], $f['zone'], $f['speed'] );
		$date_ok    = (bool) preg_match( '/^\d{4}-\d{2}-\d{2}$/', $f['pickup_date'] ) && strtotime( $f['pickup_date'] ) >= strtotime( gmdate( 'Y-m-d', current_time( 'timestamp' ) ) ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested -- the site works in local (Jamaica) time on purpose.
		if ( $price === null || ! $date_ok || ! $f['name'] || ! $f['phone'] || ! $f['pickup'] || ! $f['dropoff'] || ! is_email( $f['email'] ) ) {
			wp_safe_redirect( add_query_arg( 'pw_err', 1, $back ) );
			exit;
		}
		$id = wp_insert_post(
			array(
				'post_type'   => self::CPT,
				'post_status' => 'publish',
				'post_title'  => $f['name'],
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			wp_safe_redirect( add_query_arg( 'pw_err', 1, $back ) );
			exit;
		}
		$ref = 'PW-' . ( 10000 + (int) $id );
		wp_update_post(
			array(
				'ID'         => $id,
				'post_title' => $ref . ' · ' . $f['name'],
			)
		);
		foreach ( $f as $k => $v ) {
			update_post_meta( $id, $k, $v );
		}
		update_post_meta( $id, 'ref', $ref );
		update_post_meta( $id, 'price', $price );
		update_post_meta( $id, 'status', 'received' );
		update_post_meta( $id, 'history', array( array( 'received', current_time( 'mysql' ) ) ) );
		wp_safe_redirect( add_query_arg( 'pw_ref', rawurlencode( $ref ), $back ) . '#content' );
		exit;
	}

	private static function find( $ref ) {
		if ( ! preg_match( '/^PW-\d{5,}$/i', $ref ) ) {
			return null;
		}
		$q = get_posts(
			array(
				'post_type'   => self::CPT,
				'post_status' => 'publish',
				'numberposts' => 1,
				'meta_key'    => 'ref',
				'meta_value'  => strtoupper( $ref ),
			)
		);
		return $q ? $q[0] : null;
	}

	public static function ajax_track() {
		$ref = strtoupper( sanitize_text_field( wp_unslash( $_GET['ref'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only query value used for display; nothing is saved.
		$b   = self::find( $ref );
		if ( ! $b ) {
			wp_send_json_error( array( 'message' => 'We couldn’t find that reference. Check it and try again.' ) );
		}
		$hist = (array) get_post_meta( $b->ID, 'history', true );
		$out  = array();
		foreach ( $hist as $h ) {
			if ( isset( self::STATUSES[ $h[0] ] ) ) {
				$out[] = array(
					'label' => self::STATUSES[ $h[0] ],
					'time'  => date_i18n( 'j M, g:i a', strtotime( $h[1] ) ),
				);
			}
		}
		wp_send_json_success(
			array(
				'ref'     => $ref,
				'status'  => get_post_meta( $b->ID, 'status', true ),
				'steps'   => array_values( array_diff_key( self::STATUSES, array( 'cancelled' => 1 ) ) ),
				'labels'  => self::STATUSES,
				'history' => $out,
				'speed'   => self::SPEEDS[ get_post_meta( $b->ID, 'speed', true ) ][0] ?? '',
			)
		);
	}

	public static function tracking_shortcode() {
		wp_enqueue_style( 'pw-bookings' );
		wp_add_inline_style( 'pw-bookings', self::css() );
		wp_enqueue_script( 'pw-bookings' );
		wp_add_inline_script( 'pw-bookings', 'window.PW_AJAX=' . wp_json_encode( admin_url( 'admin-ajax.php' ) ) . ';' . self::track_js() );
		return '<form class="pw-track pw-track-light" id="pwTrackForm"><input id="pwTn" type="text" placeholder="Your booking reference, e.g. PW-10234" aria-label="Booking reference" required><button type="submit">Track</button></form><div id="pwTrackOut" aria-live="polite" style="margin-top:28px"></div>';
	}

	public static function meta_boxes() {
		add_meta_box( 'pw_details', 'Booking', array( __CLASS__, 'details_box' ), self::CPT, 'normal', 'high' );
		add_meta_box( 'pw_status', 'Delivery status', array( __CLASS__, 'status_box' ), self::CPT, 'side', 'high' );
	}

	public static function details_box( $post ) {
		$m    = function ( $k ) use ( $post ) {
			return get_post_meta( $post->ID, $k, true );
		};
		$rows = array(
			'Reference'        => $m( 'ref' ),
			'Customer'         => $m( 'name' ),
			'Phone'            => $m( 'phone' ),
			'Email'            => $m( 'email' ),
			'Parcel'           => self::SIZES[ $m( 'size' ) ][0] ?? '',
			'Destination'      => self::ZONES[ $m( 'zone' ) ][0] ?? '',
			'Speed'            => self::SPEEDS[ $m( 'speed' ) ][0] ?? '',
			'Pickup date'      => $m( 'pickup_date' ),
			'Pickup address'   => $m( 'pickup' ),
			'Delivery address' => $m( 'dropoff' ),
			'Notes'            => $m( 'notes' ),
			'Price'            => 'J$' . number_format( (int) $m( 'price' ) ) . ' (pay on pickup)',
		);
		echo '<table class="widefat striped"><tbody>';
		foreach ( $rows as $k => $v ) {
			echo '<tr><th style="width:160px">' . esc_html( $k ) . '</th><td>' . nl2br( esc_html( $v ) ) . '</td></tr>';
		}
		echo '</tbody></table>';
	}

	public static function status_box( $post ) {
		wp_nonce_field( 'pw_status', 'pw_status_nonce' );
		$cur = get_post_meta( $post->ID, 'status', true );
		echo '<select name="pw_status" style="width:100%">';
		foreach ( self::STATUSES as $k => $v ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $cur, $k, false ) . '>' . esc_html( $v ) . '</option>';
		}
		echo '</select><p class="description">Customers see this on the Track page.</p>';
	}

	public static function save_status( $id, $post ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- matches the save_post hook's two arguments.
		if ( ! isset( $_POST['pw_status_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['pw_status_nonce'] ) ), 'pw_status' ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $id ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) ) {
			return;
		}
		$new = sanitize_key( wp_unslash( $_POST['pw_status'] ?? '' ) );
		if ( ! isset( self::STATUSES[ $new ] ) || $new === get_post_meta( $id, 'status', true ) ) {
			return;
		}
		update_post_meta( $id, 'status', $new );
		$h   = (array) get_post_meta( $id, 'history', true );
		$h[] = array( $new, current_time( 'mysql' ) );
		update_post_meta( $id, 'history', $h );
	}

	public static function columns( $c ) {
		return array(
			'cb'        => $c['cb'],
			'title'     => 'Booking',
			'pw_route'  => 'Route',
			'pw_pickup' => 'Pickup',
			'pw_price'  => 'Price',
			'pw_status' => 'Status',
			'date'      => 'Booked',
		);
	}

	public static function column_value( $col, $id ) {
		switch ( $col ) {
			case 'pw_route':
				echo esc_html( ( self::ZONES[ get_post_meta( $id, 'zone', true ) ][0] ?? '' ) . ' · ' . ( self::SPEEDS[ get_post_meta( $id, 'speed', true ) ][0] ?? '' ) );

				break;
			case 'pw_pickup':
				echo esc_html( get_post_meta( $id, 'pickup_date', true ) );

				break;
			case 'pw_price':
				echo 'J$' . esc_html( number_format( (int) get_post_meta( $id, 'price', true ) ) );

				break;
			case 'pw_status':
				echo '<strong>' . esc_html( self::STATUSES[ get_post_meta( $id, 'status', true ) ] ?? '' ) . '</strong>';

				break;
		}
	}

	private static function js() {
		return <<<'JS'
(function(){var f=document.querySelector('.pw-booking');if(!f)return;var P=window.PW_PRICES,out=document.getElementById('pw_price'),note=document.getElementById('pw_note');
function val(n){return f.elements[n].value}
function calc(){var z=val('zone'),s=val('speed'),sp=f.elements.speed;for(var i=0;i<sp.options.length;i++){if(sp.options[i].value==='sameday'){sp.options[i].disabled=(z==='intl');}}
if(z==='intl'&&s==='sameday'){sp.value='express';s='express'}
var p=Math.round(((P.sizes[val('size')][1]+P.zones[z][1])*P.speeds[s][1])/10)*10;out.textContent='J$'+p.toLocaleString('en-JM');out.classList.remove('pw-pop');void out.offsetWidth;out.classList.add('pw-pop')}
['size','zone','speed'].forEach(function(n){f.elements[n].addEventListener('change',calc)});calc();
f.addEventListener('submit',function(e){var ok=true;[].forEach.call(f.querySelectorAll('[required]'),function(el){var bad=!el.value.trim()||(el.type==='email'&&!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(el.value));el.classList.toggle('pw-invalid',bad);if(bad)ok=false});if(!ok){e.preventDefault();var first=f.querySelector('.pw-invalid');if(first)first.focus()}else{f.querySelector('button[type=submit]').textContent='Booking…'}});})();
JS;
	}

	private static function track_js() {
		return <<<'JS'
(function(){var f=document.getElementById('pwTrackForm'),i=document.getElementById('pwTn'),o=document.getElementById('pwTrackOut');if(!f)return;
function esc(s){return String(s).replace(/[&<>"']/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]})}
function show(ref){o.innerHTML='<p>Looking up '+esc(ref)+'…</p>';fetch(window.PW_AJAX+'?action=pw_track&ref='+encodeURIComponent(ref)).then(function(r){return r.json()}).then(function(r){
if(!r.success){o.innerHTML='<div class="pw-card"><p>'+esc(r.data.message)+'</p></div>';return}var d=r.data;
if(d.status==='cancelled'){o.innerHTML='<div class="pw-card"><h3>'+esc(d.ref)+'</h3><p>This booking was cancelled.</p></div>';return}
var cur=d.steps.indexOf(d.labels[d.status]),times={};d.history.forEach(function(h){times[h.label]=h.time});
var h='<div class="pw-card pw-timeline"><h3>'+esc(d.ref)+' <small>'+esc(d.speed)+'</small></h3><ol>';
d.steps.forEach(function(s,k){h+='<li class="'+(k<cur?'done':k===cur?'current':'')+'"><span>'+esc(s)+'</span>'+(times[s]?'<time>'+esc(times[s])+'</time>':'')+'</li>'});o.innerHTML=h+'</ol></div>'}).catch(function(){o.innerHTML='<div class="pw-card"><p>Tracking is unavailable right now. Please try again.</p></div>'})}
f.addEventListener('submit',function(e){e.preventDefault();show(i.value.trim().toUpperCase())});var q=new URLSearchParams(location.search).get('tn');if(q){i.value=q;show(q.toUpperCase())}})();
JS;
	}

	private static function css() {
		return <<<'CSS'
.pw-booking fieldset{border:0;padding:0;margin:0 0 26px}.pw-booking legend{font-family:Poppins,sans-serif;font-weight:700;color:#0E2A47;font-size:1.1rem;margin-bottom:12px}
.pw-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}.pw-grid label{display:flex;flex-direction:column;gap:6px;font-weight:600;font-size:.92rem;color:#1F2937}.pw-span{grid-column:1/-1}
.pw-booking select,.pw-booking input,.pw-booking textarea{width:100%;font:inherit;font-weight:400;background:#fff}.pw-invalid{border-color:#D93025!important;box-shadow:0 0 0 3px rgba(217,48,37,.15)!important}
.pw-hp{position:absolute;left:-9999px}.pw-error{background:#FDECEA;color:#B3261E;border-radius:12px;padding:12px 16px}
.pw-summary{display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;background:#0E2A47;color:#fff;border-radius:16px;padding:18px 22px}
.pw-summary span{display:block;font-size:.85rem;opacity:.8}.pw-summary strong{font-family:Poppins,sans-serif;font-size:2rem;line-height:1.1;display:inline-block}.pw-summary small{display:block;opacity:.75}
.pw-pop{animation:pwpop .35s ease}@keyframes pwpop{0%{transform:scale(1)}40%{transform:scale(1.08)}100%{transform:scale(1)}}
.pw-confirm{text-align:center}.pw-tick{width:64px;height:64px;border-radius:50%;background:#E7F7EE;color:#146C43;font-size:34px;line-height:64px;margin:0 auto 12px}.pw-ref{font-size:1.2rem;color:#15803D}
.pw-timeline ol{list-style:none;margin:16px 0 0;padding:0}.pw-timeline li{position:relative;padding:0 0 18px 34px;color:#6B7785}.pw-timeline li:before{content:"";position:absolute;left:6px;top:4px;width:14px;height:14px;border-radius:50%;background:#D6DEE8}
.pw-timeline li:after{content:"";position:absolute;left:12px;top:20px;width:2px;height:calc(100% - 18px);background:#D6DEE8}.pw-timeline li:last-child:after{display:none}
.pw-timeline li.done,.pw-timeline li.current{color:#0E2A47;font-weight:600}.pw-timeline li.done:before{background:#1E8E3E}.pw-timeline li.current:before{background:#16A34A;box-shadow:0 0 0 5px rgba(22,163,74,.2)}
.pw-timeline time{display:block;font-weight:400;font-size:.85rem;color:#5B6776}.pw-timeline small{font-weight:500;color:#5B6776;font-size:.85rem;margin-left:8px}
.pw-qq{background:rgba(255,255,255,.96);border-radius:24px;padding:28px;box-shadow:0 30px 60px rgba(14,42,71,.18);color:#1F2937}
.pw-qq-row{margin-bottom:18px}.pw-qq-label{display:block;font-weight:600;font-size:.9rem;color:#0E2A47;margin-bottom:10px}
.pw-chips{display:flex;flex-wrap:wrap;gap:8px}
.pw-chip{background:#F1F4F8!important;color:#0E2A47!important;border:1px solid transparent!important;border-radius:999px!important;padding:.55em 1em!important;font-weight:500!important;font-size:.9rem;box-shadow:none!important;cursor:pointer;transition:all .15s!important;transform:none!important}
.pw-chip:hover{border-color:#16A34A!important}
.pw-chip.is-on{background:#0E2A47!important;color:#fff!important}
.pw-chip:disabled{opacity:.35;cursor:not-allowed}
.pw-qq-foot{display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;border-top:1px dashed #D6DEE8;padding-top:18px;margin-top:6px}
.pw-qq-foot span{display:block;font-size:.85rem;color:#5B6776}.pw-qq-foot strong{font-family:Poppins,sans-serif;font-size:2.2rem;color:#0E2A47;line-height:1}
@media(max-width:700px){.pw-grid{grid-template-columns:1fr}}
CSS;
	}
}
Parcelwise_Bookings::init();
