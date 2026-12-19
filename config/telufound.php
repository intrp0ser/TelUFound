<?php

/** TelUFound - Application-specific policies and matching coefficients. */

return [
    'campus_domains' => [
        'student.telkomuniversity.ac.id',
        'telkomuniversity.ac.id',
    ],

    'admin' => [
        'name' => env('ADMIN_NAME', 'Admin TelUFound'),
        'email' => env('ADMIN_EMAIL', 'admin@telkomuniversity.ac.id'),
        'password' => env('ADMIN_PASSWORD'),
    ],

    'seed_demo_data' => (bool) env('SEED_DEMO_DATA', false),

    'location_groups' => $locationGroups = [
        'Rektorat' => [
            'Gedung Bangkit',
            'Gedung Lingian',
            'Gedung Panehan',
        ],
        'Fakultas Teknik Elektro (FTE)' => [
            'Gedung Barung',
            'Gedung Ararkula',
            'Gedung Deli',
        ],
        'Fakultas Rekayasa Industri (FRI)' => [
            'Gedung Karang',
            'Gedung Mangudu',
        ],
        'Fakultas Informatika (FIF)' => [
            'Gedung Panambulai',
            'Gedung Kultubai Utara',
            'Gedung Kultubai Selatan',
        ],
        'Fakultas Ekonomi dan Bisnis (FEB)' => [
            'Gedung Miossu',
            'Gedung Maratua',
            'Gedung Marore',
            'Gedung Manterawu',
        ],
        'Fakultas Komunikasi dan Bisnis (FKB)' => [
            'Gedung Kawalusu',
            'Gedung Intata',
        ],
        'Fakultas Industri Kreatif (FIK)' => [
            'Gedung Sebatik',
        ],
        'Fakultas Ilmu Terapan (FIT)' => [
            'Gedung Selaru',
        ],
        'Gedung Kuliah Umum (GKU)' => [
            'Grha Wiyata Cacuk Sudarijanto-A (KU1)',
            'Grha Wiyata Cacuk Sudarijanto-B (KU2)',
            'Gedung Tokong Nanas (KU3)',
            'Telkom University Landmark Tower (TULT)',
            'Gedung Alor',
            'Gedung Batek (Bandung Techno Park / TP1)',
        ],
    ],

    'locations' => array_merge(...array_values($locationGroups)),

    'media' => [
        'max_files' => 3,
        'max_bytes' => 5 * 1024 * 1024,
        // Cap decode memory before GD reads the full image.
        'max_source_pixels' => 16_000_000,
        'max_dimension' => 1280,
        'thumbnail_dimension' => 320,
        'max_redactions_per_image' => 20,
        'min_redaction_fraction' => 0.02,
        'quality' => 80,
        'watermark_font' => '/usr/share/fonts/truetype/liberation/LiberationSans-Bold.ttf',
    ],

    // Heuristic photo matching. These coefficients intentionally total 1.0.
    'matching' => [
        'weights' => [
            'hash' => 0.42,
            'histogram' => 0.28,
            'category' => 0.12,
            'color' => 0.08,
            'location' => 0.10,
        ],
        'threshold' => 0.54,
        'cross_location_min_visual' => 0.85,
        'max_candidates' => 5,
        'max_scan' => 200,
        'date_window_days' => 45,
    ],
];
