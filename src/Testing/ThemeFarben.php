<?php

namespace Peppermint\Theming\Testing;

use Peppermint\Theming\Kontrast;
use Peppermint\Theming\Steckplaetze;
use Peppermint\Theming\ThemeCss;

/**
 * Was die Theme-Waechter brauchen — im Paket und in jedem Produkt dieselben
 * Werte: ein Steckplatz in einem Modus, so wie er im Browser gilt.
 *
 * Stammt aus dem Manager (tests/Support/ThemeFarben, #10236/#10272). Lag dort
 * im Testbaum; mit dem zweiten Produkt waere es die erste Kopie gewesen.
 */
final class ThemeFarben
{
    /**
     * Ein Steckplatz in einem Modus, wie er im Browser gilt: unten die
     * Kategorie-Tokens des Pakets, darueber die eigenen Tokens des Produkts,
     * darueber die Werte des Steckplatzes.
     *
     * @return array<string, string>
     */
    public static function wirksam(string $steckplatz, string $modus): array
    {
        return Steckplaetze::farben($steckplatz, $modus) + self::eigene($modus);
    }

    /**
     * Die Tokens ausserhalb der Steckplaetze: die des Produkts (app.css,
     * `:root` bzw. `.dark`) vor den Kategorie-Tokens des Pakets — so wie das
     * CSS sie einbindet (kategorien.css zuerst, app.css danach).
     *
     * @return array<string, string>
     */
    public static function eigene(string $modus): array
    {
        $pfad = config('theming.eigene_tokens') ?: (function_exists('resource_path') ? resource_path('css/app.css') : '');
        $produkt = is_string($pfad) && is_file($pfad)
            ? (ThemeCss::block((string) file_get_contents($pfad), $modus === 'dark' ? '.dark' : ':root') ?? [])
            : [];

        return $produkt + self::kategorien($modus);
    }

    /**
     * Die Kategorie-Tokens des Pakets (kategorien.css).
     *
     * @return array<string, string>
     */
    public static function kategorien(string $modus): array
    {
        $css = (string) file_get_contents(dirname(__DIR__, 2).'/kategorien.css');

        return ThemeCss::block($css, $modus === 'dark' ? '.dark' : ':root') ?? [];
    }

    /**
     * Die Vergleichswerte des Steckplatzes — das, was shadcn geliefert hat.
     *
     * @return array<string, string>
     */
    public static function fixture(string $steckplatz, string $modus): array
    {
        $pfad = Steckplaetze::fixture($steckplatz);

        if (! is_file($pfad)) {
            return [];
        }

        return json_decode((string) file_get_contents($pfad), true)['cssVars'][$modus] ?? [];
    }

    /**
     * Alle Steckplaetze (standard, Paket, eigene des Produkts) in beiden
     * Modi, als Pest-Datensatz.
     *
     * Datensaetze entstehen, bevor die Anwendung hochgefahren ist —
     * `resource_path()` und `config()` gibt es da noch nicht. Deshalb liest
     * der Datensatz die Manifeste ueber Pfade: das des Pakets relativ zu
     * dieser Datei, das des Produkts unter `$produktWurzel` (Vorgabe: das
     * Arbeitsverzeichnis, aus dem Pest laeuft). Ein Platz ohne Datei wird im
     * Test selbst uebersprungen ({@see self::nurBelegt()}) und steht damit
     * sichtbar als „skipped" in der Ausgabe.
     *
     * @return array<string, array{0: string, 1: string}>
     */
    public static function datensatz(?string $produktWurzel = null): array
    {
        $lesen = function (string $pfad): array {
            $inhalt = is_file($pfad) ? json_decode((string) file_get_contents($pfad), true) : null;

            return is_array($inhalt) ? array_keys($inhalt) : [];
        };

        $produktWurzel ??= (string) getcwd();
        $paket = $lesen(dirname(__DIR__, 2).'/themes/'.Steckplaetze::MANIFEST);
        $produkt = $lesen($produktWurzel.'/resources/css/themes/'.Steckplaetze::MANIFEST);
        $namen = array_unique([Steckplaetze::STANDARD, ...$paket, ...$produkt]);

        $saetze = [];

        foreach ($namen as $steckplatz) {
            foreach (['light', 'dark'] as $modus) {
                $saetze["{$steckplatz} {$modus}"] = [$steckplatz, $modus];
            }
        }

        return $saetze;
    }

    /**
     * Ueberspringt den laufenden Test, wenn der Steckplatz leer ist.
     */
    public static function nurBelegt(string $steckplatz): void
    {
        if (! Steckplaetze::istBelegt($steckplatz)) {
            test()->markTestSkipped("Steckplatz {$steckplatz} ist leer — belegen mit php artisan theme:einspielen.");
        }
    }

    public static function kontrast(string $a, string $b): float
    {
        return Kontrast::verhaeltnis($a, $b);
    }

    /**
     * Abstand in OKLab (ΔE_ok).
     */
    public static function abstand(string $a, string $b): float
    {
        return Kontrast::abstand($a, $b);
    }

    /**
     * @return array{L: float, C: float, H: float}
     */
    public static function oklch(string $wert): array
    {
        return Kontrast::oklch($wert);
    }
}
