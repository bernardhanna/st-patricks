<?php
if (! defined('ABSPATH')) {
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $allowed = str_contains($host, 'localhost') || str_contains($host, 'matrix-test.com');
    if (! $allowed || ($_GET['key'] ?? '') !== 'probe-press-banners') {
        http_response_code(403);
        exit;
    }
    require dirname(__DIR__, 4) . '/wp-load.php';
    header('Content-Type: text/plain; charset=utf-8');
}

$p = get_page_by_path('press-releases')
    ?: get_page_by_path('about-us/press-releases')
    ?: get_page_by_path('about-us/media-queries/press-releases');

if (! $p) {
    echo "MISS\n";
    exit;
}

echo "#{$p->ID} {$p->post_name} " . get_permalink($p) . "\n";
echo "content_len=" . strlen($p->post_content) . "\n";
echo "content_snip=" . substr(wp_strip_all_tags($p->post_content), 0, 300) . "\n";

foreach (get_field('flexible_content_blocks', $p->ID) ?: [] as $i => $row) {
    $l = $row['acf_fc_layout'] ?? '';
    echo "==== #$i $l\n";
    foreach ($row as $k => $v) {
        if ($k === 'acf_fc_layout') continue;
        if (is_array($v) || is_object($v)) {
            $s = wp_strip_all_tags(wp_json_encode($v));
            if (strlen($s) > 220) $s = substr($s, 0, 220) . '…';
            if (trim($s) === '' || $s === '[]' || $s === 'null' || $s === 'false') continue;
            echo "  $k=$s\n";
            continue;
        }
        $s = trim(wp_strip_all_tags((string) $v));
        if ($s === '') continue;
        if (strlen($s) > 220) $s = substr($s, 0, 220) . '…';
        echo "  $k=$s\n";
    }
}
