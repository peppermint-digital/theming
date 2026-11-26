<?php

namespace Peppermint\Theming\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Peppermint\Theming\Steckplaetze;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gibt der Blade-Huelle das aktive Theme mit: `$theme` fuer
 * `<html data-theme="…">` und `$themeHintergrund` (hell/dunkel) fuer den
 * Inline-Stil im Kopf.
 *
 * Das Theme steht damit schon im ausgelieferten `<html>`, nicht erst nach dem
 * JavaScript — sonst blitzte bei jedem Aufruf kurz das Standard-Theme auf.
 * Gehoert in die `web`-Gruppe, neben das Gegenstueck fuer hell/dunkel.
 */
class TeiltTheme
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $gewaehlt = $request->cookie(Steckplaetze::cookie());
        $theme = Steckplaetze::aktiv(is_string($gewaehlt) ? $gewaehlt : null);

        View::share('theme', $theme);
        View::share('themeHintergrund', Steckplaetze::hintergrund($theme));

        return $next($request);
    }
}
