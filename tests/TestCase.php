<?php

namespace Peppermint\Theming\Tests;

use Illuminate\Support\Facades\File;
use Orchestra\Testbench\TestCase as Orchestra;
use Peppermint\Theming\ThemingServiceProvider;

/**
 * Jeder Test bekommt ein eigenes Produktverzeichnis im Temp-Ordner mit einem
 * `standard` (Kopie des Manager-Standards, tests/fixtures/standard.css) —
 * die echten Theme-Dateien des Pakets werden nur gelesen. Wer ins Paket
 * schreiben will, legt sich mit {@see self::paketKopie()} einen Checkout an.
 */
abstract class TestCase extends Orchestra
{
    protected string $produkt;

    protected function setUp(): void
    {
        parent::setUp();

        $this->produkt = sys_get_temp_dir().'/theming-produkt-'.uniqid();
        File::ensureDirectoryExists("{$this->produkt}/themes");
        File::copy(__DIR__.'/fixtures/standard.css', "{$this->produkt}/themes/standard.css");
        File::put("{$this->produkt}/themes/steckplaetze.json", json_encode(['standard' => ['name' => 'Standard', 'preset' => null]]));

        config([
            'theming.verzeichnis' => "{$this->produkt}/themes",
            'theming.fixtures' => "{$this->produkt}/fixtures",
            'theming.eigene_tokens' => "{$this->produkt}/app.css",
        ]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->produkt);

        parent::tearDown();
    }

    protected function defineEnvironment($app): void
    {
        // Die web-Gruppe verschluesselt Cookies und braucht dafuer einen Schluessel.
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('t', 32)));
    }

    protected function getPackageProviders($app): array
    {
        return [ThemingServiceProvider::class];
    }

    /**
     * Ein Checkout des Pakets zum Hineinschreiben: composer.json,
     * package.json und die gemeinsamen Themes, wie sie heute sind.
     */
    protected function paketKopie(): string
    {
        $kopie = "{$this->produkt}/paket";
        $wurzel = dirname(__DIR__);

        File::ensureDirectoryExists($kopie);
        File::copy("{$wurzel}/composer.json", "{$kopie}/composer.json");
        File::copy("{$wurzel}/package.json", "{$kopie}/package.json");
        File::copyDirectory("{$wurzel}/themes", "{$kopie}/themes");
        File::copyDirectory("{$wurzel}/fixtures", "{$kopie}/fixtures");

        return $kopie;
    }
}
