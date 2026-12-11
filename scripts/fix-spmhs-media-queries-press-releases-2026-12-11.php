<?php

/**
 * Media queries / press releases snag closeout (11 Dec 2026).
 *
 * - Import the five Word press materials as on-page Press releases posts
 * - Rebuild /press-releases/ as a news-style blog_filter_archive
 * - Point Media queries “View all” at that archive; show more teaser cards
 *
 * Local:  wp eval-file wp-content/themes/matrix-starter/scripts/fix-spmhs-media-queries-press-releases-2026-12-11.php
 * Staging: .../scripts/fix-spmhs-media-queries-press-releases-2026-12-11.php?key=media-press-2026-12-11
 */

if (! defined('ABSPATH')) {
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $remote = $_SERVER['REMOTE_ADDR'] ?? '';
    $allowed = str_contains($host, 'localhost')
        || str_contains($host, 'matrix-test.com')
        || in_array($remote, ['127.0.0.1', '::1'], true);

    if (! $allowed || ($_GET['key'] ?? '') !== 'media-press-2026-12-11') {
        http_response_code(403);
        exit;
    }

    require dirname(__DIR__, 4) . '/wp-load.php';
    header('Content-Type: text/plain; charset=utf-8');
}

$out = [];

$press_term = get_term_by('slug', 'press-releases', 'category');
if (! $press_term instanceof WP_Term) {
    $created = wp_insert_term('Press releases', 'category', ['slug' => 'press-releases']);
    if (is_wp_error($created)) {
        echo "FAIL could not ensure press-releases category\n";
        exit;
    }
    $press_term = get_term((int) $created['term_id'], 'category');
}
$press_term_id = (int) $press_term->term_id;
$out[] = "OK press-releases term #{$press_term_id}";

/**
 * @return array{title:string,date:string,html:string}|null
 */
function matrix_spmhs_extract_press_docx(string $path): ?array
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
        $html_parts[] = '<p>' . esc_html($line) . '</p>';
    }

    return [
        'title' => $title,
        'date' => $date,
        'html' => implode("\n", $html_parts),
    ];
}

function matrix_spmhs_parse_press_date(string $raw): string
{
    $raw = trim(preg_replace('/\s+/', ' ', $raw) ?? '');
    $raw = preg_replace('/\s*\|\s*.*$/', '', $raw) ?? $raw;

    if (preg_match('/^([A-Za-z]+)\s+(\d{4})$/', $raw, $m)) {
        $raw = '1 ' . $m[1] . ' ' . $m[2];
    }

    $ts = strtotime($raw);
    if ($ts === false) {
        return current_time('mysql');
    }

    return gmdate('Y-m-d H:i:s', $ts);
}

$uploads = wp_upload_dir();
$docx_dir = trailingslashit($uploads['basedir']) . '2026/06/';

$docx_map = [
    [
        'file' => 'Annual-Attitudes-to-Mental-Health-and-Stigma-Survey-findings.docx',
        'seed_key' => 'press-docx-annual-attitudes-2026',
        'fallback_title' => 'Annual Attitudes to Mental Health and Stigma Survey findings',
    ],
    [
        'file' => 'International-study-on-clozapine-usage.docx',
        'seed_key' => 'press-docx-clozapine-2026',
        'fallback_title' => 'International study on clozapine usage',
        'prefer_title_contains' => 'clozapine usage',
    ],
    [
        'file' => 'Ireland_s-first-mental-health-hospital-celebrates-280th-anniversary.docx',
        'seed_key' => 'press-docx-280th-anniversary-2026',
        'fallback_title' => 'Ireland’s first mental health hospital celebrates 280th anniversary',
    ],
    [
        'file' => 'St-Patrick_s-Mental-Health-Service-and-UCD-partnership.docx',
        'seed_key' => 'press-docx-ucd-partnership-2026',
        'fallback_title' => 'St Patrick’s Mental Health Service and UCD partnership',
        'prefer_title_contains' => 'clinical psychology training placements',
    ],
    [
        'file' => 'Survey-of-school-guidance-counsellors.docx',
        'seed_key' => 'press-docx-guidance-counsellors-2026',
        'fallback_title' => 'Survey of school guidance counsellors',
    ],
];

foreach ($docx_map as $item) {
    $path = $docx_dir . $item['file'];
    $extracted = matrix_spmhs_extract_press_docx($path);

    if (! is_array($extracted) || $extracted['html'] === '') {
        $out[] = 'FAIL extract ' . $item['file'];
        continue;
    }

    $title = $extracted['title'] !== '' ? $extracted['title'] : $item['fallback_title'];
    $post_date = matrix_spmhs_parse_press_date($extracted['date']);
    $post_id = 0;

    $existing = get_posts([
        'post_type' => 'post',
        'post_status' => ['publish', 'draft'],
        'posts_per_page' => 1,
        'meta_key' => '_matrix_seed_key',
        'meta_value' => $item['seed_key'],
        'fields' => 'ids',
    ]);

    if ($existing !== []) {
        $post_id = (int) $existing[0];
    } elseif (! empty($item['prefer_title_contains'])) {
        $needle = (string) $item['prefer_title_contains'];
        $candidates = get_posts([
            'post_type' => 'post',
            'post_status' => 'publish',
            'posts_per_page' => 5,
            's' => $needle,
        ]);
        foreach ($candidates as $candidate) {
            if ($candidate instanceof WP_Post && stripos($candidate->post_title, $needle) !== false) {
                $post_id = (int) $candidate->ID;
                break;
            }
        }
    }

    $postarr = [
        'post_title' => $title,
        'post_content' => $extracted['html'],
        'post_status' => 'publish',
        'post_type' => 'post',
        'post_date' => $post_date,
        'post_date_gmt' => get_gmt_from_date($post_date),
    ];

    if ($post_id > 0) {
        $postarr['ID'] = $post_id;
        $result = wp_update_post($postarr, true);
    } else {
        $result = wp_insert_post($postarr, true);
        $post_id = is_wp_error($result) ? 0 : (int) $result;
    }

    if (is_wp_error($result) || $post_id < 1) {
        $out[] = 'FAIL upsert ' . $item['file'] . ' ' . (is_wp_error($result) ? $result->get_error_message() : '');
        continue;
    }

    wp_set_post_terms($post_id, [$press_term_id], 'category', true);
    update_post_meta($post_id, '_matrix_seed_key', $item['seed_key']);
    $out[] = "OK press post #{$post_id} [{$title}]";
}

$press_page = get_page_by_path('press-releases');
if (! $press_page) {
    $out[] = 'FAIL press-releases page missing';
} else {
    $press_page_id = (int) $press_page->ID;
    $hero = get_field('hero_content_blocks', $press_page_id);
    if (! is_array($hero) || $hero === []) {
        $hero = [[
            'acf_fc_layout' => 'subpage_hero',
            'heading_tag' => 'h1',
            'heading_text' => 'Press releases',
            'intro_text' => '',
        ]];
    }

    $flexi = [
        [
            'acf_fc_layout' => 'hero_with_breadcrumbs',
            'heading_tag' => 'h1',
            'heading' => 'Press releases',
            'current_crumb_label' => 'Press releases',
        ],
        [
            'acf_fc_layout' => 'blog_filter_archive',
            'heading_tag' => 'h2',
            'heading' => 'Press releases',
            'filter_label' => 'Filter by:',
            'search_placeholder' => 'Search press releases',
            'search_button_label' => 'Search',
            'posts_per_page' => 12,
            'allowed_categories' => [$press_term_id],
            'empty_state_message' => 'No press releases are available yet.',
            'background_color' => '#FFFFFF',
            'filter_label_color' => '#08284B',
            'chip_text_color' => '#08284B',
            'chip_border_color' => '#08284B',
            'active_chip_background_color' => '#80CCD9',
            'active_chip_text_color' => '#08284B',
            'search_input_text_color' => '#08284B',
            'search_input_border_color' => '#E2E8F0',
            'search_button_background_color' => '#08284B',
            'search_button_text_color' => '#FFFFFF',
            'card_background_color' => '#F1F8F9',
            'card_title_color' => '#1E244B',
            'card_meta_color' => '#1E244B',
            'card_excerpt_color' => '#1E244B',
            'vertical_padding' => 'default',
        ],
    ];

    update_field('hero_content_blocks', $hero, $press_page_id);
    update_field('flexible_content_blocks', $flexi, $press_page_id);
    update_post_meta($press_page_id, '_matrix_seed_key', 'press-releases-archive-2026-12-11');
    $out[] = "OK rebuilt press-releases page #{$press_page_id}";
}

$media_page = get_page_by_path('about-us/media-queries');
if (! $media_page) {
    $out[] = 'FAIL media-queries page missing';
} else {
    $media_id = (int) $media_page->ID;
    $flexi = get_field('flexible_content_blocks', $media_id);
    $changed = false;
    $press_url = get_permalink($press_page ?: 0) ?: home_url('/press-releases/');

    if (is_array($flexi)) {
        foreach ($flexi as $i => $row) {
            if (($row['acf_fc_layout'] ?? '') !== 'latest_posts') {
                continue;
            }

            $flexi[$i]['selected_categories'] = [$press_term_id];
            $flexi[$i]['header_button_link'] = [
                'title' => 'View all press releases',
                'url' => $press_url,
                'target' => '_self',
            ];
            $flexi[$i]['posts_per_page'] = 12;
            $flexi[$i]['empty_state_message'] = 'No press releases are available yet.';
            $changed = true;
        }
    }

    if ($changed) {
        update_field('flexible_content_blocks', $flexi, $media_id);
        $out[] = "OK media-queries latest_posts → 12 cards + View all {$press_url}";
    } else {
        $out[] = 'WARN media-queries latest_posts block not found';
    }
}

echo implode("\n", $out) . "\nOK\n";
