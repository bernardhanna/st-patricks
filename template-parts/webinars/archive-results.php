<?php

$webinars_archive = is_array($args['webinars_archive'] ?? null) ? $args['webinars_archive'] : [];

if ($webinars_archive === []) {
    return;
}

$defaults = matrix_get_webinars_archive_defaults();
$empty_state_message = trim((string) ($webinars_archive['empty_state_message'] ?? ''));
$base_url = (string) ($webinars_archive['base_url'] ?? home_url('/'));
$state = is_array($webinars_archive['state'] ?? null) ? $webinars_archive['state'] : [];
$pagination = is_array($webinars_archive['pagination'] ?? null) ? $webinars_archive['pagination'] : [];
$query = $webinars_archive['query'] ?? null;

if ($empty_state_message === '') {
    $empty_state_message = (string) ($defaults['empty_state_message'] ?? 'No webinars matched your filters.');
}

$state = array_merge([
    'type' => 'all',
    'search' => '',
    'paged' => 1,
], $state);

$current_page = max(1, (int) ($pagination['current'] ?? $state['paged']));
$total_pages = max(1, (int) ($pagination['total'] ?? (($query instanceof WP_Query) ? $query->max_num_pages : 1)));
$has_posts = $query instanceof WP_Query && $query->have_posts();
$grid_classes = matrix_get_webinars_archive_card_grid_class_names();

$format_date_label = static function ($raw_date) {
    $raw_date = trim((string) $raw_date);

    if ($raw_date === '') {
        return '';
    }

    if (preg_match('/^\d{8}$/', $raw_date) === 1) {
        $date = DateTime::createFromFormat('Ymd', $raw_date);

        if ($date instanceof DateTime) {
            return $date->format('d/m/y');
        }
    }

    $timestamp = strtotime($raw_date);

    if ($timestamp !== false) {
        return date_i18n('d/m/y', $timestamp);
    }

    return '';
};

$format_time_label = static function ($raw_time) {
    $raw_time = trim((string) $raw_time);

    if ($raw_time === '') {
        return '';
    }

    $timestamp = strtotime($raw_time);

    if ($timestamp !== false) {
        return strtolower(date_i18n('ga', $timestamp));
    }

    return '';
};
?>

<?php if ($has_posts) { ?>
    <div class="<?php echo esc_attr($grid_classes); ?>">
        <?php while ($query->have_posts()) { ?>
            <?php
            $query->the_post();
            $post_id = get_the_ID();
            $title = get_the_title($post_id);
            $card_link = matrix_get_blog_post_link_target($post_id, 'archive');
            $terms = get_the_terms($post_id, 'webinar_type');
            $display_term = (is_array($terms) && count($terms) === 1 && $terms[0] instanceof WP_Term) ? $terms[0] : null;
            $type_slug = $display_term instanceof WP_Term ? $display_term->slug : 'all';
            $theme = matrix_get_webinars_archive_card_theme($type_slug);
            $summary = function_exists('get_field') ? trim(wp_strip_all_tags((string) get_field('webinar_summary', $post_id))) : '';
            $date_label = $format_date_label(function_exists('get_field') ? get_field('webinar_date', $post_id) : '');
            $time_label = $format_time_label(function_exists('get_field') ? get_field('webinar_time', $post_id) : '');

            if ($summary === '') {
                $summary = trim((string) get_the_excerpt($post_id));
            }

            if ($summary === '') {
                $summary = wp_trim_words(wp_strip_all_tags((string) get_post_field('post_content', $post_id)), 28, '...');
            }
            ?>
            <article class="h-full">
                <a
                    href="<?php echo esc_url($card_link['url']); ?>"
                    <?php if ($card_link['target'] === '_blank') { ?>
                        target="_blank"
                        rel="<?php echo esc_attr($card_link['rel']); ?>"
                    <?php } ?>
                    class="group flex h-full flex-col gap-4 rounded-[8px] p-6 shadow-sm focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#024B79]"
                    style="background-color: <?php echo esc_attr($theme['card_background']); ?>;"
                >
                    <?php if ($display_term instanceof WP_Term) { ?>
                        <span
                            class="inline-flex h-[30px] w-fit items-center justify-center rounded-full px-4 text-[14px] font-medium leading-[24px] text-[#08284B]"
                            style="background-color: <?php echo esc_attr($theme['badge_background']); ?>;"
                        >
                            <?php echo esc_html($display_term->name); ?>
                        </span>
                    <?php } ?>

                    <h3 class="font-primary text-[20px] font-semibold leading-[24px] tracking-[-0.12px] text-[#1E244B] transition-colors duration-200 group-hover:text-[#024B79]">
                        <?php echo esc_html($title); ?>
                        <span class="ml-1 inline-flex whitespace-nowrap align-middle transition-transform duration-200 group-hover:translate-x-1" aria-hidden="true">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20" fill="none">
                                <path d="M4 10H16M16 10L11 5M16 10L11 15" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </span>
                    </h3>

                    <?php if ($date_label !== '' || $time_label !== '') { ?>
                        <div class="grid gap-1 text-[15px] font-semibold leading-[16px] tracking-[-0.09px] text-[#1E244B]">
                            <?php if ($date_label !== '') { ?>
                                <p>Date: <?php echo esc_html($date_label); ?></p>
                            <?php } ?>

                            <?php if ($time_label !== '') { ?>
                                <p>Time: <?php echo esc_html($time_label); ?></p>
                            <?php } ?>
                        </div>
                    <?php } ?>

                    <?php if ($summary !== '') { ?>
                        <p class="text-[14px] leading-[24px] text-[#1E244B]">
                            <?php echo esc_html($summary); ?>
                        </p>
                    <?php } ?>
                </a>
            </article>
        <?php } ?>
        <?php wp_reset_postdata(); ?>
    </div>
<?php } else { ?>
    <p class="mt-8 text-[14px] leading-[24px] text-[#1E244B] lg:mt-10">
        <?php echo esc_html($empty_state_message); ?>
    </p>
<?php } ?>

<?php
get_template_part('template-parts/partials/archive-pagination', null, [
    'archive_pagination' => [
        'current_page' => $current_page,
        'total_pages' => $total_pages,
        'aria_label' => 'Webinars archive pagination',
        'variant' => 'pill',
        'build_page_url' => static function (int $page) use ($base_url, $state): string {
            $url = matrix_build_webinars_archive_page_url($base_url, $state, $page);

            return str_contains($url, '#webinars-archive-filters') ? $url : $url . '#webinars-archive-filters';
        },
        'link_attributes_callback' => static function (int $page): array {
            return [
                'data-webinar-page' => (string) $page,
            ];
        },
    ],
]);
