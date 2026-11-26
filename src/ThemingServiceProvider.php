<?php

namespace Peppermint\Theming;

use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Support\ServiceProvider;
use Peppermint\Theming\Console\ThemeEinspielen;
use Peppermint\Theming\Console\ThemeEntfernen;
use Peppermint\Theming\Contracts\VorgabeSpeicher;
use Peppermint\Theming\Vorgabe\KeineVorgabe;

/**
 * Was jedes Produkt sonst selbst schreiben wuerde: Konfiguration, Befehle,
 * Rueckfall fuer den Vorgabe-Speicher und den unverschluesselten Cookie.
 *
 * Bleibt im Produkt: die Bindung von {@see VorgabeSpeicher}, die Route fuer
 * die Vorgabe (mit seinem Recht), die Middleware in der web-Gruppe und die
 * Seite Einstellungen > Darstellung.
 */
class ThemingServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/theming.php', 'theming');

        // bind statt singleton: unter Octane lebte ein Singleton ueber alle
        // Anfragen. Das Produkt ueberschreibt die Bindung.
        if (! $this->app->bound(VorgabeSpeicher::class)) {
            $this->app->bind(VorgabeSpeicher::class, KeineVorgabe::class);
        }
    }

    public function boot(): void
    {
        $this->publishes([__DIR__.'/../config/theming.php' => config_path('theming.php')], 'theming-config');

        /*
         * Den Cookie setzt das JavaScript beim Umschalten selbst — Laravel
         * koennte ihn verschluesselt nicht lesen. `except()` haengt an eine
         * statische Liste; das passiert einmal beim Hochfahren, nicht je
         * Anfrage, und waechst damit auch unter Octane nicht.
         */
        EncryptCookies::except([Steckplaetze::cookie()]);

        if ($this->app->runningInConsole()) {
            $this->commands([ThemeEinspielen::class, ThemeEntfernen::class]);
        }
    }
}
