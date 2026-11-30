<?php
/**
 * Bake client beds.html into inpatient_bed_vacancies and place it
 * as the first flexi block below the hero on Inpatient Care.
 *
 * HTTP (staging/local):
 *   /wp-content/themes/matrix-starter/scripts/fix-inpatient-care-beds-html.php?key=fix-beds-html
 *
 * CLI:
 *   wp eval-file wp-content/themes/matrix-starter/scripts/fix-inpatient-care-beds-html.php
 */
if (! defined('ABSPATH')) {
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $allowed = str_contains($host, 'localhost') || str_contains($host, 'matrix-test.com');
    if (! $allowed || ($_GET['key'] ?? '') !== 'fix-beds-html') {
        http_response_code(403);
        exit;
    }
    require dirname(__DIR__, 4) . '/wp-load.php';
    header('Content-Type: text/plain; charset=utf-8');
}

$post = get_page_by_path('what-we-offer/inpatient-care')
    ?: get_page_by_path('inpatient-care');

if (! $post instanceof WP_Post) {
    echo "FAIL page not found\n";
    exit(1);
}

$post_id = (int) $post->ID;
$rows = get_field('flexible_content_blocks', $post_id);

if (! is_array($rows)) {
    $rows = [];
}

$block = matrix_inpatient_bed_vacancies_from_beds_html_example();
$existing_index = null;

foreach ($rows as $index => $row) {
    if (is_array($row) && ($row['acf_fc_layout'] ?? '') === 'inpatient_bed_vacancies') {
        $existing_index = (int) $index;
        break;
    }
}

if ($existing_index !== null) {
    array_splice($rows, $existing_index, 1);
}

$insert_at = 0;
foreach ($rows as $index => $row) {
    if (! is_array($row)) {
        continue;
    }
    $layout = (string) ($row['acf_fc_layout'] ?? '');
    if (str_starts_with($layout, 'hero')) {
        $insert_at = (int) $index + 1;
        break;
    }
}

array_splice($rows, $insert_at, 0, [$block]);
update_field('flexible_content_blocks', $rows, $post_id);
clean_post_cache($post_id);

echo "OK inpatient-care #{$post_id}: beds block at index {$insert_at} (after hero)\n";
echo 'adult=34 adolescent=0 updated=(updated 00:00 - 30/11/2026)' . "\n";
