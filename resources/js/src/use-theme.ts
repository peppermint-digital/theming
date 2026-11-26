import { useCallback, useState } from 'react';

/**
 * Theme-Steckplatz waehlen — getrennt von hell/dunkel.
 *
 * Das Theme steht als `data-theme` auf `<html>`. Der Server setzt es schon
 * beim Ausliefern (Middleware `TeiltTheme` liest den Cookie `theme`), damit
 * nichts aufblitzt. Hier wird es beim Umschalten nur noch gesetzt und gemerkt.
 *
 * `null` heisst: keine eigene Wahl, es gilt die Vorgabe fuer alle. Dann wird
 * der Cookie geloescht — eine gespeicherte Kopie der Vorgabe wuerde sonst
 * eine spaetere Aenderung der Vorgabe ueberstimmen.
 *
 * Der Cookie-Name muss zu `config('theming.cookie')` passen (Vorgabe `theme`).
 */
export const THEME_COOKIE = 'theme';

export function themeAnwenden(schluessel: string): void {
    document.documentElement.dataset.theme = schluessel;
}

export function themeCookieSetzen(wert: string | null, cookie: string = THEME_COOKIE): void {
    const laufzeit = wert === null ? 0 : 365 * 24 * 60 * 60;

    document.cookie = `${cookie}=${wert ?? ''};path=/;max-age=${laufzeit};SameSite=Lax`;
}

export function hatEigeneWahl(cookie: string = THEME_COOKIE): boolean {
    return document.cookie.split('; ').some((teil) => teil.startsWith(`${cookie}=`) && teil.length > cookie.length + 1);
}

export function useThemeWahl(vorgabe: string, gewaehlt: string | null, cookie: string = THEME_COOKIE) {
    const [wahl, setWahl] = useState<string | null>(gewaehlt);

    const waehle = useCallback(
        (neu: string | null) => {
            themeCookieSetzen(neu, cookie);
            themeAnwenden(neu ?? vorgabe);
            setWahl(neu);
        },
        [vorgabe, cookie],
    );

    return { wahl, waehle } as const;
}
