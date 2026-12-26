<?php
/**
 * Plugin Name: Parcelwise portfolio polish
 * Description: A search description and a concept-site label. Built by Taje Thomas.
 * Version: 1.0.0
 * Author: Taje Thomas
 */
if (!defined('ABSPATH')) { exit; }
define('TAJE_SITE_DESC', 'Parcelwise: same-day courier and parcel delivery across Jamaica, with instant quotes in J$ and live parcel tracking. A concept site by Taje Thomas.');
define('TAJE_SITE_IMG', '');

/* ---- Shared portfolio polish: search description + concept label ---- */
if (!function_exists('taje_polish_meta')) {
  function taje_polish_desc() {
    $d = TAJE_SITE_DESC;
    if (is_singular() && !is_front_page()) {
      $p = get_queried_object();
      $t = '';
      if ($p && !empty($p->post_excerpt)) { $t = $p->post_excerpt; }
      elseif ($p && !empty($p->post_content)) { $t = $p->post_content; }
      $t = trim(preg_replace('/\s+/', ' ', wp_strip_all_tags(strip_shortcodes($t))));
      if (strlen($t) > 60) { $d = wp_html_excerpt($t, 155, '…'); }
    }
    return $d;
  }
  function taje_polish_meta() {
    if (is_admin()) { return; }
    $d = esc_attr(taje_polish_desc());
    $title = esc_attr(wp_get_document_title());
    echo "\n<meta name=\"description\" content=\"{$d}\">\n";
    echo "<meta property=\"og:title\" content=\"{$title}\">\n<meta property=\"og:description\" content=\"{$d}\">\n";
    echo '<meta property="og:type" content="website">' . "\n" . '<meta property="og:site_name" content="' . esc_attr(get_bloginfo('name')) . "\">\n";
    if (TAJE_SITE_IMG) { echo '<meta property="og:image" content="' . esc_url(home_url(TAJE_SITE_IMG)) . "\">\n<meta name=\"twitter:card\" content=\"summary_large_image\">\n"; }
  }
  add_action('wp_head', 'taje_polish_meta', 1);

  function taje_polish_label() {
    if (is_admin()) { return; }
    echo '<div class="taje-concept-note" role="note"><span>Concept site</span> designed and built by Taje Thomas as a portfolio piece. Names, prices and orders are samples; nothing here is a real business or takes real payments.</div>';
    echo '<style>.taje-concept-note{background:#14141a;color:#ececf1;font:500 13px/1.5 system-ui,-apple-system,"Segoe UI",sans-serif;text-align:center;padding:12px 16px;margin:0}.taje-concept-note span{display:inline-block;background:#ececf1;color:#14141a;font-weight:700;letter-spacing:.04em;text-transform:uppercase;font-size:11px;padding:2px 8px;border-radius:999px;margin-right:6px}</style>';
    // Dropdown parents that link to "#": point them at their first sub-page so tapping them goes somewhere.
    echo '<script>document.querySelectorAll(\'li.menu-item-has-children > a[href="#"]\').forEach(function(a){var s=a.parentNode.querySelector(".sub-menu a[href]:not([href=\\"#\\"])");if(s){a.setAttribute("href",s.getAttribute("href"));}});</script>';
  }
  add_action('wp_footer', 'taje_polish_label', 99);

  // Status of the one-time clean-ups (counts only), for checking the changes went through.
  add_action('template_redirect', function () {
    if (!isset($_GET['taje_polish_report'])) { return; }
    global $wpdb;
    $rows = $wpdb->get_results("SELECT option_name, option_value FROM {$wpdb->options} WHERE option_name LIKE 'taje\\_%\\_v1'", ARRAY_A);
    wp_send_json(['site' => get_bloginfo('name'), 'polish' => '1.0.0', 'runs' => $rows]);
  });
}
