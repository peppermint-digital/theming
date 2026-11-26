<?php

use Peppermint\Theming\Kontrast;
use Peppermint\Theming\ThemeCss;

it('rechnet Weiss auf Schwarz zu 21:1 und Gleiches zu 1:1', function () {
    expect(Kontrast::verhaeltnis('oklch(1 0 0)', 'oklch(0 0 0)'))->toEqualWithDelta(21.0, 0.01)
        ->and(Kontrast::verhaeltnis('oklch(0.5 0.1 200)', 'oklch(0.5 0.1 200)'))->toEqualWithDelta(1.0, 0.0001);
});

it('trifft die im Manager gemessenen Werte', function () {
    // Logo-Kasten, Registerwert dunkel gegen die Seitenleiste (Manager #10236).
    expect(Kontrast::verhaeltnis('oklch(0.488 0.243 264.376)', 'oklch(0.205 0 0)'))->toEqualWithDelta(2.63, 0.01);
});

it('lehnt einen Wert ab, der kein oklch ist', function () {
    expect(fn () => Kontrast::oklch('#ffffff'))->toThrow(InvalidArgumentException::class);
});

it('liest einen Block, ohne sich von Kommentaren oder aehnlichen Selektoren taeuschen zu lassen', function () {
    $css = <<<'CSS'
        /* --primary: oklch(0 0 0); kein Wert */
        [data-theme='x']:root {
            --primary: oklch(0.1 0 0);
        }
        :root {
            --primary: oklch(0.2 0 0);
        }
        .dark * {
            --primary: oklch(0.3 0 0);
        }
        .dark {
            --primary: oklch(0.4 0 0);
        }
        CSS;

    expect(ThemeCss::block($css, ':root'))->toBe(['primary' => 'oklch(0.2 0 0)'])
        ->and(ThemeCss::block($css, '.dark'))->toBe(['primary' => 'oklch(0.4 0 0)'])
        ->and(ThemeCss::block($css, '.gibtsnicht'))->toBeNull();
});
