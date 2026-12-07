<?php
/**
 * Our locations: "See more from our referrals team" → HCP contact numbers.
 * Browser: ?key=locations-referrals-2026-12-07
 */
if (! defined('ABSPATH')) {
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $remote = $_SERVER['REMOTE_ADDR'] ?? '';
    $allowed = str_contains($host, 'localhost')
        || str_contains($host, 'matrix-test.com')
        || in_array($remote, ['127.0.0.1', '::1'], true);
    if (! $allowed || ($_GET['key'] ?? '') !== 'locations-referrals-2026-12-07') {
        http_response_code(403);
        exit;
    }
    require dirname(__DIR__, 4) . '/wp-load.php';
    header('Content-Type: text/plain; charset=utf-8');
}

$page = get_page_by_path('about-us/our-locations');
if (! $page) {
    echo "FAIL — our-locations page missing\n";
    exit;
}
$flexi = get_field('flexible_content_blocks', $page->ID);
if (! is_array($flexi)) {
    echo "FAIL — no flexi\n";
    exit;
}
$target = home_url('/healthcare-professionals/contact-numbers/');
$changed = false;
foreach ($flexi as $i => $row) {
    if (($row['acf_fc_layout'] ?? '') !== 'content') {
        continue;
    }
    $c = (string) ($row['content'] ?? '');
    if (stripos($c, 'See more from our referrals team') === false) {
        continue;
    }
    $new = preg_replace(
        '#(<a[^>]+href=")[^"]+("[^>]*>See more from our referrals team</a>)#i',
        '$1' . esc_url($target) . '$2',
        $c
    );
    if (is_string($new) && $new !== $c) {
        $flexi[$i]['content'] = $new;
        $changed = true;
    }
}
if ($changed) {
    update_field('flexible_content_blocks', $flexi, $page->ID);
    clean_post_cache($page->ID);
    echo "OK — referrals team link → {$target}\n";
} else {
    echo "OK — already pointing at contact-numbers (or link text missing)\n";
}
