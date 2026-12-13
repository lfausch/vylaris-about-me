<?php

return [
    'default' => [
        'mode' => 'dark', 'bg' => '#070b12', 'bg2' => '#0b1f2a', 'surface' => '#111826', 'text' => '#e6f1f5',
        'muted' => '#8aa0ad', 'primary' => '#22d3ee', 'on_primary' => '#05242b', 'accent' => '#5eead4',
        'radius' => 16, 'shadow' => 'soft', 'font' => 'sans', 'button' => 'solid', 'card' => 'glass', 'spacing' => 16,
        'nav' => 'bar',
    ],
    'presets' => [
        'Midnight Turquoise' => [],
        'Paper' => ['mode' => 'light', 'bg' => '#f7f5f0', 'bg2' => '#ece7dc', 'surface' => '#ffffff', 'text' => '#1b1b1f', 'muted' => '#6b6b73', 'primary' => '#0e7490', 'on_primary' => '#ffffff', 'accent' => '#b45309', 'radius' => 8, 'font' => 'serif', 'card' => 'flat', 'button' => 'outline'],
        'Aurora' => ['bg' => '#0d0a1f', 'bg2' => '#12343b', 'surface' => '#1a1636', 'primary' => '#a78bfa', 'on_primary' => '#160f33', 'radius' => 28, 'button' => 'soft', 'shadow' => 'glow'],
        'Mono Terminal' => ['bg' => '#050505', 'bg2' => '#050505', 'surface' => '#0f0f0f', 'text' => '#d9ffe9', 'primary' => '#34d399', 'on_primary' => '#03130c', 'radius' => 2, 'font' => 'mono', 'card' => 'outline', 'shadow' => 'none'],
    ],
    'choices' => [
        'mode' => ['dark', 'light'], 'shadow' => ['none', 'soft', 'strong', 'glow'], 'font' => ['sans', 'serif', 'mono', 'rounded'],
        'button' => ['solid', 'outline', 'soft'], 'card' => ['glass', 'flat', 'outline'], 'nav' => ['bar', 'pills'],
    ],
];
