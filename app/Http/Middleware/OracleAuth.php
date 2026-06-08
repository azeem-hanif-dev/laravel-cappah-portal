<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Services\AuthService;

class OracleAuth
{
    /**
     * Handle an incoming request.
     * Redirects to login if user is not authenticated.
     */
    public function handle(Request $request, Closure $next)
    {
        if (!AuthService::check()) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['error' => 'Unauthenticated.'], 401);
            }
            return redirect()->route('login')->with('error', 'Please login to continue.');
        }

        return $next($request);
    }
}
