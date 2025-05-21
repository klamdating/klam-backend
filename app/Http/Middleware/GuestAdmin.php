<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;

class GuestAdmin
{
    /**
     * Handle an incoming request.
     *
     * Redirect authenticated admin users away from guest-only routes.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        if (Auth::check() && Auth::user()->role_id === 1) {
            return Redirect::route('admin.dashboard');
        }

        return $next($request);
    }
}
