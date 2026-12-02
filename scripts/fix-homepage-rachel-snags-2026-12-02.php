<?php
/**
 * Homepage CMS snags from Rachel Hegarty (02 Dec 2026).
 *
 * - Partners banner: comma after "quality care"
 * - Make a referral card tones mapped to brand services
 * - DBT blog title: capital S in St Patrick's
 * - Hero heading: ensure space between profit / mental (if jammed)
 *
 * Usage: wp eval-file wp-content/themes/matrix-starter/scripts/fix-homepage-rachel-snags-2026-12-02.php
 */

if (! defined('ABSPATH')) {
    require dirname(__DIR__, 4) . '/wp-load.php';
}

$report = [];

// 1) Partners heading comma
$home_id = (int) get_option('page_on_front');
if ($home_id > 0) {
    $flexi = get_field('flexible_content_blocks', $home_id);
    if (is_array($flexi)) {
        $changed = false;
        foreach ($flexi as $i => $row) {
            if (($row['acf_fc_layout'] ?? '') !== 'partners') {
                continue;
            }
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
        if ($changed) {
            update_field('flexible_content_blocks', $flexi, $home_id);
        }
    }

    // Hero heading: unjam "profitmental" / newline join without space
    $hero = get_field('hero_content_blocks', $home_id);
    if (is_array($hero)) {
        $hero_changed = false;
        foreach ($hero as $hi => $hrow) {
            if (($hrow['acf_fc_layout'] ?? '') !== 'hero_slider') {
                continue;
            }
            foreach (($hrow['slides'] ?? []) as $si => $slide) {
                $heading = (string) ($slide['heading'] ?? '');
                if ($heading === '') {
                    continue;
                }
                $fixed = preg_replace('/profit\s*\n\s*mental/i', "profit\nmental", $heading);
                $fixed = preg_replace('/profitmental/i', 'profit mental', (string) $fixed);
                $fixed = preg_replace('/not-for-profit\s*\n\s*mental/i', "not-for-profit\nmental", (string) $fixed);
                // Prefer a clear space on one line if still jammed visually
                if (preg_match('/not-for-profit\s*\n\s*mental/i', (string) $fixed)) {
                    $fixed = preg_replace('/not-for-profit\s*\n\s*mental/i', 'not-for-profit mental', (string) $fixed);
                }
                if (is_string($fixed) && $fixed !== $heading) {
                    $hero[$hi]['slides'][$si]['heading'] = $fixed;
                    $hero_changed = true;
                    $report[] = "hero slide $si heading updated";
                }
            }
        }
        if ($hero_changed) {
            update_field('hero_content_blocks', $hero, $home_id);
        }
    }
}

// 2) Make a referral — map card tones to brand services
$referral_id = 0;
foreach (['make-a-referral', 'healthcare-professionals/make-a-referral'] as $path) {
    $page = get_page_by_path($path);
    if ($page) {
        $referral_id = (int) $page->ID;
        break;
    }
}
if ($referral_id === 0) {
    $q = new WP_Query([
        'post_type' => 'page',
        'title' => 'Make a referral',
        'posts_per_page' => 1,
        'post_status' => 'publish',
    ]);
    if ($q->have_posts()) {
        $referral_id = (int) $q->posts[0]->ID;
    }
}

if ($referral_id > 0) {
    $flexi = get_field('flexible_content_blocks', $referral_id);
    if (is_array($flexi)) {
        $tone_map = [
            'refer an adult' => 'bg1', // Teal inpatient
            'inpatient' => 'bg1',
            'st patrick' => 'bg2', // Lemon at home
            'at home' => 'bg2',
            'dean' => 'bg3', // Sage outpatient
            'outpatient' => 'bg3',
            'day service' => 'bg4',
            'day programme' => 'bg4',
            'adolescent' => 'bg4',
        ];
        $changed = false;
        foreach ($flexi as $i => $row) {
            if (($row['acf_fc_layout'] ?? '') !== 'about_links_grid') {
                continue;
            }
            foreach (($row['links'] ?? []) as $li => $link) {
                $title = strtolower((string) ($link['title'] ?? ''));
                foreach ($tone_map as $needle => $tone) {
                    if (str_contains($title, $needle)) {
                        if (($link['card_tone'] ?? '') !== $tone) {
                            $flexi[$i]['links'][$li]['card_tone'] = $tone;
                            $changed = true;
                            $report[] = "referral #{$referral_id} [{$link['title']}] → {$tone}";
                        }
                        break;
                    }
                }
            }
        }
        if ($changed) {
            update_field('flexible_content_blocks', $flexi, $referral_id);
        }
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
    // Normalise "st Patrick’s" specifically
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
