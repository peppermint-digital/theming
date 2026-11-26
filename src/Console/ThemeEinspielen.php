<?php

namespace Peppermint\Theming\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Peppermint\Theming\Abweichungen;
use Peppermint\Theming\Kontrast;
use Peppermint\Theming\Steckplaetze;
use Peppermint\Theming\ThemeCss;

/**
 * Ein shadcn-Preset in einen Theme-Steckplatz einspielen.
 *
 * Warum nicht einfach `npx shadcn apply` im Projekt: Am 25.11.2026 im
 * Manager ausprobiert. Die CLI schreibt `:root` und `.dark` in app.css
 * direkt um und setzt dabei die bewusste Abweichung beim Logo-Kasten zurueck
 * (dunkles `--sidebar-primary` wieder das Diagramm-Blau, 2,63:1). Sie fuehrt
 * genau EIN Theme. Und sie bricht im Projekt ab, weil sie fuer die Schrift
 * `npm install` ruft und npm die Git-Abhaengigkeiten verweigert.
 *
 * Deshalb laeuft sie hier gegen eine Wegwerfkopie mit leerem Theme. Aus deren
 * Ergebnis entstehen die Steckplatz-Datei, die Vergleichswerte fuer die
 * Waechter und der Eintrag im Manifest. app.css selbst wird nie angefasst.
 *
 * Zwei Ziele:
 *
 *   - ohne `--paket`: ein Platz DIESES Produkts (`standard` oder ein eigener),
 *     Schrift per `npm install` ins Produkt;
 *   - mit `--paket=<checkout>`: ein gemeinsamer Platz, geschrieben in einen
 *     Checkout von peppermint/theming; die Schrift wird dort als Abhaengigkeit
 *     eingetragen und kommt mit dem Paket in jedes Produkt.
 */
class ThemeEinspielen extends Command
{
    protected $signature = 'theme:einspielen
        {preset : Preset-Code oder Link von ui.shadcn.com/create}
        {steckplatz : standard oder ein eigener Name (a-z, 0-9, -), z. B. blau}
        {--name= : Anzeigename in Einstellungen > Darstellung}
        {--paket= : Pfad zu einem Checkout von peppermint/theming — dann wird ein gemeinsamer Platz belegt}
        {--shadcn= : Version der shadcn-CLI (Vorgabe: config theming.shadcn)}';

    protected $description = 'shadcn-Preset (nur Farben, Radius, Schrift) in einen Theme-Steckplatz einspielen';

    /**
     * Ohne diese Variablen ist die Ausgabe kein Theme — dann lieber gar nichts
     * schreiben als einen halben Steckplatz.
     *
     * @var list<string>
     */
    private const PFLICHT = ['background', 'foreground', 'primary', 'primary-foreground', 'card', 'border', 'sidebar', 'sidebar-primary'];

    public function handle(): int
    {
        $steckplatz = (string) $this->argument('steckplatz');
        $preset = $this->presetCode((string) $this->argument('preset'));
        $paket = $this->option('paket');
        $shadcn = (string) ($this->option('shadcn') ?: config('theming.shadcn', '4.23.0'));

        if (! Steckplaetze::gueltigerName($steckplatz)) {
            $this->error("„{$steckplatz}“ taugt nicht als Steckplatz. Erlaubt: Kleinbuchstaben, Ziffern und Bindestrich, 2 bis 31 Zeichen, vorne ein Buchstabe.");

            return self::FAILURE;
        }

        if ($preset === null) {
            $this->error('Das ist kein Preset-Code. Erwartet wird z. B. b5owWMfJ8l oder https://ui.shadcn.com/create?preset=b5owWMfJ8l.');

            return self::FAILURE;
        }

        if (is_string($paket) && $paket !== '') {
            if (! is_file("{$paket}/composer.json") || ! str_contains((string) file_get_contents("{$paket}/composer.json"), '"peppermint/theming"')) {
                $this->error("Unter {$paket} liegt kein Checkout von peppermint/theming.");

                return self::FAILURE;
            }

            if ($steckplatz === Steckplaetze::STANDARD) {
                $this->error('standard gehoert immer dem Produkt — er ist dessen heutiges Aussehen. Ohne --paket einspielen.');

                return self::FAILURE;
            }

            config(['theming.paket_wurzel' => realpath($paket)]);
        } elseif (array_key_exists($steckplatz, Steckplaetze::paketManifest())) {
            $this->error("Den Steckplatz „{$steckplatz}“ bringt das Paket peppermint/theming mit — er sieht in jedem Produkt gleich aus. Neu einspielen im Paket (--paket=<checkout>) oder einen anderen Namen waehlen.");

            return self::FAILURE;
        }

        $imPaket = is_string($paket) && $paket !== '';
        $kopie = sys_get_temp_dir().'/theme-einspielen-'.Str::random(12);

        try {
            $this->wegwerfkopieAnlegen($kopie);

            $this->info("shadcn apply {$preset} --only theme,font …");

            $lauf = Process::path($kopie)->timeout(600)->run([
                'npx', '--yes', 'shadcn@'.$shadcn, 'apply', $preset, '--only', 'theme,font', '--yes',
            ]);

            if ($lauf->failed()) {
                $this->error('shadcn apply ist gescheitert, nichts geschrieben:');
                $this->line(trim($lauf->errorOutput()."\n".$lauf->output()));

                return self::FAILURE;
            }

            $ergebnis = $this->ergebnisLesen($kopie);
        } finally {
            File::deleteDirectory($kopie);
        }

        if (is_string($ergebnis)) {
            $this->error($ergebnis);

            return self::FAILURE;
        }

        if ($ergebnis['pakete'] !== []) {
            $geschafft = $imPaket
                ? $this->schriftImPaketEintragen($ergebnis['pakete'])
                : $this->schriftpaketeInstallieren($ergebnis['pakete']);

            if (! $geschafft) {
                return self::FAILURE;
            }
        }

        $name = (string) ($this->option('name') ?: ($steckplatz === Steckplaetze::STANDARD ? 'Standard' : "Theme {$preset}"));
        $verzeichnis = $imPaket ? Steckplaetze::paketVerzeichnis() : Steckplaetze::verzeichnis();
        $fixtures = $imPaket ? Steckplaetze::paketFixtureVerzeichnis() : Steckplaetze::fixtureVerzeichnis();

        $this->steckplatzSchreiben($verzeichnis, $steckplatz, $preset, $name, $ergebnis, $imPaket);
        $this->fixtureSchreiben($fixtures, $steckplatz, $preset, $shadcn, $ergebnis);

        if ($imPaket) {
            $manifest = Steckplaetze::paketManifest();
            $manifest[$steckplatz] = ['name' => $name, 'preset' => $preset];
            Steckplaetze::paketSpeichern($manifest);
        } else {
            $manifest = Steckplaetze::produktManifest();
            $manifest[$steckplatz] = ['name' => $name, 'preset' => $preset];
            Steckplaetze::speichern($manifest);
        }

        $this->info("Steckplatz „{$steckplatz}“ belegt: {$name}".($imPaket ? ' (gemeinsam, im Paket).' : '.'));

        $this->warnen(ThemeCss::block((string) file_get_contents("{$verzeichnis}/{$steckplatz}.css"), Steckplaetze::selektor($steckplatz, 'dark')) ?? []);

        $this->line($imPaket
            ? 'Weiter im Paket: npm install, Tests, Tag ziehen — dann in jedem Produkt die Paketversion heben und npm run build.'
            : 'Weiter: npm run build, dann php artisan test --filter=Theme (Kontraste der eigenen Tokens).');

        return self::SUCCESS;
    }

    /**
     * @param  array<string, string>  $dunkel
     */
    private function warnen(array $dunkel): void
    {
        $alsSchrift = min(Kontrast::verhaeltnis($dunkel['primary'], $dunkel['card']), Kontrast::verhaeltnis($dunkel['primary'], $dunkel['background']));

        if ($alsSchrift < 4.5) {
            $this->warn(sprintf(
                'Achtung: --primary im Dunkelmodus ist als Schrift nicht lesbar (%.2f:1, verlangt 4,5). Der Waechter „primary als Schrift“ wird rot — anderes Preset waehlen.',
                $alsSchrift,
            ));
        }

        $abgehoben = Kontrast::verhaeltnis($dunkel['sidebar-primary'], $dunkel['sidebar']);
        $lesbar = Kontrast::verhaeltnis($dunkel['sidebar-primary-foreground'], $dunkel['sidebar-primary']);

        if ($abgehoben < 3.0 || $lesbar < 4.5) {
            $this->warn(sprintf(
                'Achtung: Der Logo-Kasten im Dunkelmodus bleibt zu schwach (%.2f:1 zur Seitenleiste, verlangt 3,0; Schrift %.2f:1, verlangt 4,5). Der Waechter „Logo-Kasten“ wird rot — anderes Preset waehlen.',
                $abgehoben,
                $lesbar,
            ));
        }
    }

    private function presetCode(string $eingabe): ?string
    {
        if (preg_match('/[?&]preset=([A-Za-z0-9_-]+)/', $eingabe, $treffer) === 1) {
            return $treffer[1];
        }

        return preg_match('/^[A-Za-z0-9_-]{4,64}$/', $eingabe) === 1 ? $eingabe : null;
    }

    /**
     * Das Mindeste, woran die CLI ein Vite-Projekt mit Tailwind v4 erkennt.
     * Gemessen: mit diesen fuenf Dateien laeuft `apply` in rund fuenf Sekunden.
     * components.json und tsconfig.json kommen aus dem Produkt, in dem der
     * Befehl laeuft (beide Produkte: new-york, neutral, lucide).
     */
    private function wegwerfkopieAnlegen(string $kopie): void
    {
        File::ensureDirectoryExists("{$kopie}/resources/css");

        $paket = json_decode((string) @file_get_contents(base_path('package.json')), true) ?: [];
        $versionen = ($paket['dependencies'] ?? []) + ($paket['devDependencies'] ?? []);

        File::put("{$kopie}/package.json", json_encode([
            'name' => 'theme-einspielen',
            'private' => true,
            'devDependencies' => array_filter([
                'tailwindcss' => $versionen['tailwindcss'] ?? '^4',
                '@tailwindcss/vite' => $versionen['@tailwindcss/vite'] ?? '^4',
                'vite' => $versionen['vite'] ?? null,
            ]),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        foreach (['components.json', 'tsconfig.json'] as $datei) {
            if (is_file(base_path($datei))) {
                File::copy(base_path($datei), "{$kopie}/{$datei}");
            }
        }

        File::put("{$kopie}/vite.config.ts", "import tailwindcss from '@tailwindcss/vite';\nexport default { plugins: [tailwindcss()] };\n");
        File::put("{$kopie}/resources/css/app.css", <<<'CSS'
            @import "tailwindcss";

            @custom-variant dark (&:is(.dark *));

            @theme inline {
                --font-sans: ui-sans-serif, system-ui, sans-serif;
            }

            :root {
                --radius: 0.625rem;
            }

            .dark {
            }

            CSS);
    }

    /**
     * @return array{hell: array<string, string>, dunkel: array<string, string>, schrift: string, ueberschrift: string, importe: list<string>, pakete: array<string, string>}|string
     */
    private function ergebnisLesen(string $kopie): array|string
    {
        $css = (string) @file_get_contents("{$kopie}/resources/css/app.css");
        $hell = ThemeCss::block($css, ':root') ?? [];
        $dunkel = ThemeCss::block($css, '.dark') ?? [];
        $theme = ThemeCss::block($css, '@theme inline') ?? [];

        foreach (['hell' => $hell, 'dunkel' => $dunkel] as $modus => $werte) {
            $fehlend = array_diff(self::PFLICHT, array_keys($werte));

            if ($fehlend !== []) {
                return "Die Ausgabe von shadcn hat im Block {$modus} kein vollstaendiges Theme (es fehlt: ".implode(', ', $fehlend).'). Nichts geschrieben.';
            }
        }

        $paket = json_decode((string) @file_get_contents("{$kopie}/package.json"), true) ?: [];
        $pakete = array_filter(
            ($paket['dependencies'] ?? []) + ($paket['devDependencies'] ?? []),
            fn (string $name) => str_starts_with($name, '@fontsource'),
            ARRAY_FILTER_USE_KEY,
        );

        $schrift = $theme['font-sans'] ?? 'ui-sans-serif, system-ui, sans-serif';

        return [
            'hell' => $hell,
            'dunkel' => $dunkel,
            'schrift' => $schrift,
            'ueberschrift' => $theme['font-heading'] ?? $schrift,
            'importe' => ThemeCss::schriftImporte($css),
            'pakete' => $pakete,
        ];
    }

    /**
     * Die Schriften kommen als npm-Pakete und werden mitgebaut — kein
     * externer Schriftdienst. Was schon in package.json steht, bleibt.
     *
     * @param  array<string, string>  $pakete
     */
    private function schriftpaketeInstallieren(array $pakete): bool
    {
        $vorhanden = json_decode((string) @file_get_contents(base_path('package.json')), true) ?: [];
        $vorhanden = ($vorhanden['dependencies'] ?? []) + ($vorhanden['devDependencies'] ?? []);

        $fehlend = array_diff_key($pakete, $vorhanden);

        if ($fehlend === []) {
            return true;
        }

        $angaben = array_map(fn (string $name, string $version) => "{$name}@{$version}", array_keys($fehlend), $fehlend);

        $this->info('npm install '.implode(' ', $angaben).' …');

        $lauf = Process::path(base_path())->timeout(600)->run(['npm', 'install', '--no-audit', '--no-fund', ...$angaben]);

        if ($lauf->failed()) {
            $this->error('Die Schrift liess sich nicht installieren, nichts geschrieben:');
            $this->line(trim($lauf->errorOutput()."\n".$lauf->output()));

            return false;
        }

        return true;
    }

    /**
     * Ein gemeinsamer Platz bringt seine Schrift als Abhaengigkeit des Pakets
     * mit — sonst muesste jedes Produkt sie selbst kennen.
     *
     * @param  array<string, string>  $pakete
     */
    private function schriftImPaketEintragen(array $pakete): bool
    {
        $pfad = Steckplaetze::paketWurzel().'/package.json';
        $paket = json_decode((string) @file_get_contents($pfad), true);

        if (! is_array($paket)) {
            $this->error("{$pfad} ist nicht lesbar, nichts geschrieben.");

            return false;
        }

        $abhaengig = ($paket['dependencies'] ?? []) + $pakete;
        ksort($abhaengig);
        $paket['dependencies'] = $abhaengig;

        File::put($pfad, json_encode($paket, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n");

        return true;
    }

    /**
     * @param  array{hell: array<string, string>, dunkel: array<string, string>, schrift: string, ueberschrift: string, importe: list<string>, pakete: array<string, string>}  $ergebnis
     */
    private function steckplatzSchreiben(string $verzeichnis, string $steckplatz, string $preset, string $name, array $ergebnis, bool $imPaket): void
    {
        $hell = $ergebnis['hell'] + ['radius' => '0.625rem'];
        $hell['schrift-sans'] = $ergebnis['schrift'];
        $hell['schrift-ueberschrift'] = $ergebnis['ueberschrift'];

        $dunkel = Abweichungen::dunkel($ergebnis['dunkel']);

        $css = self::kopf($name, $steckplatz, $preset, now()->format('d.m.Y'), $imPaket)
            .self::rumpf($steckplatz, $ergebnis['importe'], $hell, $dunkel);

        File::ensureDirectoryExists($verzeichnis);
        File::put("{$verzeichnis}/{$steckplatz}.css", $css);
    }

    /**
     * Der Kommentarkopf einer Steckplatz-Datei.
     */
    public static function kopf(string $name, string $steckplatz, string $preset, string $datum, bool $imPaket): string
    {
        $befehl = $imPaket
            ? "php artisan theme:einspielen {$preset} {$steckplatz} --paket=<checkout>"
            : "php artisan theme:einspielen {$preset} {$steckplatz}";
        $fixture = $imPaket ? "fixtures/themes/{$steckplatz}.json (im Paket)" : "tests/fixtures/themes/{$steckplatz}.json";

        return <<<CSS
            /*
             * Theme „{$name}“ — Steckplatz {$steckplatz}.
             *
             * Eingespielt am {$datum} mit
             *     {$befehl}
             * aus https://ui.shadcn.com/create?preset={$preset} — nur Farben,
             * Radius und Schrift. Nicht von Hand aendern, sondern neu einspielen.
             * Vergleichswerte fuer die Waechter: {$fixture}
             *
             * Abweichungen vom Preset nur im Dunkelmodus: der Logo-Kasten
             * (--sidebar-primary) und, wo es als Schrift nicht traegt, --primary
             * — siehe Peppermint\Theming\Abweichungen.
             */

            CSS;
    }

    /**
     * @param  list<string>  $importe
     * @param  array<string, string>  $hell
     * @param  array<string, string>  $dunkel
     */
    public static function rumpf(string $steckplatz, array $importe, array $hell, array $dunkel): string
    {
        $zeilen = fn (array $werte) => implode("\n", array_map(fn (string $k, string $v) => "    --{$k}: {$v};", array_keys($werte), $werte));
        $importe = implode("\n", array_map(fn (string $paket) => "@import '{$paket}';", $importe));

        return ($importe !== '' ? "{$importe}\n\n" : '')
            .Steckplaetze::selektor($steckplatz, 'light')." {\n{$zeilen($hell)}\n}\n\n"
            .Steckplaetze::selektor($steckplatz, 'dark')." {\n{$zeilen($dunkel)}\n}\n";
    }

    /**
     * Die Werte, wie shadcn sie geliefert hat — vor der Abweichung. Gegen
     * genau diese pruefen die Waechter.
     *
     * @param  array{hell: array<string, string>, dunkel: array<string, string>}  $ergebnis
     */
    private function fixtureSchreiben(string $verzeichnis, string $steckplatz, string $preset, string $shadcn, array $ergebnis): void
    {
        $ohneRadius = fn (array $werte) => array_diff_key($werte, ['radius' => true]);

        File::ensureDirectoryExists($verzeichnis);
        File::put("{$verzeichnis}/{$steckplatz}.json", json_encode([
            'preset' => $preset,
            'quelle' => "https://ui.shadcn.com/create?preset={$preset}",
            'shadcn' => $shadcn,
            'cssVars' => [
                'light' => $ohneRadius($ergebnis['hell']),
                'dark' => $ohneRadius($ergebnis['dunkel']),
            ],
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n");
    }
}
