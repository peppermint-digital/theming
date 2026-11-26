<?php

/**
 * Was das Produkt aus dem Paket fuer die Seite braucht: das Theme im
 * ausgelieferten html, die Props der Darstellungs-Seite und den Endpunkt
 * fuer die Vorgabe. Die Routen haengt hier der Test ein — so wie das Produkt.
 */

use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Peppermint\Theming\Contracts\VorgabeSpeicher;
use Peppermint\Theming\Http\Controllers\ThemeVorgabeController;
use Peppermint\Theming\Http\Middleware\TeiltTheme;
use Peppermint\Theming\Http\ThemeEinstellung;
use Peppermint\Theming\Vorgabe\KeineVorgabe;

beforeEach(function () {
    $this->speicher = new class implements VorgabeSpeicher
    {
        public ?string $wert = null;

        public function lesen(): ?string
        {
            return $this->wert;
        }

        public function schreiben(string $steckplatz): void
        {
            $this->wert = $steckplatz;
        }
    };

    app()->instance(VorgabeSpeicher::class, $this->speicher);

    View::addNamespace('probe', __DIR__.'/../fixtures/views');

    Route::middleware(['web', TeiltTheme::class])->group(function () {
        Route::get('/probe', fn () => view('probe::huelle'));
        Route::get('/einstellung', fn (Request $request) => response()->json(ThemeEinstellung::fuer($request, $request->boolean('admin'))));
        Route::put('/vorgabe', ThemeVorgabeController::class);
    });
});

it('liefert das gewaehlte Theme schon im html aus, samt Hintergrund', function () {
    $this->withUnencryptedCookie('theme', 'warm')
        ->get('/probe')
        ->assertOk()
        ->assertSee('data-theme="warm"', false)
        ->assertSee('hell: oklch(1 0 0)', false)
        ->assertSee('dunkel: oklch(0.147 0.004 49.3)', false);
});

it('nimmt ohne eigene Wahl die Vorgabe, mit eigener die Wahl', function () {
    $this->speicher->wert = 'blau';

    $this->get('/probe')->assertSee('data-theme="blau"', false);
    $this->withUnencryptedCookie('theme', 'standard')->get('/probe')->assertSee('data-theme="standard"', false);
});

it('nimmt einen Cookie auf einen unbekannten Platz nicht an, auch keinen mit Sonderzeichen', function (string $cookie) {
    $this->withUnencryptedCookie('theme', $cookie)
        ->get('/probe')
        ->assertSee('data-theme="standard"', false)
        ->assertDontSee('<script>', false);
})->with(['gibtsnicht', '../standard', 'blau"><script>']);

it('verschluesselt den Theme-Cookie nicht — das JavaScript setzt ihn selbst', function () {
    expect(app(EncryptCookies::class)->isDisabled('theme'))->toBeTrue();
});

it('gibt der Darstellungs-Seite alle Plaetze, die Wahl und die Vorgabe', function () {
    $this->speicher->wert = 'ruhig';

    $this->withUnencryptedCookie('theme', 'warm')
        ->get('/einstellung?admin=1')
        ->assertExactJson([
            'waehlbar' => true,
            'verfuegbar' => [
                ['schluessel' => 'standard', 'name' => 'Standard'],
                ['schluessel' => 'ruhig', 'name' => 'Ruhig'],
                ['schluessel' => 'warm', 'name' => 'Warm'],
                ['schluessel' => 'blau', 'name' => 'Blau'],
            ],
            'gewaehlt' => 'warm',
            'vorgabe' => 'ruhig',
            'darfVorgabeSetzen' => true,
        ]);

    $this->withUnencryptedCookie('theme', 'gibtsnicht')
        ->get('/einstellung')
        ->assertJsonPath('gewaehlt', null)
        ->assertJsonPath('darfVorgabeSetzen', false);
});

it('speichert die Vorgabe ueber den Speicher des Produkts', function () {
    $this->withoutMiddleware(ValidateCsrfToken::class)
        ->from('/einstellung')
        ->put('/vorgabe', ['theme' => 'blau'])
        ->assertRedirect('/einstellung')
        ->assertSessionHasNoErrors();

    expect($this->speicher->wert)->toBe('blau');
});

it('lehnt einen leeren Platz als Vorgabe ab', function (string $theme) {
    $this->withoutMiddleware(ValidateCsrfToken::class)
        ->from('/einstellung')
        ->put('/vorgabe', ['theme' => $theme])
        ->assertSessionHasErrors('theme');

    expect($this->speicher->wert)->toBeNull();
})->with(['gibtsnicht', '']);

it('scheitert laut, wenn das Produkt keinen Speicher bindet', function () {
    expect(fn () => (new KeineVorgabe)->schreiben('blau'))->toThrow(LogicException::class)
        ->and((new KeineVorgabe)->lesen())->toBeNull();
});
