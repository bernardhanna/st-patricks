<?php

/**
 * Verify Our team board placeholders (name-only cards).
 *
 * Staging: /wp-content/themes/matrix-starter/scripts/verify-spmhs-our-team-placeholders-2026-12-11.php?key=our-team-placeholders-2026-12-11
 */

if (! defined('ABSPATH')) {
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $remote = $_SERVER['REMOTE_ADDR'] ?? '';
    $allowed = str_contains($host, 'localhost')
        || str_contains($host, 'matrix-test.com')
        || in_array($remote, ['127.0.0.1', '::1'], true);

    if (! $allowed || ($_GET['key'] ?? '') !== 'our-team-placeholders-2026-12-11') {
        http_response_code(403);
        exit;
    }

    require dirname(__DIR__, 4) . '/wp-load.php';
    header('Content-Type: text/plain; charset=utf-8');
}

$theme_file = get_template_directory() . '/inc/team-members-functions.php';
$template_file = get_template_directory() . '/template-parts/flexi/team_members.php';

echo 'THEME_HAS_SILHOUETTE_FN=' . (function_exists('matrix_get_team_member_silhouette_url') ? 'yes' : 'no') . "\n";
echo 'THEME_FILE_HAS_SILHOUETTE=' . (is_readable($theme_file) && str_contains((string) file_get_contents($theme_file), 'matrix_get_team_member_silhouette_url') ? 'yes' : 'no') . "\n";
echo 'TEMPLATE_HAS_PLACEHOLDER_FLAG=' . (is_readable($template_file) && str_contains((string) file_get_contents($template_file), 'is_placeholder_image') ? 'yes' : 'no') . "\n";
echo 'TEMPLATE_DROPPED_CENTER_CARD=' . (is_readable($template_file) && ! str_contains((string) file_get_contents($template_file), '$center_card') ? 'yes' : 'no') . "\n";

if (function_exists('matrix_get_team_member_silhouette_url')) {
    echo 'SILHOUETTE_URL=' . matrix_get_team_member_silhouette_url() . "\n";
}

$targets = [
    'Farrelly',
    'Jackson',
    'Nowlan',
    'Morton',
];

$page = get_page_by_path('about-us/our-team');
echo 'PAGE_ID=' . ($page ? (string) $page->ID : 'MISS') . "\n";

$q = new WP_Query([
    'post_type' => 'team_members',
    'posts_per_page' => -1,
    'post_status' => 'publish',
]);

echo 'TEAM_POSTS=' . (string) $q->found_posts . " post_type=" . ($q->query['post_type'] ?? '') . "\n";

foreach ($q->posts as $post) {
    $title = (string) $post->post_title;
    $matched = false;
    foreach ($targets as $needle) {
        if (stripos($title, $needle) !== false) {
            $matched = true;
            break;
        }
    }
    if (! $matched) {
        continue;
    }

    $job = '';
    foreach (['job_title', 'role', 'position'] as $field) {
        $value = get_field($field, $post->ID);
        if (is_string($value) && trim($value) !== '') {
            $job = trim($value);
            break;
        }
    }

    $thumb = get_the_post_thumbnail_url($post->ID, 'full') ?: '';
    $content = trim(wp_strip_all_tags((string) $post->post_content));
    $permalink = $content === '' ? '' : get_permalink($post);

    $normalized = matrix_normalize_team_member_item([
        'name' => $title,
        'job_title' => $job,
        'permalink' => $permalink,
        'image' => $thumb !== '' ? ['url' => $thumb, 'alt' => $title] : null,
    ]);

    echo sprintf(
        "MEMBER [%s] job=[%s] thumb=%s content_len=%d permalink=%s placeholder=%s linked=%s\n",
        $title,
        $job,
        $thumb !== '' ? 'yes' : 'no',
        strlen($content),
        $permalink !== '' ? 'yes' : 'no',
        ! empty($normalized['is_placeholder_image']) ? 'yes' : 'no',
        ! empty($normalized['permalink']) ? 'yes' : 'no'
    );
}

echo "OK\n";
