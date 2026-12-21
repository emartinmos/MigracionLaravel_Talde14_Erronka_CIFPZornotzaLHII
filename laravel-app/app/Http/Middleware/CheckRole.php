<?php

namespace App\Http\Middleware;

use App\Models\Langilea;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        /** @var Langilea|null $user */
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        $user->loadMissing('rola');
        $currentRole = $user->rolaIzena();

        foreach ($roles as $allowed) {
            if (strcasecmp($currentRole, trim($allowed)) === 0) {
                return $next($request);
            }
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Ez duzu baimenik ekintza hau burutzeko.'], 403);
        }

        abort(403, 'Ez duzu baimenik orri honetara sartzeko.');
    }
}
