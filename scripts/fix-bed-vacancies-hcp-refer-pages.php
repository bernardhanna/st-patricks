<?php
/**
 * Place inpatient_bed_vacancies on the HCP referral pages Dani confirmed:
 * - Refer an adult for inpatient care
 * - Refer an adolescent for inpatient care
 *
 * Also remove any temporary copy from Inpatient Care.
 *
 * HTTP (staging/local):
 *   /wp-content/themes/matrix-starter/scripts/fix-bed-vacancies-hcp-refer-pages.php?key=fix-beds-hcp
 *
 * CLI:
 *   wp eval-file wp-content/themes/matrix-starter/scripts/fix-bed-vacancies-hcp-refer-pages.php
 */
if (! defined('ABSPATH')) {
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $allowed = str_contains($host, 'localhost') || str_contains($host, 'matrix-test.com');
    if (! $allowed || ($_GET['key'] ?? '') !== 'fix-beds-hcp') {
        http_response_code(403);
        exit;
    }
    require dirname(__DIR__, 4) . '/wp-load.php';
    header('Content-Type: text/plain; charset=utf-8');
}

/**
 * @param list<string> $paths
 */
function matrix_fix_beds_resolve_page(array $paths): ?WP_Post
{
    foreach ($paths as $path) {
        $post = get_page_by_path($path);
        if ($post instanceof WP_Post) {
            return $post;
        }
    }

    return null;
}

/**
 * Upsert beds block after hero (or after referral_action_cards when present).
 *
 * @return array{ok:bool,message:string}
 */
function matrix_fix_beds_upsert_on_page(int $post_id, array $block): array
{
    $rows = get_field('flexible_content_blocks', $post_id);
    if (! is_array($rows)) {
        $rows = [];
    }

    $existing_index = null;
    foreach ($rows as $index => $row) {
        if (is_array($row) && ($row['acf_fc_layout'] ?? '') === 'inpatient_bed_vacancies') {
            $existing_index = (int) $index;
            break;
        }
    }

    if ($existing_index !== null) {
        array_splice($rows, $existing_index, 1);
    }

    $insert_at = 0;
    $after_referral_cards = null;
    foreach ($rows as $index => $row) {
        if (! is_array($row)) {
            continue;
        }
        $layout = (string) ($row['acf_fc_layout'] ?? '');
        if (str_starts_with($layout, 'hero')) {
            $insert_at = (int) $index + 1;
        }
        if ($layout === 'referral_action_cards') {
            $after_referral_cards = (int) $index + 1;
        }
    }

    if ($after_referral_cards !== null) {
        $insert_at = $after_referral_cards;
    }

    array_splice($rows, $insert_at, 0, [$block]);
    update_field('flexible_content_blocks', $rows, $post_id);
    clean_post_cache($post_id);

    $enabled = matrix_fix_beds_enable_layout($post_id, $rows);
    $items = is_array($block['vacancy_items'] ?? null) ? count($block['vacancy_items']) : 0;

    return [
        'ok' => true,
        'message' => "OK #{$post_id}: beds block at index {$insert_at} ({$items} items)"
            . ($enabled ? '; re-enabled export-disabled beds row' : ''),
    ];
}

/**
 * Clear content-gathering "Disable this block" flags for inpatient_bed_vacancies rows.
 *
 * @param list<array<string, mixed>> $rows
 */
function matrix_fix_beds_enable_layout(int $post_id, array $rows): bool
{
    $option_key = defined('MATRIX_EXPORT_DISABLED_BLOCKS_OPTION')
        ? MATRIX_EXPORT_DISABLED_BLOCKS_OPTION
        : 'matrix_export_disabled_blocks';
    $flex_field = 'flexible_content_blocks';

    $beds_indexes = [];
    foreach ($rows as $index => $row) {
        if (is_array($row) && ($row['acf_fc_layout'] ?? '') === 'inpatient_bed_vacancies') {
            $beds_indexes[] = (int) $index;
        }
    }

    if ($beds_indexes === []) {
        return false;
    }

    $disabled_map = get_option($option_key, []);
    if (! is_array($disabled_map)) {
        $disabled_map = [];
    }

    $current = [];
    if (isset($disabled_map[$post_id][$flex_field]) && is_array($disabled_map[$post_id][$flex_field])) {
        $current = array_values(array_map('intval', $disabled_map[$post_id][$flex_field]));
    }

    $next = array_values(array_filter(
        $current,
        static fn (int $index): bool => ! in_array($index, $beds_indexes, true)
    ));

    if ($next === $current) {
        return false;
    }

    if ($next === []) {
        unset($disabled_map[$post_id][$flex_field]);
        if (isset($disabled_map[$post_id]) && $disabled_map[$post_id] === []) {
            unset($disabled_map[$post_id]);
        }
    } else {
        $disabled_map[$post_id][$flex_field] = $next;
    }

    update_option($option_key, $disabled_map, false);

    return true;
}

/**
 * @return array{ok:bool,message:string}
 */
function matrix_fix_beds_remove_from_page(int $post_id): array
{
    $rows = get_field('flexible_content_blocks', $post_id);
    if (! is_array($rows)) {
        return ['ok' => true, 'message' => "SKIP #{$post_id}: no flexi rows"];
    }

    $before = count($rows);
    $rows = array_values(array_filter($rows, static function ($row) {
        return ! (is_array($row) && ($row['acf_fc_layout'] ?? '') === 'inpatient_bed_vacancies');
    }));

    if (count($rows) === $before) {
        return ['ok' => true, 'message' => "SKIP #{$post_id}: no beds block"];
    }

    update_field('flexible_content_blocks', $rows, $post_id);
    clean_post_cache($post_id);

    return ['ok' => true, 'message' => "REMOVED beds from #{$post_id}"];
}

$block = matrix_inpatient_bed_vacancies_from_beds_html_example();
$out = [];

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
    $post = matrix_fix_beds_resolve_page($target['paths']);
    if (! $post instanceof WP_Post) {
        $out[] = 'FAIL ' . $target['label'] . ': page not found (' . implode('|', $target['paths']) . ')';
        continue;
    }
    $result = matrix_fix_beds_upsert_on_page((int) $post->ID, $block);
    $out[] = $target['label'] . ' ' . $result['message'] . ' path=' . get_page_uri($post);
}

$remove_paths = [
    'what-we-offer/inpatient-care',
    'inpatient-care',
];
$removed_ids = [];
foreach ($remove_paths as $path) {
    $post = get_page_by_path($path);
    if (! $post instanceof WP_Post) {
        continue;
    }
    if (isset($removed_ids[$post->ID])) {
        continue;
    }
    $removed_ids[$post->ID] = true;
    $result = matrix_fix_beds_remove_from_page((int) $post->ID);
    $out[] = 'inpatient-care ' . $result['message'];
}

echo implode("\n", $out) . "\n";
echo "sample updated_text={$block['updated_text']}\n";
