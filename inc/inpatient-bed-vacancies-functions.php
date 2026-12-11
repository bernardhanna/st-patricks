<?php

function matrix_normalize_inpatient_bed_vacancy_item($item, $defaults = [])
{
    $status_background_color = trim((string) ($item['status_background_color'] ?? ''));

    if ($status_background_color === '') {
        $status_background_color = (string) ($defaults['status_background_color'] ?? '#C3DBAE');
    }

    return [
        'bed_count' => max(0, (int) ($item['bed_count'] ?? 0)),
        'location_title' => trim((string) ($item['location_title'] ?? '')),
        'location_subtitle' => trim((string) ($item['location_subtitle'] ?? '')),
        'disclaimer' => trim((string) ($item['disclaimer'] ?? '')),
        'status_background_color' => $status_background_color,
    ];
}

function matrix_normalize_inpatient_bed_vacancy_items($rows, $defaults = [])
{
    if (! is_array($rows)) {
        return [];
    }

    $items = [];

    foreach ($rows as $row) {
        if (! is_array($row)) {
            continue;
        }

        $item = matrix_normalize_inpatient_bed_vacancy_item($row, $defaults);

        if ($item['location_title'] === '' && $item['disclaimer'] === '') {
            continue;
        }

        $items[] = $item;
    }

    return $items;
}

function matrix_format_inpatient_bed_vacancy_location_label($item)
{
    $title = trim((string) ($item['location_title'] ?? ''));
    $subtitle = trim((string) ($item['location_subtitle'] ?? ''));

    if ($title === '') {
        return '';
    }

    if ($subtitle === '') {
        return $title;
    }

    return sprintf('%s (%s)', $title, $subtitle);
}

function matrix_resolve_inpatient_bed_vacancies_updated_label($updated_text)
{
    return trim((string) $updated_text);
}

function matrix_inpatient_bed_vacancy_status_foreground_color(string $background_color): string
{
    $hex = strtolower(ltrim(trim($background_color), '#'));

    // Client beds.html uses white type on full (red) / vacant (green) cells.
    if (in_array($hex, ['ff504b', '71c167'], true)) {
        return '#FFFFFF';
    }

    return '';
}

/**
 * Vacancy rows + copy from the client beds.html upload (example dated 30/11/2026).
 *
 * @return array<string, mixed>
 */
function matrix_inpatient_bed_vacancies_from_beds_html_example(): array
{
    $home = function_exists('home_url') ? home_url('/') : '/';
    $inpatient = function_exists('home_url') ? home_url('/what-we-offer/inpatient-care/') : '/what-we-offer/inpatient-care/';
    $homecare = function_exists('home_url') ? home_url('/what-we-offer/st-patricks-at-home/') : '/what-we-offer/st-patricks-at-home/';
    $team = function_exists('home_url') ? home_url('/about-us/our-team/') : '/about-us/our-team/';
    $programmes = function_exists('home_url') ? home_url('/programmes-therapies/') : '/programmes-therapies/';
    $dean = function_exists('home_url') ? home_url('/what-we-offer/outpatient-care-dean-clinics/') : '/what-we-offer/outpatient-care-dean-clinics/';
    $refer = function_exists('home_url') ? home_url('/healthcare-professionals/') : '/healthcare-professionals/';

    $notes = '<h2>Notes on our bed vacancies</h2>'
        . '<p>Please note that the numbers of <a href="' . esc_url($inpatient) . '">adult inpatient</a> vacancies shown in the table above are total figures for vacant beds on our different wards and services, such as our age-specific wards, our acute care ward, our addiction centre, and more. Additionally, the figures reflect vacancies at midnight on the given date, and so may not include admissions that are scheduled to take place in the following 24 hours.</p>'
        . '<p>In addition to our inpatient services, we operate a <a href="' . esc_url($homecare) . '">Homecare Hub</a>, through which our <a href="' . esc_url($team) . '">multidisciplinary teams</a> provide comprehensive care to service users remotely in their own homes. We also provide <a href="' . esc_url($programmes) . '">day care services</a> through our Wellness and Recovery Centre and outpatient care through our <a href="' . esc_url($dean) . '">Dean Clinic network</a>.</p>'
        . '<p>When we receive a <a href="' . esc_url($refer) . '">referral to our services</a>, we complete an assessment to identify the service that would be most appropriate to the person\'s needs. While we may have vacancies available at a given time, these vacancies may not currently be in wards or services that best meet the person\'s needs. Because of this, there can be a period of time between a referral being received and the person beginning treatment.</p>'
        . '<p>Please be assured that, following assessment, our team aims to identify and make the most appropriate service available to people as soon as possible.</p>'
        . '<p>If you have a query about adult referrals, please contact our Referrals and Assessment Unit by <a href="tel:012493635">calling 01 249 3635</a>.</p>'
        . '<p>For queries on adolescent inpatient or Homecare referrals, please contact Willow Grove Adolescent Unit directly by <a href="tel:012493687">calling 01 249 3687</a>.</p>'
        . '<p>GPs and healthcare professionals can refer to our services: <a href="' . esc_url($refer) . '">find out more about making a referral here</a>.</p>';

    return [
        'acf_fc_layout' => 'inpatient_bed_vacancies',
        'heading' => 'Current Inpatient Bed Vacancies',
        'heading_tag' => 'h2',
        'updated_text' => '(updated 00:00 - 30/11/2026)',
        'vacancy_items' => [
            [
                'bed_count' => 34,
                'location_title' => 'Adult Inpatient Bed Vacancies',
                'location_subtitle' => 'St Patrick\'s University Hospital and St Patrick\'s Hospital Lucan',
                'disclaimer' => '',
                'status_background_color' => '#71c167',
            ],
            [
                'bed_count' => 0,
                'location_title' => 'Adolescent Inpatient Bed Vacancies',
                'location_subtitle' => 'Willow Grove',
                'disclaimer' => '',
                'status_background_color' => '#ff504b',
            ],
        ],
        'notes' => $notes,
        'section_background_color' => '#FFFFFF',
        'card_background_color' => '#FFFFFF',
        'heading_color' => '#1E244B',
        'updated_color' => '#5F6478',
        'location_color' => '#1E244B',
        'disclaimer_color' => '#5F6478',
        'count_color' => '#1E244B',
        'beds_label_color' => '#1E244B',
        'underline_color' => '#6FC9C0',
        // Integer rem only (Tailwind safelist). Small bottom so the next section
        // (Our inpatient/adolescent services) does not sit under a double stack.
        'vertical_padding' => 'custom',
        'padding_settings' => [
            ['screen_size' => 'mob', 'padding_top' => '3', 'padding_bottom' => '1'],
            ['screen_size' => 'lg', 'padding_top' => '4', 'padding_bottom' => '1'],
        ],
    ];
}

function matrix_get_inpatient_bed_vacancies_defaults()
{
    return [
        'heading' => 'Current Inpatient Bed Vacancies',
        'updated_text' => '',
        'section_background_color' => '#FBF8F3',
        'card_background_color' => '#FFFFFF',
        'heading_color' => '#1E244B',
        'updated_color' => '#5F6478',
        'location_color' => '#1E244B',
        'disclaimer_color' => '#5F6478',
        'count_color' => '#1E244B',
        'beds_label_color' => '#1E244B',
        'underline_color' => '#6FC9C0',
        'status_background_color' => '#C3DBAE',
    ];
}
