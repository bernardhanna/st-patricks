<?php

$layout_style = function_exists('matrix_resolve_content_accordion_layout_style')
    ? matrix_resolve_content_accordion_layout_style(get_sub_field('layout_style'))
    : 'default';
$layout_config = function_exists('matrix_get_content_accordion_layout_config')
    ? matrix_get_content_accordion_layout_config($layout_style)
    : matrix_get_content_accordion_layout_config('default');
$raw_items = get_sub_field('items');
$section_background = (string) get_sub_field('section_background');
$panel_background = (string) get_sub_field('panel_background');
$open_panel_background = (string) get_sub_field('open_panel_background');
$icon_tile_background_color = (string) get_sub_field('icon_tile_background_color');

$accordion_data = matrix_normalize_content_accordion_items($raw_items, $layout_style);
$items = $accordion_data['items'];
$initial_open_index = (int) $accordion_data['initial_open_index'];

if ($items === []) {
    return;
}

if ($section_background === '') {
    $section_background = $layout_config['section_background'];
}

if ($panel_background === '') {
    $panel_background = $layout_config['panel_background'];
}

if ($open_panel_background === '') {
    $open_panel_background = $layout_config['open_panel_background'];
}

if ($icon_tile_background_color === '') {
    $icon_tile_background_color = $layout_config['icon_tile_background_color'];
}

$panel_background_style = matrix_get_content_accordion_background_style($panel_background, $layout_config['panel_background']);
$open_panel_background_style = matrix_get_content_accordion_background_style(
    $open_panel_background,
    $layout_config['open_panel_background']
);
$section_background_style = matrix_get_content_accordion_background_style($section_background, '#FFFFFF');

$heading = function_exists('matrix_resolve_content_accordion_heading')
    ? matrix_resolve_content_accordion_heading(get_sub_field('heading'))
    : trim((string) get_sub_field('heading'));
$padding_settings = get_sub_field('padding_settings');
$vertical_padding = function_exists('matrix_resolve_content_accordion_vertical_padding')
    ? matrix_resolve_content_accordion_vertical_padding(get_sub_field('vertical_padding'))
    : 'default';
$padding_classes = function_exists('matrix_get_content_accordion_vertical_padding_classes')
    ? matrix_get_content_accordion_vertical_padding_classes(
        $vertical_padding,
        $layout_style,
        is_array($padding_settings) ? $padding_settings : []
    )
    : '';
// Bottom-only padding sets pt-0. Keep a top gap on this section anyway.
$section_extra_style = (
    ($vertical_padding === 'bottom_only' || $vertical_padding === 'no_top')
    && strcasecmp($heading, 'Crisis support') === 0
)
    ? 'padding-top:4rem;'
    : '';
$wrapper_classes = trim($layout_config['wrapper_classes'] . ($padding_classes !== '' ? ' ' . $padding_classes : ''));
$accordion_wrapper_style = (function_exists('is_page') && is_page('service-user-experience-survey'))
    ? 'padding-top:2.5rem;'
    : '';
$section_id = function_exists('matrix_flexi_heading_section_id')
    ? matrix_flexi_heading_section_id($heading, 'content-accordion')
    : 'content-accordion-' . (function_exists('wp_generate_uuid4') ? wp_generate_uuid4() : uniqid());
$heading_tag = function_exists('matrix_resolve_content_accordion_heading_tag')
    ? matrix_resolve_content_accordion_heading_tag(get_sub_field('heading_tag'))
    : 'h2';
$heading_id = $section_id . '-heading';
$heading_classes = function_exists('matrix_get_content_accordion_heading_class_names')
    ? matrix_get_content_accordion_heading_class_names()
    : 'font-primary text-[24px] font-semibold leading-[28px] tracking-[-0.18px] text-[#1E244B] lg:text-[30px] lg:leading-[36px] lg:tracking-[-0.225px]';
?>

<section
    id="<?php echo esc_attr($section_id); ?>"
    data-matrix-block="<?php echo esc_attr(str_replace('_', '-', get_row_layout()) . '-' . get_row_index()); ?>"
    class="relative flex overflow-hidden"
    style="<?php echo esc_attr($section_background_style . $section_extra_style); ?>"
    <?php if ($heading !== '') { ?>
        aria-labelledby="<?php echo esc_attr($heading_id); ?>"
    <?php } ?>
>
    <div
        x-data="{ activeIndex: <?php echo esc_attr((string) $initial_open_index); ?>, toggleItem(index) { this.activeIndex = this.activeIndex === index ? -1 : index; } }"
        x-init="(() => { const hash = (window.location.hash || '').replace('#', ''); if (!hash) { return; } const match = $el.querySelector('[data-accordion-slug=\'' + hash + '\']'); if (match && match.dataset.accordionIndex) { activeIndex = parseInt(match.dataset.accordionIndex, 10); } })()"
        class="<?php echo esc_attr($wrapper_classes); ?>"
        <?php echo $accordion_wrapper_style !== '' ? 'style="' . esc_attr($accordion_wrapper_style) . '"' : ''; ?>
    >
        <?php if ($heading !== '') { ?>
            <header class="mb-4 flex w-full flex-col gap-4 lg:mb-8 lg:gap-8">
                <<?php echo esc_attr($heading_tag); ?>
                    id="<?php echo esc_attr($heading_id); ?>"
                    class="<?php echo esc_attr($heading_classes); ?>"
                >
                    <?php echo esc_html($heading); ?>
                </<?php echo esc_attr($heading_tag); ?>>
                <div class="h-[4px] w-10 bg-[#6FC9C0]" aria-hidden="true"></div>
            </header>
        <?php } ?>
        <?php foreach ($items as $index => $item) { ?>
            <?php
            $button_id = $section_id . '-button-' . $index;
            $panel_id = $section_id . '-panel-' . $index;
            $item_slug = function_exists('matrix_flexi_heading_section_id')
                ? matrix_flexi_heading_section_id((string) ($item['title'] ?? ''), 'accordion-item')
                : 'accordion-item-' . $index;
            ?>
            <div
                id="<?php echo esc_attr($item_slug); ?>"
                data-accordion-slug="<?php echo esc_attr($item_slug); ?>"
                data-accordion-index="<?php echo esc_attr((string) $index); ?>"
                class="<?php echo esc_attr($layout_config['item_classes']); ?>"
                :style="activeIndex === <?php echo esc_attr((string) $index); ?> ? '<?php echo esc_js($open_panel_background_style); ?>' : '<?php echo esc_js($panel_background_style); ?>'"
            >
                <button
                    type="button"
                    id="<?php echo esc_attr($button_id); ?>"
                    class="<?php echo esc_attr($layout_config['button_classes']); ?> focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-[#024B79]"
                    :aria-expanded="activeIndex === <?php echo esc_attr((string) $index); ?> ? 'true' : 'false'"
                    aria-controls="<?php echo esc_attr($panel_id); ?>"
                    @click="toggleItem(<?php echo esc_attr((string) $index); ?>)"
                >
                    <span
                        class="<?php echo esc_attr($layout_config['title_classes']); ?>"
                        :class="activeIndex === <?php echo esc_attr((string) $index); ?> ? 'text-[#08284B]' : ''"
                    >
                        <?php echo esc_html($item['title']); ?>
                    </span>

                    <span
                        class="shrink-0 transition-transform duration-300"
                        :class="activeIndex === <?php echo esc_attr((string) $index); ?> ? 'rotate-180' : ''"
                        aria-hidden="true"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 16 16" fill="none">
                            <path d="M4 6L8 10L12 6" stroke="#1E244B" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </span>
                </button>

                <div
                    id="<?php echo esc_attr($panel_id); ?>"
                    class="faq-panel"
                    :style="activeIndex === <?php echo esc_attr((string) $index); ?> ? 'grid-template-rows: 1fr' : 'grid-template-rows: 0fr'"
                    <?php if ($index === $initial_open_index) { ?>
                        style="grid-template-rows: 1fr"
                    <?php } ?>
                    aria-labelledby="<?php echo esc_attr($button_id); ?>"
                >
                    <div class="faq-panel__inner">
                    <div class="<?php echo esc_attr($layout_config['panel_body_classes']); ?>">
                    <div class="<?php echo esc_attr($layout_config['rows_wrapper_classes']); ?>">
                        <?php foreach ($item['rows'] as $row) { ?>
                            <?php if ($layout_style === 'policies_page') { ?>
                                <?php
                                get_template_part('template-parts/flexi/partials/policies-accordion-row', null, [
                                    'row' => $row,
                                    'content_classes' => $layout_config['content_classes'],
                                ]);
                                ?>
                            <?php continue; } ?>
                            <?php
                            $row_icon_url = trim((string) ($row['icon']['url'] ?? ''));
                            $row_icon_key = trim((string) ($row['icon_key'] ?? ''));
                            $has_row_icon = $row_icon_url !== ''
                                || ($row_icon_key !== '' && function_exists('matrix_get_content_accordion_icon_svg'));
                            ?>
                            <div class="<?php echo esc_attr($layout_config['row_classes']); ?>">
                                <?php if ($has_row_icon && ($layout_config['icon_tile_classes'] ?? '') !== '') { ?>
                                    <div
                                        class="<?php echo esc_attr($layout_config['icon_tile_classes']); ?>"
                                        style="background-color: <?php echo esc_attr($icon_tile_background_color); ?>;"
                                    >
                                        <?php if ($row_icon_url !== '') { ?>
                                            <img
                                                src="<?php echo esc_url($row_icon_url); ?>"
                                                alt="<?php echo esc_attr($row['icon']['alt']); ?>"
                                                class="<?php echo esc_attr($layout_config['icon_image_classes'] ?? 'h-6 w-6 object-contain'); ?>"
                                            />
                                        <?php } else { ?>
                                            <span class="<?php echo esc_attr($layout_config['icon_image_classes'] ?? 'h-6 w-6 object-contain'); ?> flex items-center justify-center [&_svg]:h-full [&_svg]:w-full">
                                                <?php echo matrix_get_content_accordion_icon_svg($row_icon_key); ?>
                                            </span>
                                        <?php } ?>
                                    </div>
                                <?php } ?>

                                <div class="<?php echo esc_attr($layout_config['content_classes']); ?>">
                                    <?php echo matrix_kses_rich_text((string) ($row['content'] ?? '')); ?>
                                </div>
                            </div>
                        <?php } ?>
                    </div>
                    </div>
                    </div>
                </div>
            </div>
        <?php } ?>
    </div>
</section>
