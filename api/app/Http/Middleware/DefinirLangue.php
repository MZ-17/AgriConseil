<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Langue des messages de l'API : en-tête Accept-Language (fr ou en), sinon français. */
class DefinirLangue
{
    public function handle(Request $request, Closure $next): Response
    {
        app()->setLocale($request->getPreferredLanguage(['fr', 'en']) ?? 'fr');

        return $next($request);
    }
}
