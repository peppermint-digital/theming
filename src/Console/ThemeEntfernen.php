<?php

namespace Peppermint\Theming\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Peppermint\Theming\Steckplaetze;

/**
 * Einen Theme-Steckplatz wieder entfernen.
 *
 * Datei, Vergleichswerte und Manifest-Eintrag verschwinden, die Sammeldatei
 * wird neu geschrieben. Wer das Theme gewaehlt hatte, landet danach von
 * selbst auf der Vorgabe bzw. auf `standard` — {@see Steckplaetze::aktiv()}
 * nimmt nur belegte Steckplaetze an. Schriftpakete bleiben in package.json;
 * sie kosten nur Platz im Bau, solange keine Regel sie verwendet.
 *
 * Ein gemeinsamer Platz laesst sich nur im Paket entfernen (`--paket`) —
 * sonst saehe ein Produkt anders aus als die anderen.
 */
class ThemeEntfernen extends Command
{
    protected $signature = 'theme:entfernen
        {steckplatz : der zu entfernende Steckplatz}
        {--paket= : Pfad zu einem Checkout von peppermint/theming — dann wird ein gemeinsamer Platz entfernt}';

    protected $description = 'Einen Theme-Steckplatz entfernen (standard bleibt immer belegt)';

    public function handle(): int
    {
        $steckplatz = (string) $this->argument('steckplatz');
        $paket = $this->option('paket');
        $imPaket = is_string($paket) && $paket !== '';

        if ($steckplatz === Steckplaetze::STANDARD) {
            $this->error('Der Steckplatz standard bleibt immer belegt. Ersetzen geht mit theme:einspielen <preset-code> standard.');

            return self::FAILURE;
        }

        if ($imPaket) {
            if (! is_file("{$paket}/composer.json") || ! str_contains((string) file_get_contents("{$paket}/composer.json"), '"peppermint/theming"')) {
                $this->error("Unter {$paket} liegt kein Checkout von peppermint/theming.");

                return self::FAILURE;
            }

            config(['theming.paket_wurzel' => realpath($paket)]);
            $manifest = Steckplaetze::paketManifest();
        } else {
            $manifest = Steckplaetze::produktManifest();

            if (! array_key_exists($steckplatz, $manifest) && array_key_exists($steckplatz, Steckplaetze::paketManifest())) {
                $this->error("Den Steckplatz „{$steckplatz}“ bringt das Paket peppermint/theming mit; entfernen nur dort (--paket=<checkout>).");

                return self::FAILURE;
            }
        }

        if (! Steckplaetze::gueltigerName($steckplatz) || ! array_key_exists($steckplatz, $manifest)) {
            $this->error("Einen Steckplatz „{$steckplatz}“ gibt es nicht. Vorhanden: ".implode(', ', array_keys(Steckplaetze::belegt())).'.');

            return self::FAILURE;
        }

        unset($manifest[$steckplatz]);

        if ($imPaket) {
            File::delete([Steckplaetze::paketVerzeichnis()."/{$steckplatz}.css", Steckplaetze::paketFixtureVerzeichnis()."/{$steckplatz}.json"]);
            Steckplaetze::paketSpeichern($manifest);
        } else {
            File::delete([Steckplaetze::verzeichnis()."/{$steckplatz}.css", Steckplaetze::fixtureVerzeichnis()."/{$steckplatz}.json"]);
            Steckplaetze::speichern($manifest);
        }

        $this->info("Steckplatz „{$steckplatz}“ ist entfernt. Weiter: npm run build.");

        return self::SUCCESS;
    }
}
