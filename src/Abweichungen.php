<?php

namespace Peppermint\Theming;

/**
 * Die zwei Abweichungen vom shadcn-Preset, beide nur im Dunkelmodus.
 *
 * Eine eigene Klasse und keine privaten Methoden des Befehls, weil zwei
 * Stellen dieselbe Regel brauchen: `theme:einspielen` wendet sie an, und der
 * Waechter prueft, dass eine Steckplatz-Datei GENAU das enthaelt, was die
 * Regel aus den Vergleichswerten macht — nicht mehr und nicht weniger.
 * Stammt aus dem Manager (#10236, #10272).
 */
final class Abweichungen
{
    /**
     * Beide Regeln in der Reihenfolge, in der der Befehl sie anwendet.
     *
     * @param  array<string, string>  $dunkel
     * @return array<string, string>
     */
    public static function dunkel(array $dunkel): array
    {
        return self::logoKasten(self::primaryAlsSchrift($dunkel));
    }

    /**
     * `--primary` im Dunkelmodus muss auch als Schrift taugen (#10272).
     *
     * shadcn denkt primary als Flaeche; in den Produkten steht es oft als
     * `text-primary` auf der Karte (Manager: rund hundertmal). Farbige Presets
     * bringen im Dunkelmodus ein gedecktes primary mit (Blau 2,01:1 auf der
     * Karte). Dann nimmt der Steckplatz den hellen Ton, den das Preset selbst
     * fuer den Logo-Kasten vorsieht (`--sidebar-primary`), und als Schrift
     * darauf die lesbarere von Preset-Schrift und dunklem Grund. Knoepfe werden
     * dadurch hell mit dunkler Schrift. Reicht auch das nicht, bleibt der Wert
     * des Presets stehen und der Waechter wird rot.
     *
     * @param  array<string, string>  $dunkel
     * @return array<string, string>
     */
    public static function primaryAlsSchrift(array $dunkel): array
    {
        if (min(Kontrast::verhaeltnis($dunkel['primary'], $dunkel['card']), Kontrast::verhaeltnis($dunkel['primary'], $dunkel['background'])) >= 4.5) {
            return $dunkel;
        }

        $hell = $dunkel['sidebar-primary'];

        if (min(Kontrast::verhaeltnis($hell, $dunkel['card']), Kontrast::verhaeltnis($hell, $dunkel['background'])) < 4.5) {
            return $dunkel;
        }

        $dunkel['primary'] = $hell;
        $dunkel['primary-foreground'] = Kontrast::verhaeltnis($dunkel['background'], $hell) > Kontrast::verhaeltnis($dunkel['primary-foreground'], $hell)
            ? $dunkel['background']
            : $dunkel['primary-foreground'];

        return $dunkel;
    }

    /**
     * Der Logo-Kasten im Dunkelmodus.
     *
     * Der Registerwert von `--sidebar-primary` ist bei den neutralen Presets
     * ein Diagramm-Blau und hebt sich mit 2,63:1 nicht von der Seitenleiste
     * ab — deshalb spiegelt der Kasten `--primary`, wie im hellen Modus.
     *
     * Bei farbigen Presets traegt dieser Spiegel nicht (#10272, gemessen an
     * allen 17 Akzentfarben): Ihr dunkles `--primary` ist ein gedeckter
     * Farbton, Blau 2,01:1 und Indigo 1,76:1 zur Seitenleiste. Dort ist der
     * Registerwert selbst der helle Ton (Blau 4,71:1). Also: spiegeln, wenn
     * das 3:1 schafft, sonst den Wert des Presets behalten — und als Schrift
     * darauf die lesbarere von Preset-Schrift und dunkler Seitenleiste. Was
     * auch so nicht reicht (Indigo), bleibt im Waechter rot.
     *
     * @param  array<string, string>  $dunkel
     * @return array<string, string>
     */
    public static function logoKasten(array $dunkel): array
    {
        if (Kontrast::verhaeltnis($dunkel['primary'], $dunkel['sidebar']) >= 3.0) {
            $dunkel['sidebar-primary'] = $dunkel['primary'];
            $dunkel['sidebar-primary-foreground'] = $dunkel['primary-foreground'];

            return $dunkel;
        }

        $kasten = $dunkel['sidebar-primary'];
        $schrift = $dunkel['sidebar-primary-foreground'] ?? $dunkel['sidebar'];

        if (Kontrast::verhaeltnis($dunkel['sidebar'], $kasten) > Kontrast::verhaeltnis($schrift, $kasten)) {
            $dunkel['sidebar-primary-foreground'] = $dunkel['sidebar'];
        }

        return $dunkel;
    }
}
