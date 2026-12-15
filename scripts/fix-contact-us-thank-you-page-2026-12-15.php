<?php
/**
 * Create /contact-us/thank-you/ from Drive Contact us_Thank you.docx content.
 *
 * HTTP: .../scripts/fix-contact-us-thank-you-page-2026-12-15.php?key=contact-thank-you
 * CLI:  wp eval-file wp-content/themes/matrix-starter/scripts/fix-contact-us-thank-you-page-2026-12-15.php
 */
if (! defined('ABSPATH')) {
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $allowed = str_contains($host, 'localhost') || str_contains($host, 'matrix-test.com');
    if (! $allowed || ($_GET['key'] ?? '') !== 'contact-thank-you') {
        http_response_code(403);
        exit;
    }
    require dirname(__DIR__, 4) . '/wp-load.php';
    header('Content-Type: text/plain; charset=utf-8');
}

require_once get_template_directory() . '/scripts/lib/orlaith-page-helpers.php';

$parent = get_page_by_path('contact-us');
if (! $parent instanceof WP_Post) {
    echo "FAIL contact-us parent missing\n";
    exit(1);
}

$existing = get_page_by_path('contact-us/thank-you');
$seed_key = 'contact-us-thank-you-2026-12-15';

$p = static function (string $html): string {
    return '<p>' . $html . '</p>';
};
$a = static function (string $url, string $label): string {
    return '<a href="' . esc_url($url) . '">' . esc_html($label) . '</a>';
};

$contact_url = (string) get_permalink($parent);
$switchboard = $a('tel:012493200', '01 249 3200');

$hero_intro = $p('Thank you for getting in touch with St Patrick’s Mental Health Services. Your enquiry has been received and will be reviewed by the appropriate team. We will respond as soon as possible. If your query is urgent, please contact our main switchboard on '
    . $switchboard
    . '.');

$hero = matrix_orlaith_hero_row('Thank you for contacting us', $hero_intro, 0);
$hero['current_crumb_label'] = 'Thank you';
$hero['primary_button'] = matrix_orlaith_button('Back to Contact us', $contact_url);

$postarr = [
    'post_title' => 'Thank you',
    'post_name' => 'thank-you',
    'post_status' => 'publish',
    'post_type' => 'page',
    'post_parent' => (int) $parent->ID,
    'post_content' => '',
];

if ($existing instanceof WP_Post) {
    $postarr['ID'] = (int) $existing->ID;
    $result = wp_update_post($postarr, true);
    $post_id = is_wp_error($result) ? 0 : (int) $existing->ID;
    $action = 'updated';
} else {
    $result = wp_insert_post($postarr, true);
    $post_id = is_wp_error($result) ? 0 : (int) $result;
    $action = 'created';
}

if ($post_id < 1) {
    echo 'FAIL upsert ' . (is_wp_error($result) ? $result->get_error_message() : '') . "\n";
    exit(1);
}

update_field('flexible_content_blocks', [$hero], $post_id);
update_post_meta($post_id, '_matrix_seed_key', $seed_key);
matrix_orlaith_set_seo(
    $post_id,
    "Thank you for contacting us | St Patrick's Mental Health Services",
    "Thank you for contacting St Patrick's Mental Health Services. A member of our team will review your enquiry and respond as soon as possible."
);

echo "OK {$action} contact thank-you #{$post_id}\n";
echo get_permalink($post_id) . "\n";
