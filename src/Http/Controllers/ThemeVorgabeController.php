<?php

namespace Peppermint\Theming\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Peppermint\Theming\Contracts\VorgabeSpeicher;
use Peppermint\Theming\Http\Requests\ThemeVorgabeRequest;

/**
 * Setzt die Vorgabe fuer alle.
 *
 * Das Paket registriert KEINE Route: Wer die Vorgabe setzen darf, ist
 * Autorisierung, und die bleibt im Produkt. Das Produkt haengt den
 * Controller selbst ein, mit seinem Recht:
 *
 *     Route::put('settings/appearance/vorgabe', ThemeVorgabeController::class)
 *         ->middleware('recht:manage system settings')
 *         ->name('appearance.vorgabe');
 *
 * Der Speicher wird je Aufruf aufgeloest, nicht im Konstruktor: Ein
 * Controller lebt unter Octane ueber Anfragen hinweg.
 */
class ThemeVorgabeController
{
    public function __invoke(ThemeVorgabeRequest $request): RedirectResponse
    {
        app(VorgabeSpeicher::class)->schreiben((string) $request->validated('theme'));

        return back();
    }
}
