<?php
/**
 * Verify Directions Get directions links after seed.
 * Browser: ?key=spmhs-directions-google-maps-2026-12-07
 */
if (! defined('ABSPATH')) {
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $remote = $_SERVER['REMOTE_ADDR'] ?? '';
    $allowed = str_contains($host, 'localhost')
        || str_contains($host, 'matrix-test.com')
        || in_array($remote, ['127.0.0.1', '::1'], true);
    if (! $allowed || ($_GET['key'] ?? '') !== 'spmhs-directions-google-maps-2026-12-07') {
        http_response_code(403);
        exit;
    }
    require dirname(__DIR__, 4) . '/wp-load.php';
    header('Content-Type: text/plain; charset=utf-8');
}

$post = get_page_by_path('service-users-and-visitors/directions-and-parking') ?: get_post(233);
if (! $post instanceof WP_Post) {
    echo "ERROR: page missing\n";
    exit(1);
}

$rows = get_field('flexible_content_blocks', $post->ID);
$dir = 0;
$goo = 0;
$samples = [];

$walk = static function ($value) use (&$walk, &$dir, &$goo, &$samples): void {
    if (is_string($value)) {
        $dir += substr_count($value, 'maps/dir/');
        $goo += substr_count($value, 'maps.app.goo.gl');
        if (str_contains($value, 'Get directions') || str_contains($value, 'maps/dir/')) {
            if (count($samples) < 8) {
                $samples[] = substr(wp_strip_all_tags($value), 0, 180);
            }
        }
        return;
    }
    if (is_array($value)) {
        foreach ($value as $child) {
            $walk($child);
        }
    }
};

$walk($rows);

$hero_btn = '';
if (is_array($rows)) {
    foreach ($rows as $row) {
        if (($row['acf_fc_layout'] ?? '') === 'hero_with_breadcrumbs') {
            $btn = $row['primary_button'] ?? null;
            $hero_btn = is_array($btn)
                ? (($btn['title'] ?? '') . ' → ' . ($btn['url'] ?? ''))
                : '(none)';
        }
    }
}

echo "page={$post->ID} slug={$post->post_name}\n";
echo "maps_dir_hits={$dir} goo_gl_hits={$goo}\n";
echo "hero_button={$hero_btn}\n";
echo "samples:\n";
foreach ($samples as $sample) {
    echo "- {$sample}\n";
}
