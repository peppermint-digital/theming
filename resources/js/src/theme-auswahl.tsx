import { router } from '@inertiajs/react';
import { hatEigeneWahl, themeAnwenden, THEME_COOKIE, useThemeWahl } from './use-theme';

export type ThemeEintrag = { schluessel: string; name: string };

/**
 * Die Props, die `Peppermint\Theming\Http\ThemeEinstellung::fuer()` liefert —
 * in jedem Produkt dieselbe Form.
 */
export type ThemeEinstellung = {
    waehlbar: boolean;
    verfuegbar: ThemeEintrag[];
    gewaehlt: string | null;
    vorgabe: string;
    darfVorgabeSetzen: boolean;
};

type Option = { wert: string | null; label: string };

const klassen = (...teile: Array<string | false>): string => teile.filter(Boolean).join(' ');

/**
 * Dieselbe Leiste wie hell/dunkel/System (appearance-tabs der Laravel-
 * Starterkits), damit beide Einstellungen gleich aussehen und gleich bedient
 * werden. Nur Token-Klassen — sie folgt dem Theme, das sie auswaehlt.
 *
 * Das Produkt muss `dist` dieses Pakets per `@source` an Tailwind geben,
 * sonst fehlen Klassen, die es selbst nicht benutzt.
 */
function Leiste({
    optionen,
    aktiv,
    onWahl,
    label,
}: {
    optionen: Option[];
    aktiv: string | null;
    onWahl: (wert: string | null) => void;
    label: string;
}) {
    return (
        <div role="radiogroup" aria-label={label} className="inline-flex flex-wrap gap-1 rounded-lg bg-muted p-1">
            {optionen.map(({ wert, label: text }) => (
                <button
                    key={wert ?? 'vorgabe'}
                    type="button"
                    role="radio"
                    aria-checked={aktiv === wert}
                    onClick={() => onWahl(wert)}
                    className={klassen(
                        'flex items-center rounded-md px-3.5 py-1.5 text-sm transition-colors',
                        aktiv === wert
                            ? 'bg-background text-foreground shadow-xs dark:bg-input/30'
                            : 'text-muted-foreground hover:bg-muted/60 hover:text-foreground',
                    )}
                >
                    {text}
                </button>
            ))}
        </div>
    );
}

/**
 * Die eigene Wahl — gilt in diesem Browser (Cookie, wie hell/dunkel).
 */
export function ThemeAuswahl({
    theme,
    label = 'Theme',
    vorgabeLabel = (name: string) => `Vorgabe (${name})`,
    cookie = THEME_COOKIE,
}: {
    theme: ThemeEinstellung;
    label?: string;
    vorgabeLabel?: (name: string) => string;
    cookie?: string;
}) {
    const { wahl, waehle } = useThemeWahl(theme.vorgabe, theme.gewaehlt, cookie);
    const vorgabeName = theme.verfuegbar.find((eintrag) => eintrag.schluessel === theme.vorgabe)?.name ?? theme.vorgabe;

    const optionen: Option[] = [
        { wert: null, label: vorgabeLabel(vorgabeName) },
        ...theme.verfuegbar.map((eintrag) => ({
            wert: eintrag.schluessel,
            label: eintrag.name,
        })),
    ];

    return <Leiste label={label} optionen={optionen} aktiv={wahl} onWahl={waehle} />;
}

/**
 * Die Vorgabe fuer alle, die nichts selbst gewaehlt haben. Wer sie sehen
 * darf, entscheidet das Produkt (`theme.darfVorgabeSetzen`); der Server
 * prueft das an seiner Route noch einmal. `url` ist die Adresse dieser Route
 * im Produkt (Manager: route('appearance.vorgabe'), AI Brain: Wayfinder).
 */
export function ThemeVorgabe({
    theme,
    url,
    label = 'Vorgabe für alle',
    cookie = THEME_COOKIE,
}: {
    theme: ThemeEinstellung;
    url: string;
    label?: string;
    cookie?: string;
}) {
    const optionen: Option[] = theme.verfuegbar.map((eintrag) => ({
        wert: eintrag.schluessel,
        label: eintrag.name,
    }));

    const setzen = (wert: string | null) => {
        if (wert === null || wert === theme.vorgabe) {
            return;
        }

        router.put(
            url,
            { theme: wert },
            {
                preserveScroll: true,
                onSuccess: () => {
                    // Wer selbst nichts gewaehlt hat, sieht die neue Vorgabe sofort.
                    if (!hatEigeneWahl(cookie)) {
                        themeAnwenden(wert);
                    }
                },
            },
        );
    };

    return <Leiste label={label} optionen={optionen} aktiv={theme.vorgabe} onWahl={setzen} />;
}
