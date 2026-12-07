<?php
/**
 * SPMHS notes: Our present and future
 * - Remove italics on The Future in Mind
 * - Uniform "Learn more here" links on key strategic developments
 * - Drop duplicate orphan Modernising block before video resources
 *
 * Browser: ?key=spmhs-notes-present-future-2026-12-07
 */
if (! defined('ABSPATH')) {
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $remote = $_SERVER['REMOTE_ADDR'] ?? '';
    $allowed = str_contains($host, 'localhost')
        || str_contains($host, 'matrix-test.com')
        || in_array($remote, ['127.0.0.1', '::1'], true);
    if (! $allowed || ($_GET['key'] ?? '') !== 'spmhs-notes-present-future-2026-12-07') {
        http_response_code(403);
        exit;
    }
    require dirname(__DIR__, 4) . '/wp-load.php';
    header('Content-Type: text/plain; charset=utf-8');
}

$page = get_page_by_path('about-us/our-present-and-future');
if (! $page) {
    echo "FAIL — our-present-and-future missing\n";
    exit;
}

$flexi = get_field('flexible_content_blocks', $page->ID);
if (! is_array($flexi)) {
    echo "FAIL — no flexi\n";
    exit;
}

$out = [];
$changed = false;

$strip_em = static function (string $html): string {
    $html = preg_replace('#<em>\s*(The Future in Mind)\s*</em>#i', '$1', $html) ?? $html;
    $html = preg_replace('#<i>\s*(The Future in Mind)\s*</i>#i', '$1', $html) ?? $html;

    return $html;
};

$new_hospital = home_url('/about-us/our-present-and-future/new-hospital/');
// Prefer child page if present.
$nh = get_page_by_path('about-us/our-present-and-future/new-hospital') ?: get_page_by_path('new-hospital');
if ($nh) {
    $new_hospital = get_permalink($nh);
}

foreach ($flexi as $i => $row) {
    if (($row['acf_fc_layout'] ?? '') !== 'content') {
        continue;
    }
    $content = (string) ($row['content'] ?? '');
    if ($content === '') {
        continue;
    }

    $updated = $strip_em($content);

    // Key strategic developments: normalise Learn more* → Learn more here
    $replacements = [
        // Expanding / extending
        [
            '#Learn more\s*<a[^>]+href="([^"]*extending-and-enhancing-our-services[^"]*)"[^>]*>[^<]*</a>\.#i',
            ' <a href="$1">Learn more here</a>.',
        ],
        // National centre
        [
            '#Learn more\s*<a[^>]+href="([^"]*national-centre[^"]*)"[^>]*>[^<]*</a>\.#i',
            ' <a href="$1">Learn more here</a>.',
        ],
        // Partnering
        [
            '#Learn more\s*<a[^>]+href="([^"]*partnering-with-service-users[^"]*)"[^>]*>[^<]*</a>\.#i',
            ' <a href="$1">Learn more here</a>.',
        ],
        // Operational excellence (already partly "here")
        [
            '#Learn more about our commitments to\s*<a[^>]+href="([^"]*operational-excellence[^"]*)"[^>]*>[^<]*</a>\.#i',
            ' <a href="$1">Learn more here</a>.',
        ],
        // Modernising facilities bare "Learn more here." with no link
        [
            '#(modernise our inpatient facilities, we can create a purposefully designed and modern space\.)\s*Learn more here\.#i',
            '$1 <a href="' . esc_url($new_hospital) . '">Learn more here</a>.',
        ],
    ];

    foreach ($replacements as [$pattern, $replace]) {
        $next = preg_replace($pattern, $replace, $updated);
        if (is_string($next)) {
            $updated = $next;
        }
    }

    // Also catch Title Case link labels already using Learn more here text but wrong label
    $updated = preg_replace(
        '#<a([^>]+href="[^"]*(?:extending-and-enhancing-our-services|national-centre|partnering-with-service-users|operational-excellence|new-hospital)[^"]*"[^>]*)>\s*(?!Learn more here)[^<]+</a>#i',
        '<a$1>Learn more here</a>',
        $updated
    ) ?? $updated;

    if ($updated !== $content) {
        $flexi[$i]['content'] = $updated;
        $changed = true;
        $out[] = "OK — content block #{$i} updated (italics / Learn more here)";
    }
}

// Remove orphan duplicate Modernising block (heading empty, only that paragraph)
$filtered = [];
foreach ($flexi as $row) {
    if (($row['acf_fc_layout'] ?? '') === 'content'
        && trim((string) ($row['heading'] ?? '')) === ''
        && stripos((string) ($row['content'] ?? ''), 'Modernising our facilities') !== false
        && stripos((string) ($row['content'] ?? ''), 'Our key strategic developments') === false
    ) {
        $changed = true;
        $out[] = 'OK — removed duplicate Modernising orphan block';
        continue;
    }
    $filtered[] = $row;
}
$flexi = $filtered;

if ($changed) {
    update_field('flexible_content_blocks', $flexi, $page->ID);
    clean_post_cache($page->ID);
    $out[] = 'OK — our-present-and-future saved';
} else {
    $out[] = 'OK — our-present-and-future already matching';
}

echo implode("\n", $out), "\n";
