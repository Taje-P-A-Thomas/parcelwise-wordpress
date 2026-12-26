<?php
/**
 * Plugin Name: Parcelwise A+ pass
 * Description: Sample tracking numbers that work (PW-10231 delivered, PW-10234 out for delivery) and no dead social links. Built by Taje Thomas.
 * Version: 1.0.0
 * Author: Taje Thomas
 */
if (!defined('ABSPATH')) { exit; }
/* ---- Shared A+ helpers (Taje Thomas portfolio) ---- */
if (!function_exists('taje_aplus_buffer')) {
  // Page-level text fixes run on the finished HTML, so they reach content, menus and template parts alike.
  function taje_aplus_buffer($html) {
    if (stripos($html, '<html') === false) { return $html; }
    // Footer social links that point at nothing (bare instagram.com, tiktok.com home): drop the list item.
    $html = preg_replace('#<li\b[^>]*>\s*<a\b[^>]*href="https?://(?:www\.)?(?:instagram\.com/+|tiktok\.com/\?lang=en|facebook\.com/?)"[^>]*>.*?</a>\s*</li>#is', '', $html);
    $map = apply_filters('taje_aplus_strtr', array());
    if ($map) { $html = strtr($html, $map); }
    foreach ((array) apply_filters('taje_aplus_regex', array()) as $re => $rep) { $html = preg_replace($re, $rep, $html); }
    return $html;
  }
  add_action('template_redirect', function () {
    if (is_admin() || wp_doing_ajax() || is_feed() || (defined('REST_REQUEST') && REST_REQUEST) || isset($_GET['taje_polish_report'])) { return; }
    ob_start('taje_aplus_buffer');
  }, 1);
  // Jamaican dollars read as J$ with no cents, the way local shops price.
  function taje_aplus_jmd() {
    add_filter('woocommerce_currency_symbol', function ($s, $c) { return $c === 'JMD' ? 'J$' : $s; }, 20, 2);
    add_filter('wc_get_price_decimals', function ($d) { return function_exists('get_woocommerce_currency') && get_woocommerce_currency() === 'JMD' ? 0 : $d; }, 20);
    add_filter('woocommerce_price_format', function ($f) { return function_exists('get_woocommerce_currency') && get_woocommerce_currency() === 'JMD' ? '%1$s%2$s' : $f; }, 20);
  }
  // One-time jobs, logged in an option so ?taje_polish_report=1 shows they ran.
  function taje_aplus_once($key, $fn) {
    add_action('init', function () use ($key, $fn) {
      if (get_option($key)) { return; }
      if (!add_option($key, 'running', '', 'no')) { return; }
      $log = call_user_func($fn);
      update_option($key, is_string($log) ? $log : wp_json_encode($log), false);
    }, 40);
  }
}

/* ---- Sample bookings, so the reference shown on the home page tracks ---- */
taje_aplus_once('taje_pw_samples_v1', function () {
  if (!post_type_exists('pw_booking')) { return 'no booking type'; }
  $now = current_time('timestamp');
  $at = function ($h) use ($now) { return date('Y-m-d H:i:s', $now - $h * HOUR_IN_SECONDS); };
  $samples = array(
    array('PW-10231', 'Sample customer (Portmore)', 'delivered', 'express', 'small', 'near',
      array(array('received', $at(30)), array('picked_up', $at(28)), array('at_hub', $at(26)), array('out', $at(6)), array('delivered', $at(3)))),
    array('PW-10234', 'Sample customer (Montego Bay)', 'out', 'standard', 'medium', 'island',
      array(array('received', $at(50)), array('picked_up', $at(46)), array('at_hub', $at(20)), array('out', $at(2)))),
  );
  $log = array();
  foreach ($samples as $s) {
    list($ref, $name, $status, $speed, $size, $zone, $hist) = $s;
    $have = get_posts(array('post_type' => 'pw_booking', 'post_status' => 'any', 'numberposts' => 1, 'meta_key' => 'ref', 'meta_value' => $ref, 'fields' => 'ids'));
    $id = $have ? (int) $have[0] : wp_insert_post(array('post_type' => 'pw_booking', 'post_status' => 'publish', 'post_title' => $ref . ' · ' . $name));
    if (is_wp_error($id) || !$id) { $log[] = $ref . ':fail'; continue; }
    wp_update_post(array('ID' => $id, 'post_status' => 'publish'));
    $meta = array('ref' => $ref, 'name' => $name, 'status' => $status, 'speed' => $speed, 'size' => $size, 'zone' => $zone,
      'pickup' => 'Sample pickup address, Kingston', 'dropoff' => 'Sample delivery address', 'phone' => '(555) 010-0123',
      'email' => 'sample@parcelwise.example', 'history' => $hist, 'price' => ($ref === 'PW-10231' ? 2100 : 2500));
    foreach ($meta as $k => $v) { update_post_meta($id, $k, $v); }
    $log[] = $ref . ':' . $id;
  }
  return implode(' | ', $log);
});
