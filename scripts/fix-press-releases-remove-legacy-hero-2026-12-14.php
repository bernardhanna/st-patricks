<?php
/**
 * Remove the legacy white subpage_hero (About us + Latin filler) from /press-releases/.
 * The page already has a blue hero_with_breadcrumbs in flexible_content_blocks.
 *
 * HTTP: .../scripts/fix-press-releases-remove-legacy-hero-2026-12-14.php?key=press-drop-legacy-hero
 * CLI:  wp eval-file wp-content/themes/matrix-starter/scripts/fix-press-releases-remove-legacy-hero-2026-12-14.php
 */
if (! defined('ABSPATH')) {
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $allowed = str_contains($host, 'localhost') || str_contains($host, 'matrix-test.com');
    if (! $allowed || ($_GET['key'] ?? '') !== 'press-drop-legacy-hero') {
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

$page_id = (int) $page->ID;
$hero = get_field('hero_content_blocks', $page_id);
$before = is_array($hero) ? count($hero) : 0;

echo "page #{$page_id}\n";
echo "hero_content_blocks before={$before}\n";

if (is_array($hero)) {
    foreach ($hero as $i => $row) {
        $layout = $row['acf_fc_layout'] ?? '';
        $heading = $row['heading_text'] ?? $row['heading'] ?? '';
        $snip = substr(wp_strip_all_tags((string) ($row['content_text'] ?? $row['intro_text'] ?? $row['content'] ?? '')), 0, 80);
        echo "  #{$i} {$layout} heading={$heading} snip={$snip}\n";
    }
}

update_field('hero_content_blocks', [], $page_id);
clean_post_cache($page_id);

$after = get_field('hero_content_blocks', $page_id);
echo 'hero_content_blocks after=' . (is_array($after) ? count($after) : 'null') . "\n";
echo "OK cleared legacy hero_content_blocks\n";
