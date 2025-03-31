<?php

namespace App\Http\Middleware;

use Closure;
use Auth;

class CheckPermission
{
    public function handle($request, Closure $next, $permission)
    {
        $user = Auth::user();

        // if role is admin
        if ($user->role_id == 2) {
            return $next($request);
        }

        if ($user && $user->hasPermission($permission)) {
            return $next($request);
        }

        return abort(403); // Or redirect, return a custom response, etc.
    }
}
