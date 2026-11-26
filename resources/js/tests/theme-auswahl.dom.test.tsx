// @vitest-environment jsdom
import { cleanup, fireEvent, render, screen } from '@testing-library/react';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { ThemeAuswahl, ThemeVorgabe, type ThemeEinstellung } from '../src/theme-auswahl';
import { hatEigeneWahl } from '../src/use-theme';

/**
 * Inertia wird ersetzt, nicht gestartet: Die Vorgabe ruft nur `router.put`,
 * und was der Server antwortet, spielt der Test ueber `onSuccess` nach.
 */
const put = vi.fn();

vi.mock('@inertiajs/react', () => ({
    router: { put: (...argumente: unknown[]) => put(...argumente) },
}));

const THEME: ThemeEinstellung = {
    waehlbar: true,
    verfuegbar: [
        { schluessel: 'standard', name: 'Standard' },
        { schluessel: 'ruhig', name: 'Ruhig' },
        { schluessel: 'blau', name: 'Blau' },
    ],
    gewaehlt: null,
    vorgabe: 'ruhig',
    darfVorgabeSetzen: true,
};

const cookieLoeschen = () => {
    document.cookie = 'theme=;path=/;max-age=0';
};

beforeEach(() => {
    cookieLoeschen();
    document.documentElement.dataset.theme = 'ruhig';
    put.mockReset();
});

afterEach(() => {
    cleanup();
    cookieLoeschen();
});

describe('ThemeAuswahl', () => {
    it('bietet die Vorgabe und jeden Platz an, die Vorgabe mit ihrem Namen', () => {
        render(<ThemeAuswahl theme={THEME} />);

        const knoepfe = screen.getAllByRole('radio').map((knopf) => knopf.textContent);

        expect(knoepfe).toEqual(['Vorgabe (Ruhig)', 'Standard', 'Ruhig', 'Blau']);
        expect(screen.getByRole('radio', { name: 'Vorgabe (Ruhig)' }).getAttribute('aria-checked')).toBe('true');
    });

    it('setzt beim Waehlen data-theme und den Cookie, und loescht ihn bei „Vorgabe"', () => {
        render(<ThemeAuswahl theme={THEME} />);

        fireEvent.click(screen.getByRole('radio', { name: 'Blau' }));

        expect(document.documentElement.dataset.theme).toBe('blau');
        expect(document.cookie).toContain('theme=blau');
        expect(hatEigeneWahl()).toBe(true);
        expect(screen.getByRole('radio', { name: 'Blau' }).getAttribute('aria-checked')).toBe('true');

        fireEvent.click(screen.getByRole('radio', { name: 'Vorgabe (Ruhig)' }));

        expect(document.documentElement.dataset.theme).toBe('ruhig');
        expect(hatEigeneWahl()).toBe(false);
    });

    it('nimmt die Worte des Produkts', () => {
        render(<ThemeAuswahl theme={THEME} label="Theme" vorgabeLabel={(name) => `Default (${name})`} />);

        expect(screen.getByRole('radiogroup', { name: 'Theme' })).toBeTruthy();
        expect(screen.getByRole('radio', { name: 'Default (Ruhig)' })).toBeTruthy();
    });
});

describe('ThemeVorgabe', () => {
    it('schickt die neue Vorgabe an die Adresse des Produkts und zeigt sie, wer nichts gewaehlt hat', () => {
        render(<ThemeVorgabe theme={THEME} url="/settings/appearance/vorgabe" />);

        fireEvent.click(screen.getByRole('radio', { name: 'Blau' }));

        expect(put).toHaveBeenCalledTimes(1);
        const [url, daten, optionen] = put.mock.calls[0] as [string, unknown, { onSuccess: () => void; preserveScroll: boolean }];

        expect(url).toBe('/settings/appearance/vorgabe');
        expect(daten).toEqual({ theme: 'blau' });
        expect(optionen.preserveScroll).toBe(true);

        optionen.onSuccess();
        expect(document.documentElement.dataset.theme).toBe('blau');
    });

    it('laesst die eigene Wahl stehen, wenn sich die Vorgabe aendert', () => {
        document.cookie = 'theme=standard;path=/';
        document.documentElement.dataset.theme = 'standard';
        render(<ThemeVorgabe theme={THEME} url="/vorgabe" />);

        fireEvent.click(screen.getByRole('radio', { name: 'Blau' }));
        (put.mock.calls[0]![2] as { onSuccess: () => void }).onSuccess();

        expect(document.documentElement.dataset.theme).toBe('standard');
    });

    it('schickt nichts, wenn die aktuelle Vorgabe noch einmal gewaehlt wird', () => {
        render(<ThemeVorgabe theme={THEME} url="/vorgabe" />);

        fireEvent.click(screen.getByRole('radio', { name: 'Ruhig' }));

        expect(put).not.toHaveBeenCalled();
    });
});
