<?php

$breadcrumb_items = is_array($args['items'] ?? null) ? $args['items'] : [];
$current_label = trim((string) ($args['current_label'] ?? ''));
$background_color = trim((string) ($args['background_color'] ?? '#F1F8F9'));

if ($breadcrumb_items === [] && $current_label === '') {
    return;
}

if ($background_color === '') {
    $background_color = '#F1F8F9';
}

$align_with_hero = ! empty($args['align_with_hero']);
$nav_class = $align_with_hero
    ? 'hero-breadcrumb-nav mx-auto w-full max-w-[1280px] lg:px-5'
    : 'mx-auto w-full max-w-[1203px] lg:px-5';
?>
<div class="spmhs-breadcrumb-bar flex w-full items-center px-4 py-3 lg:px-0 lg:py-0" style="background-color: <?php echo esc_attr($background_color); ?>;">
    <nav
        class="<?php echo esc_attr($nav_class); ?>"
        aria-label="Breadcrumb"
    >
        <?php
        $breadcrumb_chevron = static function (): void {
            ?>
            <svg class="spmhs-breadcrumb-chevron spmhs-breadcrumb-chevron--mobile shrink-0" width="10" height="20" viewBox="0 0 10 20" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <path d="M3.33331 6.66666L6.66665 9.99999L3.33331 13.3333" stroke="#08284B" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
            <svg class="spmhs-breadcrumb-chevron spmhs-breadcrumb-chevron--desktop shrink-0" width="10" height="12" viewBox="0 0 10 12" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <path d="M4 1L8 6L4 11" stroke="#08284B" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
            <?php
        };
        ?>
        <ol class="flex flex-wrap items-center gap-x-3 gap-y-1" role="list">
            <?php $breadcrumb_shown = 0; ?>
            <?php foreach ($breadcrumb_items as $breadcrumb_item) { ?>
                <?php
                if (! is_array($breadcrumb_item)) {
                    continue;
                }

                $title = trim((string) ($breadcrumb_item['title'] ?? ''));
                $url = trim((string) ($breadcrumb_item['url'] ?? ''));

                if ($title === '' || $url === '') {
                    continue;
                }
                ?>
                <li class="inline-flex items-center gap-3 whitespace-nowrap">
                    <?php if ($breadcrumb_shown > 0) { ?>
                        <?php $breadcrumb_chevron(); ?>
                    <?php } ?>
                    <a
                        href="<?php echo esc_url($url); ?>"
                        target="<?php echo esc_attr(($breadcrumb_item['target'] ?? '') !== '' ? $breadcrumb_item['target'] : '_self'); ?>"
                        class="font-primary text-[14px] not-italic font-semibold leading-[20px] text-[#08284B] no-underline underline-offset-2 transition-colors duration-200 hover:text-[#024B79] hover:underline focus-visible:text-[#024B79] focus-visible:underline"
                        aria-label="<?php echo esc_attr($title); ?>"
                    >
                        <?php echo esc_html($title); ?>
                    </a>
                </li>
                <?php $breadcrumb_shown++; ?>
            <?php } ?>

            <?php if ($current_label !== '') { ?>
                <li class="inline-flex items-center gap-3 whitespace-nowrap font-primary text-[14px] not-italic font-normal leading-[20px] text-[#08284B]" aria-current="page">
                    <?php if ($breadcrumb_shown > 0) { ?>
                        <?php $breadcrumb_chevron(); ?>
                    <?php } ?>
                    <?php echo esc_html($current_label); ?>
                </li>
            <?php } ?>
        </ol>
    </nav>
</div>
