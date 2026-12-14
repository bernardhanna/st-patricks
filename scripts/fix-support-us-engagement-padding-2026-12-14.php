<?php
/**
 * Add top padding above “See our service user engagement groups” on Support us.
 *
 * HTTP: .../scripts/fix-support-us-engagement-padding-2026-12-14.php?key=support-engagement-pad
 * CLI:  wp eval-file wp-content/themes/matrix-starter/scripts/fix-support-us-engagement-padding-2026-12-14.php
 */
if (! defined('ABSPATH')) {
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $allowed = str_contains($host, 'localhost') || str_contains($host, 'matrix-test.com');
    if (! $allowed || ($_GET['key'] ?? '') !== 'support-engagement-pad') {
        http_response_code(403);
        exit;
    }
    require dirname(__DIR__, 4) . '/wp-load.php';
    header('Content-Type: text/plain; charset=utf-8');
}

$page = get_page_by_path('about-us/support-us');
if (! $page instanceof WP_Post) {
    echo "FAIL support-us page missing\n";
    exit(1);
}

$rows = get_field('flexible_content_blocks', $page->ID);
if (! is_array($rows)) {
    echo "FAIL no flexi\n";
    exit(1);
}

$changed = false;
foreach ($rows as $index => $row) {
    if (($row['acf_fc_layout'] ?? '') !== 'about_links_grid') {
        continue;
    }
    $heading = (string) ($row['heading_text'] ?? $row['heading'] ?? '');
    if (stripos($heading, 'service user engagement') === false) {
        continue;
    }

    echo "before #{$index} vp=" . ($row['vertical_padding'] ?? '') . ' pad=' . wp_json_encode($row['padding_settings'] ?? null) . "\n";

    // Integer rem only (Tailwind safelist). Restore top space after previous no_top.
    $rows[$index]['vertical_padding'] = 'custom';
    $rows[$index]['padding_settings'] = [
        ['screen_size' => 'mob', 'padding_top' => '3', 'padding_bottom' => '2'],
        ['screen_size' => 'lg', 'padding_top' => '4', 'padding_bottom' => '2'],
    ];
    $changed = true;

    echo "after #{$index} vp=custom pad=" . wp_json_encode($rows[$index]['padding_settings']) . "\n";
}

if (! $changed) {
    echo "FAIL block not found\n";
    exit(1);
}

update_field('flexible_content_blocks', $rows, $page->ID);
clean_post_cache($page->ID);
echo "OK updated support-us #{$page->ID}\n";
