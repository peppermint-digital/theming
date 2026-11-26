<?php

namespace Peppermint\Theming\Testing;

use Peppermint\Theming\Abweichungen;
use Peppermint\Theming\Steckplaetze;

/**
 * Die Theme-Waechter als Pruefungen, die eine Liste von Befunden liefern —
 * leer heisst bestanden. Das Paket prueft damit seine gemeinsamen Themes,
 * jedes Produkt mit derselben Rechnung seinen Standard, seine eigenen Plaetze
 * und seine eigenen Tokens gegen alle Plaetze.
 *
 * Jede Pruefung bewacht eine EIGENSCHAFT, nicht einen Farbwert — damit sie
 * auch haelt, wenn ein Preset ganz andere Farben bringt. Die Schwellen und
 * ihre Begruendungen stammen aus dem Manager (#10236, #10272, F18).
 *
 *     expect(Waechter::logoKasten($farben))->toBe([]);
 */
final class Waechter
{
    /**
     * Symbolfarben der Arten: kleinster Abstand untereinander (ΔE_ok).
     * Gemessen am 25.11.2026: blue/indigo hell 0,073.
     */
    public const KATEGORIE_MINDESTABSTAND = 0.07;

    /**
     * `--primary` ist auch Schrift (`text-primary` auf Karte und Grund), und
     * die Knopfschrift liegt auf primary. Gefunden am Preset „Blau": dunkel
     * 2,01:1 auf der Karte.
     *
     * @param  array<string, string>  $farben
     * @return list<string>
     */
    public static function primaryAlsSchrift(array $farben): array
    {
        $befunde = [];

        foreach (['card', 'background'] as $grund) {
            $gemessen = ThemeFarben::kontrast($farben['primary'], $farben[$grund]);

            if ($gemessen < 4.5) {
                $befunde[] = sprintf('text-primary auf --%s: %.2f:1, verlangt 4,5 (%s auf %s)', $grund, $gemessen, $farben['primary'], $farben[$grund]);
            }
        }

        $knopf = ThemeFarben::kontrast($farben['primary-foreground'], $farben['primary']);

        if ($knopf < 4.5) {
            $befunde[] = sprintf('Knopfschrift auf primary: %.2f:1, verlangt 4,5 (%s auf %s)', $knopf, $farben['primary-foreground'], $farben['primary']);
        }

        return $befunde;
    }

    /**
     * Der Logo-Kasten oben links hebt sich von der Seitenleiste ab (3:1,
     * WCAG 1.4.11) und traegt seine Schrift (4,5:1). Der shadcn-Registerwert
     * fuer den Dunkelmodus lag bei 2,63:1 — ein Diagramm-Blau.
     *
     * @param  array<string, string>  $farben
     * @return list<string>
     */
    public static function logoKasten(array $farben): array
    {
        $befunde = [];
        $abgehoben = ThemeFarben::kontrast($farben['sidebar-primary'], $farben['sidebar']);
        $lesbar = ThemeFarben::kontrast($farben['sidebar-primary-foreground'], $farben['sidebar-primary']);

        if ($abgehoben < 3.0) {
            $befunde[] = sprintf('Logo-Kasten gegen Seitenleiste: %.2f:1, verlangt 3,0 (%s auf %s)', $abgehoben, $farben['sidebar-primary'], $farben['sidebar']);
        }

        if ($lesbar < 4.5) {
            $befunde[] = sprintf('Schrift im Logo-Kasten: %.2f:1, verlangt 4,5 (%s auf %s)', $lesbar, $farben['sidebar-primary-foreground'], $farben['sidebar-primary']);
        }

        return $befunde;
    }

    /**
     * Symbolfarben der Arten (`--kategorie-1..10`): untereinander
     * unterscheidbar und als Symbol auf Grund, Karte und eigener Flaeche
     * erkennbar (3:1, WCAG 1.4.11).
     *
     * @param  array<string, string>  $farben
     * @return list<string>
     */
    public static function kategorien(array $farben): array
    {
        $befunde = [];

        for ($a = 1; $a <= 10; $a++) {
            for ($b = $a + 1; $b <= 10; $b++) {
                $abstand = ThemeFarben::abstand($farben["kategorie-{$a}"], $farben["kategorie-{$b}"]);

                if ($abstand < self::KATEGORIE_MINDESTABSTAND) {
                    $befunde[] = sprintf('kategorie-%d / kategorie-%d: ΔE %.3f, verlangt %.2f', $a, $b, $abstand, self::KATEGORIE_MINDESTABSTAND);
                }
            }

            foreach (['background', 'card', "kategorie-{$a}-flaeche"] as $grund) {
                $gemessen = ThemeFarben::kontrast($farben["kategorie-{$a}"], $farben[$grund]);

                if ($gemessen < 3.0) {
                    $befunde[] = sprintf('kategorie-%d auf %s: %.2f:1, verlangt 3,0', $a, $grund, $gemessen);
                }
            }
        }

        return $befunde;
    }

    /**
     * Eine eingespielte Steckplatz-Datei enthaelt genau das, was shadcn
     * geliefert hat — plus die zwei Abweichungen im Dunkelmodus, und zwar
     * genau so, wie {@see Abweichungen} sie aus den Vergleichswerten macht.
     * Faengt eine Hand-Aenderung ebenso wie eine still geaenderte Regel.
     *
     * Nicht fuer einen von Hand gepflegten `standard` (der traegt eigene,
     * im Produkt begruendete Abweichungen).
     *
     * @return list<string>
     */
    public static function folgtSeinemPreset(string $steckplatz): array
    {
        $befunde = [];
        $hell = ThemeFarben::fixture($steckplatz, 'light');
        $dunkel = ThemeFarben::fixture($steckplatz, 'dark');

        if ($hell === [] || $dunkel === []) {
            return ["Steckplatz {$steckplatz}: keine Vergleichswerte unter ".Steckplaetze::fixture($steckplatz)];
        }

        $erwartet = [
            'light' => $hell,
            'dark' => Abweichungen::dunkel($dunkel),
        ];

        foreach ($erwartet as $modus => $werte) {
            $ist = array_diff_key(Steckplaetze::farben($steckplatz, $modus), array_flip(['radius', 'schrift-sans', 'schrift-ueberschrift']));

            foreach ($werte as $token => $wert) {
                if (($ist[$token] ?? null) !== $wert) {
                    $befunde[] = sprintf('%s %s --%s: steht %s, erwartet %s', $steckplatz, $modus, $token, $ist[$token] ?? '(fehlt)', $wert);
                }
            }

            foreach (array_diff_key($ist, $werte) as $token => $wert) {
                $befunde[] = sprintf('%s %s --%s: steht %s, kommt aber nicht vom Preset', $steckplatz, $modus, $token, $wert);
            }
        }

        return $befunde;
    }

    /**
     * Ein Steckplatz ueberschreibt jeden Wert, den `standard` setzt — sonst
     * schiene unter `data-theme` ein Rest des Standards durch.
     *
     * @return list<string>
     */
    public static function decktDenStandard(string $steckplatz, string $modus): array
    {
        $fehlend = array_diff_key(Steckplaetze::farben(Steckplaetze::STANDARD, $modus), Steckplaetze::farben($steckplatz, $modus));

        return array_map(fn (string $token) => "{$steckplatz} {$modus}: --{$token} fehlt, der Wert von standard schiene durch", array_keys($fehlend));
    }

    /**
     * Die Sammeldatei des Produkts ist erzeugt, nicht von Hand geschrieben.
     *
     * @return list<string>
     */
    public static function sammeldateiStimmt(): array
    {
        $pfad = Steckplaetze::verzeichnis().'/'.Steckplaetze::SAMMELDATEI;
        $ist = is_file($pfad) ? (string) file_get_contents($pfad) : '';

        return $ist === Steckplaetze::sammeldatei()
            ? []
            : ["{$pfad} weicht vom Manifest ab — neu erzeugen mit theme:einspielen/theme:entfernen, nicht von Hand aendern. Erwartet:\n".Steckplaetze::sammeldatei()];
    }
}
