<?php
if (! defined('ABSPATH')) {
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $allowed = str_contains($host, 'localhost') || str_contains($host, 'matrix-test.com');
    if (! $allowed || ($_GET['key'] ?? '') !== 'probe-refer-pad') {
        http_response_code(403);
        exit;
    }
    require dirname(__DIR__, 4) . '/wp-load.php';
    header('Content-Type: text/plain; charset=utf-8');
}
foreach ([201, 217] as $id) {
    $p = get_post($id);
    echo "==== #{$id} {$p->post_name}\n";
    foreach (get_field('flexible_content_blocks', $id) ?: [] as $i => $row) {
        $l = $row['acf_fc_layout'] ?? '';
        if (! in_array($l, ['inpatient_bed_vacancies', 'video_showcase'], true)) {
            continue;
        }
        echo "#$i $l vp=" . ($row['vertical_padding'] ?? '') . ' pad=' . wp_json_encode($row['padding_settings'] ?? null) . "\n";
    }
}
