<?php
/**
 * Tighten space below referral_action_cards and above the inpatient/adolescent
 * services video_showcase on the HCP refer pages (beds block sits between).
 *
 * HTTP: .../scripts/fix-refer-inpatient-padding-tighten-2026-12-11.php?key=fix-refer-pad
 * CLI:  wp eval-file wp-content/themes/matrix-starter/scripts/fix-refer-inpatient-padding-tighten-2026-12-11.php
 */
if (! defined('ABSPATH')) {
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $allowed = str_contains($host, 'localhost') || str_contains($host, 'matrix-test.com');
    if (! $allowed || ($_GET['key'] ?? '') !== 'fix-refer-pad') {
        http_response_code(403);
        exit;
    }
    require dirname(__DIR__, 4) . '/wp-load.php';
    header('Content-Type: text/plain; charset=utf-8');
}

// Integer rem only — Tailwind safelist does not include decimal rem utilities,
// so values like 2.5 / 3.75 compile to no CSS and sections look flush.
$compact_bottom = [
    ['screen_size' => 'mob', 'padding_top' => '3', 'padding_bottom' => '2'],
    ['screen_size' => 'lg', 'padding_top' => '5', 'padding_bottom' => '3'],
];

// Gap above the services heading = beds bottom + video top. Keep beds top,
// cut the junction (beds bottom + video top) so the change is visible.
$beds_compact = [
    ['screen_size' => 'mob', 'padding_top' => '3', 'padding_bottom' => '1'],
    ['screen_size' => 'lg', 'padding_top' => '4', 'padding_bottom' => '1'],
];

$video_compact_top = [
    ['screen_size' => 'mob', 'padding_top' => '2', 'padding_bottom' => '3'],
    ['screen_size' => 'lg', 'padding_top' => '2', 'padding_bottom' => '6'],
];

$targets = [
    [
        'label' => 'adult',
        'paths' => ['healthcare-professionals/refer-an-adult-for-inpatient-care'],
    ],
    [
        'label' => 'adolescent',
        'paths' => [
            'healthcare-professionals/refer-an-adolescent',
            'healthcare-professionals/refer-an-adolescent-for-inpatient-care',
        ],
    ],
];

foreach ($targets as $target) {
    $post = null;
    foreach ($target['paths'] as $path) {
        $candidate = get_page_by_path($path);
        if ($candidate instanceof WP_Post) {
            $post = $candidate;
            break;
        }
    }

    if (! $post instanceof WP_Post) {
        echo 'FAIL ' . $target['label'] . ": page not found\n";
        continue;
    }

    $post_id = (int) $post->ID;
    $rows = get_field('flexible_content_blocks', $post_id);
    if (! is_array($rows)) {
        echo "FAIL #{$post_id}: no flexi\n";
        continue;
    }

    $changed = [];
    foreach ($rows as $index => $row) {
        if (! is_array($row)) {
            continue;
        }
        $layout = (string) ($row['acf_fc_layout'] ?? '');

        if ($layout === 'referral_action_cards') {
            $rows[$index]['vertical_padding'] = 'custom';
            $rows[$index]['padding_settings'] = $compact_bottom;
            $changed[] = "cards@{$index}";
            continue;
        }

        if ($layout === 'inpatient_bed_vacancies') {
            $rows[$index]['vertical_padding'] = 'custom';
            $rows[$index]['padding_settings'] = $beds_compact;
            $changed[] = "beds@{$index}";
            continue;
        }

        if ($layout === 'video_showcase') {
            $rows[$index]['vertical_padding'] = 'custom';
            $rows[$index]['padding_settings'] = $video_compact_top;
            $changed[] = "video@{$index}";
        }
    }

    update_field('flexible_content_blocks', $rows, $post_id);
    clean_post_cache($post_id);
    echo 'OK ' . $target['label'] . " #{$post_id}: " . implode(', ', $changed) . "\n";
}
