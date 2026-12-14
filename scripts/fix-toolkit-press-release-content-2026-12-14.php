<?php
/**
 * Fix Toolkit press release: prefer Google Doc rich HTML (bold + links),
 * else restore from Word doc. No duplicate featured image in body.
 * Also strip leading/duplicate content images from related go-live posts.
 *
 * Source Doc: https://docs.google.com/document/d/1Ljkjf2yR4XshWx7EGosLEWV4lurflrm2aTe5FXLDJw4/
 * Local HTML: scripts/data/press-release-go-live-2026-12-14/toolkit-press-rich.html
 *
 * HTTP: .../scripts/fix-toolkit-press-release-content-2026-12-14.php?key=fix-toolkit-press
 * CLI:  wp eval-file wp-content/themes/matrix-starter/scripts/fix-toolkit-press-release-content-2026-12-14.php
 */
if (! defined('ABSPATH')) {
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $allowed = str_contains($host, 'localhost') || str_contains($host, 'matrix-test.com');
    if (! $allowed || ($_GET['key'] ?? '') !== 'fix-toolkit-press') {
        http_response_code(403);
        exit;
    }
    require dirname(__DIR__, 4) . '/wp-load.php';
    header('Content-Type: text/plain; charset=utf-8');
}

$data_dir = trailingslashit(get_template_directory()) . 'scripts/data/press-release-go-live-2026-12-14/';
$rich_html_path = $data_dir . 'toolkit-press-rich.html';
$docx = $data_dir . 'Press-release-Toolkit-launch.docx';

/**
 * Load pre-exported Google Doc HTML (bold + links preserved).
 *
 * @return array{title:string,date:string,html:string,source:string}|null
 */
function matrix_fix_toolkit_load_rich_html(string $path): ?array
{
    if (! is_readable($path)) {
        return null;
    }

    $html = trim((string) file_get_contents($path));
    if ($html === '' || ! str_contains($html, '<p>')) {
        return null;
    }

    // Drop the wire-copy “End” marker — not for the published page.
    $html = preg_replace('/\s*<p>(?:<strong>)?\s*End\s*(?:<\/strong>)?<\/p>\s*/i', "\n", $html) ?? $html;
    $html = trim($html);

    // Title/date live as post fields; body HTML starts at first content paragraph.
    $title = 'Safe Ireland and St Patrick’s Mental Health Services launch Ireland’s first cross-sector toolkit to support the identification of, and responses to, domestic violence, and mental health difficulties within services';
    $date = 'Dublin, 24 November 2026';

    return [
        'title' => $title,
        'date' => $date,
        'html' => $html,
        'source' => 'google-doc-html',
    ];
}

/**
 * Extract paragraphs with hyperlinks and bold preserved.
 *
 * @return array{title:string,date:string,html:string,source:string}|null
 */
function matrix_fix_toolkit_extract_docx_with_links(string $path): ?array
{
    if (! is_readable($path)) {
        return null;
    }

    $zip = new ZipArchive();
    if ($zip->open($path) !== true) {
        return null;
    }

    $xml = $zip->getFromName('word/document.xml');
    $rels = $zip->getFromName('word/_rels/document.xml.rels');
    $zip->close();

    if (! is_string($xml) || $xml === '') {
        return null;
    }

    $rid_to_url = [];
    if (is_string($rels) && $rels !== '') {
        if (preg_match_all('/Id="(rId\d+)"[^>]*Target="([^"]+)"/', $rels, $m, PREG_SET_ORDER)) {
            foreach ($m as $row) {
                $rid_to_url[$row[1]] = html_entity_decode($row[2], ENT_QUOTES | ENT_XML1, 'UTF-8');
            }
        }
        if (preg_match_all('/Target="([^"]+)"[^>]*Id="(rId\d+)"/', $rels, $m, PREG_SET_ORDER)) {
            foreach ($m as $row) {
                $rid_to_url[$row[2]] = html_entity_decode($row[1], ENT_QUOTES | ENT_XML1, 'UTF-8');
            }
        }
    }

    $xml = preg_replace('/<w:tab\b[^>]*\/>/', ' ', $xml) ?? $xml;

    $run_text = static function (string $run_xml): string {
        $texts = [];
        if (preg_match_all('/<w:t[^>]*>(.*?)<\/w:t>/', $run_xml, $t_m)) {
            foreach ($t_m[1] as $chunk) {
                $texts[] = html_entity_decode($chunk, ENT_QUOTES | ENT_XML1, 'UTF-8');
            }
        }

        return implode('', $texts);
    };

    $is_bold_run = static function (string $run_xml): bool {
        if (! preg_match('/<w:rPr\b[\s\S]*?<\/w:rPr>/', $run_xml, $pr)) {
            return false;
        }
        $pr_xml = $pr[0];
        // Bold when <w:b/> / <w:b w:val="1|true"/> present and not explicitly off.
        if (preg_match('/<w:b\b[^>]*w:val="(?:0|false)"/i', $pr_xml)) {
            return false;
        }

        return (bool) preg_match('/<w:b\b/', $pr_xml);
    };

    // Turn hyperlink runs into markers before stripping tags.
    $xml = preg_replace_callback(
        '/<w:hyperlink([^>]*)>([\s\S]*?)<\/w:hyperlink>/',
        static function ($match) use ($rid_to_url, $run_text) {
            $attrs = $match[1];
            $inner = $match[2];
            $url = '';
            if (preg_match('/r:id="([^"]+)"/', $attrs, $rid_m)) {
                $url = $rid_to_url[$rid_m[1]] ?? '';
            }
            $label = trim(preg_replace('/\s+/u', ' ', $run_text($inner)) ?? '');
            if ($label === '') {
                return '';
            }
            if ($url === '' || str_starts_with($url, 'fontTable') || str_starts_with($url, '../')) {
                return '[[TEXT|' . rawurlencode($label) . '|0]]';
            }

            return '[[LINK|' . rawurlencode($url) . '|' . rawurlencode($label) . ']]';
        },
        $xml
    ) ?? $xml;

    $paragraphs = [];
    if (preg_match_all('/<w:p[\s>][\s\S]*?<\/w:p>/', $xml, $p_matches)) {
        foreach ($p_matches[0] as $p_xml) {
            $parts = [];
            // Preserve link markers; collect runs with bold otherwise.
            if (preg_match_all('/\[\[LINK\|[^\]]+\]\]|\[\[TEXT\|[^\]]+\]\]|<w:r\b[\s\S]*?<\/w:r>/', $p_xml, $chunks, PREG_SET_ORDER)) {
                foreach ($chunks as $chunk) {
                    $token = $chunk[0];
                    if (str_starts_with($token, '[[LINK|') || str_starts_with($token, '[[TEXT|')) {
                        $parts[] = $token;
                        continue;
                    }
                    $text = $run_text($token);
                    if ($text === '') {
                        continue;
                    }
                    $bold = $is_bold_run($token) ? '1' : '0';
                    $parts[] = '[[TEXT|' . rawurlencode($text) . '|' . $bold . ']]';
                }
            }
            $line = implode('', $parts);
            $line = preg_replace('/(\S)(\[\[(?:LINK|TEXT)\|)/', '$1 $2', $line) ?? $line;
            $line = preg_replace('/(\]\])([A-Za-z0-9\[])/', '$1 $2', $line) ?? $line;
            $line = trim(preg_replace('/\s+/u', ' ', $line) ?? $line);
            if ($line !== '') {
                $paragraphs[] = $line;
            }
        }
    }

    if ($paragraphs === []) {
        return null;
    }

    $plain_from_markers = static function (string $line): string {
        $line = preg_replace_callback(
            '/\[\[LINK\|[^|]+\|([^\]]+)\]\]/',
            static fn ($m) => rawurldecode($m[1]),
            $line
        ) ?? $line;
        $line = preg_replace_callback(
            '/\[\[TEXT\|([^|]+)\|[01]\]\]/',
            static fn ($m) => rawurldecode($m[1]),
            $line
        ) ?? $line;

        return trim(preg_replace('/\s+/u', ' ', $line) ?? $line);
    };

    $title = $plain_from_markers($paragraphs[0]);
    $date = '';
    $body_start = 1;
    if (isset($paragraphs[1]) && preg_match('/\b(20\d{2})\b/', $plain_from_markers($paragraphs[1]))) {
        $date = $plain_from_markers($paragraphs[1]);
        $body_start = 2;
    }

    $render_line = static function (string $line) use ($plain_from_markers): string {
        $out = '';
        if (! preg_match_all('/\[\[LINK\|([^|]+)\|([^\]]+)\]\]|\[\[TEXT\|([^|]+)\|([01])\]\]/', $line, $chunks, PREG_SET_ORDER)) {
            return esc_html($plain_from_markers($line));
        }
        foreach ($chunks as $chunk) {
            if (str_starts_with($chunk[0], '[[LINK|')) {
                $url = rawurldecode($chunk[1]);
                $label = rawurldecode($chunk[2]);
                $safe_url = esc_url($url);
                if ($safe_url === '') {
                    $out .= esc_html($label);
                    continue;
                }
                $target = str_starts_with($url, 'mailto:') ? '' : ' target="_blank" rel="noopener noreferrer"';
                $out .= '<a href="' . $safe_url . '"' . $target . '>' . esc_html($label) . '</a>';
                continue;
            }
            $text = rawurldecode($chunk[3]);
            $bold = ($chunk[4] ?? '0') === '1';
            $escaped = esc_html($text);
            $out .= $bold ? '<strong>' . $escaped . '</strong>' : $escaped;
        }

        return $out;
    };

    $html_parts = [];
    $seen = [];
    foreach (array_slice($paragraphs, $body_start) as $line) {
        $plain = $plain_from_markers($line);
        $dedupe_key = mb_strtolower($plain);
        if ($dedupe_key !== '' && isset($seen[$dedupe_key])) {
            continue;
        }
        if ($dedupe_key !== '') {
            $seen[$dedupe_key] = true;
        }

        // Drop the wire-copy “End” marker — not for the published page.
        if (preg_match('/^end$/i', $plain)) {
            continue;
        }

        $rendered = $render_line($line);
        if (preg_match('/^(One in five|62,275|Over 17,900|More than one|Anxiety, depression)/', $plain)) {
            $html_parts[] = '<li>' . $rendered . '</li>';
            continue;
        }
        $html_parts[] = '<p>' . $rendered . '</p>';
    }

    $html = implode("\n", $html_parts);
    $html = preg_replace_callback('/(?:<li>.*?<\/li>\n?)+/s', static function ($m) {
        return "<ul>\n" . trim($m[0]) . "\n</ul>\n";
    }, $html) ?? $html;

    return [
        'title' => $title,
        'date' => $date,
        'html' => $html,
        'source' => 'docx',
    ];
}

/**
 * Strip leading/all content <img> tags that duplicate the featured image.
 */
function matrix_fix_strip_content_images(string $content): string
{
    $content = preg_replace('/^(?:\s*<img\b[^>]*>\s*)+/i', '', $content) ?? $content;
    // Also remove any remaining standalone img tags we injected (featured covers the visual).
    $content = preg_replace('/\s*<img\b[^>]*>\s*/i', "\n\n", $content) ?? $content;
    $content = preg_replace("/\n{3,}/", "\n\n", $content) ?? $content;

    return trim($content);
}

$extracted = matrix_fix_toolkit_load_rich_html($rich_html_path);
if (! is_array($extracted)) {
    $extracted = matrix_fix_toolkit_extract_docx_with_links($docx);
}
if (! is_array($extracted) || $extracted['html'] === '') {
    echo "FAIL extract rich html / docx\n";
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

if ($existing === []) {
    echo "FAIL toolkit post missing\n";
    exit(1);
}

$toolkit_id = (int) $existing[0];
$post_date = '2026-11-24 09:00:00';
if ($extracted['date'] !== '') {
    $ts = strtotime($extracted['date']);
    if ($ts !== false) {
        $post_date = gmdate('Y-m-d H:i:s', $ts);
    }
}

wp_update_post([
    'ID' => $toolkit_id,
    'post_title' => $extracted['title'],
    'post_content' => $extracted['html'],
    'post_date' => $post_date,
    'post_date_gmt' => get_gmt_from_date($post_date),
]);

$thumb = (int) get_post_thumbnail_id($toolkit_id);
$link_count = substr_count($extracted['html'], '<a ');
$bold_count = substr_count($extracted['html'], '<strong>');
$available_count = substr_count(strtolower(wp_strip_all_tags($extracted['html'])), 'available here');
$img_count = substr_count(get_post_field('post_content', $toolkit_id), '<img');
$source = $extracted['source'] ?? 'unknown';

echo "OK toolkit #{$toolkit_id} source={$source}\n";
echo "thumb={$thumb} content_imgs={$img_count} links={$link_count} bold={$bold_count} available_here={$available_count}\n";
echo get_permalink($toolkit_id) . "\n";

// Strip content images from the other go-live posts we previously polluted.
$related = [
    ['needle' => 'annual survey illustrates', 'seed' => null],
    ['needle' => 'Swift', 'seed' => null],
    ['needle' => 'scope of mental health difficulties among students', 'seed' => null],
];

foreach ($related as $item) {
    $q = new WP_Query([
        'post_type' => 'post',
        'post_status' => ['publish', 'draft'],
        'posts_per_page' => 5,
        's' => $item['needle'],
    ]);
    foreach ($q->posts as $post) {
        if (! $post instanceof WP_Post || stripos($post->post_title, $item['needle']) === false) {
            continue;
        }
        $before_imgs = substr_count($post->post_content, '<img');
        $cleaned = matrix_fix_strip_content_images($post->post_content);
        $after_imgs = substr_count($cleaned, '<img');
        if ($cleaned !== $post->post_content) {
            wp_update_post([
                'ID' => $post->ID,
                'post_content' => $cleaned,
            ]);
        }
        echo "OK related #{$post->ID} imgs {$before_imgs}->{$after_imgs} {$post->post_title}\n";
        break;
    }
}

echo "OK done\n";
