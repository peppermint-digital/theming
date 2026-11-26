<?php

/**
 * Welche Plaetze es gibt und welcher gilt.
 */

use Illuminate\Support\Facades\File;
use Peppermint\Theming\Contracts\VorgabeSpeicher;
use Peppermint\Theming\Steckplaetze;

/**
 * Ein Vorgabe-Speicher im Speicher — so wie ein Produkt ihn bindet.
 */
function vorgabeBinden(?string $wert): object
{
    $speicher = new class($wert) implements VorgabeSpeicher
    {
        public function __construct(public ?string $wert) {}

        public function lesen(): ?string
        {
            return $this->wert;
        }

        public function schreiben(string $steckplatz): void
        {
            $this->wert = $steckplatz;
        }
    };

    app()->instance(VorgabeSpeicher::class, $speicher);

    return $speicher;
}

/**
 * Einen eigenen Platz des Produkts belegen, wie theme:einspielen es taete.
 */
function eigenenPlatzBelegen(string $verzeichnis, string $platz, string $name, string $hell = 'oklch(0.97 0.01 300)', string $dunkel = 'oklch(0.2 0.02 300)'): void
{
    File::put("{$verzeichnis}/{$platz}.css", implode("\n", [
        "[data-theme='{$platz}'] {",
        "    --background: {$hell};",
        '}',
        "[data-theme='{$platz}'].dark {",
        "    --background: {$dunkel};",
        '}',
    ]));

    $manifest = json_decode(File::get("{$verzeichnis}/steckplaetze.json"), true);
    $manifest[$platz] = ['name' => $name, 'preset' => 'b5owWMfJ8l'];
    File::put("{$verzeichnis}/steckplaetze.json", json_encode($manifest));
}

it('fuehrt standard, dann die gemeinsamen, dann die eigenen', function () {
    eigenenPlatzBelegen(Steckplaetze::verzeichnis(), 'lila', 'Lila');

    expect(Steckplaetze::belegt())->toBe([
        'standard' => ['name' => 'Standard', 'preset' => null],
        'ruhig' => ['name' => 'Ruhig', 'preset' => 'b1Yoh2Ti4'],
        'warm' => ['name' => 'Warm', 'preset' => 'b4D0v4eR84'],
        'blau' => ['name' => 'Blau', 'preset' => 'b1YnRGMEq'],
        'lila' => ['name' => 'Lila', 'preset' => 'b5owWMfJ8l'],
    ])->and(Steckplaetze::waehlbar())->toBeTrue();
});

it('liest einen gemeinsamen Platz aus dem Paket, einen eigenen aus dem Produkt', function () {
    eigenenPlatzBelegen(Steckplaetze::verzeichnis(), 'lila', 'Lila');

    expect(Steckplaetze::datei('blau'))->toBe(dirname(__DIR__, 2).'/themes/blau.css')
        ->and(Steckplaetze::fixture('blau'))->toBe(dirname(__DIR__, 2).'/fixtures/themes/blau.json')
        ->and(Steckplaetze::datei('lila'))->toBe(Steckplaetze::verzeichnis().'/lila.css')
        ->and(Steckplaetze::datei('standard'))->toBe(Steckplaetze::verzeichnis().'/standard.css')
        ->and(Steckplaetze::farben('blau', 'light')['primary'])->toBe('oklch(0.488 0.243 264.376)')
        ->and(Steckplaetze::farben('standard', 'light')['background'])->toBe('oklch(1 0 0)');
});

it('laesst einen gleichnamigen Platz des Produkts vor dem des Pakets gelten', function () {
    eigenenPlatzBelegen(Steckplaetze::verzeichnis(), 'blau', 'Unser Blau', 'oklch(0.9 0.05 250)');

    expect(Steckplaetze::vomPaket('blau'))->toBeFalse()
        ->and(Steckplaetze::belegt()['blau']['name'])->toBe('Unser Blau')
        ->and(Steckplaetze::hintergrund('blau')['hell'])->toBe('oklch(0.9 0.05 250)')
        ->and(array_keys(Steckplaetze::belegt()))->toBe(['standard', 'ruhig', 'warm', 'blau']);
});

it('zaehlt einen Platz ohne Datei nicht als belegt', function () {
    $manifest = json_decode(File::get(Steckplaetze::verzeichnis().'/steckplaetze.json'), true);
    $manifest['geist'] = ['name' => 'Geist', 'preset' => 'x1234'];
    $manifest['leer'] = null;
    File::put(Steckplaetze::verzeichnis().'/steckplaetze.json', json_encode($manifest));

    expect(Steckplaetze::belegt())->not->toHaveKey('geist')->not->toHaveKey('leer')
        ->and(Steckplaetze::istBelegt('geist'))->toBeFalse();
});

it('nimmt die eigene Wahl, sonst die Vorgabe, sonst standard', function () {
    expect(Steckplaetze::aktiv(null))->toBe('standard');

    vorgabeBinden('warm');
    expect(Steckplaetze::aktiv(null))->toBe('warm')
        ->and(Steckplaetze::aktiv('blau'))->toBe('blau');
});

it('faellt von einer Vorgabe oder Wahl auf einen unbekannten Platz auf standard zurueck', function (string $unbekannt) {
    vorgabeBinden($unbekannt);

    expect(Steckplaetze::vorgabe())->toBe('standard')
        ->and(Steckplaetze::aktiv($unbekannt))->toBe('standard');
})->with(['gibtsnicht', '../standard', 'blau"><script>']);

it('faellt auf standard zurueck, wenn der Speicher scheitert (frische Installation ohne Tabelle)', function () {
    app()->bind(VorgabeSpeicher::class, fn () => new class implements VorgabeSpeicher
    {
        public function lesen(): ?string
        {
            throw new RuntimeException('no such table');
        }

        public function schreiben(string $steckplatz): void {}
    });

    expect(Steckplaetze::vorgabe())->toBe('standard');
});

it('fragt den Speicher nicht, solange es nichts zu waehlen gibt', function () {
    config(['theming.paket_wurzel' => sys_get_temp_dir().'/theming-gibtsnicht-'.uniqid()]);
    $speicher = vorgabeBinden('warm');
    $speicher->wert = 'warm';

    app()->bind(VorgabeSpeicher::class, fn () => throw new LogicException('Speicher gefragt'));

    expect(Steckplaetze::waehlbar())->toBeFalse()
        ->and(Steckplaetze::vorgabe())->toBe('standard');
});

it('erzeugt die Sammeldatei des Produkts aus seinem Manifest', function () {
    eigenenPlatzBelegen(Steckplaetze::verzeichnis(), 'lila', 'Lila');
    Steckplaetze::speichern(Steckplaetze::produktManifest());

    expect(File::get(Steckplaetze::verzeichnis().'/alle.css'))
        ->toEndWith("@import './standard.css';\n@import '@peppermint-digital/theming/themes/alle.css';\n@import './lila.css';\n")
        ->and(json_decode(File::get(Steckplaetze::verzeichnis().'/steckplaetze.json'), true))
        ->toBe(['standard' => ['name' => 'Standard', 'preset' => null], 'lila' => ['name' => 'Lila', 'preset' => 'b5owWMfJ8l']]);
});

it('setzt die Selektoren so, dass standard immer mitgilt', function () {
    expect(Steckplaetze::selektor('standard', 'light'))->toBe(':root')
        ->and(Steckplaetze::selektor('standard', 'dark'))->toBe('.dark')
        ->and(Steckplaetze::selektor('blau', 'light'))->toBe("[data-theme='blau']")
        ->and(Steckplaetze::selektor('blau', 'dark'))->toBe("[data-theme='blau'].dark");
});
