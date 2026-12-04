<?php

$heading = trim((string) get_sub_field('heading'));
$section_id = function_exists('matrix_flexi_heading_section_id')
    ? matrix_flexi_heading_section_id($heading, 'content-section')
    : 'content-section-' . (function_exists('wp_generate_uuid4') ? wp_generate_uuid4() : uniqid());
$heading_tag = (string) get_sub_field('heading_tag');
$intro_text = get_sub_field('intro_text');
$content = get_sub_field('content');
$image = matrix_exclude_page_hero_image(get_sub_field('image'));
$layout_style = matrix_resolve_content_layout_style(
    get_sub_field('layout_style'),
    (bool) get_sub_field('reverse_layout')
);
$accent_position = matrix_resolve_content_accent_position(get_sub_field('accent_position'));
$image_height_mode = matrix_resolve_content_image_height_mode(get_sub_field('image_height_mode'));
$background_type = (string) get_sub_field('background_type');
$background_color = (string) get_sub_field('background_color');
$background_gradient = (string) get_sub_field('background_gradient');
$background_image = matrix_exclude_page_hero_image(get_sub_field('background_image'));
$background_image_overlay_color = (string) get_sub_field('background_image_overlay_color');
$background_image_overlay_opacity = get_sub_field('background_image_overlay_opacity');
$color_scheme = matrix_resolve_content_color_scheme(
    get_sub_field('color_scheme'),
    $background_type
);
$theme_classes = matrix_get_content_theme_classes($color_scheme);
$primary_button = matrix_normalize_content_link(get_sub_field('primary_button'));
$document_link = matrix_normalize_content_link(get_sub_field('document_link'));
$secondary_button = matrix_normalize_content_link(get_sub_field('secondary_button'));
$primary_button_variant = matrix_resolve_content_button_variant(
    get_sub_field('primary_button_variant'),
    'filled'
);
$secondary_button_variant = matrix_resolve_content_button_variant(
    get_sub_field('secondary_button_variant'),
    'outline'
);

$show_heading = $heading !== '';

$has_intro = matrix_content_has_visible_rich_text($intro_text);
$has_content = matrix_content_has_visible_rich_text($content);
$has_image = (bool) $image;
$has_actions = (bool) ($primary_button || $document_link || $secondary_button);

$column_layout = matrix_resolve_content_effective_column_layout(get_sub_field('column_layout'), $has_image);
$text_width_mode = matrix_resolve_content_effective_text_width_mode(get_sub_field('text_width'), $has_image);
$text_max_width_classes = matrix_get_content_text_max_width_class_names($text_width_mode);

if (! $show_heading && ! $has_intro && ! $has_content && ! $has_image && ! $has_actions) {
    return;
}

$allowed_tags = ['h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'span', 'p'];
if (! in_array($heading_tag, $allowed_tags, true)) {
    $heading_tag = 'h2';
}

$image_alt = '';
if ($image) {
    $image_alt = (string) get_post_meta($image, '_wp_attachment_image_alt', true);
    if ($image_alt === '') {
        $image_alt = (string) get_the_title($image);
    }
}

if ($image_alt === '') {
    $image_alt = $heading !== '' ? '' : 'Section image';
}

if (function_exists('matrix_alt_unless_same_as') && $heading !== '') {
    $image_alt = matrix_alt_unless_same_as($image_alt, $heading);
}

$heading_id = $section_id . '-heading';
$background_style = matrix_get_content_background_style($background_type, $background_color, $background_gradient);
$uses_background_image = $background_type === 'image' && (bool) $background_image;
$background_image_overlay_style = $uses_background_image
    ? matrix_get_content_background_image_overlay_style(
        $background_image_overlay_color,
        $background_image_overlay_opacity
    )
    : '';
$background_image_alt = $uses_background_image
    ? (string) get_post_meta($background_image, '_wp_attachment_image_alt', true)
    : '';
$image_column_class = matrix_get_content_image_column_class_names($layout_style, $column_layout);
$content_column_class = matrix_get_content_content_column_class_names($layout_style, $column_layout);

$content_padding = get_sub_field('vertical_padding');
$padding_settings = get_sub_field('padding_settings');
$wrapper_style = '';
if (function_exists('is_page') && is_page('service-user-experience-survey')) {
    if (strcasecmp($heading, 'Understanding your experience') === 0) {
        $content_padding = 'no_bottom';
        $wrapper_style = 'padding-bottom:0;';
    } elseif (strcasecmp($heading, 'Surveys') === 0) {
        $content_padding = 'no_bottom';
        $wrapper_style = 'padding-top:2.5rem;padding-bottom:0;';
    }
}
$wrapper_classes = matrix_get_content_wrapper_class_names(
    $content_padding,
    is_array($padding_settings) ? $padding_settings : []
);


$accent_markup = '<div class="h-[4px] w-10 bg-[#6FC9C0]" aria-hidden="true"></div>';
$is_responsible_reporting = strcasecmp($heading, 'Responsible Reporting') === 0;
$stack_image_last = $is_responsible_reporting || (function_exists('is_page') && is_page('research'));
?>

<section
    id="<?php echo esc_attr($section_id); ?>"
    data-matrix-block="<?php echo esc_attr(str_replace('_', '-', get_row_layout()) . '-' . get_row_index()); ?>"
    data-content-scheme="<?php echo esc_attr($color_scheme); ?>"
    class="flex overflow-hidden relative"
    style="<?php echo esc_attr($background_style); ?>"
    <?php if ($show_heading) { ?>
        aria-labelledby="<?php echo esc_attr($heading_id); ?>"
    <?php } ?>
>
    <?php if ($uses_background_image) { ?>
        <div class="absolute inset-0 pointer-events-none" aria-hidden="true">
            <?php
            echo wp_get_attachment_image($background_image, 'full', false, [
                'alt' => esc_attr($background_image_alt),
                'class' => 'h-full w-full object-cover',
                'loading' => 'lazy',
            ]);
            ?>
            <?php if ($background_image_overlay_style !== '') { ?>
                <div class="absolute inset-0" style="<?php echo esc_attr($background_image_overlay_style); ?>"></div>
            <?php } ?>
        </div>
    <?php } ?>

    <div class="<?php echo esc_attr($wrapper_classes . ($uses_background_image ? ' relative z-[1]' : '')); ?>"<?php echo $wrapper_style !== '' ? ' style="' . esc_attr($wrapper_style) . '"' : ''; ?>>
        <div class="<?php echo esc_attr(matrix_get_content_grid_class_names($image_height_mode, $column_layout, $layout_style)); ?>">
            <article class="<?php echo esc_attr($content_column_class); ?> <?php echo $image ? 'spmhs-content-split' : ''; ?> order-1 flex w-full flex-col gap-8">
                <?php if ($show_heading) { ?>
                    <header class="spmhs-content-heading flex flex-col gap-8 w-full">
                        <?php if ($accent_position === 'above_heading') { ?>
                            <?php echo $accent_markup; ?>
                        <?php } ?>

                        <<?php echo esc_attr($heading_tag); ?>
                            id="<?php echo esc_attr($heading_id); ?>"
                            class="font-primary text-[24px] font-semibold leading-[28px] tracking-[-0.18px] lg:text-[30px] lg:leading-[36px] lg:tracking-[-0.225px] <?php echo esc_attr($theme_classes['heading']); ?>"
                        >
                            <?php echo esc_html($heading); ?>
                        </<?php echo esc_attr($heading_tag); ?>>

                        <?php if ($accent_position === 'below_heading') { ?>
                            <?php echo $accent_markup; ?>
                        <?php } ?>
                    </header>
                <?php } ?>

                <div class="spmhs-content-body flex w-full flex-col gap-8">
                <?php if ($has_intro) { ?>
                    <div class="<?php echo esc_attr(matrix_get_content_rich_text_wrapper_class_names('bold', $text_max_width_classes, $color_scheme)); ?>">
                        <?php echo matrix_kses_rich_text($intro_text); ?>
                    </div>
                <?php } ?>

                <?php if ($has_content) { ?>
                    <div class="<?php echo esc_attr(matrix_get_content_rich_text_wrapper_class_names('medium', $text_max_width_classes, $color_scheme)); ?>">
                        <?php echo matrix_kses_rich_text($content); ?>
                    </div>
                <?php } ?>

                <?php if ($document_link) { ?>
                    <?php
                    $document_target = $document_link['target'] !== '' ? $document_link['target'] : '_blank';
                    ?>
                    <a
                        href="<?php echo esc_url($document_link['url']); ?>"
                        target="<?php echo esc_attr($document_target); ?>"
                        class="<?php echo esc_attr(matrix_get_content_document_link_class_names($color_scheme)); ?>"
                        <?php if ($document_target === '_blank') { ?>
                            rel="noopener noreferrer"
                        <?php } ?>
                    >
                        <?php echo matrix_get_content_pdf_icon_svg(); ?>
                        <span><?php echo esc_html($document_link['title']); ?></span>
                        <span class="inline-flex shrink-0 align-middle transition-transform duration-200 group-hover:translate-x-1" aria-hidden="true">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20" fill="none">
                                <path d="M4 10H16M16 10L11 5M16 10L11 15" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </span>
                    </a>
                <?php } ?>

                <?php if ($primary_button || $secondary_button) { ?>
                    <div class="flex flex-wrap gap-4 lg:gap-2.5">
                        <?php if ($primary_button) { ?>
                            <a
                                href="<?php echo esc_url($primary_button['url']); ?>"
                                target="<?php echo esc_attr($primary_button['target'] !== '' ? $primary_button['target'] : '_self'); ?>"
                                class="<?php echo esc_attr(matrix_get_content_button_class_names($primary_button_variant, $color_scheme)); ?>"
                                <?php if ($primary_button['target'] === '_blank') { ?>
                                    rel="noopener noreferrer"
                                <?php } ?>
                            >
                                <?php echo esc_html($primary_button['title']); ?>
                            </a>
                        <?php } ?>

                        <?php if ($secondary_button) { ?>
                            <a
                                href="<?php echo esc_url($secondary_button['url']); ?>"
                                target="<?php echo esc_attr($secondary_button['target'] !== '' ? $secondary_button['target'] : '_self'); ?>"
                                class="<?php echo esc_attr(matrix_get_content_button_class_names($secondary_button_variant, $color_scheme)); ?>"
                                <?php if ($secondary_button['target'] === '_blank') { ?>
                                    rel="noopener noreferrer"
                                <?php } ?>
                            >
                                <?php echo esc_html($secondary_button['title']); ?>
                            </a>
                        <?php } ?>
                    </div>
                <?php } ?>
                </div>
            </article>

            <?php if ($image) { ?>
                <div class="spmhs-content-media <?php echo esc_attr(matrix_get_content_image_wrapper_class_names($image_column_class, $image_height_mode, $column_layout) . ($stack_image_last ? ' max-md:order-4' : '')); ?>">
                    <figure class="<?php echo esc_attr(matrix_get_content_image_figure_class_names($image_height_mode, $column_layout)); ?>">
                        <?php
                        echo wp_get_attachment_image($image, 'full', false, [
                            'alt' => esc_attr($image_alt),
                            'class' => str_replace('rounded-[8px]', 'rounded-lg', matrix_get_content_image_class_names($image_height_mode, $column_layout)),
                            'loading' => 'lazy',
                        ]);
                        ?>
                    </figure>
                </div>
            <?php } ?>
        </div>
    </div>
</section>
