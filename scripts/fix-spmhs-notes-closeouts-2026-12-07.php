<?php
/**
 * SPMHS notes closeouts (07 Dec 2026):
 * - Our locations CTA label → "See key contact information here."
 * - Getting help page title sentence case
 * - Homepage Recovery stories: remove #StillJustMe slide + SPMHS intro copy
 *
 * Browser: ?key=spmhs-notes-closeouts-2026-12-07
 */
if (! defined('ABSPATH')) {
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $remote = $_SERVER['REMOTE_ADDR'] ?? '';
    $allowed = str_contains($host, 'localhost')
        || str_contains($host, 'matrix-test.com')
        || in_array($remote, ['127.0.0.1', '::1'], true);
    if (! $allowed || ($_GET['key'] ?? '') !== 'spmhs-notes-closeouts-2026-12-07') {
        http_response_code(403);
        exit;
    }
    require dirname(__DIR__, 4) . '/wp-load.php';
    header('Content-Type: text/plain; charset=utf-8');
}

$out = [];

$page = get_page_by_path('about-us/our-locations');
if (! $page) {
    echo "FAIL — our-locations page missing\n";
    exit;
}
$flexi = get_field('flexible_content_blocks', $page->ID);
if (! is_array($flexi)) {
    echo "FAIL — no flexi on our-locations\n";
    exit;
}
$target = home_url('/healthcare-professionals/contact-numbers/');
$changed = false;
foreach ($flexi as $i => $row) {
    if (($row['acf_fc_layout'] ?? '') !== 'content') {
        continue;
    }
    $c = (string) ($row['content'] ?? '');
    if (stripos($c, 'See more from our referrals team') === false
        && stripos($c, 'See key contact information here') === false) {
        continue;
    }
    // Normalise label + URL whether old or already-partial.
    $new = preg_replace(
        '#(<a[^>]+href=")[^"]+("[^>]*>)\s*(?:See more from our referrals team|See key contact information here\.?)\s*(</a>)#i',
        '$1' . esc_url($target) . '$2See key contact information here.$3',
        $c
    );
    if (is_string($new) && $new !== $c) {
        $flexi[$i]['content'] = $new;
        $changed = true;
    }
}
if ($changed) {
    update_field('flexible_content_blocks', $flexi, $page->ID);
    clean_post_cache($page->ID);
    $out[] = "OK — locations CTA → See key contact information here. ({$target})";
} else {
    $out[] = 'OK — locations CTA already correct (or link text not found)';
}

$gh = get_page_by_path('getting-help');
if (! $gh) {
    $q = new WP_Query([
        'name' => 'getting-help',
        'post_type' => 'page',
        'post_status' => 'any',
        'posts_per_page' => 1,
    ]);
    $gh = $q->posts[0] ?? null;
}
if ($gh) {
    if ($gh->post_title === 'Getting Help') {
        wp_update_post([
            'ID' => $gh->ID,
            'post_title' => 'Getting help',
        ]);
        clean_post_cache($gh->ID);
        $out[] = "OK — Getting Help → Getting help (id {$gh->ID})";
    } else {
        $out[] = "OK — getting-help title already «{$gh->post_title}» (id {$gh->ID})";
    }
} else {
    $out[] = 'FAIL — getting-help page missing';
}

$dbt = get_page_by_path('100-cycles-dbt-programme-spmhs', OBJECT, 'post');
if (! $dbt) {
    $q = new WP_Query([
        'name' => '100-cycles-dbt-programme-spmhs',
        'post_type' => 'post',
        'post_status' => 'any',
        'posts_per_page' => 1,
    ]);
    $dbt = $q->posts[0] ?? null;
}
if ($dbt) {
    $title = html_entity_decode(get_the_title($dbt), ENT_QUOTES, 'UTF-8');
    $ok = str_contains($title, "St Patrick's Mental Health Services")
        || str_contains($title, 'St Patrick’s Mental Health Services');
    $out[] = ($ok ? 'OK' : 'WARN') . " — DBT title: {$title}";
} else {
    $out[] = 'WARN — DBT post not found locally';
}

$home_id = (int) get_option('page_on_front');
$home_flexi = $home_id ? get_field('flexible_content_blocks', $home_id) : null;
$intro_html = '<p>Everyone\'s experience of mental health difficulties is different, and hearing from others can help us better understand what recovery can look like.</p>'
    . '<p>Watch our Recovery Stories video series where people with lived experiences share their journeys.</p>';
$still_needle = '1dPtSiGXhtM'; // #StillJustMe - Psychosis
if (is_array($home_flexi)) {
    $home_changed = false;
    foreach ($home_flexi as $i => $row) {
        if (($row['acf_fc_layout'] ?? '') !== 'story_slider') {
            continue;
        }
        if (($row['intro_text'] ?? '') !== $intro_html) {
            $home_flexi[$i]['intro_text'] = $intro_html;
            $home_changed = true;
        }
        $slides = is_array($row['slides'] ?? null) ? $row['slides'] : [];
        $kept = [];
        $removed = 0;
        foreach ($slides as $slide) {
            $embed = (string) ($slide['video_embed_url'] ?? '');
            if (str_contains($embed, $still_needle) || stripos($embed, 'StillJustMe') !== false) {
                $removed++;
                continue;
            }
            $kept[] = $slide;
        }
        if ($removed > 0) {
            $home_flexi[$i]['slides'] = array_values($kept);
            $home_changed = true;
        }
        $out[] = "OK — recovery stories: intro updated; removed StillJustMe slides={$removed}; remaining=" . count($kept);
    }
    if ($home_changed) {
        update_field('flexible_content_blocks', $home_flexi, $home_id);
        clean_post_cache($home_id);
        $out[] = 'OK — homepage story_slider saved';
    }
} else {
    $out[] = 'WARN — homepage flexi missing';
}

echo implode("\n", $out), "\n";
