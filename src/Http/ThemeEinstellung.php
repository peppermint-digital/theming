<?php

namespace Peppermint\Theming\Http;

use Illuminate\Http\Request;
use Peppermint\Theming\Steckplaetze;

/**
 * Was die Seite Einstellungen > Darstellung ueber das Theme wissen muss —
 * in jedem Produkt dieselbe Form, damit die Komponenten aus
 * `@peppermint-digital/theming` sie ohne Umbau lesen.
 *
 * Ob jemand die Vorgabe setzen darf, entscheidet das Produkt (Autorisierung
 * bleibt im Produkt) und gibt es hier nur hinein.
 */
final class ThemeEinstellung
{
    /**
     * @return array{waehlbar: bool, verfuegbar: list<array{schluessel: string, name: string}>, gewaehlt: string|null, vorgabe: string, darfVorgabeSetzen: bool}
     */
    public static function fuer(Request $request, bool $darfVorgabeSetzen): array
    {
        $gewaehlt = $request->cookie(Steckplaetze::cookie());
        $gewaehlt = is_string($gewaehlt) ? $gewaehlt : null;

        $verfuegbar = [];

        foreach (Steckplaetze::belegt() as $schluessel => $eintrag) {
            $verfuegbar[] = ['schluessel' => $schluessel, 'name' => $eintrag['name']];
        }

        return [
            'waehlbar' => Steckplaetze::waehlbar(),
            'verfuegbar' => $verfuegbar,
            'gewaehlt' => Steckplaetze::istBelegt($gewaehlt) ? $gewaehlt : null,
            'vorgabe' => Steckplaetze::vorgabe(),
            'darfVorgabeSetzen' => $darfVorgabeSetzen,
        ];
    }
}
