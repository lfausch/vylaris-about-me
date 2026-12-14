<?php

return [
    'default' => [
        'mode' => 'dark', 'bg' => '#070b12', 'bg2' => '#0b1f2a', 'surface' => '#111826', 'text' => '#e6f1f5',
        'muted' => '#8aa0ad', 'primary' => '#22d3ee', 'on_primary' => '#05242b', 'accent' => '#5eead4',
        'radius' => 16, 'shadow' => 'soft', 'font' => 'sans', 'button' => 'solid', 'card' => 'glass', 'spacing' => 16,
        'nav' => 'bar', 'pattern' => 'none',
    ],
    'presets' => [
        'Midnight Turquoise' => [],
        'Paper' => ['mode' => 'light', 'bg' => '#f7f5f0', 'bg2' => '#ece7dc', 'surface' => '#ffffff', 'text' => '#1b1b1f', 'muted' => '#6b6b73', 'primary' => '#0e7490', 'on_primary' => '#ffffff', 'accent' => '#b45309', 'radius' => 8, 'font' => 'serif', 'card' => 'flat', 'button' => 'outline'],
        'Aurora' => ['bg' => '#0d0a1f', 'bg2' => '#12343b', 'surface' => '#1a1636', 'primary' => '#a78bfa', 'on_primary' => '#160f33', 'radius' => 28, 'button' => 'soft', 'shadow' => 'glow'],
        'Mono Terminal' => ['bg' => '#050505', 'bg2' => '#050505', 'surface' => '#0f0f0f', 'text' => '#d9ffe9', 'primary' => '#34d399', 'on_primary' => '#03130c', 'radius' => 2, 'font' => 'mono', 'card' => 'outline', 'shadow' => 'none'],
        'Snow' => ['mode' => 'light', 'bg' => '#ffffff', 'bg2' => '#eef2f7', 'surface' => '#ffffff', 'text' => '#0f172a', 'muted' => '#64748b', 'primary' => '#0f172a', 'on_primary' => '#ffffff', 'accent' => '#2563eb', 'radius' => 14, 'card' => 'flat'],
        'Ocean' => ['bg' => '#06283d', 'bg2' => '#1363df', 'surface' => '#0b3c5d', 'text' => '#f0f9ff', 'muted' => '#bae6fd', 'primary' => '#7dd3fc', 'on_primary' => '#062a42', 'radius' => 20],
        'Forest' => ['bg' => '#0b1a12', 'bg2' => '#1f3d2b', 'surface' => '#13291c', 'text' => '#ecfdf5', 'muted' => '#a7c4b2', 'primary' => '#86efac', 'on_primary' => '#052e16', 'radius' => 18, 'font' => 'rounded'],
        'Sunset' => ['bg' => '#3b0a45', 'bg2' => '#c2410c', 'surface' => '#4a1942', 'text' => '#fff7ed', 'muted' => '#fed7aa', 'primary' => '#fdba74', 'on_primary' => '#431407', 'radius' => 24, 'button' => 'solid'],
        'Candy' => ['mode' => 'light', 'bg' => '#ffe4f1', 'bg2' => '#e0e7ff', 'surface' => '#ffffff', 'text' => '#3b0764', 'muted' => '#7e5a9b', 'primary' => '#db2777', 'on_primary' => '#ffffff', 'accent' => '#7c3aed', 'radius' => 32, 'font' => 'rounded'],
        'Sand' => ['mode' => 'light', 'bg' => '#efe6d8', 'bg2' => '#d9c7a7', 'surface' => '#fbf7f0', 'text' => '#3f2d1d', 'muted' => '#7c6651', 'primary' => '#92400e', 'on_primary' => '#fffbeb', 'radius' => 10, 'font' => 'serif', 'card' => 'flat'],
        'Glass' => ['bg' => '#1e1b4b', 'bg2' => '#0e7490', 'surface' => '#ffffff', 'text' => '#ffffff', 'muted' => '#dbeafe', 'primary' => '#ffffff', 'on_primary' => '#1e1b4b', 'radius' => 24, 'button' => 'soft', 'card' => 'glass'],
        'Neon' => ['bg' => '#08010f', 'bg2' => '#1b0536', 'surface' => '#120422', 'text' => '#fdf4ff', 'muted' => '#c4a3d9', 'primary' => '#f0abfc', 'on_primary' => '#3b0764', 'accent' => '#22d3ee', 'radius' => 12, 'button' => 'outline', 'card' => 'outline', 'shadow' => 'glow'],
        'Galaxy' => ['bg' => '#030014', 'bg2' => '#1e1145', 'surface' => '#130c33', 'text' => '#ede9fe', 'muted' => '#a5a1c9', 'primary' => '#818cf8', 'on_primary' => '#0b0730', 'radius' => 22, 'shadow' => 'glow', 'pattern' => 'stars'],
        'Notebook' => ['mode' => 'light', 'bg' => '#fdfcf7', 'bg2' => '#fdfcf7', 'surface' => '#ffffff', 'text' => '#1f2937', 'muted' => '#6b7280', 'primary' => '#1d4ed8', 'on_primary' => '#ffffff', 'radius' => 4, 'font' => 'mono', 'card' => 'outline', 'shadow' => 'none', 'pattern' => 'grid'],
        'Comic' => ['mode' => 'light', 'bg' => '#fde047', 'bg2' => '#fbbf24', 'surface' => '#ffffff', 'text' => '#111111', 'muted' => '#44403c', 'primary' => '#ef4444', 'on_primary' => '#ffffff', 'radius' => 14, 'font' => 'rounded', 'card' => 'flat', 'shadow' => 'strong', 'pattern' => 'dots'],
        'Brutal' => ['mode' => 'light', 'bg' => '#f4f4f0', 'bg2' => '#f4f4f0', 'surface' => '#ffffff', 'text' => '#000000', 'muted' => '#404040', 'primary' => '#facc15', 'on_primary' => '#000000', 'accent' => '#000000', 'radius' => 0, 'card' => 'flat', 'shadow' => 'strong'],
    ],
    'premium' => ['Glass', 'Neon', 'Galaxy', 'Notebook', 'Comic', 'Brutal'],
    'choices' => [
        'mode' => ['dark', 'light'], 'shadow' => ['none', 'soft', 'strong', 'glow'], 'font' => ['sans', 'serif', 'mono', 'rounded'],
        'button' => ['solid', 'outline', 'soft'], 'card' => ['glass', 'flat', 'outline'], 'nav' => ['bar', 'pills'], 'pattern' => ['none', 'dots', 'grid', 'stars'],
    ],
];
