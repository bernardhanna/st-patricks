<?php
/**
 * Fix Toolkit press release: no duplicate featured image in body, restore
 * hyperlinks from the Word doc, dedupe “available here” lines.
 * Also strip leading/duplicate content images from related go-live posts.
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
$docx = $data_dir . 'Press-release-Toolkit-launch.docx';

/**
 * Extract paragraphs with hyperlinks preserved as <a href>.
 *
 * @return array{title:string,date:string,html:string}|null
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

    // Turn hyperlink runs into markers before stripping tags.
    $xml = preg_replace_callback(
        '/<w:hyperlink([^>]*)>([\s\S]*?)<\/w:hyperlink>/',
        static function ($match) use ($rid_to_url) {
            $attrs = $match[1];
            $inner = $match[2];
            $url = '';
            if (preg_match('/r:id="([^"]+)"/', $attrs, $rid_m)) {
                $url = $rid_to_url[$rid_m[1]] ?? '';
            }
            $texts = [];
            if (preg_match_all('/<w:t[^>]*>(.*?)<\/w:t>/', $inner, $t_m)) {
                foreach ($t_m[1] as $chunk) {
                    $texts[] = html_entity_decode($chunk, ENT_QUOTES | ENT_XML1, 'UTF-8');
                }
            }
            $label = trim(preg_replace('/\s+/u', ' ', implode('', $texts)) ?? '');
            if ($label === '') {
                return '';
            }
            if ($url === '' || str_starts_with($url, 'fontTable') || str_starts_with($url, '../')) {
                return esc_html($label);
            }

            return '[[LINK|' . rawurlencode($url) . '|' . rawurlencode($label) . ']]';
        },
        $xml
    ) ?? $xml;

    $paragraphs = [];
    if (preg_match_all('/<w:p[\s>][\s\S]*?<\/w:p>/', $xml, $p_matches)) {
        foreach ($p_matches[0] as $p_xml) {
            $parts = [];
            // Preserve link markers; collect plain w:t otherwise.
            if (preg_match_all('/\[\[LINK\|[^\]]+\]\]|<w:t[^>]*>(.*?)<\/w:t>/', $p_xml, $chunks, PREG_SET_ORDER)) {
                foreach ($chunks as $chunk) {
                    if (str_starts_with($chunk[0], '[[LINK|')) {
                        $parts[] = $chunk[0];
                    } else {
                        $parts[] = html_entity_decode($chunk[1], ENT_QUOTES | ENT_XML1, 'UTF-8');
                    }
                }
            }
            $line = trim(preg_replace('/\s+/u', ' ', implode('', $parts)) ?? '');
            // Keep a single space before link markers when glued to a word,
            // but do not force a space after the marker (avoids "here .").
            $line = preg_replace('/(\S)(\[\[LINK\|)/', '$1 $2', $line) ?? $line;
            // Only insert a space after a link when the next char is a word char
            // (not punctuation like "." or ",").
            $line = preg_replace('/(\]\])([A-Za-z0-9])/', '$1 $2', $line) ?? $line;
            $line = trim($line);
            if ($line !== '') {
                $paragraphs[] = $line;
            }
        }
    }

    if ($paragraphs === []) {
        return null;
    }

    $title = preg_replace('/\[\[LINK\|[^\]]+\]\]/', '', $paragraphs[0]) ?? $paragraphs[0];
    $title = trim(preg_replace('/\s+/u', ' ', $title) ?? $title);
    $date = '';
    $body_start = 1;
    if (isset($paragraphs[1]) && preg_match('/\b(20\d{2})\b/', $paragraphs[1])) {
        $date = preg_replace('/\[\[LINK\|[^\]]+\]\]/', '', $paragraphs[1]) ?? $paragraphs[1];
        $date = trim($date);
        $body_start = 2;
    }

    $render_line = static function (string $line): string {
        $line = preg_replace_callback(
            '/\[\[LINK\|([^|]+)\|([^\]]+)\]\]/',
            static function ($m) {
                $url = rawurldecode($m[1]);
                $label = rawurldecode($m[2]);
                $safe_url = esc_url($url);
                if ($safe_url === '') {
                    return esc_html($label);
                }
                $target = str_starts_with($url, 'mailto:') ? '' : ' target="_blank" rel="noopener noreferrer"';

                return '<a href="' . $safe_url . '"' . $target . '>' . esc_html($label) . '</a>';
            },
            $line
        ) ?? $line;

        // Remaining text outside links still needs escaping — split by anchors.
        if (! str_contains($line, '<a ')) {
            return esc_html($line);
        }

        $out = '';
        $offset = 0;
        if (preg_match_all('/<a\b[^>]*>.*?<\/a>/', $line, $anchors, PREG_OFFSET_CAPTURE)) {
            foreach ($anchors[0] as $anchor) {
                $start = (int) $anchor[1];
                $html = $anchor[0];
                if ($start > $offset) {
                    $out .= esc_html(substr($line, $offset, $start - $offset));
                }
                $out .= $html;
                $offset = $start + strlen($html);
            }
        }
        if ($offset < strlen($line)) {
            $out .= esc_html(substr($line, $offset));
        }

        return $out;
    };

    $html_parts = [];
    $seen = [];
    foreach (array_slice($paragraphs, $body_start) as $line) {
        $plain = trim(preg_replace('/\[\[LINK\|[^\]]+\]\]/', '', $line) ?? $line);
        $plain = trim(preg_replace('/\s+/u', ' ', $plain) ?? $plain);
        $dedupe_key = mb_strtolower($plain);
        if ($dedupe_key !== '' && isset($seen[$dedupe_key])) {
            continue;
        }
        if ($dedupe_key !== '') {
            $seen[$dedupe_key] = true;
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

$extracted = matrix_fix_toolkit_extract_docx_with_links($docx);
if (! is_array($extracted) || $extracted['html'] === '') {
    echo "FAIL extract docx\n";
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
$available_count = substr_count(strtolower(wp_strip_all_tags($extracted['html'])), 'available here');
$img_count = substr_count(get_post_field('post_content', $toolkit_id), '<img');

echo "OK toolkit #{$toolkit_id}\n";
echo "thumb={$thumb} content_imgs={$img_count} links={$link_count} available_here={$available_count}\n";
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
