<?php

/**
 * Die gemeinsamen Themes des Pakets — in jedem Produkt dieselben, also hier
 * einmal bewacht. Jedes Produkt misst zusaetzlich seine EIGENEN Tokens gegen
 * sie (mit {@see Waechter} und {@see ThemeFarben}), weil nur das Produkt
 * seine eigenen Tokens kennt.
 */

use Peppermint\Theming\Steckplaetze;
use Peppermint\Theming\Testing\ThemeFarben;
use Peppermint\Theming\Testing\Waechter;
use Peppermint\Theming\ThemeCss;

/**
 * @return array<string, array{0: string, 1: string}>
 */
function gemeinsamePlaetze(): array
{
    $saetze = [];

    foreach (array_keys(json_decode((string) file_get_contents(dirname(__DIR__, 2).'/themes/steckplaetze.json'), true)) as $platz) {
        foreach (['light', 'dark'] as $modus) {
            $saetze["{$platz} {$modus}"] = [$platz, $modus];
        }
    }

    return $saetze;
}

it('bringt genau die drei Themes aus dem Manager mit', function () {
    expect(Steckplaetze::paketManifest())->toBe([
        'ruhig' => ['name' => 'Ruhig', 'preset' => 'b1Yoh2Ti4'],
        'warm' => ['name' => 'Warm', 'preset' => 'b4D0v4eR84'],
        'blau' => ['name' => 'Blau', 'preset' => 'b1YnRGMEq'],
    ]);
});

it('folgt je Platz seinem Preset, nur mit den zwei Abweichungen', function (string $platz) {
    expect(Waechter::folgtSeinemPreset($platz))->toBe([]);
})->with(['ruhig', 'warm', 'blau']);

it('deckt jeden Wert des Standards ab', function (string $platz, string $modus) {
    expect(Waechter::decktDenStandard($platz, $modus))->toBe([]);
})->with(gemeinsamePlaetze());

it('haelt primary als Schrift und als Knopf lesbar', function (string $platz, string $modus) {
    expect(Waechter::primaryAlsSchrift(Steckplaetze::farben($platz, $modus)))->toBe([]);
})->with(gemeinsamePlaetze());

it('haelt den Logo-Kasten lesbar', function (string $platz, string $modus) {
    expect(Waechter::logoKasten(Steckplaetze::farben($platz, $modus)))->toBe([]);
})->with(gemeinsamePlaetze());

it('haelt die Kategorie-Tokens auf jedem Platz unterscheidbar und erkennbar', function (string $platz, string $modus) {
    expect(Waechter::kategorien(ThemeFarben::wirksam($platz, $modus)))->toBe([]);
})->with([...gemeinsamePlaetze(), 'standard light' => ['standard', 'light'], 'standard dark' => ['standard', 'dark']]);

it('fuehrt in kategorien.css alle zehn Arten mit Flaeche und Rand, hell und dunkel', function (string $modus) {
    $werte = ThemeFarben::kategorien($modus);

    expect($werte)->toHaveCount(30);

    for ($n = 1; $n <= 10; $n++) {
        expect($werte)->toHaveKeys(["kategorie-{$n}", "kategorie-{$n}-flaeche", "kategorie-{$n}-rand"]);
    }
})->with(['light', 'dark']);

it('haelt die Sammeldatei des Pakets passend zum Manifest', function () {
    expect(file_get_contents(dirname(__DIR__, 2).'/themes/alle.css'))->toBe(Steckplaetze::paketSammeldatei());
});

it('traegt jede Schrift, die ein Platz importiert, als Abhaengigkeit des npm-Pakets', function () {
    $paket = json_decode((string) file_get_contents(dirname(__DIR__, 2).'/package.json'), true);
    $importe = [];

    foreach (array_keys(Steckplaetze::paketManifest()) as $platz) {
        $importe = [...$importe, ...ThemeCss::schriftImporte((string) file_get_contents(Steckplaetze::datei($platz)))];
    }

    expect($importe)->not->toBe([])
        ->and(array_diff(array_unique($importe), array_keys($paket['dependencies'] ?? [])))->toBe([]);
});

it('liefert die Themes in der npm-Haelfte aus', function () {
    $paket = json_decode((string) file_get_contents(dirname(__DIR__, 2).'/package.json'), true);

    expect($paket['files'])->toContain('themes')->toContain('kategorien.css')
        ->and($paket['exports'])->toHaveKey('./themes/*')->toHaveKey('./kategorien.css');
});

it('liefert den Datensatz aus Paket und Produkt in der Reihenfolge des CSS', function () {
    $wurzel = sys_get_temp_dir().'/theming-datensatz-'.uniqid();
    mkdir("{$wurzel}/resources/css/themes", 0777, true);
    file_put_contents("{$wurzel}/resources/css/themes/steckplaetze.json", json_encode(['standard' => null, 'lila' => ['name' => 'Lila']]));

    expect(array_keys(ThemeFarben::datensatz($wurzel)))->toBe([
        'standard light', 'standard dark', 'ruhig light', 'ruhig dark', 'warm light', 'warm dark', 'blau light', 'blau dark', 'lila light', 'lila dark',
    ]);

    array_map('unlink', ["{$wurzel}/resources/css/themes/steckplaetze.json"]);
});
