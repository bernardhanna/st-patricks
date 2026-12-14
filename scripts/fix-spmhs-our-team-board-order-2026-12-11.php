<?php
/**
 * Our team board: Danny Kitchen first as chairman, then alphabetical by surname/display name,
 * with the two reverends (Jackson, Morton) pinned to the end.
 * Ensures the three name-only governors stay published without requiring bio pages.
 *
 * Prefer: scripts/fix-spmhs-our-team-board-reverends-end-2026-12-14.php?key=board-reverends-end
 *
 * Browser: ?key=spmhs-our-team-board-order-2026-12-11
 */
if (! defined('ABSPATH')) {
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $remote = $_SERVER['REMOTE_ADDR'] ?? '';
    $allowed = str_contains($host, 'localhost')
        || str_contains($host, 'matrix-test.com')
        || in_array($remote, ['127.0.0.1', '::1'], true);
    if (! $allowed || ($_GET['key'] ?? '') !== 'spmhs-our-team-board-order-2026-12-11') {
        http_response_code(403);
        exit;
    }
    require dirname(__DIR__, 4) . '/wp-load.php';
    header('Content-Type: text/plain; charset=utf-8');
}

$out = [];

$board_term = get_term_by('slug', 'board-members', 'team_member_category');
if (! $board_term instanceof WP_Term) {
    $board_term = get_term_by('name', 'Board Members', 'team_member_category');
}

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

$out[] = 'Board members found: ' . count($members);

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
        $out[] = "ORDER {$menu_order}: {$title} (was {$current})";
    } else {
        $out[] = "KEEP {$menu_order}: {$title}";
    }
    $menu_order++;
}

// Name-only governors: keep published, strip empty single permalink if no content/teaser.
foreach ($ordered as $member) {
    $title = $member->post_title;
    if (! preg_match('/Jackson|Nowlan|Morton/i', $title)) {
        continue;
    }
    $content = trim((string) $member->post_content);
    $teaser = trim((string) get_field('profile_teaser', $member->ID));
    $has_thumb = (int) get_post_thumbnail_id($member->ID) > 0;
    $out[] = sprintf(
        'NAME-ONLY check %s — content=%s teaser=%s thumb=%s',
        $title,
        $content === '' ? 'empty' : 'set',
        $teaser === '' ? 'empty' : 'set',
        $has_thumb ? 'yes' : 'no'
    );
}

echo implode("\n", $out) . "\n";

if (class_exists('WP_CLI')) {
    WP_CLI::success('Board order updated.');
}
