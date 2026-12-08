<?php

$defaults = matrix_get_blog_filter_archive_defaults();
$blog_filter_archive = is_array($args['blog_filter_archive'] ?? null) ? $args['blog_filter_archive'] : [];
if ($blog_filter_archive === []) {
    return;
}

$default_heading = (string) ($defaults['heading'] ?? 'News and events');
$default_filter_label = (string) ($defaults['filter_label'] ?? 'Filter by:');
$default_search_placeholder = (string) ($defaults['search_placeholder'] ?? 'Search news and events');
$default_search_button_label = (string) ($defaults['search_button_label'] ?? 'Search');
$default_empty_state_message = (string) ($defaults['empty_state_message'] ?? 'No posts matched your filters.');
$default_posts_per_page = (int) ($defaults['posts_per_page'] ?? 12);
$heading_tag = (string) ($blog_filter_archive['heading_tag'] ?? 'h2');
$heading = trim((string) ($blog_filter_archive['heading'] ?? ''));
$filter_label = trim((string) ($blog_filter_archive['filter_label'] ?? $default_filter_label));
$search_placeholder = trim((string) ($blog_filter_archive['search_placeholder'] ?? $default_search_placeholder));
$search_button_label = trim((string) ($blog_filter_archive['search_button_label'] ?? $default_search_button_label));
$empty_state_message = trim((string) ($blog_filter_archive['empty_state_message'] ?? $default_empty_state_message));
$base_url = (string) ($blog_filter_archive['base_url'] ?? home_url('/'));
$state = is_array($blog_filter_archive['state'] ?? null) ? $blog_filter_archive['state'] : [];
$chips = is_array($blog_filter_archive['chips'] ?? null) ? $blog_filter_archive['chips'] : [];
$pagination = is_array($blog_filter_archive['pagination'] ?? null) ? $blog_filter_archive['pagination'] : [];
$colors = is_array($blog_filter_archive['colors'] ?? null) ? $blog_filter_archive['colors'] : [];
$section_id = trim((string) ($blog_filter_archive['section_id'] ?? ''));
$data_block = trim((string) ($blog_filter_archive['data_block'] ?? ''));
$section_classes = trim((string) ($blog_filter_archive['section_classes'] ?? 'w-full'));
$section_style = trim((string) ($blog_filter_archive['section_style'] ?? ''));
$wrapper_classes = trim((string) ($blog_filter_archive['wrapper_classes'] ?? ''));
$query = $blog_filter_archive['query'] ?? null;

if (! in_array($heading_tag, ['h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'span', 'p'], true)) {
    $heading_tag = 'h2';
}

$show_heading = array_key_exists('show_heading', $blog_filter_archive)
    ? (bool) $blog_filter_archive['show_heading']
    : true;
$search_on_right = ($blog_filter_archive['search_position'] ?? '') === 'right';

if ($heading === '' && $show_heading) {
    $heading = $default_heading;
}

if ($filter_label === '') {
    $filter_label = $default_filter_label;
}

if ($search_placeholder === '') {
    $search_placeholder = $default_search_placeholder;
}

if ($search_button_label === '') {
    $search_button_label = $default_search_button_label;
}

if ($empty_state_message === '') {
    $empty_state_message = $default_empty_state_message;
}

if ($wrapper_classes === '') {
    $wrapper_classes = 'flex w-full max-w-[1018px] flex-col items-center mx-auto pt-5 pb-5 max-xl:px-5';
}

$state = array_merge([
    'category' => 'all',
    'search' => '',
    'paged' => 1,
    'posts_per_page' => $default_posts_per_page,
], $state);

$colors = array_merge([
    'background' => '#FFFFFF',
    'filter_label' => '#08284B',
    'chip_text' => '#08284B',
    'chip_border' => '#08284B',
    'inactive_chip_background' => '#FFFFFF',
    'active_chip_background' => '#80CCD9',
    'active_chip_text' => '#08284B',
    'active_pagination_background' => '#024B79',
    'active_pagination_text' => '#FFFFFF',
    'search_input_text' => '#08284B',
    'search_input_border' => '#E2E8F0',
    'search_button_background' => '#08284B',
    'search_button_text' => '#FFFFFF',
    'card_background' => '#F1F8F9',
    'card_title' => '#1E244B',
    'card_meta' => '#1E244B',
    'card_excerpt' => '#1E244B',
], $colors);

$current_page = max(1, (int) ($pagination['current'] ?? $state['paged']));
$total_pages = max(1, (int) ($pagination['total'] ?? (($query instanceof WP_Query) ? $query->max_num_pages : 1)));
$chip_scroll_classes = matrix_get_blog_filter_archive_horizontal_scroll_class_names();
$chip_group_classes = matrix_get_blog_filter_archive_horizontal_scroll_inner_class_names();
$grid_classes = matrix_get_filter_archive_card_grid_class_names() . ' max-lg:gap-4';
$search_input_id = 'blog-filter-archive-search-' . wp_rand(1000, 999999);
$has_posts = $query instanceof WP_Query && $query->have_posts();
$filter_anchor = 'blog-archive-filters';
$with_filter_anchor = static function ($url) use ($filter_anchor) {
    $url = (string) $url;
    $hash = '#' . $filter_anchor;

    if (str_contains($url, $hash)) {
        return $url;
    }

    return $url . $hash;
};
?>

<section
    <?php if ($section_id !== '') { ?>
        id="<?php echo esc_attr($section_id); ?>"
    <?php } ?>
    <?php if ($data_block !== '') { ?>
        data-matrix-block="<?php echo esc_attr($data_block); ?>"
    <?php } ?>
    class="<?php echo esc_attr($section_classes); ?>"
    <?php if ($section_style !== '') { ?>
        style="<?php echo esc_attr($section_style); ?>"
    <?php } ?>
>
    <div class="<?php echo esc_attr($wrapper_classes); ?>">
        <div
            x-data="{
                category: '<?php echo esc_js((string) $state['category']); ?>',
                pointerDown: false,
                dragging: false,
                dragThreshold: 10,
                startX: 0,
                scrollStart: 0,
                moved: false,
                canScrollLeft: false,
                canScrollRight: false,
                goToFilters() {
                    const form = this.$refs.form;
                    const action = form.getAttribute('action') || window.location.href;
                    const url = new URL(action, window.location.origin);
                    url.search = new URLSearchParams(new FormData(form)).toString();
                    url.hash = 'blog-archive-filters';
                    window.location.assign(url.toString());
                },
                submitCategory(slug) {
                    this.category = slug;
                    this.$refs.categoryInput.value = slug;
                    this.$refs.pageInput.value = 1;
                    this.goToFilters();
                },
                updateChipScrollEdges() {
                    const el = this.$refs.chipScroll;
                    if (! el) {
                        this.canScrollLeft = false;
                        this.canScrollRight = false;
                        return;
                    }

                    const maxScroll = el.scrollWidth - el.clientWidth;
                    this.canScrollLeft = el.scrollLeft > 2;
                    this.canScrollRight = maxScroll > 2 && el.scrollLeft < maxScroll - 2;
                },
                scrollChips(direction) {
                    const el = this.$refs.chipScroll;
                    if (! el) {
                        return;
                    }

                    const step = Math.max(160, Math.round(el.clientWidth * 0.7));
                    el.scrollBy({ left: direction === 'next' ? step : -step, behavior: 'smooth' });
                },
                onChipScrollPointerDown(event) {
                    if (event.pointerType === 'mouse' && event.button !== 0) {
                        return;
                    }

                    this.pointerDown = true;
                    this.dragging = false;
                    this.moved = false;
                    this.startX = event.clientX;
                    this.scrollStart = this.$refs.chipScroll.scrollLeft;
                },
                onChipScrollPointerMove(event) {
                    if (! this.pointerDown) {
                        return;
                    }

                    const distance = event.clientX - this.startX;

                    // Only treat the gesture as a drag once it clears the threshold,
                    // so a normal click/tap with minor pointer jitter still fires.
                    if (! this.dragging && Math.abs(distance) > this.dragThreshold) {
                        this.dragging = true;
                        this.moved = true;
                        this.$refs.chipScroll.setPointerCapture?.(event.pointerId);
                    }

                    if (this.dragging) {
                        this.$refs.chipScroll.scrollLeft = this.scrollStart - distance;
                        this.updateChipScrollEdges();
                    }
                },
                onChipScrollPointerUp(event) {
                    if (! this.pointerDown) {
                        return;
                    }

                    this.pointerDown = false;

                    if (this.dragging) {
                        this.dragging = false;
                        this.$refs.chipScroll.releasePointerCapture?.(event.pointerId);
                    }

                    this.updateChipScrollEdges();
                },
                onChipClick(event, slug) {
                    if (this.moved) {
                        event.preventDefault();
                        event.stopPropagation();
                        this.moved = false;
                        return;
                    }

                    this.submitCategory(slug);
                }
            }"
            x-init="$nextTick(() => {
                updateChipScrollEdges();
                const onResize = () => updateChipScrollEdges();
                window.addEventListener('resize', onResize);
                if (typeof ResizeObserver !== 'undefined' && $refs.chipScroll) {
                    const ro = new ResizeObserver(onResize);
                    ro.observe($refs.chipScroll);
                    if ($refs.chipScroll.firstElementChild) {
                        ro.observe($refs.chipScroll.firstElementChild);
                    }
                }
            })"
            id="blog-archive-filters"
            class="w-full"
        >
            <?php if ($show_heading && $heading !== '') { ?>
                <<?php echo esc_attr($heading_tag); ?>
                    class="font-primary text-[24px] font-semibold leading-[28px] tracking-[-0.18px] lg:text-[30px] lg:leading-[36px] lg:tracking-[-0.225px]"
                    style="color: <?php echo esc_attr($colors['card_title']); ?>;"
                >
                    <?php echo esc_html($heading); ?>
                </<?php echo esc_attr($heading_tag); ?>>

                <div class="mt-6 h-[4px] w-10 bg-[#6FC9C0]" aria-hidden="true"></div>
            <?php } ?>

            <div class="<?php echo esc_attr($show_heading && $heading !== '' ? 'mt-8 ' : ''); ?>flex flex-col gap-6<?php echo $search_on_right ? ' lg:flex-row lg:items-center lg:justify-between' : ''; ?>">
                <div class="flex min-w-0 flex-col gap-2 lg:flex-1 lg:flex-row lg:items-center lg:gap-6">
                    <p
                        class="shrink-0 font-primary text-[16px] font-medium leading-[28px]"
                        style="color: <?php echo esc_attr($colors['filter_label']); ?>;"
                    >
                        <?php echo esc_html($filter_label); ?>
                    </p>

                    <div class="flex min-w-0 flex-1 items-center gap-2">
                        <div
                            x-ref="chipScroll"
                            class="<?php echo esc_attr($chip_scroll_classes); ?>"
                            @scroll.passive="updateChipScrollEdges()"
                            @pointerdown="onChipScrollPointerDown($event)"
                            @pointermove="onChipScrollPointerMove($event)"
                            @pointerup="onChipScrollPointerUp($event)"
                            @pointercancel="onChipScrollPointerUp($event)"
                            @pointerleave="onChipScrollPointerUp($event)"
                        >
                            <div class="<?php echo esc_attr($chip_group_classes); ?>" role="group" aria-label="<?php echo esc_attr($filter_label); ?>">
                                <?php foreach ($chips as $chip) { ?>
                                    <?php
                                    $chip_slug = sanitize_title((string) ($chip['slug'] ?? ''));
                                    $chip_label = trim((string) ($chip['label'] ?? ''));

                                    if ($chip_slug === '' || $chip_label === '') {
                                        continue;
                                    }
                                    ?>
                                    <button
                                        type="button"
                                        class="<?php echo esc_attr(matrix_get_blog_filter_archive_chip_button_class_names()); ?>"
                                        :aria-pressed="category === '<?php echo esc_js($chip_slug); ?>' ? 'true' : 'false'"
                                        :style="category === '<?php echo esc_js($chip_slug); ?>' ? 'border-color: <?php echo esc_js($colors['active_chip_background']); ?>; background-color: <?php echo esc_js($colors['active_chip_background']); ?>; color: <?php echo esc_js($colors['active_chip_text']); ?>;' : 'border-color: <?php echo esc_js($colors['chip_border']); ?>; background-color: <?php echo esc_js($colors['inactive_chip_background']); ?>; color: <?php echo esc_js($colors['chip_text']); ?>;'"
                                        @click="onChipClick($event, '<?php echo esc_js($chip_slug); ?>')"
                                    >
                                        <?php echo esc_html($chip_label); ?>
                                    </button>
                                <?php } ?>
                            </div>
                        </div>

                        <div
                            class="flex shrink-0 items-center gap-2"
                            x-show="canScrollLeft || canScrollRight"
                            x-cloak
                            role="group"
                            aria-label="Scroll filters"
                        >
                            <button
                                type="button"
                                class="group flex h-8 w-8 shrink-0 items-center justify-center rounded-full border border-[#7ED0E0] bg-white transition-opacity hover:bg-[#001F33] focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#7ED0E0] disabled:cursor-not-allowed disabled:opacity-40"
                                aria-label="Scroll filters left"
                                :disabled="! canScrollLeft"
                                @click="scrollChips('prev')"
                            >
                                <svg xmlns="http://www.w3.org/2000/svg" width="7" height="13" viewBox="0 0 7 13" fill="none" aria-hidden="true">
                                    <path d="M6.08301 0.750081L0.749674 6.08342L6.08301 11.4167" class="stroke-[#020617] transition-colors group-hover:stroke-white" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </button>
                            <button
                                type="button"
                                class="group flex h-8 w-8 shrink-0 items-center justify-center rounded-full border border-[#7ED0E0] bg-white transition-opacity hover:bg-[#001F33] focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#7ED0E0] disabled:cursor-not-allowed disabled:opacity-40"
                                aria-label="Scroll filters right"
                                :disabled="! canScrollRight"
                                @click="scrollChips('next')"
                            >
                                <svg xmlns="http://www.w3.org/2000/svg" width="7" height="13" viewBox="0 0 7 13" fill="none" aria-hidden="true">
                                    <path d="M0.916992 0.750081L6.25033 6.08342L0.916992 11.4167" class="stroke-[#020617] transition-colors group-hover:stroke-white" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>

                <form
                    x-ref="form"
                    method="get"
                    action="<?php echo esc_url($with_filter_anchor($base_url)); ?>"
                    class="flex w-full max-w-[384px] max-lg:order-first max-lg:max-w-none items-center gap-2<?php echo $search_on_right ? ' ml-auto shrink-0' : ''; ?>"
                    @submit.prevent="$refs.pageInput.value = 1; goToFilters()"
                >
                    <input type="hidden" name="blog_category" x-ref="categoryInput" :value="category" />
                    <input type="hidden" name="blog_page" x-ref="pageInput" value="<?php echo esc_attr((string) $current_page); ?>" />

                    <div class="min-w-0 flex-1">
                        <label for="<?php echo esc_attr($search_input_id); ?>" class="sr-only">
                            <?php echo esc_html($search_placeholder); ?>
                        </label>
                        <input
                            id="<?php echo esc_attr($search_input_id); ?>"
                            x-ref="searchInput"
                            type="search"
                            name="blog_search"
                            value="<?php echo esc_attr((string) $state['search']); ?>"
                            placeholder="<?php echo esc_attr($search_placeholder); ?>"
                            class="min-h-[40px] w-full rounded-[6px] border border-[#E2E8F0] px-3 py-2 font-primary text-[16px] leading-[24px] focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#024B79]"
                            style="color: <?php echo esc_attr($colors['search_input_text']); ?>; border-color: <?php echo esc_attr($colors['search_input_border']); ?>;"
                        />
                    </div>

                    <button
                        type="submit"
                        class="btn inline-flex h-[36px] shrink-0 items-center justify-center gap-2 rounded-[6px] px-3 text-[14px] font-medium leading-[24px]"
                        style="background-color: <?php echo esc_attr($colors['search_button_background']); ?>; color: <?php echo esc_attr($colors['search_button_text']); ?>;"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true" class="shrink-0">
                            <path d="M6.99935 12.6667C9.94487 12.6667 12.3327 10.2789 12.3327 7.33333C12.3327 4.38781 9.94487 2 6.99935 2C4.05383 2 1.66602 4.38781 1.66602 7.33333C1.66602 10.2789 4.05383 12.6667 6.99935 12.6667Z" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"/>
                            <path d="M13.6656 14L10.7656 11.1" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                        <?php echo esc_html($search_button_label); ?>
                    </button>
                </form>
            </div>

            <div x-ref="results" class="w-full">
                <?php
                get_template_part('template-parts/blog/filter-archive-results', null, [
                    'blog_filter_archive' => $blog_filter_archive,
                ]);
                ?>
            </div>
        </div>
    </div>
</section>
