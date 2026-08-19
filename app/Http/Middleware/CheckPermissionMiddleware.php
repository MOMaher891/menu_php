<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPermissionMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        if (!auth()->check()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => __('Unauthorized.')], 401);
            }
            return redirect()->route('admin.login')->withErrors([
                'email' => __('Please log in to access staff panel.')
            ]);
        }

        if (!auth()->user()->hasPermission($permission)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => __('Forbidden.')], 403);
            }
            abort(403, __('Unauthorized action.'));
        }

        return $next($request);
    }
}
