<?php

$pagination = is_array($args['archive_pagination'] ?? null) ? $args['archive_pagination'] : [];

if ($pagination === []) {
    return;
}

$current_page = max(1, (int) ($pagination['current_page'] ?? 1));
$total_pages = max(1, (int) ($pagination['total_pages'] ?? 1));
$build_page_url = $pagination['build_page_url'] ?? null;
$aria_label = trim((string) ($pagination['aria_label'] ?? 'Archive pagination'));
$variant = (string) ($pagination['variant'] ?? 'chip');
$colors = is_array($pagination['colors'] ?? null) ? $pagination['colors'] : [];
$link_attributes_callback = $pagination['link_attributes_callback'] ?? null;
$show_prev_next = array_key_exists('show_prev_next', $pagination)
    ? (bool) $pagination['show_prev_next']
    : true;

if ($total_pages <= 1 || ! is_callable($build_page_url)) {
    return;
}

$item_sets = matrix_build_filter_archive_pagination_item_sets($current_page, $total_pages);
// Single nav in the DOM avoids adjacent duplicate page links (mobile + desktop).
$pagination_items = $item_sets['desktop'];

$render_link_attributes = static function (int $page) use ($link_attributes_callback): string {
    if (! is_callable($link_attributes_callback)) {
        return '';
    }

    $attributes = (array) $link_attributes_callback($page);
    $markup = '';

    foreach ($attributes as $attribute => $value) {
        if (! is_string($attribute) || $attribute === '' || $value === null || $value === false) {
            continue;
        }

        $markup .= sprintf(' %s="%s"', esc_attr($attribute), esc_attr((string) $value));
    }

    return $markup;
};

$circle_size = 'inline-flex h-11 w-11 max-md:h-8 max-md:w-8 shrink-0 items-center justify-center rounded-full font-primary text-[14px] font-semibold';
$circle_idle = $circle_size . ' border border-[#C6ECF4] bg-white text-[#08284B]';
$circle_current = $circle_size . ' bg-[#024B79] text-white';

$render_nav_button = static function (string $url, string $label, bool $is_previous, int $page) use ($circle_idle, $render_link_attributes): void {
    ?>
    <a
        href="<?php echo esc_url($url); ?>"
        class="<?php echo esc_attr('btn ' . $circle_idle); ?>"
        aria-label="<?php echo esc_attr($label); ?>"
        <?php echo $render_link_attributes($page); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
    >
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true">
            <?php if ($is_previous) { ?>
                <path d="M10.6665 2.66659L5.33317 7.99992L10.6665 13.3333" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
            <?php } else { ?>
                <path d="M5.3335 2.66659L10.6668 7.99992L5.3335 13.3333" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
            <?php } ?>
        </svg>
    </a>
    <?php
};
?>
<nav class="mt-10 max-md:mt-8 flex w-full max-w-full flex-wrap items-center justify-center gap-2 px-1 py-1 lg:flex-nowrap lg:overflow-visible" aria-label="<?php echo esc_attr($aria_label); ?>">
    <?php if ($show_prev_next && $current_page > 1) { ?>
        <?php $render_nav_button((string) $build_page_url($current_page - 1), 'Go to previous page', true, $current_page - 1); ?>
    <?php } ?>

    <?php foreach ($pagination_items as $pagination_item) { ?>
        <?php if (($pagination_item['type'] ?? '') === 'ellipsis') { ?>
            <span
                class="<?php echo esc_attr($circle_size . ' text-[#08284B]'); ?>"
                aria-hidden="true"
            >
                …
            </span>
        <?php } elseif (($pagination_item['type'] ?? '') === 'page') { ?>
            <?php
            $page = max(1, (int) ($pagination_item['page'] ?? 1));
            $is_current_page = $page === $current_page;
            ?>
            <?php if ($is_current_page) { ?>
                <span
                    class="<?php echo esc_attr($circle_current); ?>"
                    aria-current="page"
                >
                    <?php echo esc_html((string) $page); ?>
                </span>
            <?php } else { ?>
                <a
                    href="<?php echo esc_url((string) $build_page_url($page)); ?>"
                    class="<?php echo esc_attr('btn ' . $circle_idle); ?>"
                    aria-label="<?php echo esc_attr(sprintf('Go to page %d', $page)); ?>"
                    <?php echo $render_link_attributes($page); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                >
                    <?php echo esc_html((string) $page); ?>
                </a>
            <?php } ?>
        <?php } ?>
    <?php } ?>

    <?php if ($show_prev_next && $current_page < $total_pages) { ?>
        <?php $render_nav_button((string) $build_page_url($current_page + 1), 'Go to next page', false, $current_page + 1); ?>
    <?php } ?>
</nav>
