<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Session;

class GuestFront
{
    /**
     * Handle an incoming request.
     *
     * Sets the application locale from session or fallback.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        $locale = Session::get('applocale', Config::get('app.fallback_locale'));
        App::setLocale($locale);

        return $next($request);
    }
}
