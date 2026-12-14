<?php
/**
 * Import Toolkit launch press release + attach named images to matching posts.
 *
 * Assets live in:
 *   scripts/data/press-release-go-live-2026-12-14/
 *
 * HTTP: .../scripts/fix-import-toolkit-press-release-2026-12-14.php?key=import-toolkit-press
 * CLI:  wp eval-file wp-content/themes/matrix-starter/scripts/fix-import-toolkit-press-release-2026-12-14.php
 */
if (! defined('ABSPATH')) {
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $allowed = str_contains($host, 'localhost') || str_contains($host, 'matrix-test.com');
    if (! $allowed || ($_GET['key'] ?? '') !== 'import-toolkit-press') {
        http_response_code(403);
        exit;
    }
    require dirname(__DIR__, 4) . '/wp-load.php';
    header('Content-Type: text/plain; charset=utf-8');
}

require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

$data_dir = trailingslashit(get_template_directory()) . 'scripts/data/press-release-go-live-2026-12-14/';
$out = [];

if (! is_dir($data_dir)) {
    echo "FAIL data dir missing: {$data_dir}\n";
    exit(1);
}

$press_term = get_term_by('slug', 'press-releases', 'category');
if (! $press_term instanceof WP_Term) {
    $created = wp_insert_term('Press releases', 'category', ['slug' => 'press-releases']);
    if (is_wp_error($created)) {
        echo 'FAIL category ' . $created->get_error_message() . "\n";
        exit(1);
    }
    $press_term = get_term((int) $created['term_id'], 'category');
}
$press_term_id = (int) $press_term->term_id;

/**
 * @return int attachment ID or 0
 */
function matrix_import_press_image(string $path, int $parent_post_id, string $title): int
{
    if (! is_readable($path)) {
        return 0;
    }

    $basename = basename($path);
    $existing = get_posts([
        'post_type' => 'attachment',
        'post_status' => 'inherit',
        'posts_per_page' => 1,
        'meta_key' => '_matrix_seed_key',
        'meta_value' => 'press-img-' . md5($basename),
        'fields' => 'ids',
    ]);
    if ($existing !== []) {
        $id = (int) $existing[0];
        if ($parent_post_id > 0) {
            wp_update_post(['ID' => $id, 'post_parent' => $parent_post_id]);
        }
        return $id;
    }

    $tmp = wp_tempnam($basename);
    if (! $tmp || ! copy($path, $tmp)) {
        return 0;
    }

    $file_array = [
        'name' => $basename,
        'tmp_name' => $tmp,
    ];

    $attachment_id = media_handle_sideload($file_array, $parent_post_id, $title);
    if (is_wp_error($attachment_id)) {
        @unlink($tmp);
        return 0;
    }

    $attachment_id = (int) $attachment_id;
    update_post_meta($attachment_id, '_matrix_seed_key', 'press-img-' . md5($basename));
    update_post_meta($attachment_id, '_wp_attachment_image_alt', $title);

    return $attachment_id;
}

/**
 * @return array{title:string,date:string,html:string}|null
 */
function matrix_import_extract_toolkit_docx(string $path): ?array
{
    if (! is_readable($path)) {
        return null;
    }

    $zip = new ZipArchive();
    if ($zip->open($path) !== true) {
        return null;
    }
    $xml = $zip->getFromName('word/document.xml');
    $zip->close();
    if (! is_string($xml) || $xml === '') {
        return null;
    }

    $xml = preg_replace('/<w:tab\b[^>]*\/>/', ' ', $xml) ?? $xml;
    $paragraphs = [];
    if (preg_match_all('/<w:p[\s>][\s\S]*?<\/w:p>/', $xml, $p_matches)) {
        foreach ($p_matches[0] as $p_xml) {
            $parts = [];
            if (preg_match_all('/<w:t[^>]*>(.*?)<\/w:t>/', $p_xml, $t_matches)) {
                foreach ($t_matches[1] as $chunk) {
                    $parts[] = html_entity_decode($chunk, ENT_QUOTES | ENT_XML1, 'UTF-8');
                }
            }
            $line = trim(preg_replace('/\s+/u', ' ', implode('', $parts)) ?? '');
            if ($line !== '') {
                $paragraphs[] = $line;
            }
        }
    }

    if ($paragraphs === []) {
        return null;
    }

    $title = $paragraphs[0];
    $date = '';
    $body_start = 1;
    if (isset($paragraphs[1]) && preg_match('/\b(20\d{2})\b/', $paragraphs[1])) {
        $date = $paragraphs[1];
        $body_start = 2;
    }

    $html_parts = [];
    foreach (array_slice($paragraphs, $body_start) as $line) {
        // Simple bullets that start with common list markers already flattened.
        if (preg_match('/^(One in five|62,275|Over 17,900|More than one|Anxiety, depression)/', $line)) {
            $html_parts[] = '<li>' . esc_html($line) . '</li>';
            continue;
        }
        $html_parts[] = '<p>' . esc_html($line) . '</p>';
    }

    // Wrap consecutive <li> into <ul>.
    $html = implode("\n", $html_parts);
    $html = preg_replace_callback('/(?:<li>.*?<\/li>\n?)+/s', static function ($m) {
        return "<ul>\n" . trim($m[0]) . "\n</ul>\n";
    }, $html) ?? $html;

    return [
        'title' => $title,
        'date' => $date,
        'html' => $html,
    ];
}

function matrix_import_parse_press_date(string $raw): string
{
    $raw = trim(preg_replace('/\s+/', ' ', $raw) ?? '');
    $ts = strtotime($raw);
    if ($ts === false) {
        return '2026-11-24 09:00:00';
    }

    return gmdate('Y-m-d H:i:s', $ts);
}

/**
 * @return WP_Post|null
 */
function matrix_import_find_press_post(string $needle): ?WP_Post
{
    $q = new WP_Query([
        'post_type' => 'post',
        'post_status' => ['publish', 'draft'],
        'posts_per_page' => 10,
        's' => $needle,
    ]);
    foreach ($q->posts as $post) {
        if ($post instanceof WP_Post && stripos($post->post_title, $needle) !== false) {
            return $post;
        }
    }

    return null;
}

// --- 1) Toolkit launch (new) ---
$docx = $data_dir . 'Press-release-Toolkit-launch.docx';
$extracted = matrix_import_extract_toolkit_docx($docx);
if (! is_array($extracted)) {
    echo "FAIL extract toolkit docx\n";
    exit(1);
}

$seed_key = 'press-docx-toolkit-launch-2026-11-24';
$existing = get_posts([
    'post_type' => 'post',
    'post_status' => ['publish', 'draft'],
    'posts_per_page' => 1,
    'meta_key' => '_matrix_seed_key',
    'meta_value' => $seed_key,
    'fields' => 'ids',
]);

$post_date = matrix_import_parse_press_date($extracted['date'] !== '' ? $extracted['date'] : '24 November 2026');
$title = $extracted['title'];
$content = $extracted['html'];

$postarr = [
    'post_title' => $title,
    'post_content' => $content,
    'post_status' => 'publish',
    'post_type' => 'post',
    'post_date' => $post_date,
    'post_date_gmt' => get_gmt_from_date($post_date),
];

$toolkit_id = $existing !== [] ? (int) $existing[0] : 0;
if ($toolkit_id > 0) {
    $postarr['ID'] = $toolkit_id;
    $result = wp_update_post($postarr, true);
} else {
    $result = wp_insert_post($postarr, true);
    $toolkit_id = is_wp_error($result) ? 0 : (int) $result;
}

if (is_wp_error($result) || $toolkit_id < 1) {
    echo 'FAIL upsert toolkit ' . (is_wp_error($result) ? $result->get_error_message() : '') . "\n";
    exit(1);
}

wp_set_post_terms($toolkit_id, [$press_term_id], 'category', false);
update_post_meta($toolkit_id, '_matrix_seed_key', $seed_key);

$toolkit_img = matrix_import_press_image(
    $data_dir . 'toolkit-press-release.png',
    $toolkit_id,
    'Connecting mental health and domestic violence toolkit launch'
);
if ($toolkit_img > 0) {
    set_post_thumbnail($toolkit_id, $toolkit_img);
    $img_html = wp_get_attachment_image($toolkit_img, 'large', false, ['class' => 'alignnone size-large']);
    if ($img_html && ! str_contains(get_post_field('post_content', $toolkit_id), 'wp-image-' . $toolkit_img)) {
        wp_update_post([
            'ID' => $toolkit_id,
            'post_content' => $img_html . "\n\n" . get_post_field('post_content', $toolkit_id),
        ]);
    }
    $out[] = "OK toolkit image #{$toolkit_img}";
} else {
    $out[] = 'FAIL toolkit image';
}

$out[] = "OK toolkit post #{$toolkit_id} " . get_permalink($toolkit_id);

// --- 2) Attach images to matching existing releases ---
$image_map = [
    [
        'file' => 'spmhs-annual-survey-press-release.png',
        'find' => 'annual survey',
        'alt' => 'SPMHS annual survey press release',
    ],
    [
        'file' => 'swifts-legacy-press-release.jpg',
        'find' => 'Swift',
        'alt' => 'Swift’s Legacy press release',
    ],
    [
        'file' => 'young-people-mental-health-survey.jpg',
        'find' => 'scope of mental health difficulties among students',
        'alt' => 'Young people mental health survey press release',
    ],
];

foreach ($image_map as $item) {
    $post = matrix_import_find_press_post($item['find']);
    if (! $post instanceof WP_Post) {
        $out[] = 'FAIL find post for ' . $item['file'] . ' (needle=' . $item['find'] . ')';
        continue;
    }

    $img_id = matrix_import_press_image($data_dir . $item['file'], (int) $post->ID, $item['alt']);
    if ($img_id < 1) {
        $out[] = 'FAIL image ' . $item['file'];
        continue;
    }

    if (! has_post_thumbnail($post->ID)) {
        set_post_thumbnail($post->ID, $img_id);
    }

    $img_html = wp_get_attachment_image($img_id, 'large', false, ['class' => 'alignnone size-large']);
    $body = (string) get_post_field('post_content', $post->ID);
    if ($img_html && ! str_contains($body, 'wp-image-' . $img_id)) {
        wp_update_post([
            'ID' => $post->ID,
            'post_content' => $img_html . "\n\n" . $body,
        ]);
    }

    $out[] = "OK image {$item['file']} -> #{$post->ID} {$post->post_title} (att #{$img_id})";
}

echo implode("\n", $out) . "\n";
