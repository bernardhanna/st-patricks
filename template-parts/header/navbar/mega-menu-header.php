<?php

$title = (string) ($args['title'] ?? '');
if ($title !== '' && function_exists('matrix_format_nav_mega_menu_label')) {
    $title = matrix_format_nav_mega_menu_label($title);
} elseif ($title !== '' && function_exists('matrix_format_sentence_case')) {
    $title = matrix_format_sentence_case($title);
}
$show_portal_cta = (bool) ($args['show_portal_cta'] ?? false);
$portal_cta = $args['portal_cta'] ?? null;
$portal_cta_title = is_array($portal_cta) ? (string) ($portal_cta['title'] ?? '') : '';
if ($portal_cta_title !== '' && function_exists('matrix_format_nav_mega_menu_label')) {
    $portal_cta_title = matrix_format_nav_mega_menu_label($portal_cta_title);
} elseif ($portal_cta_title !== '' && function_exists('matrix_format_sentence_case')) {
    $portal_cta_title = matrix_format_sentence_case($portal_cta_title);
}
?>

<div class="relative z-[1] flex w-[232px] shrink-0 flex-col gap-12">
    <div>
        <p class="font-primary text-[30px] font-semibold leading-9 tracking-[-0.225px] text-[#1E244B]">
            <?php echo esc_html($title); ?>
        </p>
        <?php matrix_render_nav_mega_menu_heading_underline(); ?>
    </div>

    <?php if ($show_portal_cta && is_array($portal_cta) && ! empty($portal_cta['url']) && $portal_cta_title !== '') : ?>
        <a
            href="<?php echo esc_url($portal_cta['url']); ?>"
            target="<?php echo esc_attr($portal_cta['target'] ?? '_self'); ?>"
            class="<?php echo esc_attr(matrix_get_nav_mega_menu_cta_class_names()); ?>"
        >
            <?php echo esc_html($portal_cta_title); ?>
        </a>
    <?php endif; ?>
</div>
