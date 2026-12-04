<?php

function matrix_flexi_heading_section_id(string $heading, string $fallback_prefix = 'section'): string
{
    $heading = trim($heading);
    $slug = '';

    // Legacy SMS / live anchors that must survive go-live redirects.
    if (strcasecmp($heading, 'Physical Health Monitoring service') === 0) {
        return 'Physical_Health_Monitoring';
    }

    if ($heading !== '') {
        $slug = function_exists('sanitize_title')
            ? (string) sanitize_title($heading)
            : strtolower(trim((string) preg_replace('/[^a-z0-9]+/i', '-', $heading)));
        $slug = trim($slug, '-');
    }

    if ($slug !== '') {
        return $slug;
    }

    $unique = function_exists('wp_generate_uuid4') ? wp_generate_uuid4() : uniqid();

    return $fallback_prefix . '-' . $unique;
}

function matrix_resolve_content_layout_style($layout_style, $reverse_layout = false)
{
    $layout_style = is_string($layout_style) ? trim($layout_style) : '';

    if ($layout_style === 'image_right') {
        return 'image_right';
    }

    if ($layout_style === 'image_left') {
        return 'image_left';
    }

    return $reverse_layout ? 'image_right' : 'image_left';
}

function matrix_resolve_content_image_height_mode($value)
{
    $value = is_string($value) ? trim($value) : '';

    if ($value === 'fixed_min') {
        return 'fixed_min';
    }

    if ($value === 'contain') {
        return 'contain';
    }

    return 'match_text';
}

function matrix_resolve_content_column_layout($value)
{
    $value = is_string($value) ? trim($value) : '';

    if ($value === 'one_column') {
        return 'one_column';
    }

    return 'two_column';
}

function matrix_get_content_grid_class_names($image_height_mode, $column_layout = 'two_column', $layout_style = 'image_left')
{
    if (matrix_resolve_content_column_layout($column_layout) === 'one_column') {
        return 'grid grid-cols-1 gap-10 items-start w-full';
    }

    $image_height_mode = matrix_resolve_content_image_height_mode($image_height_mode);

    if ($image_height_mode === 'contain') {
        $layout_style = matrix_resolve_content_layout_style($layout_style);
        $columns = $layout_style === 'image_right'
            ? 'lg:grid-cols-[minmax(0,1fr)_auto]'
            : 'lg:grid-cols-[auto_minmax(0,1fr)]';

        return 'grid grid-cols-1 gap-10 items-start w-full ' . $columns . ' lg:gap-8';
    }

    $classes = 'grid grid-cols-1 gap-10 items-start w-full lg:grid-cols-2 lg:gap-8';

    if ($image_height_mode === 'match_text') {
        return $classes . ' lg:items-stretch';
    }

    return $classes;
}

function matrix_get_content_content_column_class_names($layout_style, $column_layout = 'two_column')
{
    if (matrix_resolve_content_column_layout($column_layout) === 'one_column') {
        return 'order-1';
    }

    return $layout_style === 'image_right' ? 'lg:order-1 order-1' : 'lg:order-2 order-1';
}

function matrix_get_content_image_column_class_names($layout_style, $column_layout = 'two_column')
{
    if (matrix_resolve_content_column_layout($column_layout) === 'one_column') {
        return '';
    }

    return $layout_style === 'image_right' ? 'lg:order-2' : 'lg:order-1';
}

function matrix_get_content_image_wrapper_class_names($image_column_class, $image_height_mode, $column_layout = 'two_column')
{
    $classes = array_filter([
        $image_column_class !== '' ? $image_column_class : null,
        'order-2',
        'flex',
        'justify-center',
        'lg:justify-start',
    ]);

    $image_height_mode = matrix_resolve_content_image_height_mode($image_height_mode);

    if (
        matrix_resolve_content_column_layout($column_layout) === 'two_column'
        && $image_height_mode === 'match_text'
    ) {
        $classes[] = 'lg:h-full';
    }

    if ($image_height_mode === 'contain') {
        $classes[] = 'shrink-0';
    }

    return implode(' ', $classes);
}

function matrix_get_content_image_figure_class_names($image_height_mode, $column_layout = 'two_column')
{
    $image_height_mode = matrix_resolve_content_image_height_mode($image_height_mode);

    if ($image_height_mode === 'contain') {
        return 'w-auto max-w-[202px]';
    }

    $classes = ['w-full'];

    if (matrix_resolve_content_column_layout($column_layout) === 'two_column') {
        $classes[] = 'lg:max-w-[502px]';
    }

    if (
        matrix_resolve_content_column_layout($column_layout) === 'two_column'
        && $image_height_mode === 'match_text'
    ) {
        $classes[] = 'lg:h-full';
    }

    return implode(' ', $classes);
}

function matrix_get_content_image_class_names($image_height_mode, $column_layout = 'two_column')
{
    $image_height_mode = matrix_resolve_content_image_height_mode($image_height_mode);

    if ($image_height_mode === 'contain') {
        return 'max-w-[202px] w-full h-auto rounded-[8px] object-contain';
    }

    $classes = 'h-[212px] w-full rounded-[8px] object-cover';

    if (matrix_resolve_content_column_layout($column_layout) === 'one_column') {
        return $classes;
    }

    $classes .= ' lg:h-auto';

    if ($image_height_mode === 'fixed_min') {
        return $classes . ' lg:min-h-[19.5rem]';
    }

    return $classes . ' lg:h-full lg:min-h-0';
}

function matrix_resolve_content_accent_position($value)
{
    $value = is_string($value) ? trim($value) : '';

    if ($value === 'above_heading') {
        return 'above_heading';
    }

    return 'below_heading';
}

function matrix_resolve_content_text_width_mode($value)
{
    $value = is_string($value) ? trim($value) : '';

    if ($value === 'full') {
        return 'full';
    }

    return 'constrained';
}

function matrix_resolve_content_effective_column_layout($column_layout, bool $has_image): string
{
    if (! $has_image) {
        return 'one_column';
    }

    return matrix_resolve_content_column_layout($column_layout);
}

function matrix_resolve_content_effective_text_width_mode($text_width, bool $has_image): string
{
    if (! $has_image) {
        return 'full';
    }

    return matrix_resolve_content_text_width_mode($text_width);
}

function matrix_get_content_text_max_width_class_names($text_width_mode)
{
    return matrix_resolve_content_text_width_mode($text_width_mode) === 'full'
        ? 'max-w-full'
        : 'max-w-[720px]';
}

function matrix_resolve_content_button_variant($value, $default = 'filled')
{
    $value = is_string($value) ? trim($value) : '';

    if ($value === 'outline') {
        return 'outline';
    }

    return $default === 'outline' ? 'outline' : 'filled';
}

function matrix_normalize_content_link($link)
{
    if (! is_array($link)) {
        return null;
    }

    $title = trim((string) ($link['title'] ?? ''));
    $url = trim((string) ($link['url'] ?? ''));

    if ($title === '' || $url === '') {
        return null;
    }

    return [
        'title' => $title,
        'url' => $url,
        'target' => matrix_normalize_link_target($url, (string) ($link['target'] ?? '')),
    ];
}

function matrix_content_has_visible_rich_text($value)
{
    if (! is_string($value)) {
        return false;
    }

    if (trim(strip_tags($value)) !== '') {
        return true;
    }

    return (bool) preg_match('/<(iframe|embed|object|video|audio)\b/i', $value);
}

function matrix_resolve_content_color_scheme($scheme = '', $background_type = '')
{
    if (trim((string) $scheme) === 'inverse') {
        return 'inverse';
    }

    if (trim((string) $background_type) === 'navy') {
        return 'inverse';
    }

    return 'default';
}

/**
 * @return array{heading: string, rich_text: string, document_link: string}
 */
function matrix_get_content_theme_classes(string $color_scheme = 'default'): array
{
    if (matrix_resolve_content_color_scheme($color_scheme) === 'inverse') {
        return [
            'heading' => 'text-white',
            'rich_text' => 'text-white [&_p]:text-white [&_li]:text-white [&_span]:text-white [&_strong]:text-white [&_b]:text-white [&_a]:text-white [&_a]:underline hover:[&_a]:no-underline',
            'document_link' => 'text-white underline hover:text-white/90 hover:no-underline focus-visible:text-white/90',
        ];
    }

    return [
        'heading' => 'text-[#1E244B]',
        'rich_text' => 'text-[#08284B] [&_a:not(.btn)]:text-[#024B79] [&_a:not(.btn)]:underline hover:[&_a:not(.btn)]:no-underline',
        'document_link' => 'text-[#1E244B] underline transition-colors duration-200 hover:text-[#024B79] hover:no-underline focus-visible:text-[#024B79]',
    ];
}

function matrix_get_content_rich_text_wrapper_class_names($weight = 'medium', $text_max_width_classes = '', $color_scheme = 'default')
{
    $theme_classes = matrix_get_content_theme_classes($color_scheme);

    $classes = array_filter([
        'wp_editor',
        'editor-body-content',
        is_string($text_max_width_classes) && $text_max_width_classes !== '' ? $text_max_width_classes : null,
        'font-primary',
        'text-[16px]',
        $weight === 'bold' ? 'font-bold' : 'font-medium',
        'leading-[28px]',
        $theme_classes['rich_text'],
        '[&_p]:mb-4',
        '[&_p:last-child]:mb-0',
        '[&_ul]:mb-4',
        '[&_ul]:list-none',
        '[&_ul]:pl-6',
        '[&_ol]:mb-4',
        '[&_ol]:list-decimal',
        '[&_ol]:pl-6',
        '[&_li]:mb-2',
        '[&_li]:font-normal',
        '[&_a]:font-medium',
    ]);

    return implode(' ', $classes);
}

function matrix_wysiwyg_should_use_policy_section_layout($html): bool
{
    $html = is_string($html) ? $html : '';

    return preg_match('/<h2\b/i', $html) === 1
        && preg_match('/<p\b[^>]*class=["\'][^"\']*\bintro\b/i', $html) === 1;
}

function matrix_get_dom_node_html(DOMDocument $document, DOMNode $node): string
{
    $html = $document->saveHTML($node);

    return is_string($html) ? $html : '';
}

function matrix_get_dom_node_inner_html(DOMDocument $document, DOMNode $node): string
{
    $html = '';

    foreach ($node->childNodes as $child_node) {
        $html .= matrix_get_dom_node_html($document, $child_node);
    }

    return $html;
}

function matrix_policy_wysiwyg_node_has_visible_content(DOMNode $node): bool
{
    return trim($node->textContent) !== '';
}

function matrix_get_policy_wysiwyg_fragment_html(DOMDocument $document, DOMNode $node): string
{
    if ($node instanceof DOMElement && strtolower($node->tagName) === 'div') {
        $class_name = ' ' . $node->getAttribute('class') . ' ';

        if (strpos($class_name, ' section-head ') !== false) {
            return matrix_get_dom_node_inner_html($document, $node);
        }
    }

    return matrix_get_dom_node_html($document, $node);
}

/**
 * Split migrated policy WYSIWYG markup into content-style sections.
 *
 * @return array<int, array{heading: string, content: string}>
 */
function matrix_prepare_policy_wysiwyg_sections($html): array
{
    $html = is_string($html) ? trim($html) : '';

    if ($html === '' || ! class_exists('DOMDocument')) {
        return [];
    }

    $previous_errors = libxml_use_internal_errors(true);
    $document = new DOMDocument('1.0', 'UTF-8');
    $loaded = $document->loadHTML(
        '<?xml encoding="UTF-8"><div id="matrix-policy-wysiwyg-root">' . $html . '</div>',
        LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
    );
    libxml_clear_errors();
    libxml_use_internal_errors($previous_errors);

    if (! $loaded) {
        return [];
    }

    $root = $document->getElementById('matrix-policy-wysiwyg-root');

    if (! $root instanceof DOMElement) {
        return [];
    }

    $sections = [];
    $current_section = null;
    $intro_html = '';

    foreach ($root->childNodes as $node) {
        if ($node instanceof DOMElement && strtolower($node->tagName) === 'h2') {
            if (is_array($current_section) && trim(strip_tags($current_section['content'])) !== '') {
                $sections[] = $current_section;
            }

            $current_section = [
                'heading' => trim($node->textContent),
                'content' => $intro_html,
            ];
            $intro_html = '';
            continue;
        }

        if (! matrix_policy_wysiwyg_node_has_visible_content($node)) {
            continue;
        }

        $fragment_html = matrix_get_policy_wysiwyg_fragment_html($document, $node);

        if ($current_section === null) {
            $intro_html .= $fragment_html;
            continue;
        }

        $current_section['content'] .= $fragment_html;
    }

    if (is_array($current_section) && trim(strip_tags($current_section['content'])) !== '') {
        $sections[] = $current_section;
    }

    return array_values(array_filter($sections, static function ($section) {
        return is_array($section)
            && trim((string) ($section['heading'] ?? '')) !== ''
            && trim(strip_tags((string) ($section['content'] ?? ''))) !== '';
    }));
}

function matrix_get_content_background_style($background_type, $background_color = '', $background_gradient = '')
{
    $background_type = is_string($background_type) ? trim($background_type) : 'gradient';

    if ($background_type === 'image') {
        $color = trim((string) $background_color);

        if ($color === '') {
            $color = '#FFFFFF';
        }

        return function_exists('matrix_get_faq_background_style')
            ? matrix_get_faq_background_style($color)
            : 'background-color: ' . $color . ';';
    }

    if ($background_type === 'white') {
        return 'background-color: #FFFFFF;';
    }

    if ($background_type === 'cream') {
        return 'background-color: #FBF8F3;';
    }

    if ($background_type === 'light_blue') {
        return 'background-color: #C6ECF4;';
    }

    if ($background_type === 'navy') {
        return 'background-color: #024B79;';
    }

    if ($background_type === 'gradient') {
        $gradient = trim((string) $background_gradient);

        if ($gradient === '') {
            $gradient = 'linear-gradient(278deg, #F8F6F3 3.24%, #F5F6ED 90.88%)';
        }

        return function_exists('matrix_get_faq_background_style')
            ? matrix_get_faq_background_style($gradient)
            : 'background: ' . $gradient . ';';
    }

    $color = trim((string) $background_color);

    if ($color === '') {
        $color = '#FFFFFF';
    }

    return function_exists('matrix_get_faq_background_style')
        ? matrix_get_faq_background_style($color)
        : 'background-color: ' . $color . ';';
}

function matrix_resolve_content_background_image_overlay_opacity($value)
{
    $value = trim((string) $value);

    if (in_array($value, ['0', '25', '50', '75'], true)) {
        return (int) $value;
    }

    return 50;
}

function matrix_get_content_background_image_overlay_style(string $overlay_color, $overlay_opacity = 50): string
{
    $overlay_color = trim($overlay_color);
    $overlay_opacity = matrix_resolve_content_background_image_overlay_opacity($overlay_opacity);

    if ($overlay_color === '' || $overlay_opacity <= 0) {
        return '';
    }

    if (preg_match('/^#([A-Fa-f0-9]{6})$/', $overlay_color, $matches)) {
        $hex = $matches[1];
        $red = hexdec(substr($hex, 0, 2));
        $green = hexdec(substr($hex, 2, 2));
        $blue = hexdec(substr($hex, 4, 2));
        $alpha = number_format($overlay_opacity / 100, 2, '.', '');

        return 'background-color: rgba(' . $red . ', ' . $green . ', ' . $blue . ', ' . $alpha . ');';
    }

    return function_exists('matrix_get_faq_background_style')
        ? matrix_get_faq_background_style($overlay_color)
        : 'background-color: ' . $overlay_color . ';';
}

function matrix_get_content_button_class_names($variant = 'filled', $color_scheme = 'default')
{
    $is_inverse = matrix_resolve_content_color_scheme($color_scheme) === 'inverse';

    if ($is_inverse) {
        if ($variant === 'outline') {
            return 'btn inline-flex h-10 w-fit items-center justify-center whitespace-nowrap rounded-[6px] border border-white/80 bg-transparent px-3 text-[14px] font-medium leading-[24px] text-white hover:bg-white/10 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white';
        }

        return 'btn inline-flex h-10 w-fit items-center justify-center whitespace-nowrap rounded-[6px] border border-white bg-transparent px-3 text-[14px] font-medium leading-[24px] text-white hover:bg-white/10 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white';
    }

    if ($variant === 'outline') {
        return 'btn inline-flex h-10 w-fit items-center justify-center whitespace-nowrap rounded-[6px] border border-[#024B79] bg-transparent px-3 text-[14px] font-medium leading-[24px] text-[#024B79] hover:bg-[#024B79]/5 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#024B79]';
    }

    return 'btn inline-flex h-10 w-fit items-center justify-center whitespace-nowrap rounded-[6px] border border-[#024B79] bg-[#024B79] px-3 text-[14px] font-medium leading-[24px] text-white hover:bg-[#013a5f] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#024B79]';
}

function matrix_get_content_document_link_class_names($color_scheme = 'default')
{
    $theme_classes = matrix_get_content_theme_classes($color_scheme);

    return 'group inline-flex w-fit items-center gap-2 font-primary text-[16px] font-semibold leading-[24px] transition-colors duration-200 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#024B79] ' . $theme_classes['document_link'];
}

function matrix_get_content_pdf_icon_svg()
{
    return '<svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20" fill="none"><path d="M11.5 1.5H4.5C3.67 1.5 3 2.17 3 3V17C3 17.83 3.67 18.5 4.5 18.5H15.5C16.33 18.5 17 17.83 17 17V6.5L11.5 1.5Z" fill="#E53935"/><path d="M11 2V7H16" fill="#FFCDD2"/><path d="M6.5 11H13.5M6.5 14H11" stroke="white" stroke-width="1.25" stroke-linecap="round"/></svg>';
}

/**
 * Class names for full-width WordPress editor body content (pages, singles).
 * Scoped separately from flexi WYSIWYG snippets that only use `wp_editor`.
 */
function matrix_get_editor_body_content_class_names()
{
    return 'editor-body-content blog-single-content wp_editor entry-content';
}

/**
 * Wrapper layout for editor body content sections.
 */
function matrix_get_editor_body_content_wrapper_class_names()
{
    return 'mx-auto w-full max-w-[1018px] px-5 py-12 lg:px-0 lg:py-[100px]';
}

/**
 * Standard inner wrapper for flexi blocks (shared max-width + horizontal gutter).
 * Vertical spacing comes from the same presets as content / locations_grid.
 *
 * @param array<int, string> $extra
 * @param array<int, array<string, mixed>>|mixed $padding_settings
 */
function matrix_get_flexi_section_wrapper_class_names(
    array $extra = [],
    $vertical_padding = 'default',
    $padding_settings = []
): string {
    $classes = [
        'mx-auto',
        'flex',
        'w-full',
        'max-w-[1018px]',
        'flex-col',
        'max-xl:px-5',
    ];

    $padding = matrix_get_shared_vertical_padding_classes(
        is_string($vertical_padding) ? $vertical_padding : 'default',
        is_array($padding_settings) ? $padding_settings : []
    );

    foreach (preg_split('/\s+/', $padding, -1, PREG_SPLIT_NO_EMPTY) as $class) {
        $classes[] = $class;
    }

    return implode(' ', array_unique(array_merge($classes, $extra)));
}

function matrix_resolve_section_vertical_padding($value = '')
{
    $value = trim((string) $value);

    if (in_array($value, ['standard', 'bottom_only'], true)) {
        return $value;
    }

    return 'default';
}

function matrix_get_section_vertical_padding_classes(
    string $vertical_padding = 'default',
    string $desktop_padding = 'lg:py-[100px]',
    string $desktop_bottom_padding = ''
): string {
    $vertical_padding = matrix_resolve_section_vertical_padding($vertical_padding);
    $desktop_bottom_padding = $desktop_bottom_padding !== ''
        ? $desktop_bottom_padding
        : (string) preg_replace('/\bpy-/', 'pb-', $desktop_padding);

    if ($vertical_padding === 'standard') {
        return 'py-12';
    }

    if ($vertical_padding === 'bottom_only') {
        return "pt-0 pb-12 lg:pt-0 {$desktop_bottom_padding}";
    }

    return "py-12 {$desktop_padding}";
}

function matrix_resolve_content_vertical_padding($value = '')
{
    $value = trim((string) $value);

    if (in_array($value, ['no_bottom', 'no_top', 'none', 'medium', 'custom'], true)) {
        return $value;
    }

    return 'default';
}

/**
 * Build Tailwind padding classes from ACF padding_settings rows (rem per breakpoint).
 *
 * @param array<int, array<string, mixed>>|mixed $rows
 * @return array<int, string>
 */
function matrix_build_breakpoint_padding_classes($rows): array
{
    if (! is_array($rows)) {
        return [];
    }

    $allowed_screens = ['mob', 'sm', 'md', 'lg', 'xl'];
    $classes = [];

    foreach ($rows as $row) {
        if (! is_array($row)) {
            continue;
        }

        $screen_size = trim((string) ($row['screen_size'] ?? ''));
        if ($screen_size === '' || ! in_array($screen_size, $allowed_screens, true)) {
            continue;
        }

        $padding_top = $row['padding_top'] ?? null;
        $padding_bottom = $row['padding_bottom'] ?? null;
        // Mobile is the base size. The mob: prefix only starts at 575px, so phones below that never received it.
        $prefix = $screen_size === 'mob' ? '' : $screen_size . ':';

        if ($padding_top !== '' && $padding_top !== null && is_numeric($padding_top)) {
            $top = (float) $padding_top;
            $classes[] = $top == 0.0
                ? "{$prefix}pt-0"
                : "{$prefix}pt-[{$padding_top}rem]";
        }

        if ($padding_bottom !== '' && $padding_bottom !== null && is_numeric($padding_bottom)) {
            $bottom = (float) $padding_bottom;
            $classes[] = $bottom == 0.0
                ? "{$prefix}pb-0"
                : "{$prefix}pb-[{$padding_bottom}rem]";
        }
    }

    return $classes;
}

/**
 * Shared vertical padding class string for content / grid presets.
 * Existing keys (default, no_bottom, no_top) keep their current output.
 *
 * @param array<int, array<string, mixed>> $padding_settings
 */
function matrix_get_shared_vertical_padding_classes(string $vertical_padding = 'default', array $padding_settings = []): string
{
    $vertical_padding = matrix_resolve_content_vertical_padding($vertical_padding);

    if ($vertical_padding === 'custom') {
        $custom = matrix_build_breakpoint_padding_classes($padding_settings);
        if ($custom !== []) {
            return implode(' ', $custom);
        }

        return 'py-12 lg:py-[100px]';
    }

    if ($vertical_padding === 'none') {
        return 'py-0';
    }

    if ($vertical_padding === 'medium') {
        return 'py-12 lg:py-[60px]';
    }

    if ($vertical_padding === 'no_bottom') {
        return 'pt-12 pb-0 lg:pt-[100px] lg:pb-0';
    }

    if ($vertical_padding === 'no_top') {
        return 'pt-0 pb-12 lg:pt-0 lg:pb-[100px]';
    }

    return 'py-12 lg:py-[100px]';
}

/**
 * @param array<int, array<string, mixed>>|mixed $padding_settings
 */
function matrix_get_content_wrapper_class_names($vertical_padding = 'default', $padding_settings = [])
{
    $vertical_padding = matrix_resolve_content_vertical_padding($vertical_padding);
    $padding_settings = is_array($padding_settings) ? $padding_settings : [];

    $classes = [
        'mx-auto',
        'flex',
        'w-full',
        'max-w-[1018px]',
        'flex-col',
        'px-4',
        'lg:px-0',
    ];

    $padding = matrix_get_shared_vertical_padding_classes($vertical_padding, $padding_settings);
    foreach (preg_split('/\s+/', $padding, -1, PREG_SPLIT_NO_EMPTY) as $class) {
        $classes[] = $class;
    }

    return implode(' ', $classes);
}

/**
 * Shared ACF select choices for flexi vertical padding.
 *
 * @return array<string, string>
 */
function matrix_get_shared_vertical_padding_acf_choices(): array
{
    return [
        'default' => 'Top & bottom (100px desktop)',
        'no_bottom' => 'Top only (no bottom on desktop)',
        'no_top' => 'Bottom only (no top on desktop)',
        'medium' => 'Top & bottom (60px desktop)',
        'none' => 'No padding',
        'custom' => 'Custom (per breakpoint)',
    ];
}

/**
 * Append shared vertical_padding + conditional padding_settings to a flexi FieldsBuilder.
 *
 * @param object $builder StoutLogic FieldsBuilder (or compatible chainable builder)
 * @param array{
 *   choices?: array<string, string>,
 *   default_value?: string,
 *   instructions?: string,
 *   add_design_tab?: bool,
 *   design_tab_name?: string,
 *   design_tab_label?: string
 * } $args
 * @return object
 */
function matrix_acf_append_shared_vertical_padding_fields($builder, array $args = [])
{
    $choices = $args['choices'] ?? matrix_get_shared_vertical_padding_acf_choices();
    $default_value = $args['default_value'] ?? 'default';
    $instructions = $args['instructions'] ?? 'Use “Top only” when the next block should sit flush underneath, or “Bottom only” to remove top padding under the previous block. “None”, “60px”, and “Custom” are optional extras — existing choices are unchanged.';

    if (! empty($args['add_design_tab'])) {
        $builder->addTab($args['design_tab_name'] ?? 'Design', [
            'label' => $args['design_tab_label'] ?? 'Design',
        ]);
    }

    $builder
        ->addSelect('vertical_padding', [
            'label' => 'Vertical Padding',
            'instructions' => $instructions,
            'choices' => $choices,
            'default_value' => $default_value,
            'ui' => 1,
        ])
        ->addRepeater('padding_settings', [
            'label' => 'Custom Padding',
            'instructions' => 'Only used when Vertical Padding is “Custom”. Enter rem values per breakpoint (e.g. 2 = 32px).',
            'button_label' => 'Add Breakpoint',
            'layout' => 'table',
            'conditional_logic' => [[
                [
                    'field' => 'vertical_padding',
                    'operator' => '==',
                    'value' => 'custom',
                ],
            ]],
        ])
            ->addSelect('screen_size', [
                'label' => 'Breakpoint',
                'choices' => [
                    'mob' => 'Mobile (mob)',
                    'sm' => 'Small (sm)',
                    'md' => 'Medium (md)',
                    'lg' => 'Large (lg)',
                    'xl' => 'Extra large (xl)',
                ],
                'default_value' => 'lg',
                'ui' => 1,
            ])
            ->addNumber('padding_top', [
                'label' => 'Top (rem)',
                'min' => 0,
                'step' => 0.01,
            ])
            ->addNumber('padding_bottom', [
                'label' => 'Bottom (rem)',
                'min' => 0,
                'step' => 0.01,
            ])
        ->endRepeater();

    return $builder;
}

/**
 * Resolve flexi padding classes without changing empty/default appearance.
 *
 * @param mixed $vertical_padding
 * @param array<int, array<string, mixed>>|mixed $padding_settings
 */
function matrix_flexi_resolve_vertical_padding_classes(
    $vertical_padding = '',
    $padding_settings = [],
    string $default_classes = 'py-12 lg:py-[100px]'
): string {
    $value = is_string($vertical_padding) ? trim($vertical_padding) : '';

    if ($value === '' || $value === 'default') {
        return $default_classes;
    }

    if (in_array($value, ['no_bottom', 'no_top', 'none', 'medium', 'custom'], true)) {
        return matrix_get_shared_vertical_padding_classes(
            $value,
            is_array($padding_settings) ? $padding_settings : []
        );
    }

    return $default_classes;
}

/**
 * Remove Tailwind vertical-padding utilities from a class list.
 *
 * @param array<int, string> $classes
 * @return array<int, string>
 */
function matrix_flexi_strip_vertical_padding_classes(array $classes): array
{
    return array_values(array_filter($classes, static function ($class) {
        $class = (string) $class;

        return ! (bool) preg_match(
            '/^(?:[a-z0-9]+:)*(?:pt|pb|py)-/',
            $class
        );
    }));
}
