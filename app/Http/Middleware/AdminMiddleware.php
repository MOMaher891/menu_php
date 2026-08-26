<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::check()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Unauthorized.'], 403);
            }
            return redirect()->route('admin.login')->withErrors([
                'email' => __('Please log in to access staff panel.')
            ]);
        }

        $user = Auth::user();
        $allowedRoles = ['admin', 'manager', 'cashier', 'kitchen', 'captain'];

        if (!in_array($user->role, $allowedRoles)) {
            Auth::logout();
            return redirect()->route('admin.login')->withErrors([
                'email' => __('Your account role is not authorized.')
            ]);
        }

        // Kitchen Chef Role Restriction: automatically redirect to kitchen display (except for AJAX/JSON requests)
        if ($user->role === 'kitchen' && !$request->routeIs('admin.kitchen.*') && !$request->routeIs('admin.logout') && !$request->expectsJson()) {
            return redirect()->route('admin.kitchen.index');
        }

        return $next($request);
    }
}
