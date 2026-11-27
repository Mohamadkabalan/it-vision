<?php

namespace App\Http\Middleware;

use Carbon\Carbon;
use Closure;
use Illuminate\Support\Facades\Session;

class Localization
{
    /** Locales that have translation files in resources/lang. */
    public const SUPPORTED = ['en', 'ar'];

    /**
     * Apply the locale saved in the session, if it is a supported one.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        $locale = Session::get('locale');

        if (is_string($locale) && in_array($locale, self::SUPPORTED, true)) {
            app()->setLocale($locale);
        }

        Carbon::setLocale(app()->getLocale());

        return $next($request);
    }
}
