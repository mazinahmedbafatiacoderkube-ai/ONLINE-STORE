<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || $user->role !== 'admin') {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'Admin access required'], 403);
            }

            return redirect()
                ->route('dashboard')
                ->withErrors(['access' => 'Admin access is required for that page.']);
        }

        return $next($request);
    }
}
