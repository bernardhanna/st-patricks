<?php

require_once dirname(__DIR__, 2) . '/inc/inpatient-bed-vacancies-functions.php';

test('inpatient bed vacancy item normalization applies defaults and trims text', function () {
    $item = matrix_normalize_inpatient_bed_vacancy_item([
        'bed_count' => '2',
        'location_title' => '  Adolescent Inpatient Bed Vacancies  ',
        'location_subtitle' => '  Willow Grove  ',
        'disclaimer' => '  Additional context text.  ',
        'status_background_color' => '#C3DBAE',
    ]);

    expect($item)->toMatchArray([
        'bed_count' => 2,
        'location_title' => 'Adolescent Inpatient Bed Vacancies',
        'location_subtitle' => 'Willow Grove',
        'disclaimer' => 'Additional context text.',
        'status_background_color' => '#C3DBAE',
    ]);
});

test('inpatient bed vacancy rows skip empty entries', function () {
    $items = matrix_normalize_inpatient_bed_vacancy_items([
        [
            'location_title' => 'Adult Inpatient Bed Vacancies',
            'location_subtitle' => 'St Patrick\'s',
            'bed_count' => 1,
        ],
        [
            'location_title' => '',
            'disclaimer' => '',
        ],
    ]);

    expect($items)->toHaveCount(1)
        ->and($items[0]['location_title'])->toBe('Adult Inpatient Bed Vacancies');
});

test('inpatient bed vacancy location label formats subtitle in brackets', function () {
    expect(matrix_format_inpatient_bed_vacancy_location_label([
        'location_title' => 'Adolescent Inpatient Bed Vacancies',
        'location_subtitle' => 'Willow Grove',
    ]))->toBe('Adolescent Inpatient Bed Vacancies (Willow Grove)')
        ->and(matrix_format_inpatient_bed_vacancy_location_label([
            'location_title' => 'Adult Inpatient Bed Vacancies',
            'location_subtitle' => '',
        ]))->toBe('Adult Inpatient Bed Vacancies');
});

test('inpatient bed vacancies defaults include expected design tokens', function () {
    expect(matrix_get_inpatient_bed_vacancies_defaults())->toMatchArray([
        'heading' => 'Current Inpatient Bed Vacancies',
        'section_background_color' => '#FBF8F3',
        'status_background_color' => '#C3DBAE',
        'underline_color' => '#6FC9C0',
    ]);
});

test('inpatient bed vacancy status foreground is white on beds.html full and vacant colours', function () {
    expect(matrix_inpatient_bed_vacancy_status_foreground_color('#ff504b'))->toBe('#FFFFFF')
        ->and(matrix_inpatient_bed_vacancy_status_foreground_color('#71c167'))->toBe('#FFFFFF')
        ->and(matrix_inpatient_bed_vacancy_status_foreground_color('#C3DBAE'))->toBe('');
});

test('beds.html example helper builds adult and adolescent vacancy rows', function () {
    if (! function_exists('esc_url')) {
        function esc_url($url)
        {
            return (string) $url;
        }
    }
    if (! function_exists('home_url')) {
        function home_url($path = '/')
        {
            return 'https://example.test' . $path;
        }
    }

    $block = matrix_inpatient_bed_vacancies_from_beds_html_example();

    expect($block['acf_fc_layout'])->toBe('inpatient_bed_vacancies')
        ->and($block['vacancy_items'])->toHaveCount(2)
        ->and($block['vacancy_items'][0]['bed_count'])->toBe(34)
        ->and($block['vacancy_items'][0]['status_background_color'])->toBe('#71c167')
        ->and($block['vacancy_items'][1]['bed_count'])->toBe(0)
        ->and($block['vacancy_items'][1]['status_background_color'])->toBe('#ff504b')
        ->and($block['notes'])->toContain('Notes on our bed vacancies');
});
