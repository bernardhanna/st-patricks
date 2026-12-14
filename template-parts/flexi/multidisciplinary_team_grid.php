<?php

$section_id = 'multidisciplinary-team-grid-' . (function_exists('wp_generate_uuid4') ? wp_generate_uuid4() : uniqid());
$heading = trim((string) get_sub_field('heading'));
$heading_tag = (string) get_sub_field('heading_tag');
$intro = get_sub_field('intro');
$background_color = (string) get_sub_field('background_color');
$cards = matrix_normalize_multidisciplinary_team_cards(get_sub_field('cards'));

// Drop cards that only link back to the page the visitor is already on.
// Legacy URLs (e.g. /about-us/psychiatrists/) redirect to the live team page,
// so rendering them here would hand the visitor a link to the current page.
$current_path = (function_exists('is_singular') && is_singular())
    ? trim((string) wp_parse_url((string) get_permalink(), PHP_URL_PATH), '/')
    : '';

if ($current_path !== '') {
    $path_redirect_map = function_exists('matrix_get_theme_path_redirect_map') ? matrix_get_theme_path_redirect_map() : [];

    $cards = array_values(array_filter($cards, static function ($card) use ($current_path, $path_redirect_map) {
        if (empty($card['is_linked']) || empty($card['link']['url'])) {
            return true;
        }

        $card_path = trim((string) wp_parse_url((string) $card['link']['url'], PHP_URL_PATH), '/');

        if (isset($path_redirect_map[$card_path])) {
            $card_path = trim((string) wp_parse_url((string) home_url($path_redirect_map[$card_path]), PHP_URL_PATH), '/');
        }

        return $card_path === '' || $card_path !== $current_path;
    }));
}

if ($heading === '') {
    $heading = 'Our multidisciplinary team';
}

if ($background_color === '') {
    $background_color = '#FFFFFF';
}

$allowed_tags = ['h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'span', 'p'];
if (! in_array($heading_tag, $allowed_tags, true)) {
    $heading_tag = 'h2';
}



if ($cards === []) {
    return;
}

$tone_backgrounds = matrix_get_multidisciplinary_team_grid_tone_backgrounds();

if (matrix_is_willow_grove_branded_page()) {
    $tone_backgrounds['lavender'] = matrix_get_brand_lavender_color();
}
?>

<section
    id="<?php echo esc_attr($section_id); ?>"
    data-matrix-block="<?php echo esc_attr(str_replace('_', '-', get_row_layout()) . '-' . get_row_index()); ?>"
    class="flex overflow-hidden relative"
    style="background-color: <?php echo esc_attr($background_color); ?>;"
>
    <div class="<?php echo esc_attr(matrix_get_flexi_section_wrapper_class_names(
        [],
        is_string(get_sub_field('vertical_padding')) ? get_sub_field('vertical_padding') : 'default',
        is_array(get_sub_field('padding_settings')) ? get_sub_field('padding_settings') : []
    )); ?>">
        <<?php echo esc_attr($heading_tag); ?>
            class="font-primary text-[24px] font-semibold leading-[28px] tracking-[-0.18px] text-[#08284B] lg:text-[30px] lg:leading-[36px] lg:tracking-[-0.225px]"
        >
            <?php echo esc_html($heading); ?>
        </<?php echo esc_attr($heading_tag); ?>>

        <div class="mt-6 h-[4px] w-10 bg-[#6FC9C0]"></div>

        <?php if (is_string($intro) && trim(strip_tags($intro)) !== '') { ?>
            <div class="wp_editor mt-6  [&_p:last-child]:mb-0 [&_p]:font-primary [&_p]:text-[16px] [&_p]:leading-[28px] [&_p]:text-[#08284B]">
                <?php echo matrix_kses_rich_text($intro); ?>
            </div>
        <?php } ?>

        <div class="grid grid-cols-1 items-stretch gap-4 mt-10 lg:mt-12 lg:grid-cols-2">
            <?php foreach ($cards as $card) { ?>
                <?php
                $card_background = $tone_backgrounds[$card['card_tone']] ?? $tone_backgrounds['teal'];
                // h-full so every card matches the tallest in the CSS grid row.
                $card_classes = 'group flex h-full min-h-[240px] w-full flex-col justify-between border border-transparent bg-[var(--card-bg)] p-4 shadow-[0px_1px_1px_rgba(0,0,0,0.05)] lg:p-8';
                $linked_card_classes = $card_classes . ' transition-colors duration-200 hover:border-[#E2E8F0] hover:bg-white focus-visible:border-[#E2E8F0] focus-visible:bg-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#024B79]';
                ?>

                <?php if ($card['is_linked']) { ?>
                    <div class="flex h-full min-w-0 overflow-visible p-2">
                    <a
                        href="<?php echo esc_url($card['link']['url']); ?>"
                        target="<?php echo esc_attr($card['link']['target']); ?>"
                        class="rounded-lg <?php echo esc_attr($linked_card_classes); ?>"
                        style="--card-bg: <?php echo esc_attr($card_background); ?>;"
                        <?php if ($card['link']['target'] === '_blank') { ?>
                            rel="noopener noreferrer"
                        <?php } ?>
                    >
                        <div class="min-w-0 flex-1">
                            <h3 class="font-primary text-[24px] font-semibold leading-[32px] tracking-[-0.18px] text-[#08284B]">
                                <?php echo esc_html($card['title']); ?>
                            </h3>

                            <?php if (trim(strip_tags($card['description'])) !== '') { ?>
                                <div class="wp_editor mt-4 [&_p:last-child]:mb-0 [&_p]:font-primary [&_p]:text-[16px] [&_p]:leading-[28px] [&_p]:text-[#08284B]">
                                    <?php echo matrix_kses_rich_text($card['description']); ?>
                                </div>
                            <?php } ?>
                        </div>

                        <span class="mt-8 flex justify-end text-[#024B79]" aria-hidden="true">
                            <svg xmlns="http://www.w3.org/2000/svg" width="10" height="18" viewBox="0 0 10 18" fill="none">
                            <path d="M0.999999 1L9 9L1 17" stroke="#08284B" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </span>
                    </a>
                    </div>
                <?php } else { ?>
                    <article
                        class="rounded-lg <?php echo esc_attr($card_classes); ?>"
                        style="--card-bg: <?php echo esc_attr($card_background); ?>;"
                    >
                        <div class="min-w-0 flex-1">
                            <h3 class="font-primary text-[24px] font-semibold leading-[32px] tracking-[-0.18px] text-[#08284B]">
                                <?php echo esc_html($card['title']); ?>
                            </h3>

                            <?php if (trim(strip_tags($card['description'])) !== '') { ?>
                                <div class="wp_editor mt-4 [&_p:last-child]:mb-0 [&_p]:font-primary [&_p]:text-[16px] [&_p]:leading-[28px] [&_p]:text-[#08284B]">
                                    <?php echo matrix_kses_rich_text($card['description']); ?>
                                </div>
                            <?php } ?>
                        </div>
                    </article>
                <?php } ?>
            <?php } ?>
        </div>
    </div>
</section>
