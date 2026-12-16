<?php

test('the dashboard palette matches the theme and primary labels meet AA contrast', function () {
    $css = file_get_contents(resource_path('css/app.css'));
    preg_match_all('/--color-([\w-]+): (#[a-f0-9]{6});/i', $css, $matches);
    $colors = array_combine($matches[1], $matches[2]);
    expect($colors['brand-500'])->toBe(config('app.brand_color'));

    $luminance = function (string $hex): float {
        [$red, $green, $blue] = array_map(function ($part) {
            $channel = hexdec($part) / 255;

            return $channel <= 0.04045 ? $channel / 12.92 : (($channel + 0.055) / 1.055) ** 2.4;
        }, str_split(substr($hex, 1), 2));

        return 0.2126 * $red + 0.7152 * $green + 0.0722 * $blue;
    };

    foreach ([
        ['brand-500', 'on-brand'],
        ['brand-hover', 'on-brand'],
        ['white', 'brand-600'],
        ['brand-50', 'brand-600'],
        ['brand-400', 'gray-900'],
    ] as [$lighter, $darker]) {
        $contrast = ($luminance($colors[$lighter]) + 0.05) / ($luminance($colors[$darker]) + 0.05);
        expect($contrast)->toBeGreaterThanOrEqual(4.5);
    }
});
