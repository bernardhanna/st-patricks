<?php
/**
 * Turn off Matrix Buggie front-end tracker (theme option).
 *
 * HTTP: .../scripts/fix-disable-matrix-buggie-2026-12-14.php?key=disable-buggie
 * CLI:  wp eval-file wp-content/themes/matrix-starter/scripts/fix-disable-matrix-buggie-2026-12-14.php
 */
if (! defined('ABSPATH')) {
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $allowed = str_contains($host, 'localhost') || str_contains($host, 'matrix-test.com');
    if (! $allowed || ($_GET['key'] ?? '') !== 'disable-buggie') {
        http_response_code(403);
        exit;
    }
    require dirname(__DIR__, 4) . '/wp-load.php';
    header('Content-Type: text/plain; charset=utf-8');
}

$before = function_exists('get_field') ? get_field('enable_matrix_buggie', 'option') : null;
update_field('enable_matrix_buggie', 0, 'option');
$after = get_field('enable_matrix_buggie', 'option');

echo 'before=' . var_export($before, true) . "\n";
echo 'after=' . var_export($after, true) . "\n";
echo 'enabled=' . (matrix_is_buggie_enabled() ? 'yes' : 'no') . "\n";
