<?php
/**
 * Closeouts 07 Dec 2026:
 * - Refer an adult: sentence case, remove testimonials, video order + posters, SPUH/SPL only
 * - Careers: reuploaded Careers.docx copy
 * - Homepage nurse hero: replace nursing-staff-hero with Drive nurse portrait
 *
 * Browser: ?key=spmhs-closeouts-refer-careers-nurse-2026-12-07
 */
if (! defined('ABSPATH')) {
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $remote = $_SERVER['REMOTE_ADDR'] ?? '';
    $allowed = str_contains($host, 'localhost')
        || str_contains($host, 'matrix-test.com')
        || in_array($remote, ['127.0.0.1', '::1'], true);
    if (! $allowed || ($_GET['key'] ?? '') !== 'spmhs-closeouts-refer-careers-nurse-2026-12-07') {
        http_response_code(403);
        exit;
    }
    require dirname(__DIR__, 4) . '/wp-load.php';
    header('Content-Type: text/plain; charset=utf-8');
}

require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

$out = [];

/**
 * @return int Attachment ID or 0
 */
function matrix_closeout_sideload_image(string $url, string $title, string $cache_key): int
{
    if ($url === '') {
        return 0;
    }

    $existing = get_posts([
        'post_type' => 'attachment',
        'post_status' => 'inherit',
        'posts_per_page' => 1,
        'meta_query' => [
            [
                'key' => '_matrix_seed_figma_key',
                'value' => $cache_key,
            ],
        ],
    ]);

    if ($existing !== []) {
        return (int) $existing[0]->ID;
    }

    $tmp = download_url($url, 60);
    if (is_wp_error($tmp)) {
        return 0;
    }

    $path = parse_url($url, PHP_URL_PATH);
    $filename = $path ? basename($path) : 'asset.jpg';
    if (! preg_match('/\.(jpe?g|png|gif|webp)$/i', $filename)) {
        $filename .= '.jpg';
    }

    $attachment_id = media_handle_sideload([
        'name' => sanitize_file_name($filename),
        'tmp_name' => $tmp,
    ], 0, $title);

    if (is_wp_error($attachment_id)) {
        @unlink($tmp);

        return 0;
    }

    update_post_meta((int) $attachment_id, '_matrix_seed_figma_key', $cache_key);
    update_post_meta((int) $attachment_id, '_matrix_seed_figma_url', $url);

    return (int) $attachment_id;
}

/**
 * Prefer a local file path when present (nurse portrait from Drive download).
 *
 * @return int Attachment ID or 0
 */
function matrix_closeout_sideload_local(string $path, string $title, string $cache_key): int
{
    if ($path === '' || ! is_readable($path)) {
        return 0;
    }

    $existing = get_posts([
        'post_type' => 'attachment',
        'post_status' => 'inherit',
        'posts_per_page' => 1,
        'meta_query' => [
            [
                'key' => '_matrix_seed_figma_key',
                'value' => $cache_key,
            ],
        ],
    ]);

    if ($existing !== []) {
        return (int) $existing[0]->ID;
    }

    $tmp = wp_tempnam(basename($path));
    if (! $tmp || ! copy($path, $tmp)) {
        return 0;
    }

    $attachment_id = media_handle_sideload([
        'name' => sanitize_file_name(basename($path)),
        'tmp_name' => $tmp,
    ], 0, $title);

    if (is_wp_error($attachment_id)) {
        @unlink($tmp);

        return 0;
    }

    update_post_meta((int) $attachment_id, '_matrix_seed_figma_key', $cache_key);

    return (int) $attachment_id;
}

function matrix_closeout_faq_item(string $title, string $html): array
{
    return [
        'title' => $title,
        'starts_open' => false,
        'content_rows' => [
            [
                'row_type' => 'text',
                'icon_key' => '',
                'icon' => false,
                'content' => $html,
                'pdf_documents' => false,
                'link_cards' => false,
                'external_links' => false,
            ],
        ],
    ];
}

// ---------------------------------------------------------------------------
// 1) Refer an adult for inpatient care
// ---------------------------------------------------------------------------
$refer = get_page_by_path('healthcare-professionals/refer-an-adult-for-inpatient-care');
if (! $refer) {
    $out[] = 'FAIL — refer adult page missing';
} else {
    $rid = (int) $refer->ID;
    if ($refer->post_title !== 'Refer an adult for inpatient care') {
        wp_update_post([
            'ID' => $rid,
            'post_title' => 'Refer an adult for inpatient care',
        ]);
        $out[] = 'OK — refer adult page title sentence case';
    }

    $poster_expect = matrix_closeout_sideload_image(
        'https://img.youtube.com/vi/_Qz7oaebdO8/maxresdefault.jpg',
        'What to expect as an inpatient',
        'yt-poster-_Qz7oaebdO8'
    );
    $poster_facilities = matrix_closeout_sideload_image(
        'https://img.youtube.com/vi/mQmYjdN9f6E/maxresdefault.jpg',
        'Our inpatient facilities and activities',
        'yt-poster-mQmYjdN9f6E'
    );

    $spuh_url = get_permalink(711) ?: home_url('/st-patricks-university-hospital/');
    $lucan_url = get_permalink(712) ?: home_url('/st-patricks-hospital-lucan/');

    $flex = get_field('flexible_content_blocks', $rid);
    if (! is_array($flex)) {
        $out[] = 'FAIL — refer adult has no flexi';
    } else {
        $new = [];
        foreach ($flex as $row) {
            $layout = (string) ($row['acf_fc_layout'] ?? '');

            if ($layout === 'testimonials') {
                $out[] = 'OK — removed testimonials block from refer adult';
                continue;
            }

            if ($layout === 'hero_with_breadcrumbs') {
                $row['heading'] = 'Refer an adult for inpatient care';
            }

            if ($layout === 'referral_action_cards') {
                $row['left_title'] = 'Make a referral via Healthlink';
                $row['right_title'] = 'Download our adult referral form';
                if (is_array($row['left_button'] ?? null)) {
                    $row['left_button']['title'] = 'Make a referral via Healthlink';
                }
                if (is_array($row['right_button'] ?? null)) {
                    $row['right_button']['title'] = 'Download our adult referral form';
                }
                $out[] = 'OK — referral CTA boxes sentence case (Healthlink kept)';
            }

            if ($layout === 'video_showcase') {
                $row['slides'] = [
                    [
                        'poster_image' => $poster_expect > 0 ? $poster_expect : ($row['slides'][0]['poster_image'] ?? false),
                        'video_source_type' => 'embed_url',
                        'video_embed_url' => 'https://www.youtube.com/watch?v=_Qz7oaebdO8',
                        'local_video_file' => false,
                        'caption' => 'What to expect as an inpatient',
                        'cta_link' => '',
                    ],
                    [
                        'poster_image' => $poster_facilities > 0 ? $poster_facilities : ($row['slides'][1]['poster_image'] ?? false),
                        'video_source_type' => 'embed_url',
                        'video_embed_url' => 'https://www.youtube.com/watch?v=mQmYjdN9f6E',
                        'local_video_file' => false,
                        'caption' => 'Our inpatient facilities and activities',
                        'cta_link' => '',
                    ],
                ];
                $out[] = 'OK — videos: What to expect first, facilities second + YT posters'
                    . " (posters={$poster_expect}/{$poster_facilities})";
            }

            if ($layout === 'locations_grid') {
                $spuh_img = null;
                $lucan_img = null;
                foreach (($row['cards'] ?? []) as $card) {
                    $title = (string) ($card['title'] ?? '');
                    if (stripos($title, 'University Hospital') !== false || stripos($title, 'SPUH') !== false) {
                        $spuh_img = $card['image'] ?? null;
                    }
                    if (stripos($title, 'Lucan') !== false) {
                        $lucan_img = $card['image'] ?? null;
                    }
                }
                $row['cards'] = [
                    [
                        'image' => $spuh_img,
                        'title' => "St Patrick's University Hospital (SPUH)",
                        'link' => [
                            'title' => "St Patrick's University Hospital (SPUH)",
                            'url' => $spuh_url,
                            'target' => '_self',
                        ],
                    ],
                    [
                        'image' => $lucan_img,
                        'title' => "St Patrick's Hospital Lucan",
                        'link' => [
                            'title' => "St Patrick's Hospital Lucan",
                            'url' => $lucan_url,
                            'target' => '_self',
                        ],
                    ],
                ];
                $out[] = 'OK — locations: SPUH then SPL only (Willow/Dean removed)';
            }

            if ($layout === 'faqs' || $layout === 'content_accordion') {
                if (! empty($row['heading']) && stripos((string) $row['heading'], 'Frequently') !== false) {
                    $row['heading'] = 'Frequently asked questions';
                }
            }

            $new[] = $row;
        }

        update_field('flexible_content_blocks', $new, $rid);
        clean_post_cache($rid);
        $out[] = "OK — refer adult flexi saved (page {$rid})";
    }
}

// ---------------------------------------------------------------------------
// 2) Careers — Careers.docx reupload
// ---------------------------------------------------------------------------
$careers = get_page_by_path('about-us/careers') ?: get_page_by_path('careers');
if (! $careers) {
    $out[] = 'FAIL — careers page missing';
} else {
    $cid = (int) $careers->ID;
    $apply_url = home_url('/about-us/careers/recruitment-and-useful-information/how-to-apply-for-a-role/');
    $vacancies_anchor = get_permalink($cid) . '#careers-archive';

    require_once get_stylesheet_directory() . '/scripts/lib/orlaith-page-helpers.php';
    if (function_exists('matrix_orlaith_set_seo')) {
        matrix_orlaith_set_seo(
            $cid,
            "Careers | Join St Patrick's Mental Health Services",
            "Explore career opportunities at St Patrick's Mental Health Services. Make a difference, grow your skills, and join a team dedicated to making a difference."
        );
        $out[] = 'OK — careers Rank Math SEO from Careers.docx';
    }

    $why_html = '<p>Our staff make everything we do possible. Working across diverse clinical and non-clinical roles, they support individuals towards mental health recovery every day. By joining us, you become part of a team that, with over 250 years of experience, is proud of its rich history but is always driving innovation and looking towards an exciting future.</p>';

    $offer_html = '<p>As Ireland’s largest independent, not-for-profit mental health service provider, we are committed to building and growing an innovative workplace where all staff are empowered and encouraged to reach their full potential. We take career development seriously, offering many opportunities for collaborative working, skills and knowledge development and career advancement. We are an equal opportunities employer.</p>'
        . '<p>We offer many employee benefits, including:</p>'
        . '<ul>'
        . '<li>Competitive salaries and remuneration packages</li>'
        . '<li>Pension scheme</li>'
        . '<li>Generous annual leave</li>'
        . '<li>Ongoing training</li>'
        . '<li>Funding for further education, and paid study leave</li>'
        . '<li>Flexible working arrangements, including remote and hybrid options where appropriate</li>'
        . '<li>Support for career advancement and professional development</li>'
        . '<li>Subsidised canteen and onsite gym</li>'
        . '<li>Central locations with Bike to Work and Taxsaver Commuter schemes</li>'
        . '<li>An award-winning menopause workplace programme</li>'
        . '</ul>';

    $explore_html = '<p>If you would like to work with us, you can <a href="' . esc_url($vacancies_anchor) . '">see our latest vacancies here</a>.</p>'
        . '<p>If a role or area you are interested in is not currently advertised, you can <a href="' . esc_url($apply_url) . '">use our online form</a> or email your cover letter and CV to our Human Resources (HR) Department at <a href="mailto:hr@stpatricks.ie">hr@stpatricks.ie</a>.</p>'
        . '<p>Please get in touch with the HR Department if you have any questions or need any help with your application: email <a href="mailto:hr@stpatricks.ie">hr@stpatricks.ie</a> or call 01 249 3435. We cannot accept paper applications; all applications must be made online.</p>';

    $hero_html = '<p>Our mission is to make a positive difference in the care of people experiencing mental health difficulties. We are looking for dedicated and motivated people who share our vision and can help us to achieve this goal.</p>'
        . '<p>At St Patrick’s Mental Health Services, you will play a vital role in providing meaningful mental health support, working in an environment that encourages collaboration, learning, and professional growth.</p>';

    $faq_items = [
        matrix_closeout_faq_item(
            'How do I apply for a job at St Patrick’s Mental Health Services?',
            '<p>All applications must be submitted online through our careers portal. You can view our latest vacancies and apply directly through the listing. We cannot accept paper applications.</p>'
        ),
        matrix_closeout_faq_item(
            'Can I submit a CV if there are no suitable vacancies?',
            '<p>Yes. If a role or area of interest is not currently advertised, you can submit your CV and cover letter using our <a href="' . esc_url($apply_url) . '">online form</a> or email them to <a href="mailto:hr@stpatricks.ie">hr@stpatricks.ie</a>. We will retain your details and contact you if a suitable opportunity arises.</p>'
        ),
        matrix_closeout_faq_item(
            'What types of roles are available?',
            '<p>We employ staff in a wide range of clinical and non-clinical roles, including nursing, medical, psychology, therapy, healthcare support, administration, facilities and corporate services. Vacancies are updated regularly on our careers page.</p>'
        ),
        matrix_closeout_faq_item(
            'Do you offer professional development and training?',
            '<p>Yes. We are committed to supporting ongoing professional development. We offer training opportunities, paid study leave, and funding for further education, depending on role and eligibility.</p>'
        ),
        matrix_closeout_faq_item(
            'Do you offer flexible working arrangements?',
            '<p>Where possible, we offer flexible working arrangements, including remote or hybrid options for certain roles. Availability depends on the nature of the position.</p>'
        ),
        matrix_closeout_faq_item(
            'What employee benefits do you provide?',
            '<p>We offer competitive salaries, a pension scheme, generous annual leave, professional development support, flexible working options, subsidised canteen facilities, onsite gym access and commuter supports. Full details are provided at offer stage.</p>'
        ),
        matrix_closeout_faq_item(
            'Are you an equal opportunities employer?',
            '<p>Yes. St Patrick’s Mental Health Services is an equal opportunities employer. We are committed to building an inclusive workplace where all staff feel valued and supported.</p>'
        ),
        matrix_closeout_faq_item(
            'Who can I contact if I have questions about my application?',
            '<p>If you have any questions about a vacancy or the application process, you can contact our HR Department at <a href="mailto:hr@stpatricks.ie">hr@stpatricks.ie</a> or call 01 249 3435.</p>'
        ),
    ];

    $flex = get_field('flexible_content_blocks', $cid);
    if (! is_array($flex)) {
        $out[] = 'FAIL — careers has no flexi';
    } else {
        $new = [];
        $inserted_explore = false;
        foreach ($flex as $row) {
            $layout = (string) ($row['acf_fc_layout'] ?? '');

            if ($layout === 'hero_with_breadcrumbs') {
                $row['heading'] = "Careers at St Patrick's";
                $row['content'] = $hero_html;
            }

            if ($layout === 'content') {
                $heading = trim((string) ($row['heading'] ?? ''));
                if (strcasecmp($heading, 'Why work with us') === 0) {
                    $row['heading'] = 'Why work with us';
                    $row['content'] = $why_html;
                } elseif (strcasecmp($heading, 'What we offer our staff') === 0) {
                    $row['heading'] = 'What we offer our staff';
                    $row['content'] = $offer_html;
                } elseif (strcasecmp($heading, 'Explore careers') === 0) {
                    $row['content'] = $explore_html;
                    $inserted_explore = true;
                }
            }

            if (in_array($layout, ['careers_archive', 'careers'], true) && ! $inserted_explore) {
                $new[] = [
                    'acf_fc_layout' => 'content',
                    'heading' => 'Explore careers',
                    'heading_tag' => 'h2',
                    'content' => $explore_html,
                    'vertical_padding' => 'default',
                    'padding_settings' => false,
                ];
                $inserted_explore = true;
                $out[] = 'OK — inserted Explore careers section before vacancies';
            }

            if (in_array($layout, ['careers_archive', 'careers'], true)) {
                $row['heading'] = 'Current vacancies';
            }

            if ($layout === 'content_accordion') {
                $row['heading'] = 'Frequently asked questions';
                $row['heading_tag'] = 'h2';
                $row['items'] = $faq_items;
                $out[] = 'OK — careers FAQs replaced from Careers.docx';
            }

            if ($layout === 'useful_links') {
                $row['heading'] = 'Useful links';
                if (! empty($row['links']) && is_array($row['links'])) {
                    foreach ($row['links'] as $li => $link_row) {
                        $title = (string) ($link_row['link']['title'] ?? '');
                        if (strcasecmp($title, 'Recruitment and Useful Information') === 0) {
                            $row['links'][$li]['link']['title'] = 'Recruitment and useful information';
                        }
                        if (strcasecmp($title, 'Staff Wellbeing') === 0) {
                            $row['links'][$li]['link']['title'] = 'Staff wellbeing';
                        }
                    }
                }
            }

            $new[] = $row;
        }

        update_field('flexible_content_blocks', $new, $cid);
        clean_post_cache($cid);
        $out[] = "OK — careers copy from Careers.docx applied (page {$cid})";
    }
}

// ---------------------------------------------------------------------------
// 3) Homepage nurse image (carousel slide with nursing-staff-hero)
// ---------------------------------------------------------------------------
$nurse_local = get_stylesheet_directory() . '/scripts/assets/nurse-portrait-1920.jpg';
if (! is_readable($nurse_local)) {
    $nurse_local = '/tmp/spmhs-closeouts/nurse-1920.jpg';
}
$nurse_id = matrix_closeout_sideload_local(
    $nurse_local,
    'Nurse portrait (homepage hero replacement)',
    'drive-nurse-portrait-1920-2026-11'
);

if ($nurse_id <= 0) {
    // Staging/fallback: pull from Drive via public export if local missing.
    $nurse_id = matrix_closeout_sideload_image(
        'https://drive.google.com/uc?export=download&id=1ExAtAjBFyEPe_oiJaPdgFxJ2ybtvsbNZ',
        'Nurse portrait (homepage hero replacement)',
        'drive-nurse-portrait-1920-2026-11'
    );
}

$home_id = (int) (get_option('page_on_front') ?: 77);
$hero = get_field('hero_content_blocks', $home_id);
if (! is_array($hero) || $hero === []) {
    $out[] = 'FAIL — homepage hero_content_blocks missing';
} elseif ($nurse_id <= 0) {
    $out[] = 'FAIL — nurse portrait sideload failed (Drive/local)';
} else {
    $replaced = 0;
    foreach ($hero as $hi => $block) {
        if (($block['acf_fc_layout'] ?? '') !== 'hero_slider') {
            continue;
        }
        foreach (($block['slides'] ?? []) as $si => $slide) {
            $img = $slide['hero_image'] ?? null;
            $img_id = is_array($img) ? (int) ($img['ID'] ?? $img['id'] ?? 0) : (int) $img;
            $file = $img_id > 0 ? (string) get_post_meta($img_id, '_wp_attached_file', true) : '';
            if ($img_id === 4068 || str_contains($file, 'nursing-staff-hero')) {
                $hero[$hi]['slides'][$si]['hero_image'] = $nurse_id;
                $replaced++;
            }
        }
    }
    if ($replaced > 0) {
        update_field('hero_content_blocks', $hero, $home_id);
        clean_post_cache($home_id);
        $out[] = "OK — homepage nurse slide replaced with Drive portrait (att {$nurse_id}, slides={$replaced})";
    } else {
        // Force slide index 1 if filename match missed on staging.
        if (isset($hero[0]['slides'][1])) {
            $hero[0]['slides'][1]['hero_image'] = $nurse_id;
            update_field('hero_content_blocks', $hero, $home_id);
            clean_post_cache($home_id);
            $out[] = "OK — homepage slide[1] nurse image forced to portrait att {$nurse_id}";
        } else {
            $out[] = 'WARN — nurse image loaded but no matching hero slide found';
        }
    }
}

$out[] = 'DONE';
echo implode("\n", $out) . "\n";
