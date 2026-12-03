<?php
/**
 * Homepage CMS snags from Rachel Hegarty (02 Dec 2026).
 *
 * Scoped brand swatches (not sitewide defaults):
 * - Homepage What we offer service accents
 * - Make a referral card backgrounds
 *
 * Also:
 * - Partners banner: comma after "quality care"
 * - DBT blog title: capital S in St Patrick's
 * - Hero heading: ensure space between profit / mental (if jammed)
 *
 * Usage: wp eval-file wp-content/themes/matrix-starter/scripts/fix-homepage-rachel-snags-2026-12-02.php
 * Browser: /wp-content/themes/matrix-starter/scripts/fix-homepage-rachel-snags-2026-12-02.php?key=rachel-homepage-2026-12-02
 */

if (! defined('ABSPATH')) {
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $remote = $_SERVER['REMOTE_ADDR'] ?? '';
    $allowed = str_contains($host, 'localhost')
        || str_contains($host, 'matrix-test.com')
        || in_array($remote, ['127.0.0.1', '::1'], true);
    if (! $allowed || ($_GET['key'] ?? '') !== 'rachel-homepage-2026-12-02') {
        http_response_code(403);
        exit;
    }
    require dirname(__DIR__, 4) . '/wp-load.php';
    header('Content-Type: text/plain; charset=utf-8');
}

$report = [];

// Rachel brand service swatches — apply only on named sections below.
$brand = [
    'teal' => '#6FC9C0', // RGB 111 201 192 — Inpatient / refer an adult
    'lemon' => '#F8DD6B', // RGB 248 221 107 — St Patrick's at Home
    'sage' => '#9AB6AF', // RGB 154 182 175 — Outpatient
    'day' => '#F4978E', // RGB 244 151 142 — Day programmes
];

// 1) Homepage — partners comma + What we offer accents + hero heading
$home_id = (int) get_option('page_on_front');
if ($home_id > 0) {
    $flexi = get_field('flexible_content_blocks', $home_id);
    if (is_array($flexi)) {
        $changed = false;
        foreach ($flexi as $i => $row) {
            if (($row['acf_fc_layout'] ?? '') === 'partners') {
                $heading = (string) ($row['heading_text'] ?? '');
                $fixed = preg_replace(
                    '/Committed to quality care(?!,)(\s+human rights)/i',
                    'Committed to quality care,$1',
                    $heading
                );
                if (is_string($fixed) && $fixed !== $heading) {
                    $flexi[$i]['heading_text'] = $fixed;
                    $changed = true;
                    $report[] = "partners heading: [$heading] → [$fixed]";
                }
            }

            if (($row['acf_fc_layout'] ?? '') !== 'what_we_offer') {
                continue;
            }

            $service_map = [
                'inpatient' => $brand['teal'],
                'at home' => $brand['lemon'],
                'homecare' => $brand['lemon'],
                'outpatient' => $brand['sage'],
                'dean' => $brand['sage'],
                'day programme' => $brand['day'],
                'day programmes' => $brand['day'],
            ];

            foreach (($row['services'] ?? []) as $si => $service) {
                $label = (string) ($service['service_title'] ?? $service['title'] ?? $service['heading'] ?? '');
                $title = strtolower($label);
                $target = '';
                foreach ($service_map as $needle => $hex) {
                    if (str_contains($title, $needle)) {
                        $target = $hex;
                        break;
                    }
                }
                // Fallback by index if title matching fails: teal, lemon, sage, day.
                if ($target === '') {
                    $by_index = [$brand['teal'], $brand['lemon'], $brand['sage'], $brand['day']];
                    $target = $by_index[$si % 4] ?? $brand['teal'];
                }
                $current = strtoupper(ltrim(trim((string) ($service['accent_color'] ?? '')), '#'));
                $wanted = strtoupper(ltrim($target, '#'));
                if ($current !== $wanted) {
                    $flexi[$i]['services'][$si]['accent_color'] = $target;
                    $changed = true;
                    $report[] = "homepage what_we_offer [{$label}] accent → {$target}";
                }
            }
        }
        if ($changed) {
            update_field('flexible_content_blocks', $flexi, $home_id);
            clean_post_cache($home_id);
        }
    }

    // Hero heading: unjam "profitmental" / "independentnot-for-profit" (field is heading_text)
    $hero = get_field('hero_content_blocks', $home_id);
    if (is_array($hero)) {
        $hero_changed = false;
        foreach ($hero as $hi => $hrow) {
            if (($hrow['acf_fc_layout'] ?? '') !== 'hero_slider') {
                continue;
            }
            foreach (($hrow['slides'] ?? []) as $si => $slide) {
                $heading = (string) ($slide['heading_text'] ?? $slide['heading'] ?? '');
                if ($heading === '') {
                    continue;
                }
                $fixed = preg_replace('/independent\s*\n\s*not-for-profit/i', 'independent not-for-profit', $heading);
                $fixed = preg_replace('/independentnot-for-profit/i', 'independent not-for-profit', (string) $fixed);
                $fixed = preg_replace('/profit\s*\n\s*mental/i', 'profit mental', (string) $fixed);
                $fixed = preg_replace('/profitmental/i', 'profit mental', (string) $fixed);
                $fixed = preg_replace('/not-for-profit\s*\n\s*mental/i', 'not-for-profit mental', (string) $fixed);
                if (is_string($fixed) && $fixed !== $heading) {
                    $hero[$hi]['slides'][$si]['heading_text'] = $fixed;
                    $hero_changed = true;
                    $report[] = "hero slide $si heading_text: [$heading] → [$fixed]";
                }
            }
        }
        if ($hero_changed) {
            update_field('hero_content_blocks', $hero, $home_id);
            clean_post_cache($home_id);
        }
    }

    // Recovery stories: move StillJustMe / psychosis campaign off first slide
    $flexi = get_field('flexible_content_blocks', $home_id);
    if (is_array($flexi)) {
        $stories_changed = false;
        foreach ($flexi as $i => $row) {
            if (($row['acf_fc_layout'] ?? '') !== 'story_slider') {
                continue;
            }
            $slides = $row['slides'] ?? [];
            if (! is_array($slides) || count($slides) < 2) {
                continue;
            }
            $first = $slides[0] ?? [];
            $blob = strtolower(wp_json_encode($first) ?: '');
            $is_campaign = str_contains($blob, '1dptsigxhtm')
                || str_contains($blob, 'stilljustme')
                || str_contains($blob, 'still-just-me')
                || (str_contains($blob, 'psychosis') && str_contains($blob, 'still'));
            if (! $is_campaign) {
                continue;
            }
            $first_slide = array_shift($slides);
            $slides[] = $first_slide;
            $flexi[$i]['slides'] = array_values($slides);
            $stories_changed = true;
            $report[] = 'recovery stories: moved StillJustMe/psychosis slide off first position';
        }
        if ($stories_changed) {
            update_field('flexible_content_blocks', $flexi, $home_id);
            clean_post_cache($home_id);
        }
    }
}

// 2) Make a referral boxes — apply on the live HCP landing (make-a-referral redirects there)
//    and on any dedicated make-a-referral page if present.
$referral_page_ids = [];
foreach ([
    'healthcare-professionals',
    'make-a-referral',
    'healthcare-professionals/make-a-referral',
] as $path) {
    $page = get_page_by_path($path);
    if ($page) {
        $referral_page_ids[(int) $page->ID] = $path;
    }
}
$q = new WP_Query([
    'post_type' => 'page',
    'title' => 'Make a referral',
    'posts_per_page' => 1,
    'post_status' => 'publish',
]);
if ($q->have_posts()) {
    $referral_page_ids[(int) $q->posts[0]->ID] = 'title:Make a referral';
}

$color_map = [
    'refer an adult' => $brand['teal'],
    'inpatient' => $brand['teal'],
    'st patrick' => $brand['lemon'],
    'at home' => $brand['lemon'],
    'homecare' => $brand['lemon'],
    'dean' => $brand['sage'],
    'outpatient' => $brand['sage'],
    'day service' => $brand['day'],
    'day programme' => $brand['day'],
    'adolescent' => $brand['day'],
];

foreach ($referral_page_ids as $referral_id => $path_label) {
    $flexi = get_field('flexible_content_blocks', $referral_id);
    if (! is_array($flexi)) {
        continue;
    }
    $changed = false;
    foreach ($flexi as $i => $row) {
        if (($row['acf_fc_layout'] ?? '') !== 'about_links_grid') {
            continue;
        }
        foreach (($row['links'] ?? []) as $li => $link) {
            $title = strtolower((string) ($link['title'] ?? ''));
            // Only colour the referral pathway cards Rachel called out — skip FAQs / insights etc.
            if (! preg_match('/refer|inpatient|outpatient|dean|day programme|day service|at home|homecare|adolescent/i', $title)) {
                continue;
            }
            foreach ($color_map as $needle => $hex) {
                if (! str_contains($title, $needle)) {
                    continue;
                }
                $current = strtoupper(ltrim(trim((string) ($link['card_bg_color'] ?? '')), '#'));
                $wanted = strtoupper(ltrim($hex, '#'));
                if ($current !== $wanted) {
                    $flexi[$i]['links'][$li]['card_bg_color'] = $hex;
                    $changed = true;
                    $report[] = "referral #{$referral_id} ({$path_label}) [{$link['title']}] card_bg_color → {$hex}";
                }
                break;
            }
        }
    }
    if ($changed) {
        update_field('flexible_content_blocks', $flexi, $referral_id);
        clean_post_cache($referral_id);
    }
}

// 3) DBT blog title capital S
$posts = get_posts([
    'post_type' => 'post',
    'numberposts' => 20,
    's' => 'dialectical behavioural therapy',
    'post_status' => ['publish', 'draft'],
]);
foreach ($posts as $post) {
    $title = $post->post_title;
    $fixed = preg_replace("/\bst\s+patrick('s|’s)/i", "St Patrick$1", $title);
    $fixed = preg_replace("/\bst\s+patrick’s/i", "St Patrick’s", (string) $fixed);
    $fixed = str_ireplace(['st patrick’s', 'st patrick\'s'], ["St Patrick’s", "St Patrick's"], (string) $fixed);
    if (is_string($fixed) && $fixed !== $title && stripos($fixed, 'St Patrick') !== false) {
        wp_update_post([
            'ID' => $post->ID,
            'post_title' => $fixed,
        ]);
        $report[] = "post #{$post->ID} title: [$title] → [$fixed]";
    }
}

if ($report === []) {
    echo "OK — no CMS changes needed (or fields empty on this env)\n";
} else {
    echo "OK — applied:\n- " . implode("\n- ", $report) . "\n";
}
