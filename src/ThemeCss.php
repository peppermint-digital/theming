<?php

namespace Peppermint\Theming;

/**
 * Liest Variablenbloecke aus einer CSS-Datei im shadcn-Format.
 *
 * Gebraucht an drei Stellen, die dasselbe lesen muessen: beim Einspielen
 * eines Presets (Ausgabe der shadcn-CLI), in der Anwendung (Hintergrund des
 * aktiven Themes vor dem ersten CSS) und in den Waechter-Tests. Stuende der
 * Ausdruck dreimal da, wuerde er dreimal verschieden repariert.
 */
final class ThemeCss
{
    /**
     * Kommentare heraus, bevor irgendetwas gesucht wird.
     *
     * Ein Kommentar, der selbst einen Token-Namen mit Doppelpunkt nennt,
     * liesse `[^;]+` sonst bis zum naechsten Semikolon laufen — und das steht
     * hinter der ECHTEN Deklaration, die damit verschwaende (24.09.2026,
     * Kommentar ueber `--sidebar-primary`).
     */
    public static function ohneKommentare(string $css): string
    {
        return (string) preg_replace('#/\*.*?\*/#s', '', $css);
    }

    /**
     * Die Variablen des Blocks mit genau diesem Selektor, oder null.
     *
     * Der Selektor muss am Zeilenanfang stehen (Einrueckung erlaubt), die
     * schliessende Klammer auf derselben Einrueckung. So findet `:root` nicht
     * versehentlich `[data-theme='x']:root` und `.dark` nicht `.dark *`.
     *
     * @return array<string, string>|null
     */
    public static function block(string $css, string $selektor): ?array
    {
        $css = self::ohneKommentare($css);
        $muster = '/^([ \t]*)'.preg_quote($selektor, '/').'[ \t]*\{(.*?)^\1\}/ms';

        if (preg_match($muster, $css, $treffer) !== 1) {
            return null;
        }

        return self::variablen($treffer[2]);
    }

    /**
     * @return array<string, string>
     */
    public static function variablen(string $inhalt): array
    {
        preg_match_all('/--([a-z0-9-]+):\s*([^;]+);/', $inhalt, $paare, PREG_SET_ORDER);

        $werte = [];

        foreach ($paare as $paar) {
            $werte[$paar[1]] = trim($paar[2]);
        }

        return $werte;
    }

    /**
     * Die Schrift-Importe, die shadcn fuer ein Preset einfuegt.
     *
     * @return list<string> Paketnamen, z. B. `@fontsource-variable/inter`
     */
    public static function schriftImporte(string $css): array
    {
        preg_match_all('/^@import\s+[\'"](@fontsource[^\'"]*)[\'"]\s*;/m', self::ohneKommentare($css), $treffer);

        return array_values(array_unique($treffer[1]));
    }
}
