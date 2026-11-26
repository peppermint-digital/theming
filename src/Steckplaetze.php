<?php

namespace Peppermint\Theming;

use Illuminate\Support\Facades\File;
use Peppermint\Theming\Contracts\VorgabeSpeicher;
use Throwable;

/**
 * Theme-Steckplaetze: `standard` des Produkts, die gemeinsamen des Pakets und
 * eigene des Produkts.
 *
 * Ein Steckplatz ist eine CSS-Datei mit den shadcn-Variablen fuer hell und
 * dunkel, dazu ein Eintrag in einem Manifest `steckplaetze.json` (Anzeigename,
 * Preset-Code). Es gibt zwei Ablagen:
 *
 *   - **Produkt** (`config('theming.verzeichnis')`, Vorgabe
 *     `resources/css/themes`): `standard` — das heutige Aussehen DIESES
 *     Produkts, auf `:root`/`.dark`, gilt immer mit — und wahlweise eigene
 *     Plaetze.
 *   - **Paket** (`themes/` in diesem Paket): die gemeinsamen Themes, in jedem
 *     Produkt gleich. Bastians Regel: Gleichheit in jedem Produkt, keine
 *     Kopien (26.11.2026).
 *
 * Belegt wird ein Platz mit `php artisan theme:einspielen <preset-code>
 * <steckplatz>` aus einem Preset von ui.shadcn.com/create — nur Farben,
 * Radius und Schrift; ein gemeinsamer mit `--paket=<checkout>`.
 *
 * Welches Theme gilt, entscheidet zweistufig:
 *
 *   1. die Wahl der Person (Cookie `theme`, Einstellungen > Darstellung),
 *   2. sonst die Vorgabe fuer alle ({@see VorgabeSpeicher}, Administration),
 *   3. sonst `standard`.
 *
 * Ein Cookie oder eine Vorgabe auf einen Platz, den es nicht (mehr) gibt,
 * faellt still auf `standard` zurueck. Damit kann ein Theme auch wieder
 * entfernt werden, ohne dass jemand vor einer ungestylten Seite sitzt.
 *
 * Herkunft: Manager #10236/#10272, ins Paket gezogen mit #10305.
 */
final class Steckplaetze
{
    public const STANDARD = 'standard';

    /**
     * Ein Name landet im Dateinamen, im CSS-Selektor und im Cookie —
     * deshalb nur Kleinbuchstaben, Ziffern und Bindestrich.
     */
    public const MUSTER = '/^[a-z][a-z0-9-]{1,30}$/';

    public const SAMMELDATEI = 'alle.css';

    public const MANIFEST = 'steckplaetze.json';

    /**
     * Unter diesem Namen bindet das Produkt-CSS die gemeinsamen Themes ein.
     */
    public const NPM_PAKET = '@peppermint-digital/theming';

    public static function cookie(): string
    {
        return (string) (config('theming.cookie') ?: 'theme');
    }

    public static function verzeichnis(): string
    {
        return config('theming.verzeichnis') ?: resource_path('css/themes');
    }

    public static function fixtureVerzeichnis(): string
    {
        return config('theming.fixtures') ?: base_path('tests/fixtures/themes');
    }

    /**
     * Wurzel des Pakets. Ueberschreibbar, damit `theme:einspielen --paket`
     * in einen Checkout schreibt statt nach vendor/.
     */
    public static function paketWurzel(): string
    {
        return config('theming.paket_wurzel') ?: dirname(__DIR__);
    }

    public static function paketVerzeichnis(): string
    {
        return self::paketWurzel().'/themes';
    }

    public static function paketFixtureVerzeichnis(): string
    {
        return self::paketWurzel().'/fixtures/themes';
    }

    /**
     * `alle` waere die Sammeldatei selbst und ueberschriebe sie.
     */
    public static function gueltigerName(string $steckplatz): bool
    {
        return preg_match(self::MUSTER, $steckplatz) === 1
            && $steckplatz !== pathinfo(self::SAMMELDATEI, PATHINFO_FILENAME);
    }

    /**
     * Kommt der Platz aus dem Paket? Ein gleichnamiger Platz des Produkts
     * hat Vorrang (er steht im CSS auch spaeter).
     */
    public static function vomPaket(string $steckplatz): bool
    {
        return $steckplatz !== self::STANDARD
            && ! array_key_exists($steckplatz, self::produktManifest())
            && array_key_exists($steckplatz, self::paketManifest());
    }

    public static function datei(string $steckplatz): string
    {
        return (self::vomPaket($steckplatz) ? self::paketVerzeichnis() : self::verzeichnis())."/{$steckplatz}.css";
    }

    public static function fixture(string $steckplatz): string
    {
        return (self::vomPaket($steckplatz) ? self::paketFixtureVerzeichnis() : self::fixtureVerzeichnis())."/{$steckplatz}.json";
    }

    /**
     * Ein Manifest, wie es auf der Platte steht — nur gueltige Namen. Ein
     * Eintrag mit `null` ist ein leerer Platz.
     *
     * @return array<string, array{name: string, preset: string|null}|null>
     */
    public static function manifestLesen(string $verzeichnis): array
    {
        $pfad = $verzeichnis.'/'.self::MANIFEST;
        $inhalt = is_file($pfad) ? json_decode((string) file_get_contents($pfad), true) : null;
        $ergebnis = [];

        foreach (is_array($inhalt) ? $inhalt : [] as $name => $eintrag) {
            if (! is_string($name) || ! self::gueltigerName($name)) {
                continue;
            }

            $ergebnis[$name] = is_array($eintrag)
                ? ['name' => (string) ($eintrag['name'] ?? $name), 'preset' => $eintrag['preset'] ?? null]
                : null;
        }

        return $ergebnis;
    }

    /**
     * @return array<string, array{name: string, preset: string|null}|null>
     */
    public static function produktManifest(): array
    {
        return self::manifestLesen(self::verzeichnis());
    }

    /**
     * Die gemeinsamen Plaetze. `standard` gehoert nie dem Paket.
     *
     * @return array<string, array{name: string, preset: string|null}|null>
     */
    public static function paketManifest(): array
    {
        $manifest = self::manifestLesen(self::paketVerzeichnis());
        unset($manifest[self::STANDARD]);

        return $manifest;
    }

    /**
     * Alle Plaetze in der Reihenfolge, in der das CSS sie einbindet:
     * `standard`, die des Pakets, die eigenen des Produkts.
     *
     * @return array<string, array{name: string, preset: string|null}|null>
     */
    public static function manifest(): array
    {
        $produkt = self::produktManifest();
        $paket = array_diff_key(self::paketManifest(), $produkt);
        $standard = $produkt[self::STANDARD] ?? null;
        unset($produkt[self::STANDARD]);

        return [self::STANDARD => $standard] + $paket + $produkt;
    }

    /**
     * Die belegten Steckplaetze. `standard` ist immer dabei und immer zuerst.
     *
     * @return array<string, array{name: string, preset: string|null}>
     */
    public static function belegt(): array
    {
        $belegt = array_filter(self::manifest(), fn (?array $eintrag, string $name) => $eintrag !== null && is_file(self::datei($name)), ARRAY_FILTER_USE_BOTH);

        return [self::STANDARD => $belegt[self::STANDARD] ?? ['name' => 'Standard', 'preset' => null]] + $belegt;
    }

    public static function istBelegt(?string $steckplatz): bool
    {
        return $steckplatz !== null && array_key_exists($steckplatz, self::belegt());
    }

    /**
     * Zu waehlen gibt es erst etwas, wenn neben `standard` ein Platz belegt ist.
     */
    public static function waehlbar(): bool
    {
        return count(self::belegt()) > 1;
    }

    public static function selektor(string $steckplatz, string $modus): string
    {
        $hell = $steckplatz === self::STANDARD ? ':root' : "[data-theme='{$steckplatz}']";

        return $modus === 'dark' ? ($steckplatz === self::STANDARD ? '.dark' : "{$hell}.dark") : $hell;
    }

    /**
     * Die Variablen eines Steckplatzes in einem Modus (`light` oder `dark`).
     *
     * @return array<string, string>
     */
    public static function farben(string $steckplatz, string $modus): array
    {
        $pfad = self::datei($steckplatz);

        if (! is_file($pfad)) {
            return [];
        }

        return ThemeCss::block((string) file_get_contents($pfad), self::selektor($steckplatz, $modus)) ?? [];
    }

    /**
     * Das Manifest DES PRODUKTS schreiben und die Sammeldatei daraus neu
     * erzeugen — die beiden duerfen nie auseinanderlaufen, deshalb nur
     * zusammen. Plaetze des Pakets gehoeren nicht hinein; sie kommen ueber
     * dessen eigene Sammeldatei.
     *
     * @param  array<string, array{name: string, preset: string|null}|null>  $manifest
     */
    public static function speichern(array $manifest): void
    {
        $manifest = array_filter($manifest, fn (?array $eintrag) => $eintrag !== null);
        $manifest = [self::STANDARD => $manifest[self::STANDARD] ?? ['name' => 'Standard', 'preset' => null]] + $manifest;

        File::ensureDirectoryExists(self::verzeichnis());
        File::put(self::verzeichnis().'/'.self::MANIFEST, self::json($manifest));
        File::put(self::verzeichnis().'/'.self::SAMMELDATEI, self::sammeldatei());
    }

    /**
     * Was in der Sammeldatei des Produkts stehen muss. Oeffentlich, damit ein
     * Waechter vergleichen kann, ob sie von Hand veraendert wurde.
     */
    public static function sammeldatei(): string
    {
        $eigene = array_keys(array_filter(
            self::produktManifest(),
            fn (?array $eintrag, string $name) => $name !== self::STANDARD && $eintrag !== null && is_file(self::verzeichnis()."/{$name}.css"),
            ARRAY_FILTER_USE_BOTH,
        ));

        return implode("\n", [
            '/*',
            ' * Alle Theme-Steckplaetze. ERZEUGT von theme:einspielen /',
            ' * theme:entfernen (peppermint/theming) — nicht von Hand aendern.',
            ' *',
            ' * standard zuerst: er gilt auf :root/.dark immer mit. Dann die',
            ' * gemeinsamen Themes aus dem Paket, zuletzt die eigenen dieses',
            ' * Produkts; beide ueberschreiben standard unter data-theme.',
            ' */',
            "@import './standard.css';",
            "@import '".self::NPM_PAKET.'/themes/'.self::SAMMELDATEI."';",
            ...array_map(fn (string $name) => "@import './{$name}.css';", $eigene),
            '',
        ]);
    }

    /**
     * Das Manifest DES PAKETS schreiben, samt dessen Sammeldatei. Nur fuer
     * `theme:einspielen --paket` in einem Checkout des Pakets.
     *
     * @param  array<string, array{name: string, preset: string|null}|null>  $manifest
     */
    public static function paketSpeichern(array $manifest): void
    {
        unset($manifest[self::STANDARD]);
        $manifest = array_filter($manifest, fn (?array $eintrag) => $eintrag !== null);

        File::ensureDirectoryExists(self::paketVerzeichnis());
        File::put(self::paketVerzeichnis().'/'.self::MANIFEST, self::json($manifest === [] ? new \stdClass : $manifest));
        File::put(self::paketVerzeichnis().'/'.self::SAMMELDATEI, self::paketSammeldatei());
    }

    public static function paketSammeldatei(): string
    {
        $namen = array_keys(array_filter(
            self::paketManifest(),
            fn (?array $eintrag, string $name) => $eintrag !== null && is_file(self::paketVerzeichnis()."/{$name}.css"),
            ARRAY_FILTER_USE_BOTH,
        ));

        return implode("\n", [
            '/*',
            ' * Die gemeinsamen Theme-Steckplaetze aller Produkte. ERZEUGT von',
            ' * theme:einspielen --paket aus steckplaetze.json — nicht von Hand',
            ' * aendern. Jedes Produkt bindet diese Datei ueber seine eigene',
            ' * Sammeldatei ein.',
            ' */',
            ...array_map(fn (string $name) => "@import './{$name}.css';", $namen),
            '',
        ]);
    }

    /**
     * Die Vorgabe fuer alle. Fragt den Speicher nur, wenn es ueberhaupt
     * etwas zu waehlen gibt — das laeuft bei jedem Seitenaufruf.
     */
    public static function vorgabe(): string
    {
        if (! self::waehlbar()) {
            return self::STANDARD;
        }

        try {
            $vorgabe = app(VorgabeSpeicher::class)->lesen();
        } catch (Throwable) {
            // Vor der ersten Migration (frische Installation) gibt es die Tabelle nicht.
            return self::STANDARD;
        }

        return self::istBelegt($vorgabe) ? $vorgabe : self::STANDARD;
    }

    public static function aktiv(?string $gewaehlt): string
    {
        return self::istBelegt($gewaehlt) ? $gewaehlt : self::vorgabe();
    }

    /**
     * Was der Blade-Kopf vor dem ersten Stylesheet braucht: die Hintergruende,
     * damit beim Laden nichts in der falschen Farbe aufblitzt.
     *
     * @return array{hell: string, dunkel: string}
     */
    public static function hintergrund(string $steckplatz): array
    {
        return [
            'hell' => self::farben($steckplatz, 'light')['background'] ?? 'oklch(1 0 0)',
            'dunkel' => self::farben($steckplatz, 'dark')['background'] ?? 'oklch(0.145 0 0)',
        ];
    }

    private static function json(mixed $wert): string
    {
        return json_encode($wert, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n";
    }
}
