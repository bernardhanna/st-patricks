<?php

require_once dirname(__DIR__, 2) . '/inc/sentence-case-functions.php';
require_once dirname(__DIR__, 2) . '/inc/mega-menu-render.php';

test('mega menu labels use sentence case and keep service proper nouns', function () {
    expect(matrix_format_nav_mega_menu_label('Inpatient Care'))->toBe('Inpatient care')
        ->and(matrix_format_nav_mega_menu_label('Outpatient Care - Dean Clinics'))->toBe('Outpatient care - Dean Clinics')
        ->and(matrix_format_nav_mega_menu_label("St Patrick's at Home"))->toBe("St Patrick's at Home")
        ->and(matrix_format_nav_mega_menu_label('Day Programmes'))->toBe('Day programmes')
        ->and(matrix_format_nav_mega_menu_label('Refer an Adult for Inpatient Care'))->toBe('Refer an adult for inpatient care');
});

test('mega menu shell sits below the site header so it does not cover the logo', function () {
    $classes = matrix_get_nav_mega_menu_shell_classes();

    expect($classes)->toContain('top-[var(--site-header-height,8.5rem)]')
        ->and($classes)->toContain('z-[75]');
});

test('mega menu heading underline uses olive 1px bar', function () {
    ob_start();
    matrix_render_nav_mega_menu_heading_underline();
    $html = ob_get_clean();

    expect($html)->toContain('h-px')
        ->and($html)->toContain('w-10')
        ->and($html)->toContain('bg-[#5F604B]');
});

test('mega menu cta uses figma teal with midnight text', function () {
    $classes = matrix_get_nav_mega_menu_cta_class_names();

    expect($classes)->toContain('bg-[#7ED0E0]')
        ->and($classes)->toContain('text-[#1E244B]');
});

test('mega menu link classes include figma underline offset', function () {
    expect(matrix_get_nav_mega_menu_link_class_names(true))->toContain('underline-offset-[7px]')
        ->and(matrix_get_nav_mega_menu_link_class_names(false))->toContain('hover:underline-offset-[7px]');
});

test('mega menu trigger opens on hover and enter or space, not focusin', function () {
    ob_start();
    matrix_render_nav_mega_menu_trigger_attrs(2);
    $attrs = ob_get_clean();

    expect($attrs)->toContain('data-nav-mega-trigger="nav-mega-2"')
        ->and($attrs)->toContain("@mouseenter=\"\$store.navMega.open('nav-mega-2')\"")
        ->and($attrs)->toContain("@keydown.enter.prevent=\"\$store.navMega.toggle('nav-mega-2')\"")
        ->and($attrs)->toContain("@keydown.space.prevent=\"\$store.navMega.toggle('nav-mega-2')\"")
        ->and($attrs)->toContain("@focusout=\"\$store.navMega.closeFromFocusOut(\$event, 'nav-mega-2')\"")
        ->and($attrs)->not->toContain('@focusin="$store.navMega.open');
});

test('mega menu shell exposes key for keyboard focus management', function () {
    ob_start();
    matrix_render_nav_mega_menu_shell_attrs(3);
    $attrs = ob_get_clean();

    expect($attrs)->toContain('data-nav-mega-key="nav-mega-3"')
        ->and($attrs)->toContain("@focusout=\"\$store.navMega.closeFromFocusOut(\$event, 'nav-mega-3')\"");
});
