<?php
/**
 * Our team board: keep Danny Kitchen first, alphabetical for the rest,
 * then the two reverends at the very end (Jackson, Morton).
 *
 * HTTP: .../scripts/fix-spmhs-our-team-board-reverends-end-2026-12-14.php?key=board-reverends-end
 * CLI:  wp eval-file wp-content/themes/matrix-starter/scripts/fix-spmhs-our-team-board-reverends-end-2026-12-14.php
 */
if (! defined('ABSPATH')) {
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $remote = $_SERVER['REMOTE_ADDR'] ?? '';
    $allowed = str_contains($host, 'localhost')
        || str_contains($host, 'matrix-test.com')
        || in_array($remote, ['127.0.0.1', '::1'], true);
    if (! $allowed || ($_GET['key'] ?? '') !== 'board-reverends-end') {
        http_response_code(403);
        exit;
    }
    require dirname(__DIR__, 4) . '/wp-load.php';
    header('Content-Type: text/plain; charset=utf-8');
}

$board_term = get_term_by('slug', 'board-members', 'team_member_category')
    ?: get_term_by('name', 'Board Members', 'team_member_category');

if (! $board_term instanceof WP_Term) {
    echo "ERROR: board-members category missing\n";
    exit(1);
}

$members = get_posts([
    'post_type' => 'team_members',
    'post_status' => 'publish',
    'posts_per_page' => -1,
    'tax_query' => [
        [
            'taxonomy' => 'team_member_category',
            'field' => 'term_id',
            'terms' => [(int) $board_term->term_id],
        ],
    ],
]);

$sort_key = static function (WP_Post $post): string {
    $title = html_entity_decode(wp_strip_all_tags($post->post_title), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $title = preg_replace('/\s*,\s*Chairman$/i', '', $title) ?? $title;
    $title = preg_replace('/^(The Most Reverend Dr |The Very Reverend |Professor |Mr |Ms |Mrs |Dr )/i', '', $title) ?? $title;
    $parts = preg_split('/\s+/', trim($title)) ?: [];
    $surname = $parts !== [] ? (string) end($parts) : $title;

    return mb_strtolower($surname . ' ' . $title);
};

$is_reverend = static function (WP_Post $post): bool {
    return (bool) preg_match('/\bReverend\b/i', $post->post_title);
};

$chairman = null;
$reverends = [];
$rest = [];

foreach ($members as $member) {
    if (! $member instanceof WP_Post) {
        continue;
    }
    if (stripos($member->post_title, 'Danny Kitchen') !== false) {
        $chairman = $member;
        continue;
    }
    if ($is_reverend($member)) {
        $reverends[] = $member;
        continue;
    }
    $rest[] = $member;
}

usort($rest, static function (WP_Post $a, WP_Post $b) use ($sort_key): int {
    return $sort_key($a) <=> $sort_key($b);
});

usort($reverends, static function (WP_Post $a, WP_Post $b) use ($sort_key): int {
    return $sort_key($a) <=> $sort_key($b);
});

$ordered = [];
if ($chairman instanceof WP_Post) {
    $ordered[] = $chairman;
}
foreach ($rest as $member) {
    $ordered[] = $member;
}
foreach ($reverends as $member) {
    $ordered[] = $member;
}

// Ensure the board block can show everyone (including moved-to-end reverends).
$page = get_page_by_path('about-us/our-team');
if ($page instanceof WP_Post) {
    $rows = get_field('flexible_content_blocks', $page->ID);
    if (is_array($rows)) {
        $changed = false;
        foreach ($rows as $index => $row) {
            if (($row['acf_fc_layout'] ?? '') !== 'team_members') {
                continue;
            }
            if (stripos((string) ($row['heading'] ?? ''), 'board') === false) {
                continue;
            }
            $needed = count($ordered);
            $current = (int) ($row['posts_per_page'] ?? 0);
            if ($current < $needed) {
                $rows[$index]['posts_per_page'] = $needed;
                $changed = true;
                echo "posts_per_page {$current} -> {$needed}\n";
            }
        }
        if ($changed) {
            update_field('flexible_content_blocks', $rows, $page->ID);
            clean_post_cache($page->ID);
        }
    }
}

$menu_order = 1;
foreach ($ordered as $member) {
    $id = (int) $member->ID;
    $title = $member->post_title;
    $current = (int) $member->menu_order;
    if ($current !== $menu_order) {
        wp_update_post([
            'ID' => $id,
            'menu_order' => $menu_order,
        ]);
        echo "ORDER {$menu_order}: {$title} (was {$current})\n";
    } else {
        echo "KEEP {$menu_order}: {$title}\n";
    }
    $menu_order++;
}

echo 'Reverends at end: ' . implode(' | ', array_map(static fn (WP_Post $p) => $p->post_title, $reverends)) . "\n";
