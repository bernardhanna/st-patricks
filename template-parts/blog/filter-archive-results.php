<?php

$blog_filter_archive = is_array($args['blog_filter_archive'] ?? null) ? $args['blog_filter_archive'] : [];

if ($blog_filter_archive === []) {
    return;
}

$defaults = matrix_get_blog_filter_archive_defaults();
$empty_state_message = trim((string) ($blog_filter_archive['empty_state_message'] ?? ''));
$base_url = (string) ($blog_filter_archive['base_url'] ?? home_url('/'));
$state = is_array($blog_filter_archive['state'] ?? null) ? $blog_filter_archive['state'] : [];
$pagination = is_array($blog_filter_archive['pagination'] ?? null) ? $blog_filter_archive['pagination'] : [];
$colors = is_array($blog_filter_archive['colors'] ?? null) ? $blog_filter_archive['colors'] : [];
$query = $blog_filter_archive['query'] ?? null;

if ($empty_state_message === '') {
    $empty_state_message = (string) ($defaults['empty_state_message'] ?? 'No posts matched your filters.');
}

$state = array_merge([
    'category' => 'all',
    'search' => '',
    'paged' => 1,
], $state);

$colors = array_merge([
    'card_background' => '#F1F8F9',
    'card_title' => '#1E244B',
    'card_meta' => '#1E244B',
    'card_excerpt' => '#1E244B',
], $colors);

$current_page = max(1, (int) ($pagination['current'] ?? $state['paged']));
$total_pages = max(1, (int) ($pagination['total'] ?? (($query instanceof WP_Query) ? $query->max_num_pages : 1)));
$has_posts = $query instanceof WP_Query && $query->have_posts();
$grid_classes = matrix_get_filter_archive_card_grid_class_names() . ' max-lg:gap-4';
?>

<?php if ($has_posts) { ?>
    <div class="<?php echo esc_attr($grid_classes); ?>">
        <?php while ($query->have_posts()) { ?>
            <?php
            $query->the_post();
            $post_id = get_the_ID();
            $title = get_the_title($post_id);
            $card_link = matrix_get_blog_post_link_target($post_id, 'archive');
            $thumbnail_id = get_post_thumbnail_id($post_id);
            $categories = get_the_category($post_id);
            $primary_category = ($categories && $categories[0] instanceof WP_Term) ? $categories[0] : null;
            $primary_category_name = $primary_category ? $primary_category->name : '';
            $excerpt = function_exists('matrix_get_clean_post_excerpt')
                ? matrix_get_clean_post_excerpt($post_id, 24)
                : wp_trim_words(wp_strip_all_tags((string) get_post_field('post_content', $post_id)), 24, '...');
            ?>
            <article
                class="group flex h-full flex-col overflow-hidden rounded-[8px] max-lg:rounded transition-[filter] duration-200 hover:brightness-[0.98]"
                style="background-color: <?php echo esc_attr($colors['card_background']); ?>;"
            >
                <a
                    href="<?php echo esc_url($card_link['url']); ?>"
                    <?php if ($card_link['target'] === '_blank') { ?>
                        target="_blank"
                        rel="<?php echo esc_attr($card_link['rel']); ?>"
                    <?php } ?>
                    class="block overflow-hidden focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#024B79]"
                    aria-label="<?php echo esc_attr($title . ($card_link['target'] === '_blank' ? ' (opens in a new tab)' : '')); ?>"
                >
                    <?php if ($thumbnail_id > 0) { ?>
                        <?php
                        echo wp_get_attachment_image($thumbnail_id, 'large', false, [
                            'class' => 'h-[240px] w-full object-cover',
                            'alt' => '',
                        ]);
                        ?>
                    <?php } else { ?>
                        <div class="flex h-[240px] w-full items-center justify-center bg-[#E7EEF0] px-6 text-center font-primary text-[14px] font-medium leading-[20px] text-[#08284B]">
                            <?php echo esc_html($title); ?>
                        </div>
                    <?php } ?>
                </a>

                <div class="flex flex-col flex-1 max-md:gap-[10px] p-5 max-md:p-3 lg:p-6">
                    <?php if ($primary_category_name !== '') { ?>
                        <?php
                        $category_badge_colors = matrix_get_blog_post_category_badge_colors(
                            $primary_category_name,
                            $primary_category ? $primary_category->slug : ''
                        );
                        ?>
                        <div class="mb-4 max-md:mb-0">
                            <span
                                class="inline-flex h-[30px] w-fit items-center justify-center rounded-full px-4 font-primary text-[14px] font-medium leading-[24px]"
                                style="background-color: <?php echo esc_attr($category_badge_colors['background']); ?>; color: <?php echo esc_attr($category_badge_colors['text']); ?>;"
                            >
                                <?php echo esc_html($primary_category_name); ?>
                            </span>
                        </div>
                    <?php } ?>

                    <h3 class="<?php echo esc_attr(matrix_get_filter_archive_card_title_class_names()); ?>">
                        <a
                            href="<?php echo esc_url($card_link['url']); ?>"
                            <?php if ($card_link['target'] === '_blank') { ?>
                                target="_blank"
                                rel="<?php echo esc_attr($card_link['rel']); ?>"
                            <?php } ?>
                            class="about-links-card-title transition-colors duration-200 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#024B79]"
                            style="--about-links-card-title: <?php echo esc_attr($colors['card_title']); ?>;"
                        >
                            <?php echo esc_html($title); ?>
                            <?php if ($card_link['target'] === '_blank') { ?>
                                <span class="sr-only"> (opens in a new tab)</span>
                            <?php } ?>
                        </a>
                    </h3>

                    <p
                        class="<?php echo esc_attr(matrix_get_filter_archive_card_date_class_names() . ' max-md:mt-0'); ?>"
                        style="color: <?php echo esc_attr($colors['card_meta']); ?>;"
                    >
                        <time datetime="<?php echo esc_attr(get_the_date('c', $post_id)); ?>">
                            <?php echo esc_html(matrix_format_blog_post_date($post_id)); ?>
                        </time>
                    </p>

                    <?php if ($excerpt !== '') { ?>
                        <p
                            class="<?php echo esc_attr(matrix_get_filter_archive_card_excerpt_class_names() . ' max-md:mt-0'); ?>"
                            style="color: <?php echo esc_attr($colors['card_excerpt']); ?>;"
                        >
                            <?php echo esc_html($excerpt); ?>
                        </p>
                    <?php } ?>
                </div>
            </article>
        <?php } ?>
        <?php wp_reset_postdata(); ?>
    </div>
<?php } else { ?>
    <p
        class="mt-8 font-primary text-[16px] leading-[28px] lg:mt-10"
        style="color: <?php echo esc_attr($colors['card_excerpt']); ?>;"
    >
        <?php echo esc_html($empty_state_message); ?>
    </p>
<?php } ?>

<?php
get_template_part('template-parts/partials/archive-pagination', null, [
    'archive_pagination' => [
        'current_page' => $current_page,
        'total_pages' => $total_pages,
        'aria_label' => 'Archive pagination',
        'colors' => $colors,
        'build_page_url' => static function (int $page) use ($base_url, $state): string {
            $url = matrix_build_blog_filter_archive_page_url($base_url, $state, $page);

            return str_contains($url, '#blog-archive-filters') ? $url : $url . '#blog-archive-filters';
        },
        'link_attributes_callback' => static function (int $page): array {
            return [
                'data-blog-page' => (string) $page,
            ];
        },
    ],
]);
