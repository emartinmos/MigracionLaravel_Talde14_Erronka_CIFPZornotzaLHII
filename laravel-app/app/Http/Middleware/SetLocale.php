<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->session()->get('locale', config('app.locale', 'eu'));
        if (in_array($locale, ['eu', 'es'], true)) {
            app()->setLocale($locale);
        }

        return $next($request);
    }
}
