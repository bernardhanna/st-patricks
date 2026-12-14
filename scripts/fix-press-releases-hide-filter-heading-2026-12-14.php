<?php
/**
 * Hide duplicate “Press releases” heading above the filter archive.
 * The blue hero already shows the page title.
 *
 * HTTP: .../scripts/fix-press-releases-hide-filter-heading-2026-12-14.php?key=press-hide-filter-heading
 * CLI:  wp eval-file wp-content/themes/matrix-starter/scripts/fix-press-releases-hide-filter-heading-2026-12-14.php
 */
if (! defined('ABSPATH')) {
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $allowed = str_contains($host, 'localhost') || str_contains($host, 'matrix-test.com');
    if (! $allowed || ($_GET['key'] ?? '') !== 'press-hide-filter-heading') {
        http_response_code(403);
        exit;
    }
    require dirname(__DIR__, 4) . '/wp-load.php';
    header('Content-Type: text/plain; charset=utf-8');
}

$page = get_page_by_path('press-releases');
if (! $page instanceof WP_Post) {
    echo "FAIL press-releases page missing\n";
    exit(1);
}

$rows = get_field('flexible_content_blocks', $page->ID);
if (! is_array($rows) || $rows === []) {
    echo "FAIL no flexible_content_blocks on #{$page->ID}\n";
    exit(1);
}

$changed = 0;
foreach ($rows as $i => $row) {
    if (($row['acf_fc_layout'] ?? '') !== 'blog_filter_archive') {
        continue;
    }
    $before = trim((string) ($row['heading'] ?? ''));
    if ($before === '') {
        echo "OK #{$page->ID} row {$i} heading already empty\n";
        continue;
    }
    $rows[$i]['heading'] = '';
    $changed++;
    echo "OK #{$page->ID} row {$i} cleared heading \"{$before}\"\n";
}

if ($changed > 0) {
    update_field('flexible_content_blocks', $rows, $page->ID);
}

echo "OK done changed={$changed}\n";
echo get_permalink($page) . "\n";
