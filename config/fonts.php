<?php

/*
 | Fonts a site owner can choose from in Admin → Appearance. Curated on purpose: nothing typed by a user ever
 | reaches the page, only these keys. Each font is self-hosted: see public/css/fonts.css and public/fonts.
 |
 |  main   → the CSS variable --sans   (body text, all headings, buttons, menus, forms)
 |  accent → the CSS variable --serif  (logo, press strip, blog pull-quotes, About ingredient names / serving
 |                                      steps / benefit numbers)
 |
 | 'preload' is the font file the page needs first; browsers fetch it early so text does not jump.
 */
return [
    'defaults' => ['main' => 'outfit', 'accent' => 'cormorant-garamond'],

    'main' => [
        'outfit' => ['label' => 'Outfit', 'stack' => "'Outfit', system-ui, sans-serif", 'preload' => 'outfit-latin.woff2'],
        'inter' => ['label' => 'Inter', 'stack' => "'Inter', system-ui, sans-serif", 'preload' => 'inter-latin.woff2'],
        'nunito' => ['label' => 'Nunito', 'stack' => "'Nunito', system-ui, sans-serif", 'preload' => 'nunito-latin.woff2'],
        'poppins' => ['label' => 'Poppins', 'stack' => "'Poppins', system-ui, sans-serif", 'preload' => 'poppins-400.woff2'],
    ],

    'accent' => [
        'cormorant-garamond' => ['label' => 'Cormorant Garamond', 'stack' => "'Cormorant Garamond', Georgia, serif", 'preload' => 'cormorant-garamond-latin.woff2'],
        'playfair-display' => ['label' => 'Playfair Display', 'stack' => "'Playfair Display', Georgia, serif", 'preload' => 'playfair-display-latin.woff2'],
        'lora' => ['label' => 'Lora', 'stack' => "'Lora', Georgia, serif", 'preload' => 'lora-latin.woff2'],
    ],
];
