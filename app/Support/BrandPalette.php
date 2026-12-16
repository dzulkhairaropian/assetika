<?php

namespace App\Support;

final class BrandPalette
{
    private const INK = '#101828';

    public static function labelThresholds(): array
    {
        return [
            'ink' => 4.5 * (self::luminance(self::INK) + 0.05) - 0.05,
            'white' => 1.05 / 4.5 - 0.05,
        ];
    }

    /** Generate solid hex values for CSS, SVG and canvas charts. */
    public static function variables(string $primary): array
    {
        $white = '#ffffff';
        $black = '#000000';
        $thresholds = self::labelThresholds();
        $luminance = self::luminance($primary);
        $label = match (true) {
            $luminance >= $thresholds['ink'] => self::INK,
            $luminance <= $thresholds['white'] => $white,
            default => $black,
        };

        $hover = self::mix($primary, $black, 0.10);
        if (self::contrast($hover, $label) < 4.5 || $hover === $primary) {
            $hover = self::mix($primary, $white, 0.10);
        }

        // Keep selected navigation and links legible even for very light or dark choices.
        $light = self::mix($primary, $white, 0.94);
        $link = self::mix($primary, $black, 0.18);
        while (self::contrast($link, $light) < 4.5) {
            $link = self::mix($link, $black, 0.08);
        }
        $darkLink = self::mix($primary, $white, 0.24);
        $darkSurface = self::mix(self::INK, $primary, 0.15);
        while (self::contrast($darkLink, $darkSurface) < 4.5 || self::contrast($darkLink, '#1d2939') < 4.5) {
            $darkLink = self::mix($darkLink, $white, 0.08);
        }

        return [
            'brand-25' => self::mix($primary, $white, 0.97),
            'brand-50' => $light,
            'brand-100' => self::mix($primary, $white, 0.88),
            'brand-200' => self::mix($primary, $white, 0.74),
            'brand-300' => self::mix($darkLink, $white, 0.32),
            'brand-400' => $darkLink,
            'brand-500' => $primary,
            'brand-600' => $link,
            'brand-700' => self::mix($link, $black, 0.18),
            'brand-800' => self::mix($link, $black, 0.32),
            'brand-900' => self::mix($link, $black, 0.48),
            'brand-950' => self::mix($link, $black, 0.68),
            'brand-hover' => $hover,
            'on-brand' => $label,
        ];
    }

    private static function mix(string $from, string $to, float $amount): string
    {
        $hex = '#';
        foreach ([1, 3, 5] as $offset) {
            $a = hexdec(substr($from, $offset, 2));
            $b = hexdec(substr($to, $offset, 2));
            $hex .= sprintf('%02x', round($a + ($b - $a) * $amount));
        }

        return $hex;
    }

    private static function contrast(string $a, string $b): float
    {
        $first = self::luminance($a);
        $second = self::luminance($b);

        return (max($first, $second) + 0.05) / (min($first, $second) + 0.05);
    }

    private static function luminance(string $hex): float
    {
        [$r, $g, $b] = array_map(function ($part) {
            $channel = hexdec($part) / 255;

            return $channel <= 0.04045 ? $channel / 12.92 : (($channel + 0.055) / 1.055) ** 2.4;
        }, str_split(substr($hex, 1), 2));

        return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
    }
}
