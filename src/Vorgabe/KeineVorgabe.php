<?php

namespace Peppermint\Theming\Vorgabe;

use LogicException;
use Peppermint\Theming\Contracts\VorgabeSpeicher;

/**
 * Rueckfall, solange das Produkt keinen {@see VorgabeSpeicher} bindet.
 *
 * Lesen: keine Vorgabe, also `standard`. Schreiben: scheitert laut — eine
 * Vorgabe, die man setzt und die danach nicht gilt, waere ein stiller
 * Ausfall.
 */
final class KeineVorgabe implements VorgabeSpeicher
{
    public function lesen(): ?string
    {
        return null;
    }

    public function schreiben(string $steckplatz): void
    {
        throw new LogicException('Dieses Produkt bindet keinen Peppermint\\Theming\\Contracts\\VorgabeSpeicher — die Vorgabe fuer alle kann hier nicht gespeichert werden.');
    }
}
