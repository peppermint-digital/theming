<?php

namespace Peppermint\Theming\Contracts;

use Peppermint\Theming\Vorgabe\KeineVorgabe;

/**
 * Wo die Vorgabe fuer alle liegt — das Theme fuer jeden, der nichts selbst
 * gewaehlt hat.
 *
 * Eine Schnittstelle, weil jedes Produkt seine Systemeinstellungen anders
 * fuehrt (Manager: `AppSetting`, AI Brain: `SystemSetting`). Das Produkt
 * bindet seine Umsetzung im eigenen Dienstanbieter:
 *
 *     $this->app->bind(VorgabeSpeicher::class, AppSettingVorgabe::class);
 *
 * Ohne Bindung gilt {@see KeineVorgabe}: lesen
 * liefert nichts (also `standard`), schreiben scheitert laut. Ein Produkt,
 * das die Vorgabe-Leiste zeigt, MUSS deshalb binden — der Fehler kommt beim
 * ersten Speichern, nicht still.
 *
 * Nicht als Singleton binden, wenn die Umsetzung Zustand haelt: unter Octane
 * lebt ein Singleton ueber alle Anfragen.
 */
interface VorgabeSpeicher
{
    /**
     * Der gespeicherte Steckplatz-Name, oder null, wenn keiner gesetzt ist.
     * Ob der Platz belegt ist, prueft der Aufrufer.
     */
    public function lesen(): ?string;

    public function schreiben(string $steckplatz): void;
}
