<?php

use StoutLogic\AcfBuilder\FieldsBuilder;

$about_links_grid = new FieldsBuilder('about_links_grid', [
    'label' => 'About Links Grid',
]);

$about_links_grid
    ->addTab('content_tab', ['label' => 'Content'])
        ->addSelect('heading_tag', [
            'label' => 'Heading Tag',
            'choices' => [
                'h1' => 'h1',
                'h2' => 'h2',
                'h3' => 'h3',
                'h4' => 'h4',
                'h5' => 'h5',
                'h6' => 'h6',
                'span' => 'span',
                'p' => 'p',
            ],
            'default_value' => 'h2',
        ])
        ->addText('heading_text', [
            'label' => 'Heading Text',
            'placeholder' => 'About us',
            'default_value' => 'About us',
        ])
        ->addTextarea('intro_text', [
            'label' => 'Intro Text',
            'instructions' => 'Optional short introduction shown above the card grid.',
            'rows' => 3,
            'new_lines' => 'br',
        ])
        ->addRepeater('links', [
            'label' => 'Link Cards',
            'instructions' => 'Add one card per destination link.',
            'button_label' => 'Add Link Card',
            'layout' => 'row',
            'min' => 1,
        ])
            ->addImage('icon', [
                'label' => 'Legacy Icon',
                'return_format' => 'array',
                'preview_size' => 'thumbnail',
                'instructions' => 'Optional fallback icon for older/simple card layouts.',
            ])
            ->addUrl('image_url', [
                'label' => 'Card Image URL',
                'instructions' => 'Used by the Figma-style card layout. Paste a full image URL.',
            ])
            ->addText('title', [
                'label' => 'Title',
                'placeholder' => 'Residential care',
                'default_value' => 'Link Title',
            ])
            ->addTextarea('description', [
                'label' => 'Description',
                'rows' => 2,
                'new_lines' => '',
            ])
            ->addLink('link', [
                'label' => 'Link',
                'return_format' => 'array',
            ])
            ->addSelect('card_tone', [
                'label' => 'Card Tone',
                'choices' => [
                    'bg1' => 'Teal',
                    'bg2' => 'Green',
                    'bg3' => 'Lavender',
                    'bg4' => 'Pink',
                ],
                'default_value' => 'bg1',
            ])
            ->addColorPicker('card_bg_color', [
                'label' => 'Card Background Override',
                'instructions' => 'Optional. When set, overrides the section Card Background Color for this card only (e.g. Make a referral brand swatches). Leave empty to use the section default.',
                'default_value' => '',
            ])
        ->endRepeater()

    ->addTab('design_tab', ['label' => 'Design'])
        ->addSelect('layout_style', [
            'label' => 'Layout Style',
            'instructions' => 'Image feature matches the About Us landing grid (Figma 2780:3457). Layout 2 uses a flush full-width image with a title-only footer (Figma 3279:18939, careers useful links). Compact row is a horizontal thumbnail alternative.',
            'choices' => [
                'image_feature' => 'Layout 1 (image feature)',
                'flush_image' => 'Layout 2 (flush image)',
                'compact_row' => 'Compact Row (thumbnail + title)',
            ],
            'default_value' => 'image_feature',
            'ui' => 1,
        ])
        ->addColorPicker('bg_color', [
            'label' => 'Background Color',
            'default_value' => '#FFFFFF',
        ])
        ->addColorPicker('heading_color', [
            'label' => 'Heading Color',
            'default_value' => '#1E244B',
        ])
        ->addColorPicker('intro_color', [
            'label' => 'Intro Text Color',
            'default_value' => '#08284B',
        ])
        ->addColorPicker('card_bg_color', [
            'label' => 'Card Background Color',
            'default_value' => '#F9FAFB',
        ])
        ->addColorPicker('card_title_color', [
            'label' => 'Card Title Color',
            'default_value' => '#1E244B',
        ])
        ->addColorPicker('card_desc_color', [
            'label' => 'Card Description Color',
            'default_value' => '#08284B',
        ])
        ->addSelect('columns', [
            'label' => 'Grid Columns (Desktop)',
            'instructions' => 'Controls the maximum number of columns on larger screens.',
            'choices' => [
                '2' => '2 Columns',
                '3' => '3 Columns',
                '4' => '4 Columns',
            ],
            'default_value' => '3',
        ])
        ->addSelect('vertical_padding', [
            'label' => 'Vertical Padding',
            'instructions' => 'Use “Bottom only” to sit flush under the previous section. “None”, “60px”, and “Custom” are optional extras — existing choices are unchanged.',
            'choices' => [
                'default' => 'Top & bottom (100px desktop)',
                'no_bottom' => 'Top only (no bottom on desktop)',
                'no_top' => 'Bottom only (no top on desktop)',
                'medium' => 'Top & bottom (60px desktop)',
                'none' => 'No padding',
                'custom' => 'Custom (per breakpoint)',
            ],
            'default_value' => 'default',
            'ui' => 1,
        ])
        ->addRepeater('padding_settings', [
            'label' => 'Custom Padding',
            'instructions' => 'Only used when Vertical Padding is “Custom”. Enter rem values per breakpoint (e.g. 2 = 32px).',
            'button_label' => 'Add Breakpoint',
            'layout' => 'table',
            'conditional_logic' => [[
                [
                    'field' => 'vertical_padding',
                    'operator' => '==',
                    'value' => 'custom',
                ],
            ]],
        ])
            ->addSelect('screen_size', [
                'label' => 'Breakpoint',
                'choices' => [
                    'mob' => 'Mobile (mob)',
                    'sm' => 'Small (sm)',
                    'md' => 'Medium (md)',
                    'lg' => 'Large (lg)',
                    'xl' => 'Extra large (xl)',
                ],
                'default_value' => 'lg',
                'ui' => 1,
            ])
            ->addNumber('padding_top', [
                'label' => 'Top (rem)',
                'min' => 0,
                'step' => 0.01,
            ])
            ->addNumber('padding_bottom', [
                'label' => 'Bottom (rem)',
                'min' => 0,
                'step' => 0.01,
            ])
        ->endRepeater()
        ->addTrueFalse('allow_title_wrap', [
            'label' => 'Allow long titles to wrap onto two lines',
            'instructions' => 'On larger screens, card titles normally stay on a single line. Turn this on if a longer title looks cramped or is being cut off, so it can flow onto a second line instead.',
            'ui' => 1,
            'default_value' => 0,
        ]);

return $about_links_grid;
