<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Services\AuthService;
use App\Services\OracleService;

class OracleRBAC
{
    /**
     * Handle an incoming request.
     * Checks if current user has permission to access the route.
     */
    public function handle(Request $request, Closure $next)
    {
        if (!AuthService::check()) {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'Unauthenticated.'], 401);
            }
            return redirect()->route('login');
        }

        $userId = AuthService::userId();
        if (!$userId) {
            return redirect()->route('login');
        }

        // Get the current route path to check against PORTAL_ROUTES
        $currentPath = '.' . $request->path();
        // Also check just the path without leading dot
        $routeAddress = './' . ltrim($request->path(), '/');

        $oracle = OracleService::instance();

        $sql = "SELECT COUNT(ROUTE_ADDRESS) AS ALLOW
                FROM USERS_ROLES UR
                JOIN PORTAL_ROUTES PR ON PR.ROUTE_ID = UR.ROUTE_ID
                WHERE UR.USER_ID = :uid
                  AND UR.ROLE_STATUS = 'ALLOW'
                  AND PR.ROUTE_STATUS = 'NOT_BLOCK'
                  AND (PR.ROUTE_ADDRESS = :addr1 OR PR.ROUTE_ADDRESS = :addr2 OR PR.ROUTE_ADDRESS = :addr3)";

        // Try multiple formats matching legacy patterns
        $pathVariants = [
            './' . $request->path(),
            './' . $request->path() . '.php',
            '.' . $request->path(),
        ];

        // Build dynamic SQL
        $orConditions = [];
        $binds = [':uid' => $userId];
        foreach ($pathVariants as $i => $variant) {
            $bindKey = ':addr' . $i;
            $orConditions[] = "PR.ROUTE_ADDRESS = {$bindKey}";
            $binds[$bindKey] = $variant;
        }

        $sql = "SELECT COUNT(ROUTE_ADDRESS) AS ALLOW
                FROM USERS_ROLES UR
                JOIN PORTAL_ROUTES PR ON PR.ROUTE_ID = UR.ROUTE_ID
                WHERE UR.USER_ID = :uid
                  AND UR.ROLE_STATUS = 'ALLOW'
                  AND PR.ROUTE_STATUS = 'NOT_BLOCK'
                  AND (" . implode(' OR ', $orConditions) . ")";

        $result = $oracle->selectOne($sql, $binds);

        $allowed = ($result && (int)($result['allow'] ?? 0) > 0);

        if (!$allowed) {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'Access denied.'], 403);
            }
            return response()->view('errors.405', [], 403);
        }

        return $next($request);
    }
}
