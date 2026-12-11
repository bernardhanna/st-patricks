<?php

/**
 * Replace blurry Outcomes Report 2024 featured image with a sharp cover crop.
 *
 * Local:  wp eval-file wp-content/themes/matrix-starter/scripts/fix-spmhs-outcomes-report-image-2026-12-11.php
 * Staging: .../scripts/fix-spmhs-outcomes-report-image-2026-12-11.php?key=outcomes-image-2026-12-11
 */

if (! defined('ABSPATH')) {
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $remote = $_SERVER['REMOTE_ADDR'] ?? '';
    $allowed = str_contains($host, 'localhost')
        || str_contains($host, 'matrix-test.com')
        || in_array($remote, ['127.0.0.1', '::1'], true);

    if (! $allowed || ($_GET['key'] ?? '') !== 'outcomes-image-2026-12-11') {
        http_response_code(403);
        exit;
    }

    require dirname(__DIR__, 4) . '/wp-load.php';
    header('Content-Type: text/plain; charset=utf-8');
}

$out = [];

$posts = get_posts([
    'name' => 'outcomes-report-2024',
    'post_type' => 'post',
    'post_status' => ['publish', 'draft'],
    'posts_per_page' => 1,
]);

if ($posts === []) {
    $posts = get_posts([
        'post_type' => 'post',
        'post_status' => 'publish',
        'posts_per_page' => 5,
        's' => 'Outcomes report 2024',
    ]);
}

$post = null;
foreach ($posts as $candidate) {
    if ($candidate instanceof WP_Post && stripos($candidate->post_name, 'outcomes-report-2024') !== false) {
        $post = $candidate;
        break;
    }
    if ($candidate instanceof WP_Post && stripos($candidate->post_title, 'Outcomes report 2024') !== false) {
        $post = $candidate;
        break;
    }
}

if (! $post instanceof WP_Post) {
    echo "FAIL outcomes-report-2024 post not found\n";
    exit;
}

$out[] = "OK post #{$post->ID} {$post->post_title}";

$source = get_template_directory() . '/assets/images/outcomes-report-2024-cover.png';
if (! is_readable($source)) {
    echo "FAIL cover asset missing: {$source}\n";
    exit;
}

$seed_key = 'outcomes-report-2024-cover-2026-12-11';
$existing = get_posts([
    'post_type' => 'attachment',
    'post_status' => 'inherit',
    'posts_per_page' => 1,
    'meta_key' => '_matrix_seed_key',
    'meta_value' => $seed_key,
    'fields' => 'ids',
]);

$attachment_id = $existing !== [] ? (int) $existing[0] : 0;

if ($attachment_id < 1) {
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';

    $upload = wp_upload_bits(
        'outcomes-report-2024-cover.png',
        null,
        (string) file_get_contents($source)
    );

    if (! empty($upload['error'])) {
        echo 'FAIL upload ' . $upload['error'] . "\n";
        exit;
    }

    $attachment_id = wp_insert_attachment([
        'post_mime_type' => 'image/png',
        'post_title' => 'Outcomes Report 2024 cover',
        'post_content' => '',
        'post_status' => 'inherit',
    ], $upload['file'], $post->ID);

    if (is_wp_error($attachment_id) || (int) $attachment_id < 1) {
        echo "FAIL attachment create\n";
        exit;
    }

    $meta = wp_generate_attachment_metadata((int) $attachment_id, $upload['file']);
    wp_update_attachment_metadata((int) $attachment_id, $meta);
    update_post_meta((int) $attachment_id, '_matrix_seed_key', $seed_key);
    update_post_meta((int) $attachment_id, '_wp_attachment_image_alt', 'Outcomes Report 2024');
    $out[] = "OK created attachment #{$attachment_id}";
} else {
    $out[] = "OK reuse attachment #{$attachment_id}";
}

set_post_thumbnail($post->ID, (int) $attachment_id);

$src = wp_get_attachment_image_src((int) $attachment_id, 'full');
$out[] = 'OK featured=' . ((int) get_post_thumbnail_id($post->ID)) . ' full=' . ($src[1] ?? '?') . 'x' . ($src[2] ?? '?');

echo implode("\n", $out) . "\nOK\n";
