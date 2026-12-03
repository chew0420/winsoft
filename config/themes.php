<?php

return [
    'default' => 'classic_tech',

    'templates' => [
        'classic_tech' => [
            'name' => 'Classic Tech',
            'tagline' => 'Reliable. Modern. Practical.',
            'description' => 'A modern storefront with dual navigation, structured product grids and a bold red and navy colour palette.',
            'industry' => 'IT Retail & Technical Services',
            'colors' => ['#E42B2B', '#1F2937', '#F5F6F8'],
            'features' => [
                'Dual-layer navigation',
                'Traditional product grid',
                'Sidebar product filters',
                'Structured product details'
            ],
            'ready' => true
        ],

        'corporate' => [
            'name' => 'Corporate Professional',
            'tagline' => 'Professional. Confident. Refined.',
            'description' => 'A business-oriented website featuring corporate navigation, split-screen banners and professional horizontal content layouts.',
            'industry' => 'Corporate Services & B2B Solutions',
            'colors' => ['#2563EB', '#123052', '#EDF4FC'],
            'features' => [
                'Corporate single-row navigation',
                'Split-screen hero banners',
                'Horizontal product layouts',
                'Top filter toolbar'
            ],
            'ready' => false
        ],

        'minimalist' => [
            'name' => 'Premium Minimalist',
            'tagline' => 'Simple. Elegant. Timeless.',
            'description' => 'An elegant storefront with centred branding, spacious layouts, large product imagery and minimal visual distractions.',
            'industry' => 'Premium Retail & Lifestyle Brands',
            'colors' => ['#292524', '#A17C43', '#FAF9F6'],
            'features' => [
                'Centred brand navigation',
                'Editorial hero layouts',
                'Large borderless product cards',
                'Minimal typography and spacing'
            ],
            'ready' => false
        ]
    ]
];