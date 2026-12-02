<?php

function matrix_resolve_what_we_offer_layout_style($value)
{
    $value = is_string($value) ? trim($value) : '';

    if ($value === 'intro_two_column') {
        return 'intro_two_column';
    }

    return 'image_feature';
}

function matrix_get_what_we_offer_accent_color($service_row, $index = 0)
{
    $accent_color = is_array($service_row) ? trim((string) ($service_row['accent_color'] ?? '')) : '';

    if ($accent_color !== '') {
        return $accent_color;
    }

    // SPMHS brand identity swatches (Rachel Hegarty 02 Dec 2026).
    $palette = [
        '#6FC9C0', // Teal — Inpatient care — RGB 111 201 192
        '#F8DD6B', // Lemon — St Patrick's at Home — RGB 248 221 107
        '#9AB6AF', // Sage — Outpatient care — RGB 154 182 175
        '#F4978E', // Day programmes — RGB 244 151 142
    ];

    return $palette[max(0, (int) $index) % count($palette)];
}

/**
 * Brand secondary icon-rail backgrounds for intro_two_column (Figma node 966:5970).
 */
function matrix_get_what_we_offer_intro_two_column_icon_background(string $accent_color): string
{
    $normalized_accent = strtoupper(ltrim(trim($accent_color), '#'));

    $secondary_colors = [
        '6FC9C0' => '#6FC9C0',
        'F8DD6B' => '#F8DD6B',
        '9AB6AF' => '#9AB6AF',
        'F4978E' => '#F4978E',
        // Legacy accents still map to themselves if set in CMS.
        'FDFD96' => '#FDFD96',
        '9DC183' => '#9DC183',
        'F4C2C2' => '#F4C2C2',
        'C3DBAE' => '#C3DBAE',
        'B4A8CE' => '#B4A8CE',
        'E4B8D6' => '#E4B8D6',
    ];

    if (isset($secondary_colors[$normalized_accent])) {
        return $secondary_colors[$normalized_accent];
    }

    return $accent_color !== '' ? $accent_color : '#CEF2EE';
}

function matrix_get_what_we_offer_intro_two_column_icon_urls($base_url = '')
{
    $base_url = rtrim((string) $base_url, '/');

    return [
        'default' => $base_url . '/wp-content/uploads/2025/11/left.svg',
        'hover' => $base_url . '/wp-content/uploads/2026/03/left.svg',
    ];
}

function matrix_get_what_we_offer_icon_color($index = 0, $is_front_page = false)
{
    if ($is_front_page && (int) $index === 1) {
        return '#E4E4E4';
    }

    return '';
}

function matrix_get_what_we_offer_intro_two_column_icon_svg($state = 'default', $accent_color = '#6FC9C0', $icon_color = '')
{
    $theme_dir = function_exists('get_template_directory')
        ? get_template_directory()
        : dirname(__DIR__);
    $svg_path = $theme_dir . '/assets/svg/st-patricks-logo-symbol.svg';

    if (! is_readable($svg_path)) {
        return '';
    }

    $svg = file_get_contents($svg_path);

    if ($svg === false || $svg === '') {
        return '';
    }

    $icon_color = trim((string) $icon_color);
    if ($icon_color !== '' && preg_match('/^#?[0-9A-Fa-f]{6}$/', $icon_color)) {
        if ($icon_color[0] !== '#') {
            $icon_color = '#' . $icon_color;
        }

        $svg = str_replace('fill="white"', 'fill="' . $icon_color . '"', $svg);
        $opacity = $state === 'hover' ? '1' : '0.4';
        $svg = str_replace('opacity="0.25"', 'opacity="' . $opacity . '"', $svg);

        return $svg;
    }

    if ($state === 'hover') {
        return str_replace('opacity="0.25"', 'opacity="1"', $svg);
    }

    return $svg;
}

/**
 * Render the shared CSS/SVG service icon rail (Figma node 966:5970).
 *
 * @param array{accent_color?: string, icon_background?: string} $service
 */
function matrix_render_what_we_offer_service_rail(array $service): void
{
    $accent_color = (string) ($service['accent_color'] ?? '#6FC9C0');
    $icon_color = (string) ($service['icon_color'] ?? '');
    $icon_background = (string) ($service['icon_background'] ?? matrix_get_what_we_offer_intro_two_column_icon_background($accent_color));
    $safe_background = function_exists('esc_attr')
        ? esc_attr($icon_background)
        : htmlspecialchars($icon_background, ENT_QUOTES, 'UTF-8');
    $safe_accent = function_exists('esc_attr')
        ? esc_attr($accent_color)
        : htmlspecialchars($accent_color, ENT_QUOTES, 'UTF-8');
    ?>
    <div
        class="relative h-[140px] w-11 shrink-0 overflow-hidden rounded-[4px]"
        aria-hidden="true"
    >
        <div
            class="relative h-[140px] w-full rounded-[4px]"
            style="background-color: <?php echo $safe_background; ?>;"
        >
            <div class="pointer-events-none absolute left-1/2 top-[10px] z-[1] h-8 w-8 -translate-x-1/2 transition-opacity duration-300 group-hover:opacity-0">
                <?php echo matrix_get_what_we_offer_intro_two_column_icon_svg('default', $accent_color, $icon_color); ?>
            </div>
        </div>
        <div
            class="absolute left-0 top-full h-[140px] w-11 rounded-[4px] transition-transform duration-300 group-hover:-translate-y-full"
            style="background-color: <?php echo $safe_accent; ?>;"
        >
            <div class="pointer-events-none absolute left-1/2 top-[10px] z-[1] h-8 w-8 -translate-x-1/2 opacity-0 transition-opacity duration-300 group-hover:opacity-100">
                <?php echo matrix_get_what_we_offer_intro_two_column_icon_svg('hover', $accent_color, $icon_color); ?>
            </div>
        </div>
    </div>
    <?php
}

/**
 * @param array<int, array<string, mixed>>|mixed $padding_settings
 */
function matrix_get_what_we_offer_section_padding_classes($vertical_padding = 'default', $padding_settings = [])
{
    $value = trim((string) $vertical_padding);
    $padding_settings = is_array($padding_settings) ? $padding_settings : [];

    if (in_array($value, ['no_bottom', 'no_top', 'none', 'medium', 'custom'], true)
        && function_exists('matrix_get_shared_vertical_padding_classes')
    ) {
        if ($value === 'no_bottom') {
            return 'py-12 lg:pt-24 lg:pb-0';
        }

        if ($value === 'no_top') {
            return 'pt-0 pb-12 lg:pt-0 lg:pb-24';
        }

        if ($value === 'medium') {
            return 'py-12 lg:py-[60px]';
        }

        return matrix_get_shared_vertical_padding_classes($value, $padding_settings);
    }

    return matrix_get_section_vertical_padding_classes(
        matrix_resolve_section_vertical_padding($vertical_padding),
        'lg:py-24'
    );
}
