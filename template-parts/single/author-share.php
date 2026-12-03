<?php

if (! in_array(get_post_type(), ['post', 'webinars'], true)) {
    return;
}

$defaults = matrix_get_blog_single_defaults();
$uses_event_style = matrix_uses_event_style_single_layout();
$previous_label = $uses_event_style
    ? (string) ($defaults['previous_label_event'] ?? 'Previous')
    : (string) ($defaults['previous_label'] ?? 'Previous article');
$next_label = $uses_event_style
    ? (string) ($defaults['next_label_event'] ?? 'Next')
    : (string) ($defaults['next_label'] ?? 'Next article');
$author_name = matrix_get_blog_post_author_name();
$share_links = matrix_get_blog_post_share_links();
$previous_post = matrix_get_event_style_adjacent_post_link('previous');
$next_post = matrix_get_event_style_adjacent_post_link('next');
$copy_link_id = 'blog-share-copy-' . get_the_ID();
?>

<div class="flex w-full flex-col gap-8 pt-12">
    <div class="flex flex-col gap-4 border-y border-[#80CCD9] py-4 lg:flex-row lg:items-center lg:justify-between">
        <p class="min-w-0 font-primary text-[16px] leading-[28px] text-[#08284B]">
            <span class="block font-medium"><?php echo esc_html((string) ($defaults['published_by_label'] ?? 'Published by')); ?></span>
            <span class="block font-bold"><?php echo esc_html($author_name); ?></span>
        </p>

        <div class="flex shrink-0 items-center gap-3">
            <p class="whitespace-nowrap font-primary text-[16px] font-bold leading-[24px] text-[#08284B]">
                <?php echo esc_html((string) ($defaults['share_label'] ?? 'Share on:')); ?>
            </p>

            <ul class="flex flex-nowrap items-center gap-3" role="list">
                <?php foreach ($share_links as $share_link) { ?>
                    <?php
                    $is_copy = ! empty($share_link['is_copy']);
                    $label = (string) ($share_link['label'] ?? '');
                    ?>
                    <li>
                        <?php if ($is_copy) { ?>
                            <button
                                type="button"
                                class="blog-share-icon btn inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full border-0 bg-[#C6ECF4] p-0 text-[#024B79] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#024B79]"
                                data-copy-url="<?php echo esc_attr((string) ($share_link['url'] ?? '')); ?>"
                                aria-describedby="<?php echo esc_attr($copy_link_id); ?>"
                                onclick="matrixCopyShareUrl(this)"
                            >
                                <span class="sr-only"><?php echo esc_html($label); ?></span>
                                <svg width="19" height="10" viewBox="0 0 19 10" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                    <path d="M6.90078 8.4375H4.6875C3.69294 8.4375 2.73911 8.04241 2.03585 7.33915C1.33259 6.63589 0.9375 5.68206 0.9375 4.6875C0.9375 3.69294 1.33259 2.73911 2.03585 2.03585C2.73911 1.33259 3.69294 0.9375 4.6875 0.9375H6.85195M11.273 0.9375H13.4375C14.4321 0.9375 15.3859 1.33259 16.0892 2.03585C16.7924 2.73911 17.1875 3.69294 17.1875 4.6875C17.1875 5.68206 16.7924 6.63589 16.0892 7.33915C15.3859 8.04241 14.4321 8.4375 13.4375 8.4375H11.2242M5.6668 4.6875H12.5363" stroke-width="1.875" stroke-linecap="square" stroke-linejoin="round" stroke="#024B79"/>
                                </svg>
                            </button>
                        <?php } else { ?>
                            <a
                                href="<?php echo esc_url((string) ($share_link['url'] ?? '#')); ?>"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="blog-share-icon btn inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full border-0 bg-[#C6ECF4] p-0 text-[#024B79] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#024B79]"
                                aria-label="<?php echo esc_attr($label . ' (opens in a new tab)'); ?>"
                            >
                                <?php if (($share_link['id'] ?? '') === 'facebook') { ?>
                                    <svg width="9" height="16" viewBox="0 0 9 16" fill="none" aria-hidden="true"><path d="M8.0075 8.9995L8.452 6.104H5.6735V4.225C5.6735 3.433 6.0615 2.6605 7.306 2.6605H8.569V0.1955C8.569 0.1955 7.423 0 6.327 0C4.039 0 2.5435 1.387 2.5435 3.8975V6.1045H0V9H2.5435V16H5.6735V9L8.0075 8.9995Z" fill="currentColor"/></svg>
                                <?php } elseif (($share_link['id'] ?? '') === 'twitter') { ?>
                                    <svg width="15" height="13" viewBox="0 0 15 13" fill="none" aria-hidden="true"><path d="M11.325 0H13.5312L8.7125 5.50625L14.3813 13H9.94375L6.46562 8.45625L2.49062 13H0.28125L5.43437 7.10938L0 0H4.55L7.69062 4.15312L11.325 0ZM10.55 11.6812H11.7719L3.88437 1.25H2.57187L10.55 11.6812Z" fill="currentColor"/></svg>
                                <?php } elseif (($share_link['id'] ?? '') === 'whatsapp') { ?>
                                    <svg width="15" height="15" viewBox="0 0 15 15" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M7.50001 0C11.6423 0 15 3.35775 15 7.5C15 11.6423 11.6423 15 7.50001 15C6.17458 15.0023 4.87245 14.6515 3.72751 13.9838L0.00301159 15L1.01701 11.274C0.34873 10.1287 -0.00231122 8.82601 1.14515e-05 7.5C1.14515e-05 3.35775 3.35776 0 7.50001 0ZM4.94401 3.975L4.79401 3.981C4.69703 3.98768 4.60227 4.01315 4.51501 4.056C4.43369 4.10213 4.35943 4.15972 4.29451 4.227C4.20451 4.31175 4.15351 4.38525 4.09876 4.4565C3.82135 4.81718 3.67199 5.25998 3.67426 5.715C3.67576 6.0825 3.77176 6.44025 3.92176 6.77475C4.22851 7.45125 4.73326 8.1675 5.39926 8.83125C5.55976 8.991 5.71726 9.1515 5.88676 9.30075C6.71434 10.0293 7.70047 10.5547 8.76676 10.8353L9.19276 10.9005C9.33151 10.908 9.47026 10.8975 9.60976 10.8907C9.82815 10.8792 10.0414 10.8201 10.2345 10.7175C10.3326 10.6668 10.4285 10.6117 10.5218 10.5525C10.5218 10.5525 10.5535 10.531 10.6155 10.485C10.7168 10.41 10.779 10.3568 10.863 10.269C10.926 10.204 10.9785 10.1285 11.0205 10.0425C11.079 9.92025 11.1375 9.687 11.1615 9.49275C11.1795 9.34425 11.1743 9.26325 11.172 9.213C11.169 9.13275 11.1023 9.0495 11.0295 9.01425L10.593 8.8185C10.593 8.8185 9.94051 8.53425 9.54151 8.35275C9.49974 8.33457 9.45501 8.32415 9.40951 8.322C9.35819 8.31663 9.30632 8.32236 9.2574 8.33879C9.20849 8.35523 9.16368 8.38198 9.12601 8.41725C9.12226 8.41575 9.07201 8.4585 8.52976 9.1155C8.49864 9.15732 8.45577 9.18893 8.40661 9.20629C8.35746 9.22366 8.30425 9.22599 8.25376 9.213C8.20488 9.19997 8.15701 9.18343 8.11051 9.1635C8.01751 9.1245 7.98526 9.1095 7.92151 9.0825C7.49092 8.89493 7.09234 8.64111 6.74026 8.33025C6.64576 8.24775 6.55801 8.15775 6.46801 8.07075C6.17297 7.78816 5.91582 7.46849 5.70301 7.11975L5.65876 7.0485C5.62746 7.00035 5.60179 6.94876 5.58226 6.89475C5.55376 6.7845 5.62801 6.696 5.62801 6.696C5.62801 6.696 5.81026 6.4965 5.89501 6.3885C5.97751 6.2835 6.04726 6.1815 6.09226 6.10875C6.18076 5.96625 6.20851 5.82 6.16201 5.70675C5.95201 5.19375 5.73501 4.6835 5.51101 4.176C5.46676 4.0755 5.33551 4.0035 5.21626 3.98925C5.17576 3.98425 5.13526 3.98025 5.09476 3.97725C4.99406 3.97147 4.89308 3.97248 4.79251 3.98025L4.94401 3.975Z" fill="#024B79"/></svg>
                                <?php } else { ?>
                                    <svg width="18" height="18" viewBox="0 0 18 18" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M3 15C2.5875 15 2.2345 14.8532 1.941 14.5597C1.6475 14.2662 1.5005 13.913 1.5 13.5V4.5C1.5 4.0875 1.647 3.7345 1.941 3.441C2.235 3.1475 2.588 3.0005 3 3H15C15.4125 3 15.7657 3.147 16.0597 3.441C16.3537 3.735 16.5005 4.088 16.5 4.5V13.5C16.5 13.9125 16.3532 14.2657 16.0597 14.5597C15.7662 14.8537 15.413 15.0005 15 15H3ZM9 9.75L15 6V4.5L9 8.25L3 4.5V6L9 9.75Z" fill="#024B79"/></svg>
                                <?php } ?>
                            </a>
                        <?php } ?>
                    </li>
                <?php } ?>
            </ul>
            <span id="<?php echo esc_attr($copy_link_id); ?>" class="sr-only" aria-live="polite"></span>
        </div>
    </div>

    <?php if (is_array($previous_post) || is_array($next_post)) { ?>
        <div class="flex flex-row items-center justify-between gap-3">
            <?php if (is_array($previous_post)) { ?>
                <a
                    href="<?php echo esc_url($previous_post['permalink']); ?>"
                    class="article-nav-link btn inline-flex shrink-0 items-center gap-3 font-primary text-[16px] font-medium leading-[28px] text-[#08284B] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#024B79]"
                >
                    <span class="article-nav-icon inline-flex h-8 w-8 items-center justify-center rounded-full border border-[#C6ECF4] bg-white" aria-hidden="true">
                        <svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M10.66699 2.66659L5.33366 7.99992L10.66699 13.3333" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </span>
                    <span class="article-nav-label whitespace-nowrap"><?php echo esc_html($previous_label); ?></span>
                </a>
            <?php } else { ?>
                <span></span>
            <?php } ?>

            <?php if (is_array($next_post)) { ?>
                <a
                    href="<?php echo esc_url($next_post['permalink']); ?>"
                    class="article-nav-link btn inline-flex shrink-0 items-center gap-3 font-primary text-[16px] font-medium leading-[28px] text-[#08284B] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#024B79]"
                >
                    <span class="article-nav-label whitespace-nowrap"><?php echo esc_html($next_label); ?></span>
                    <span class="article-nav-icon inline-flex h-8 w-8 items-center justify-center rounded-full border border-[#C6ECF4] bg-white" aria-hidden="true">
                        <svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M5.33301 2.66659L10.6663 7.99992L5.33301 13.3333" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </span>
                </a>
            <?php } ?>
        </div>
    <?php } ?>
</div>
<?php get_template_part('template-parts/partials/copy-share-url-script'); ?>
