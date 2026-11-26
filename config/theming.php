<?php

/*
 * Theme-Steckplaetze (peppermint/theming).
 *
 * Ein Produkt fuehrt seinen Steckplatz `standard` (= sein heutiges Aussehen)
 * und optional eigene; die gemeinsamen Themes (Ruhig, Warm, Blau …) kommen
 * aus dem Paket und sehen in jedem Produkt gleich aus.
 */
return [

    /*
     * Wo die Steckplaetze DES PRODUKTS liegen: standard.css, eigene Plaetze,
     * steckplaetze.json und die erzeugte Sammeldatei alle.css.
     * null = resource_path('css/themes').
     */
    'verzeichnis' => null,

    /*
     * Vergleichswerte (das, was shadcn geliefert hat) fuer die Waechter-Tests
     * des Produkts. null = base_path('tests/fixtures/themes').
     */
    'fixtures' => null,

    /*
     * Die CSS-Datei des Produkts mit seinen eigenen Tokens (success, warning,
     * grade-* …). Die Waechter messen sie gegen jeden Steckplatz.
     * null = resource_path('css/app.css').
     */
    'eigene_tokens' => null,

    /*
     * Cookie der eigenen Wahl. Unverschluesselt — das JavaScript setzt ihn
     * beim Umschalten selbst; der Dienstanbieter nimmt ihn aus EncryptCookies.
     */
    'cookie' => 'theme',

    /*
     * Version der shadcn-CLI fuer theme:einspielen.
     */
    'shadcn' => '4.23.0',

];
