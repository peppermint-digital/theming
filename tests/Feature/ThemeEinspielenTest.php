<?php

/**
 * `php artisan theme:einspielen` und `theme:entfernen`.
 *
 * Die shadcn-CLI laeuft hier nicht wirklich. An ihre Stelle tritt deren
 * echte Ausgabe, aufgezeichnet im Manager gegen dieselbe Wegwerfkopie, die
 * der Befehl anlegt (25.11.2026):
 *
 *     npx shadcn@4.23.0 apply b5owWMfJ8l --only theme,font   (Mauve)  → tests/fixtures/shadcn-apply-ausgabe.css
 *     npx shadcn@4.23.0 apply b1YnRGMEq --only theme,font    (Blau)   → tests/fixtures/shadcn-apply-ausgabe-blau.css
 *     npx shadcn@4.23.0 apply b37aIC2xk --only theme,font    (Indigo) → tests/fixtures/shadcn-apply-ausgabe-indigo.css
 *
 * Geschrieben wird in ein Temp-Verzeichnis (TestCase), nie ins Paket.
 */

use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Peppermint\Theming\Steckplaetze;
use Peppermint\Theming\Testing\ThemeFarben;
use Peppermint\Theming\Testing\Waechter;

beforeEach(function () {
    $this->aufrufe = [];
});

/**
 * Wie shadcn: app.css der Kopie umschreiben, Schriftpakete eintragen.
 */
function shadcnVortaeuschen(object $test, bool $scheitert = false, string $ausgabe = 'shadcn-apply-ausgabe.css'): void
{
    Process::fake(['*' => function (PendingProcess $prozess) use ($test, $scheitert, $ausgabe) {
        $befehl = implode(' ', (array) $prozess->command);
        $test->aufrufe[] = ['befehl' => $befehl, 'pfad' => $prozess->path];

        if (str_starts_with($befehl, 'npx')) {
            if ($scheitert) {
                return Process::result(errorOutput: 'Invalid preset.', exitCode: 1);
            }

            File::copy(dirname(__DIR__)."/fixtures/{$ausgabe}", "{$prozess->path}/resources/css/app.css");

            $paket = json_decode(File::get("{$prozess->path}/package.json"), true);
            $paket['dependencies'] = ['@fontsource-variable/inter' => '^5.3.0', '@fontsource-variable/oxanium' => '^5.3.0'];
            File::put("{$prozess->path}/package.json", json_encode($paket));
        }

        return Process::result();
    }]);
}

it('belegt einen eigenen Steckplatz des Produkts aus der Ausgabe von shadcn', function () {
    shadcnVortaeuschen($this);

    $this->artisan('theme:einspielen', ['preset' => 'https://ui.shadcn.com/create?preset=b5owWMfJ8l', 'steckplatz' => 'mauve', '--name' => 'Mauve'])
        ->assertSuccessful();

    // Die CLI lief in der Wegwerfkopie mit genau --only theme,font, und die
    // Kopie ist danach weg.
    $apply = collect($this->aufrufe)->first(fn (array $aufruf) => str_starts_with($aufruf['befehl'], 'npx'));
    expect($apply['befehl'])->toBe('npx --yes shadcn@4.23.0 apply b5owWMfJ8l --only theme,font --yes')
        ->and($apply['pfad'])->not->toBe(base_path())
        ->and(is_dir($apply['pfad']))->toBeFalse();

    expect(Steckplaetze::belegt())->toHaveKey('mauve')
        ->and(Steckplaetze::belegt()['mauve'])->toBe(['name' => 'Mauve', 'preset' => 'b5owWMfJ8l'])
        ->and(Steckplaetze::vomPaket('mauve'))->toBeFalse()
        ->and(Steckplaetze::datei('mauve'))->toBe("{$this->produkt}/themes/mauve.css");

    $hell = Steckplaetze::farben('mauve', 'light');
    $dunkel = Steckplaetze::farben('mauve', 'dark');

    expect($hell['primary'])->toBe('oklch(0.212 0.019 322.12)')
        ->and($hell['radius'])->toBe('0.875rem')
        ->and($hell['schrift-sans'])->toBe("'Inter Variable', sans-serif")
        ->and($hell['schrift-ueberschrift'])->toBe("'Oxanium Variable', sans-serif")
        ->and($dunkel['background'])->toBe('oklch(0.145 0.008 326)');

    expect(File::get(Steckplaetze::datei('mauve')))
        ->toContain("@import '@fontsource-variable/inter';")
        ->toContain("[data-theme='mauve'] {")
        ->toContain("[data-theme='mauve'].dark {");

    // Die Datei ist genau das Preset plus die zwei Regeln.
    expect(Waechter::folgtSeinemPreset('mauve'))->toBe([]);
});

it('bindet die gemeinsamen Themes ueber die Sammeldatei des Pakets ein, eigene danach', function () {
    shadcnVortaeuschen($this);
    $this->artisan('theme:einspielen', ['preset' => 'b5owWMfJ8l', 'steckplatz' => 'mauve', '--name' => 'Mauve'])->assertSuccessful();

    shadcnVortaeuschen($this, ausgabe: 'shadcn-apply-ausgabe-blau.css');
    $this->artisan('theme:einspielen', ['preset' => 'b1YnRGMEq', 'steckplatz' => 'kobalt', '--name' => 'Kobalt'])->assertSuccessful();

    expect(array_keys(Steckplaetze::belegt()))->toBe(['standard', 'ruhig', 'warm', 'blau', 'mauve', 'kobalt']);

    expect(File::get(Steckplaetze::verzeichnis().'/'.Steckplaetze::SAMMELDATEI))
        ->toContain("@import './standard.css';\n@import '@peppermint-digital/theming/themes/alle.css';\n@import './mauve.css';\n@import './kobalt.css';\n")
        ->and(Waechter::sammeldateiStimmt())->toBe([]);

    // Das Manifest des Produkts fuehrt nur seine eigenen Plaetze.
    expect(array_keys(Steckplaetze::produktManifest()))->toBe(['standard', 'mauve', 'kobalt']);

    // Ein Platz, der neu eingespielt wird, behaelt seinen Ort in der Reihe.
    $this->artisan('theme:einspielen', ['preset' => 'b1YnRGMEq', 'steckplatz' => 'mauve', '--name' => 'Mauve 2'])->assertSuccessful();

    expect(array_keys(Steckplaetze::produktManifest()))->toBe(['standard', 'mauve', 'kobalt'])
        ->and(Steckplaetze::belegt()['mauve']['name'])->toBe('Mauve 2');
});

it('ueberschreibt keinen gemeinsamen Platz im Produkt', function () {
    shadcnVortaeuschen($this);

    $this->artisan('theme:einspielen', ['preset' => 'b5owWMfJ8l', 'steckplatz' => 'blau'])
        ->expectsOutputToContain('bringt das Paket peppermint/theming mit')
        ->assertFailed();

    expect($this->aufrufe)->toBe([])
        ->and(File::exists("{$this->produkt}/themes/blau.css"))->toBeFalse()
        ->and(Steckplaetze::vomPaket('blau'))->toBeTrue();
});

it('belegt mit --paket einen gemeinsamen Platz im Checkout und traegt die Schrift dort ein', function () {
    $kopie = $this->paketKopie();
    shadcnVortaeuschen($this);

    $this->artisan('theme:einspielen', ['preset' => 'b5owWMfJ8l', 'steckplatz' => 'mauve', '--name' => 'Mauve', '--paket' => $kopie])
        ->expectsOutputToContain('gemeinsam, im Paket')
        ->assertSuccessful();

    // Kein npm install im Produkt — die Schrift gehoert dem Paket.
    expect(collect($this->aufrufe)->pluck('befehl')->filter(fn (string $b) => str_starts_with($b, 'npm'))->all())->toBe([]);

    $paket = json_decode(File::get("{$kopie}/package.json"), true);
    expect($paket['dependencies'])->toHaveKey('@fontsource-variable/inter')
        ->and($paket['dependencies'])->toHaveKey('@fontsource-variable/figtree');

    expect(File::exists("{$kopie}/themes/mauve.css"))->toBeTrue()
        ->and(File::exists("{$kopie}/fixtures/themes/mauve.json"))->toBeTrue()
        ->and(File::get("{$kopie}/themes/mauve.css"))->toContain('--paket=<checkout>')
        ->and(File::get("{$kopie}/themes/alle.css"))->toContain("@import './blau.css';\n@import './mauve.css';")
        ->and(array_keys(json_decode(File::get("{$kopie}/themes/steckplaetze.json"), true)))->toBe(['ruhig', 'warm', 'blau', 'mauve']);

    // Das Produkt bleibt unberuehrt.
    expect(array_keys(Steckplaetze::produktManifest()))->toBe(['standard'])
        ->and(File::exists("{$this->produkt}/themes/mauve.css"))->toBeFalse();

    // Gelesen aus dem Checkout, folgt der Platz seinem Preset.
    expect(Waechter::folgtSeinemPreset('mauve'))->toBe([]);
});

it('lehnt standard im Paket und einen fremden Ordner als Paket ab', function () {
    $kopie = $this->paketKopie();
    shadcnVortaeuschen($this);

    $this->artisan('theme:einspielen', ['preset' => 'b5owWMfJ8l', 'steckplatz' => 'standard', '--paket' => $kopie])->assertFailed();
    $this->artisan('theme:einspielen', ['preset' => 'b5owWMfJ8l', 'steckplatz' => 'mauve', '--paket' => $this->produkt])
        ->expectsOutputToContain('kein Checkout von peppermint/theming')
        ->assertFailed();

    expect($this->aufrufe)->toBe([]);
});

it('spiegelt im Dunkelmodus primary in den Logo-Kasten, wo das traegt; die Fixture behaelt den Wert von shadcn', function () {
    shadcnVortaeuschen($this);

    $this->artisan('theme:einspielen', ['preset' => 'b5owWMfJ8l', 'steckplatz' => 'mauve'])->assertSuccessful();

    $dunkel = Steckplaetze::farben('mauve', 'dark');

    expect($dunkel['sidebar-primary'])->toBe($dunkel['primary'])
        ->and($dunkel['sidebar-primary-foreground'])->toBe($dunkel['primary-foreground'])
        ->and(ThemeFarben::fixture('mauve', 'dark')['sidebar-primary'])->toBe('oklch(0.488 0.243 264.376)')
        ->and(ThemeFarben::kontrast($dunkel['sidebar-primary'], $dunkel['sidebar']))->toBeGreaterThan(3.0);
});

it('behaelt bei einem farbigen Preset den hellen Logo-Kasten von shadcn und hebt primary als Schrift an', function () {
    shadcnVortaeuschen($this, ausgabe: 'shadcn-apply-ausgabe-blau.css');

    $this->artisan('theme:einspielen', ['preset' => 'b1YnRGMEq', 'steckplatz' => 'kobalt'])
        ->doesntExpectOutputToContain('Achtung')
        ->assertSuccessful();

    $dunkel = Steckplaetze::farben('kobalt', 'dark');
    $vonShadcn = ThemeFarben::fixture('kobalt', 'dark');

    // Gespiegelt waeren es 2,01:1 gewesen.
    expect(ThemeFarben::kontrast($vonShadcn['primary'], $vonShadcn['sidebar']))->toBeLessThan(3.0)
        ->and($dunkel['sidebar-primary'])->toBe('oklch(0.623 0.214 259.815)')
        ->and(Waechter::logoKasten($dunkel))->toBe([]);

    // Von shadcn: dunkelblau, als text-primary 2,01:1 auf der Karte.
    expect(ThemeFarben::kontrast($vonShadcn['primary'], $vonShadcn['card']))->toBeLessThan(4.5)
        ->and($dunkel['primary'])->toBe($vonShadcn['sidebar-primary'])
        ->and($dunkel['primary-foreground'])->toBe($dunkel['background'])
        ->and(Waechter::primaryAlsSchrift($dunkel))->toBe([]);

    // Der helle Modus bleibt, wie shadcn ihn liefert.
    expect(Steckplaetze::farben('kobalt', 'light')['primary'])->toBe(ThemeFarben::fixture('kobalt', 'light')['primary']);
});

it('laesst primary bei neutralen Presets unangetastet', function () {
    shadcnVortaeuschen($this);

    $this->artisan('theme:einspielen', ['preset' => 'b5owWMfJ8l', 'steckplatz' => 'mauve'])->assertSuccessful();

    expect(Steckplaetze::farben('mauve', 'dark')['primary'])->toBe(ThemeFarben::fixture('mauve', 'dark')['primary']);
});

it('schoent nichts: wo auch der Wert von shadcn nicht reicht, warnt der Befehl und der Waechter bleibt rot', function () {
    shadcnVortaeuschen($this, ausgabe: 'shadcn-apply-ausgabe-indigo.css');

    $this->artisan('theme:einspielen', ['preset' => 'b37aIC2xk', 'steckplatz' => 'indigo'])
        ->expectsOutputToContain('Achtung: Der Logo-Kasten im Dunkelmodus bleibt zu schwach')
        ->assertSuccessful();

    expect(Waechter::logoKasten(Steckplaetze::farben('indigo', 'dark')))->not->toBe([]);
});

it('installiert die Schrift eines eigenen Platzes im Produkt', function () {
    shadcnVortaeuschen($this);

    $this->artisan('theme:einspielen', ['preset' => 'b5owWMfJ8l', 'steckplatz' => 'mauve'])->assertSuccessful();

    $npm = collect($this->aufrufe)->first(fn (array $aufruf) => str_starts_with($aufruf['befehl'], 'npm'));

    expect($npm['pfad'])->toBe(base_path())
        ->and($npm['befehl'])->toContain('npm install --no-audit --no-fund')
        ->toContain('@fontsource-variable/inter@^5.3.0')
        ->toContain('@fontsource-variable/oxanium@^5.3.0');
});

it('schreibt nichts, wenn shadcn scheitert', function () {
    shadcnVortaeuschen($this, scheitert: true);

    $this->artisan('theme:einspielen', ['preset' => 'kaputt123', 'steckplatz' => 'mauve'])
        ->expectsOutputToContain('Invalid preset.')
        ->assertFailed();

    expect(Steckplaetze::belegt())->not->toHaveKey('mauve')
        ->and(File::exists(Steckplaetze::datei('mauve')))->toBeFalse()
        ->and(File::exists(Steckplaetze::fixture('mauve')))->toBeFalse();
});

it('lehnt untaugliche Steckplatz-Namen und Unsinn als Code ab, ohne shadcn zu rufen', function (string $preset, string $steckplatz) {
    shadcnVortaeuschen($this);

    $this->artisan('theme:einspielen', ['preset' => $preset, 'steckplatz' => $steckplatz])->assertFailed();

    expect($this->aufrufe)->toBe([]);
})->with([
    'Steckplatz mit Pfad' => ['b5owWMfJ8l', '../app'],
    'Steckplatz mit Grossbuchstaben' => ['b5owWMfJ8l', 'Blau'],
    'Steckplatz mit Anfuehrungszeichen' => ['b5owWMfJ8l', "blau']"],
    'Steckplatz Sammeldatei' => ['b5owWMfJ8l', 'alle'],
    'Code mit Leerzeichen' => ['b5ow WMfJ8l', 'mauve'],
    'Code mit Shell-Zeichen' => ['b5ow;rm', 'mauve'],
]);

it('entfernt einen eigenen Steckplatz samt Eintrag in der Sammeldatei, standard und gemeinsame nie', function () {
    shadcnVortaeuschen($this);
    $this->artisan('theme:einspielen', ['preset' => 'b5owWMfJ8l', 'steckplatz' => 'mauve'])->assertSuccessful();
    $this->artisan('theme:einspielen', ['preset' => 'b5owWMfJ8l', 'steckplatz' => 'lila'])->assertSuccessful();

    $this->artisan('theme:entfernen', ['steckplatz' => 'standard'])->assertFailed();
    $this->artisan('theme:entfernen', ['steckplatz' => 'gibtsnicht'])->assertFailed();
    $this->artisan('theme:entfernen', ['steckplatz' => 'blau'])
        ->expectsOutputToContain('bringt das Paket peppermint/theming mit')
        ->assertFailed();
    $this->artisan('theme:entfernen', ['steckplatz' => 'mauve'])->assertSuccessful();

    expect(array_keys(Steckplaetze::belegt()))->toBe(['standard', 'ruhig', 'warm', 'blau', 'lila'])
        ->and(File::exists("{$this->produkt}/themes/mauve.css"))->toBeFalse()
        ->and(File::exists("{$this->produkt}/fixtures/mauve.json"))->toBeFalse()
        ->and(File::get(Steckplaetze::verzeichnis().'/'.Steckplaetze::SAMMELDATEI))
        ->toContain("@import './lila.css';")
        ->not->toContain('mauve');
});

it('entfernt mit --paket einen gemeinsamen Platz im Checkout', function () {
    $kopie = $this->paketKopie();

    $this->artisan('theme:entfernen', ['steckplatz' => 'warm', '--paket' => $kopie])->assertSuccessful();

    expect(File::exists("{$kopie}/themes/warm.css"))->toBeFalse()
        ->and(File::exists("{$kopie}/fixtures/themes/warm.json"))->toBeFalse()
        ->and(File::get("{$kopie}/themes/alle.css"))->toContain("@import './ruhig.css';\n@import './blau.css';")
        ->and(array_keys(Steckplaetze::belegt()))->toBe(['standard', 'ruhig', 'blau']);
});
