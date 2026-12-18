<?php

namespace Lasabro\Core\Support\Navigation;

/** Server-side checks for every navigation value that comes from a person or a plugin (R-01, X-03). None of these throws. */
final class Safe
{
    /** An in-app path: no scheme or host, no traversal, no query or fragment, never an API or sign-in address. */
    public static function route(string $v): bool
    {
        return strlen($v) <= Limits::ROUTE_MAX
            && preg_match('#^/(?!/)[A-Za-z0-9._~\-/]*\z#', $v) === 1
            && ! in_array('..', explode('/', $v), true)
            && preg_match('#^/(api|storage|sanctum|broadcasting|up)(/|\z)#', $v) !== 1
            && $v !== '/login';
    }

    /** An absolute https address without credentials. */
    public static function externalUrl(string $v): bool
    {
        // preg_match() returns false on invalid UTF-8, so only an explicit 0 passes.
        if (mb_strlen($v) > Limits::URL_MAX || preg_match('/[\s\p{C}]/u', $v) !== 0) {
            return false;
        }
        $p = parse_url($v);

        return is_array($p)
            && ($p['scheme'] ?? null) === 'https'
            && ($p['host'] ?? '') !== ''
            && ! isset($p['user'])
            && ! isset($p['pass']);
    }

    /** The shape of a Tabler icon name; whether the web knows the icon is the web's concern. */
    public static function icon(string $v): bool
    {
        return preg_match('/^Icon[A-Za-z0-9]{1,56}\z/', $v) === 1;
    }

    /** Checked after trimming: callers must store the trimmed text. */
    public static function label(string $v): bool
    {
        return self::text($v, Limits::LABEL_MAX);
    }

    /** One line of text of 1 to $max characters without control or invisible format characters. */
    public static function text(string $v, int $max): bool
    {
        $t = trim($v);
        $length = mb_strlen($t);

        return $length >= 1 && $length <= $max && preg_match('/\p{C}/u', $t) === 0;
    }

    /** A menu code such as `people.employees`. */
    public static function code(string $v): bool
    {
        return strlen($v) <= 80 && preg_match('/^[a-z][a-z0-9_]*(\.[a-z][a-z0-9_]*)*\z/', $v) === 1;
    }
}
