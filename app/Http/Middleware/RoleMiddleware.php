<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    // public function handle(Request $request, Closure $next): Response
   public function handle(Request $request, Closure $next, string ...$roles): Response
{
    $user = $request->user();
// dd($request->user());
    // dd($user->role, $role);

    if (!$user) {
        return response()->json([
            'message' => 'Unauthenticated'
        ], 401);
    }

    $allowedRoles = array_map('strtolower', $roles);

    if (!in_array(strtolower($user->role), $allowedRoles)) {
        return response()->json([
            'message' => 'Unauthorized'
        ], 403);
    }

    return $next($request);
}
}
