# peppermint/theming · @peppermint-digital/theming

Theme-Steckplätze für Laravel + Inertia/React + shadcn (Tailwind v4), in jedem Produkt gleich.

- **`standard`** gehört dem Produkt: sein heutiges Aussehen, auf `:root`/`.dark`, gilt immer mit.
- **Gemeinsame Themes** (Ruhig, Warm, Blau) kommen aus diesem Paket und sehen in jedem Produkt gleich aus.
- **Wahl je Person** (Cookie `theme`, Einstellungen › Darstellung), sonst **Vorgabe vom Admin**, sonst `standard`.
- **shadcn-Presets per Befehl**: `php artisan theme:einspielen <preset-code> <steckplatz>` — nur Farben, Radius, Schrift; läuft gegen eine Wegwerfkopie, nie gegen die `app.css`.
- **Kategorie-Tokens** `--kategorie-1..10` (+ `-flaeche`, `-rand`) für die Symbolfarben der Arten.
- **Wächter** für die Tests jedes Produkts: Kontrast von primary als Schrift, Logo-Kasten, Kategorien, Treue zum Preset.

Herkunft: Manager #10236/#10272, ins Paket gezogen mit #10305.

## Einbinden

Ein Repository, zwei Hälften — beide im selben Zug auf dieselbe Fassung heben.

```bash
composer require peppermint/theming:dev-main
npm install --allow-git=all github:peppermint-digital/theming
```

### PHP (Produkt)

1. **Vorgabe-Speicher binden** (Autorisierung und Speicher bleiben im Produkt):

    ```php
    $this->app->bind(VorgabeSpeicher::class, fn () => new class implements VorgabeSpeicher {
        public function lesen(): ?string { return AppSetting::get('theme_vorgabe'); }
        public function schreiben(string $steckplatz): void { AppSetting::set('theme_vorgabe', $steckplatz); }
    });
    ```

2. **Middleware** `Peppermint\Theming\Http\Middleware\TeiltTheme` in die `web`-Gruppe. Sie teilt `$theme` und `$themeHintergrund` mit der Blade-Hülle:

    ```blade
    <html data-theme="{{ $theme ?? 'standard' }}" …>
    <style>
        html { background-color: {{ $themeHintergrund['hell'] ?? 'oklch(1 0 0)' }}; }
        html.dark { background-color: {{ $themeHintergrund['dunkel'] ?? 'oklch(0.145 0 0)' }}; }
    </style>
    ```

3. **Darstellungs-Seite**: Props aus `ThemeEinstellung::fuer($request, $darfVorgabeSetzen)`.

4. **Route für die Vorgabe** — mit dem Recht des Produkts:

    ```php
    Route::put('settings/appearance/vorgabe', ThemeVorgabeController::class)
        ->middleware('recht:manage system settings')
        ->name('appearance.vorgabe');
    ```

Der Cookie `theme` wird vom Dienstanbieter aus der Verschlüsselung genommen.

### CSS (Produkt)

```css
@import '@peppermint-digital/theming/kategorien.css'; /* vor den eigenen Tokens */
@import './themes/alle.css';                           /* erzeugt: standard, gemeinsame, eigene */
@source '../../node_modules/@peppermint-digital/theming/dist';

@theme inline {
    --font-sans: var(--schrift-sans);
    --font-heading: var(--schrift-ueberschrift);
}
```

`resources/css/themes/standard.css` setzt auf `:root` die Variablen `--schrift-sans` und `--schrift-ueberschrift`.

#### Radius-Skala — bewusste Abweichung je Produkt

Ein Preset bringt nur `--radius`; die Stufen rechnet das Produkt in `@theme` daraus. Welche Faktoren, entscheidet das Produkt — denn sein `standard` muss sein heutiges Aussehen behalten:

| Produkt | sm | md | lg | xl | 2xl | 3xl | 4xl | Grund |
|---|---|---|---|---|---|---|---|---|
| Manager | 0.6 | 0.8 | 1 | 1.4 | 1.8 | 2.2 | 2.6 | shadcn-Skala (#10236, dort sichtbar mit eingeführt) |
| AI Brain | 0.6 | 0.8 | 1 | 1.2 | 1.6 | 2.4 | 3.2 | bei `--radius: 0.625rem` pixelgleich zu vorher (6/8/10 px, Tailwind-Vorgaben 12/16/24/32 px) — Bastian 26.11.2026: „Wir behalten aber unser Design“ |

Die gemeinsamen Themes sehen deshalb in beiden Produkten bei Farben und Schrift gleich aus, bei den großen Rundungen (`xl`..`4xl`) um wenige Pixel verschieden. Das ist Absicht, kein Fehler.

### React (Produkt)

```tsx
import { ThemeAuswahl, ThemeVorgabe, type ThemeEinstellung } from '@peppermint-digital/theming';

{theme.waehlbar && <ThemeAuswahl theme={theme} />}
{theme.waehlbar && theme.darfVorgabeSetzen && <ThemeVorgabe theme={theme} url={vorgabeUrl} />}
```

### Wächter (Tests des Produkts)

```php
use Peppermint\Theming\Testing\ThemeFarben;
use Peppermint\Theming\Testing\Waechter;

it('haelt primary als Schrift lesbar', function (string $platz, string $modus) {
    ThemeFarben::nurBelegt($platz);
    expect(Waechter::primaryAlsSchrift(ThemeFarben::wirksam($platz, $modus)))->toBe([]);
})->with(ThemeFarben::datensatz());
```

## Steckplätze verwalten

| Befehl | Wirkung |
|---|---|
| `theme:einspielen <code> <platz> --name=…` | eigener Platz des Produkts (oder `standard`) |
| `theme:einspielen <code> <platz> --paket=<checkout>` | gemeinsamer Platz, in einen Checkout dieses Pakets |
| `theme:entfernen <platz> [--paket=<checkout>]` | Platz entfernen (`standard` nie) |

Ein gemeinsamer Platz lässt sich im Produkt weder überschreiben noch entfernen — sonst sähe ein Produkt anders aus als die anderen.

## Entwicklung

```bash
composer install && vendor/bin/pest
npm install && npm test && npm run typecheck
```
