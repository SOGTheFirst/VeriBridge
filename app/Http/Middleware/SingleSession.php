<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class SingleSession
{
    /**
     * Handle an incoming request.
     * 
     * Ensures only one active session per user when single_session setting is enabled.
     */
    public function handle(Request $request, Closure $next, string $guard = 'user'): Response
    {
        // Only enforce if single_session setting is enabled
        if (!main('single_session')) {
            return $next($request);
        }

        $user = Auth::guard($guard)->user();
        
        if (!$user) {
            return $next($request);
        }

        $currentSessionId = session()->getId();
        
        // Get the user's stored session ID
        $userSessionId = $user->session_id ?? null;

        // If user has a different session ID stored, this is a new session
        if ($userSessionId && $userSessionId !== $currentSessionId) {
            // Log out this session as another session exists
            Auth::guard($guard)->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route($guard . '.login')
                ->with('error', 'You have been logged out because you logged in from another device.');
        }

        // Store current session ID if not already stored
        if (!$userSessionId || $userSessionId !== $currentSessionId) {
            $user->update(['session_id' => $currentSessionId]);
        }

        return $next($request);
    }
}
