<?php

namespace Lasabro\Core\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Lasabro\Core\Models\Language;

/** Locale precedence: user preference -> Accept-Language -> default language. */
class SetLocale
{
    public function handle(Request $request, Closure $next)
    {
        $active = Language::where('is_active', true)->pluck('code')->all();
        $code = $request->user()?->language?->code
            ?? $request->getPreferredLanguage($active)
            ?? config('ops.default_language');
        app()->setLocale(in_array($code, $active, true) ? $code : config('ops.default_language'));

        return $next($request);
    }
}
