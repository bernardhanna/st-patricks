<?php
/**
 * SPMHS notes batch 2 (07 Dec 2026):
 * - Our history timeline heading → Our past
 * - Directions and parking sentence case
 * - Media queries: Email: CTA + full stop / crumb casing
 * - Our team: SMT intro casing + Paul Gilligan first
 * - HCP landing: Healthcare professionals crumb/heading, FAQ casing,
 *   Training Centre capital C, adolescent Willow lavender, webinars image
 * - Involuntary admissions: Form 5 list uses PDF icon treatment
 * - About Us Training Centre page → draft + covered by National Centre
 *
 * Browser: ?key=spmhs-notes-batch2-2026-12-07
 */
if (! defined('ABSPATH')) {
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $remote = $_SERVER['REMOTE_ADDR'] ?? '';
    $allowed = str_contains($host, 'localhost')
        || str_contains($host, 'matrix-test.com')
        || in_array($remote, ['127.0.0.1', '::1'], true);
    if (! $allowed || ($_GET['key'] ?? '') !== 'spmhs-notes-batch2-2026-12-07') {
        http_response_code(403);
        exit;
    }
    require dirname(__DIR__, 4) . '/wp-load.php';
    header('Content-Type: text/plain; charset=utf-8');
}

$out = [];

$save_flexi = static function (int $post_id, array $flexi) use (&$out): void {
    update_field('flexible_content_blocks', $flexi, $post_id);
    clean_post_cache($post_id);
};

// --- Our history: timeline heading ---
$history = get_page_by_path('about-us/our-history');
if ($history) {
    $flexi = get_field('flexible_content_blocks', $history->ID);
    $changed = false;
    if (is_array($flexi)) {
        foreach ($flexi as $i => $row) {
            if (($row['acf_fc_layout'] ?? '') !== 'timeline') {
                continue;
            }
            $heading = (string) ($row['heading'] ?? '');
            if (preg_match('/Our past,\s*present,?\s*and future/i', $heading)) {
                $flexi[$i]['heading'] = 'Our past';
                $changed = true;
            }
        }
        if ($changed) {
            $save_flexi($history->ID, $flexi);
            $out[] = 'OK — Our history timeline heading → Our past';
        } else {
            $out[] = 'OK — Our history timeline heading already Our past (or missing)';
        }
    }
} else {
    $out[] = 'FAIL — our-history missing';
}

// --- Directions and parking ---
$directions = get_page_by_path('service-users-and-visitors/directions-and-parking');
if ($directions) {
    $changed = false;
    if ($directions->post_title === 'Directions and Parking') {
        wp_update_post([
            'ID' => $directions->ID,
            'post_title' => 'Directions and parking',
        ]);
        $changed = true;
    }
    $flexi = get_field('flexible_content_blocks', $directions->ID);
    if (is_array($flexi)) {
        foreach ($flexi as $i => $row) {
            if (($row['acf_fc_layout'] ?? '') !== 'hero_with_breadcrumbs') {
                continue;
            }
            foreach (['heading', 'current_crumb_label'] as $field) {
                if (($row[$field] ?? '') === 'Directions and Parking') {
                    $flexi[$i][$field] = 'Directions and parking';
                    $changed = true;
                }
            }
        }
        if ($changed) {
            $save_flexi($directions->ID, $flexi);
        }
    }
    clean_post_cache($directions->ID);
    $out[] = $changed
        ? 'OK — Directions and parking sentence case'
        : 'OK — Directions and parking already sentence case';
} else {
    $out[] = 'FAIL — directions-and-parking missing';
}

// --- Media queries ---
$media = get_page_by_path('about-us/media-queries');
if ($media) {
    $flexi = get_field('flexible_content_blocks', $media->ID);
    $changed = false;
    if (is_array($flexi)) {
        foreach ($flexi as $i => $row) {
            $layout = $row['acf_fc_layout'] ?? '';
            if ($layout === 'hero_with_breadcrumbs') {
                if (($row['current_crumb_label'] ?? '') === 'Media Queries') {
                    $flexi[$i]['current_crumb_label'] = 'Media queries';
                    $changed = true;
                }
                // Drop leftover aside junk from a previous seed.
                if (isset($row['aside_heading']) && trim((string) $row['aside_heading']) !== '') {
                    $flexi[$i]['aside_heading'] = '';
                    $changed = true;
                }
                $hero_content = (string) ($row['content'] ?? '');
                if ($hero_content !== '' && ! preg_match('/[.!?](\s|<\/p>|$)/', trim(wp_strip_all_tags($hero_content)))) {
                    $flexi[$i]['content'] = preg_replace('#</p>\s*$#', '.</p>', rtrim($hero_content));
                    $changed = true;
                }
            }
            if ($layout === 'content' && stripos((string) ($row['content'] ?? ''), 'communications@stpatricks.ie') !== false) {
                $content = (string) $row['content'];
                // Prefer CTA button Email: …
                $email_btn = [
                    'title' => 'Email: communications@stpatricks.ie',
                    'url' => 'mailto:communications@stpatricks.ie',
                    'target' => '',
                ];
                if (empty($row['primary_button']) || ! is_array($row['primary_button'])
                    || ($row['primary_button']['title'] ?? '') !== $email_btn['title']) {
                    $flexi[$i]['primary_button'] = $email_btn;
                    $changed = true;
                }
                // Keep inline sentence with full stop.
                if (! str_ends_with(rtrim(wp_strip_all_tags($content)), '.')) {
                    $flexi[$i]['content'] = rtrim($content) . (str_ends_with(rtrim($content), '</p>') ? '' : '.');
                    if (str_ends_with(rtrim($content), '</p>') && ! str_ends_with(rtrim(wp_strip_all_tags($content)), '.')) {
                        $flexi[$i]['content'] = preg_replace('#</p>\s*$#', '.</p>', rtrim($content));
                    }
                    $changed = true;
                }
            }
        }
        if ($changed) {
            $save_flexi($media->ID, $flexi);
            $out[] = 'OK — Media queries Email: CTA / crumb / punctuation';
        } else {
            $out[] = 'OK — Media queries already matching SPMHS notes';
        }
    }
} else {
    $out[] = 'FAIL — media-queries missing';
}

// --- Our team SMT ---
$team = get_page_by_path('about-us/our-team');
if ($team) {
    $flexi = get_field('flexible_content_blocks', $team->ID);
    $changed = false;
    if (is_array($flexi)) {
        foreach ($flexi as $i => $row) {
            if (($row['acf_fc_layout'] ?? '') !== 'team_members') {
                continue;
            }
            $intro = (string) ($row['intro'] ?? '');
            if (str_contains($intro, 'Senior Management Team')) {
                $flexi[$i]['intro'] = str_replace('Senior Management Team', 'senior management team', $intro);
                $changed = true;
            }
        }
        if ($changed) {
            $save_flexi($team->ID, $flexi);
        }
    }
    // Order: Paul Gilligan, Medical Director, Director of Services, then others.
    $order = [
        334 => 1, // Paul Gilligan CEO
        335 => 2, // Professor Paul Fearon Medical Director
        336 => 3, // Mary Keane Director of Services
        333 => 4, // John Creedon Director of Nursing
    ];
    foreach ($order as $member_id => $menu_order) {
        $member = get_post($member_id);
        if (! $member || $member->post_type !== 'team_members') {
            continue;
        }
        if ((int) $member->menu_order !== $menu_order) {
            wp_update_post([
                'ID' => $member_id,
                'menu_order' => $menu_order,
            ]);
            $changed = true;
        }
    }
    $out[] = $changed
        ? 'OK — Our team SMT intro casing + Gilligan/MD/Services order'
        : 'OK — Our team SMT already ordered / casing ok';
    // Note Farrelly not in Leadership category locally.
    $farrelly = new WP_Query([
        's' => 'Farrelly',
        'post_type' => 'team_members',
        'posts_per_page' => 1,
        'post_status' => 'any',
    ]);
    if (! $farrelly->posts) {
        $out[] = 'NOTE — Mary Farrelly not in team_members CPT (title/order ask still blocked on content)';
    }
} else {
    $out[] = 'FAIL — our-team missing';
}

// --- HCP landing cards / hero ---
$hcp = get_page_by_path('healthcare-professionals');
if ($hcp) {
    $flexi = get_field('flexible_content_blocks', $hcp->ID);
    $changed = false;
    $webinar_img = wp_get_attachment_url(569) ?: '';
    $lavender = function_exists('matrix_get_brand_lavender_color')
        ? matrix_get_brand_lavender_color()
        : '#B4A8CE';
    if (is_array($flexi)) {
        foreach ($flexi as $i => $row) {
            if (($row['acf_fc_layout'] ?? '') === 'hero_with_breadcrumbs') {
                foreach (['heading', 'current_crumb_label'] as $field) {
                    if (($row[$field] ?? '') === 'Healthcare Professionals') {
                        $flexi[$i][$field] = 'Healthcare professionals';
                        $changed = true;
                    }
                }
            }
            if (($row['acf_fc_layout'] ?? '') !== 'about_links_grid') {
                continue;
            }
            $links = is_array($row['links'] ?? null) ? $row['links'] : [];
            foreach ($links as $li => $card) {
                $title = (string) ($card['title'] ?? '');
                $link_title = is_array($card['link'] ?? null) ? (string) ($card['link']['title'] ?? '') : '';
                if (strcasecmp($title, 'Frequently Asked Questions (FAQs)') === 0
                    || strcasecmp($title, 'Frequently Asked Questions') === 0) {
                    $flexi[$i]['links'][$li]['title'] = 'Frequently asked questions';
                    if ($link_title !== '') {
                        $flexi[$i]['links'][$li]['link']['title'] = 'Frequently asked questions';
                    }
                    $changed = true;
                }
                if (strcasecmp($title, 'Training centre') === 0) {
                    $flexi[$i]['links'][$li]['title'] = 'Training Centre';
                    if ($link_title !== '') {
                        $flexi[$i]['links'][$li]['link']['title'] = 'Training Centre';
                    }
                    $changed = true;
                }
                if (strcasecmp($title, 'Refer an adolescent') === 0) {
                    $flexi[$i]['links'][$li]['card_bg_color'] = $lavender;
                    $changed = true;
                }
                if (strcasecmp($title, 'Webinars and events') === 0
                    && empty($card['image_url']) && $webinar_img !== '') {
                    $flexi[$i]['links'][$li]['image_url'] = $webinar_img;
                    $changed = true;
                }
            }
        }
        if ($changed) {
            $save_flexi($hcp->ID, $flexi);
            $out[] = 'OK — HCP landing casing / Willow lavender adolescent / webinars image / Training Centre';
        } else {
            $out[] = 'OK — HCP landing already matching';
        }
    }
} else {
    $out[] = 'FAIL — healthcare-professionals missing';
}

// --- Involuntary Form 5 PDF icon treatment ---
$involuntary = get_page_by_path('healthcare-professionals/involuntary-admissions');
if ($involuntary) {
    $flexi = get_field('flexible_content_blocks', $involuntary->ID);
    $changed = false;
    if (is_array($flexi)) {
        foreach ($flexi as $i => $row) {
            if (($row['acf_fc_layout'] ?? '') !== 'content') {
                continue;
            }
            $content = (string) ($row['content'] ?? '');
            if ($content === '' || stripos($content, 'Form 5') === false) {
                continue;
            }
            if (preg_match('#<li[^>]*has-pdf-link[^>]*>[\s\S]*?href="https://www\.mhcirl\.ie/for_H_Prof/Forms/"#i', $content)) {
                continue;
            }
            $new = preg_replace(
                '#<li>\s*<a href="(https://www\.mhcirl\.ie/for_H_Prof/Forms/)"([^>]*)>#i',
                '<li class="has-pdf-link"><a href="$1" class="is-pdf-link"$2>',
                $content,
                1
            );
            if (is_string($new) && $new !== $content) {
                // Avoid duplicate class= if the anchor already had one.
                $new = preg_replace(
                    '#class="is-pdf-link"(\s+class=")#i',
                    'class="is-pdf-link ',
                    $new,
                    1
                ) ?? $new;
                $flexi[$i]['content'] = $new;
                $changed = true;
            }
        }
        if ($changed) {
            $save_flexi($involuntary->ID, $flexi);
            $out[] = 'OK — Involuntary Form 5 list uses PDF icon classes';
        } else {
            $out[] = 'OK — Involuntary Form 5 already PDF-icon treated (or markup changed)';
        }
    }
} else {
    $out[] = 'FAIL — involuntary-admissions missing';
}

// --- About Us Training Centre delete (covered by National Centre) ---
$training = get_page_by_path('about-us/our-present-and-future/training-centre');
if ($training && $training->post_status === 'publish') {
    wp_update_post([
        'ID' => $training->ID,
        'post_status' => 'draft',
    ]);
    clean_post_cache($training->ID);
    $out[] = "OK — About Us Training Centre id {$training->ID} set to draft (redirect via theme map → National Centre)";
} elseif ($training) {
    $out[] = "OK — About Us Training Centre already {$training->post_status}";
} else {
    $out[] = 'OK — About Us Training Centre path already gone';
}

echo implode("\n", $out), "\n";
