<?php
/**
 * Add Physical Health Monitoring section to Outpatient Care – Dean Clinics
 * so SMS hash #Physical_Health_Monitoring lands after legacy path redirects.
 *
 * HTTP (staging/local):
 *   /wp-content/themes/matrix-starter/scripts/fix-dean-phm-sms-anchor.php?key=fix-dean-phm
 *
 * CLI:
 *   wp eval-file wp-content/themes/matrix-starter/scripts/fix-dean-phm-sms-anchor.php
 */
if (! defined('ABSPATH')) {
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $allowed = str_contains($host, 'localhost') || str_contains($host, 'matrix-test.com');
    if (! $allowed || ($_GET['key'] ?? '') !== 'fix-dean-phm') {
        http_response_code(403);
        exit;
    }
    require dirname(__DIR__, 4) . '/wp-load.php';
    header('Content-Type: text/plain; charset=utf-8');
}

require_once get_template_directory() . '/scripts/lib/page-seed-conventions.php';
require_once get_template_directory() . '/scripts/lib/outpatient-clinics-seed.php';

$post = get_page_by_path('what-we-offer/outpatient-care-dean-clinics');

if (! $post instanceof WP_Post) {
    echo "FAIL page not found\n";
    exit(1);
}

$post_id = (int) $post->ID;
$rows = get_field('flexible_content_blocks', $post_id);

if (! is_array($rows) || $rows === []) {
    echo "FAIL no flexi rows on #{$post_id}\n";
    exit(1);
}

$phm_heading = 'Physical Health Monitoring service';

foreach ($rows as $row) {
    if (! is_array($row)) {
        continue;
    }
    $heading = trim(wp_strip_all_tags((string) ($row['heading'] ?? '')));
    if (strcasecmp($heading, $phm_heading) === 0
        || strcasecmp($heading, 'Physical Health Monitoring Service') === 0) {
        echo "OK already present on #{$post_id}\n";
        exit(0);
    }
}

$block = matrix_seed_outpatient_content_block(
    $phm_heading,
    '<p>The Physical Health Monitoring Service is designed to support Dean Clinic service users in maintaining and optimising their physical health while receiving psychiatric treatment. Certain medications prescribed by psychiatrists may have an impact on physical health. This service provides regular monitoring and guidance to help identify, manage, and reduce potential side effects, thereby promoting overall wellbeing.</p>'
    . '<p><strong>Referral Process:</strong> Referral to the Physical Health Monitoring Service is made by your treating team within SPMHS. Direct self-referral or referral from external services is not available.</p>'
    . '<p><strong>Location:</strong> St Patrick\'s University Hospital, Dublin 8. Dean Clinic Room 8.</p>'
    . '<p><strong>Service Limitations:</strong> The Physical Health Monitoring Service does not replace your General Practitioner (GP) and is not a primary care service.</p>',
    'white'
);

$insert_at = count($rows);
foreach ($rows as $index => $row) {
    if (! is_array($row)) {
        continue;
    }
    $heading = trim(wp_strip_all_tags((string) ($row['heading'] ?? '')));
    if (strcasecmp($heading, 'FAQs') === 0
        || strcasecmp($heading, 'Frequently asked questions') === 0) {
        $insert_at = (int) $index;
        break;
    }
}

array_splice($rows, $insert_at, 0, [$block]);
update_field('flexible_content_blocks', $rows, $post_id);
clean_post_cache($post_id);

echo "OK inserted PHM content at index {$insert_at} on #{$post_id}\n";
echo 'section_id=' . matrix_flexi_heading_section_id($phm_heading) . "\n";
