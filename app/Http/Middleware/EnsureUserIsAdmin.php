<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsAdmin
{
    /**
     * Intercepts every request to `/admin/*` routes before the controller runs.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // 1. Check if the user is logged in AND their `user_role` column in PostgreSQL equals 'admin'
        if (! Auth::check() || Auth::user()->user_role !== 'admin') {
            // 2. Block students or guests with a 403 Forbidden error page
            abort(403, 'Unauthorized. Admin access only.');
        }

        // 3. User is a verified admin — allow the request to continue to the controller
        return $next($request);
    }
}