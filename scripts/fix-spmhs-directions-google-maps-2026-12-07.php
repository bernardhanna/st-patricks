<?php
/**
 * Directions and parking: Get directions → Google Maps routing from user location.
 * Also ensures Contact Us map markers expose directions_url via theme helpers.
 *
 * Browser: ?key=spmhs-directions-google-maps-2026-12-07
 * WP-CLI: wp eval-file wp-content/themes/matrix-starter/scripts/fix-spmhs-directions-google-maps-2026-12-07.php
 */
if (! defined('ABSPATH')) {
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $remote = $_SERVER['REMOTE_ADDR'] ?? '';
    $allowed = str_contains($host, 'localhost')
        || str_contains($host, 'matrix-test.com')
        || in_array($remote, ['127.0.0.1', '::1'], true);
    if (! $allowed || ($_GET['key'] ?? '') !== 'spmhs-directions-google-maps-2026-12-07') {
        http_response_code(403);
        exit;
    }
    require dirname(__DIR__, 4) . '/wp-load.php';
    header('Content-Type: text/plain; charset=utf-8');
}

$out = [];

$dir = function (float $lat, float $lng): string {
    if (function_exists('matrix_google_maps_directions_url')) {
        return matrix_google_maps_directions_url($lat, $lng);
    }

    return 'https://www.google.com/maps/dir/?api=1&destination='
        . rawurlencode($lat . ',' . $lng)
        . '&travelmode=driving';
};

$spuh = $dir(53.3439, -6.2940);
$lucan = $dir(53.3579, -6.4489);
$cork = $dir(51.8970, -8.3980);
$galway = $dir(53.2761, -9.0554);

$out[] = 'SPUH dir: ' . $spuh;

$post_id = 0;
foreach ([
    'service-users-and-visitors/directions-and-parking',
    'directions-and-parking',
] as $path) {
    $found = get_page_by_path($path);
    if ($found instanceof WP_Post) {
        $post_id = (int) $found->ID;
        $out[] = 'Found page via path ' . $path . ' (ID ' . $post_id . ')';
        break;
    }
}
if ($post_id === 0) {
    // Staging historically used page 233 for Directions and parking.
    $maybe = get_post(233);
    if ($maybe instanceof WP_Post && $maybe->post_type === 'page') {
        $post_id = 233;
        $out[] = 'Found page via fallback ID 233';
    }
}
if ($post_id === 0) {
    $out[] = 'ERROR: directions-and-parking page not found';
    echo implode("\n", $out) . "\n";
    exit(1);
}

$map_link = static function (string $label, string $url): string {
    return ' <a href="' . esc_url($url) . '" target="_blank" rel="noopener noreferrer">' . esc_html($label) . '</a>';
};

$row = static function (string $icon_key, string $content): array {
    return [
        'row_type' => 'text',
        'icon_key' => $icon_key,
        'icon' => false,
        'content' => $content,
    ];
};

$spuh_bus = '<p><strong>Dublin Bus:</strong> Take the G1, G2, 13 or 123 to James\' Street or the C1, C2, C3, C4, G1, 26, 52, or 145 to Heuston Station. From either of these locations, our Dublin 8 campus is a five to 10 minute walk.</p>';
$spuh_rail = '<p><strong>Rail or Luas:</strong> Heuston Station is less than a five minute walk from St Patrick\'s University Hospital. You can reach Heuston Station through a number of <a href="https://www.irishrail.ie/en-ie/station/dublin-heuston" target="_blank" rel="noopener noreferrer">Irish Rail routes</a>, or on the red line Luas, which runs every five minutes from Dublin city centre. The Luas journey is approximately five to 10 minutes from the city centre; you need to get off at the Heuston Station stop.</p>';

$accordion_items = [
    [
        'title' => "Getting to St Patrick's University Hospital",
        'starts_open' => 1,
        'content_rows' => [
            $row('car', '<p><strong>Car park:</strong> There is a paid car park available at the campus entrance on Steeven\'s Lane.</p>'),
            $row('map_pin', '<p><strong>Address:</strong> St Patrick\'s University Hospital, James\' Street, Dublin 8, D08 K7YW, Ireland.' . $map_link('Get directions', $spuh) . '</p>'),
            $row('clock', '<p><strong>Visiting times:</strong> 2pm to 5pm and 6pm to 8.30pm everyday</p>'),
            $row('bus', $spuh_bus),
            $row('train', $spuh_rail),
        ],
    ],
    [
        'title' => 'Getting to Willow Grove Adolescent Unit',
        'starts_open' => 0,
        'content_rows' => [
            $row('map_pin', '<p><strong>Address:</strong> Willow Grove Adolescent Unit is on the St Patrick\'s University Hospital campus at James\' Street, Dublin 8, D08 K7YW, Ireland.' . $map_link('Get directions', $spuh) . '</p>'),
            $row('car', '<p><strong>Car park:</strong> There is a paid car park available at the campus entrance on Steeven\'s Lane.</p>'),
            $row('clock', '<p><strong>Visiting times:</strong> Contact Willow Grove for visiting information.</p>'),
            $row('bus', $spuh_bus),
            $row('train', $spuh_rail),
        ],
    ],
    [
        'title' => "Getting to St Patrick's Hospital Lucan",
        'starts_open' => 0,
        'content_rows' => [
            $row('map_pin', '<p><strong>Address:</strong> St Patrick\'s Hospital Lucan (St Edmundsbury), Old Lucan Road, Lucan, County Dublin, Ireland.' . $map_link('Get directions', $lucan) . '</p>'),
            $row('car', '<p><strong>Car park:</strong> Limited free car parking is available in the hospital grounds.</p>'),
            $row('clock', '<p><strong>Visiting times:</strong> 2pm to 5pm and 6pm to 8.30pm everyday</p>'),
            $row('bus', '<p><strong>Dublin Bus:</strong> Routes C3 and C4 travel between Maynooth and Dublin city centre and stop close to the hospital grounds. Local routes L54 and P29 also stop nearby. It takes a five to 10 minute walk to reach the hospital from the bus stops.</p>'),
        ],
    ],
    [
        'title' => "Getting to Dean Clinic St Patrick's",
        'starts_open' => 0,
        'content_rows' => [
            $row('map_pin', '<p><strong>Address:</strong> The Dean Clinic St Patrick\'s is on the St Patrick\'s University Hospital campus at Steeven\'s Lane, James\' Street, Dublin 8.' . $map_link('Get directions', $spuh) . ' When you arrive, the clinic is the green building at the back of the car park, facing the main entrance gates.</p>'),
            $row('car', '<p><strong>Car park:</strong> There is a paid car park available at the SPUH campus.</p>'),
            $row('bus', $spuh_bus),
            $row('train', $spuh_rail),
        ],
    ],
    [
        'title' => 'Getting to Dean Clinic Cork',
        'starts_open' => 0,
        'content_rows' => [
            $row('map_pin', '<p><strong>Address:</strong> Dean Clinic Cork, Building 2000, City Gate, Mahon, County Cork, Ireland.' . $map_link('Get directions', $cork) . '</p>'),
            $row('bus', '<p><strong>Bus:</strong> The 215 bus from Cork city centre stops within walking distance of City Gate, Mahon.</p>'),
            $row('car', '<p><strong>Car park:</strong> Very limited free parking is available with a maximum stay of three hours; clamping is in operation. There is no parking for the clinic in the nearby underground car park.</p>'),
        ],
    ],
    [
        'title' => 'Getting to Dean Clinic Galway',
        'starts_open' => 0,
        'content_rows' => [
            $row('map_pin', '<p><strong>Address:</strong> Dean Clinic Galway, Merchant\'s Square, Merchant\'s Road, Galway City, Ireland.' . $map_link('Get directions', $galway) . '</p>'),
            $row('car', '<p><strong>Car park:</strong> There is a paid car park available near the clinic.</p>'),
            $row('bus', '<p><strong>Bus:</strong> Several bus routes pass close to the clinic; all routes to Eyre Square are within a 15 minute walk.</p>'),
            $row('train', '<p><strong>Rail:</strong> Galway train station is approximately a 10 minute walk from the clinic.</p>'),
        ],
    ],
    [
        'title' => 'Getting to Dean Clinic Lucan',
        'starts_open' => 0,
        'content_rows' => [
            $row('map_pin', '<p><strong>Address:</strong> The Dean Clinic Lucan is based at the second entrance to St Patrick\'s Hospital Lucan.' . $map_link('Get directions', $lucan) . '</p>'),
            $row('car', '<p><strong>Car park:</strong> There is a car park available at the clinic.</p>'),
            $row('bus', '<p><strong>Dublin Bus:</strong> Routes C3 and C4 travel between Dublin city centre and Maynooth, and local routes L54 and P29 pass nearby. The bus stops are a short walk from the clinic.</p>'),
        ],
    ],
];

$hero_intro = 'Find directions, parking and public transport information for our hospitals and Dean Clinics across Ireland.';

$rows = get_field('flexible_content_blocks', $post_id);
if (! is_array($rows) || $rows === []) {
    $out[] = 'ERROR: no flexible_content_blocks on directions page';
    echo implode("\n", $out) . "\n";
    exit(1);
}

$updated = false;
foreach ($rows as &$block) {
    $layout = $block['acf_fc_layout'] ?? '';

    if ($layout === 'hero_with_breadcrumbs') {
        $block['content'] = '<p>' . esc_html($hero_intro) . '</p>';
        $block['primary_button'] = [
            'title' => 'Get directions',
            'url' => $spuh,
            'target' => '_blank',
        ];

        $updated = true;
        $out[] = 'Hero: Get directions → Google Maps (SPUH)';
    }

    if ($layout === 'content_accordion' && ($block['layout_style'] ?? '') === 'directions_page') {
        $block['items'] = $accordion_items;
        $updated = true;
        $out[] = 'Accordion: ' . count($accordion_items) . ' locations with maps/dir Get directions links';
    }
}
unset($block);

if (! $updated) {
    $out[] = 'ERROR: hero/accordion blocks not found to update';
    echo implode("\n", $out) . "\n";
    exit(1);
}

update_field('flexible_content_blocks', $rows, $post_id);
update_post_meta($post_id, '_matrix_seed_key', 'directions-and-parking-google-maps-dir-2026-12-07');
$out[] = 'Saved directions page ID ' . $post_id;

// Sanity: count maps/dir links now in content
$check = get_field('flexible_content_blocks', $post_id);
$blob = wp_json_encode($check);
$dir_hits = substr_count((string) $blob, 'maps/dir/?api=1');
$goo_hits = substr_count((string) $blob, 'maps.app.goo.gl');
$out[] = "Verify maps/dir links={$dir_hits} goo.gl leftovers={$goo_hits}";

echo implode("\n", $out) . "\n";

if (class_exists('WP_CLI')) {
    WP_CLI::success('Directions Get directions → Google Maps routing ready.');
}
