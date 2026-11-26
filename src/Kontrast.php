<?php

namespace Peppermint\Theming;

use InvalidArgumentException;

/**
 * Kontrast und Farbabstand fuer oklch-Werte (WCAG 2, OKLab).
 *
 * Eine Rechnung fuer drei Stellen: `theme:einspielen` (traegt der Spiegel
 * beim Logo-Kasten?), die Waechter im Paket und die Waechter der Produkte
 * ({@see Testing\ThemeFarben}). Zwei Rechnungen liefen sonst auseinander.
 * Stammt aus dem Manager (#10272).
 */
final class Kontrast
{
    /**
     * @return array{L: float, C: float, H: float}
     */
    public static function oklch(string $wert): array
    {
        if (preg_match('/oklch\(\s*([\d.]+)\s+([\d.]+)\s+([\d.]+)/', $wert, $t) !== 1) {
            throw new InvalidArgumentException("Erwartet wurde ein oklch-Wert, bekommen: {$wert}");
        }

        return ['L' => (float) $t[1], 'C' => (float) $t[2], 'H' => (float) $t[3]];
    }

    /**
     * @return array{0: float, 1: float, 2: float} OKLab
     */
    public static function lab(string $wert): array
    {
        $f = self::oklch($wert);
        $h = deg2rad($f['H']);

        return [$f['L'], $f['C'] * cos($h), $f['C'] * sin($h)];
    }

    /**
     * OKLCH → relative Leuchtdichte nach WCAG.
     */
    public static function leuchtdichte(string $wert): float
    {
        [$L, $a, $b] = self::lab($wert);

        $l = ($L + 0.3963377774 * $a + 0.2158037573 * $b) ** 3;
        $m = ($L - 0.1055613458 * $a - 0.0638541728 * $b) ** 3;
        $s = ($L - 0.0894841775 * $a - 1.2914855480 * $b) ** 3;

        $kanaele = [
            4.0767416621 * $l - 3.3077115913 * $m + 0.2309699292 * $s,
            -1.2684380046 * $l + 2.6097574011 * $m - 0.3413193965 * $s,
            -0.0041960863 * $l - 0.7034186147 * $m + 1.7076147010 * $s,
        ];

        $linear = array_map(function (float $c): float {
            $c = max(0.0, min(1.0, $c));
            $srgb = $c <= 0.0031308 ? 12.92 * $c : 1.055 * $c ** (1 / 2.4) - 0.055;

            return $srgb <= 0.04045 ? $srgb / 12.92 : (($srgb + 0.055) / 1.055) ** 2.4;
        }, $kanaele);

        return 0.2126 * $linear[0] + 0.7152 * $linear[1] + 0.0722 * $linear[2];
    }

    public static function verhaeltnis(string $a, string $b): float
    {
        $la = self::leuchtdichte($a);
        $lb = self::leuchtdichte($b);

        return (max($la, $lb) + 0.05) / (min($la, $lb) + 0.05);
    }

    /**
     * Abstand in OKLab (ΔE_ok).
     */
    public static function abstand(string $a, string $b): float
    {
        [$l1, $a1, $b1] = self::lab($a);
        [$l2, $a2, $b2] = self::lab($b);

        return sqrt(($l1 - $l2) ** 2 + ($a1 - $a2) ** 2 + ($b1 - $b2) ** 2);
    }
}
