<?php

namespace Lasabro\Core\Support\Navigation;

use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * The error bodies of section 7.6, in the API's one envelope: { error: { code, message, request_id, details } }.
 * `code` is `navigation.<reason>` for the failures the web needs to tell apart, or `validation_failed` for a bad field.
 */
final class NavigationError
{
    public static function fail(int $status, string $code, ?string $message = null, array $errors = [], array $extra = []): never
    {
        throw new HttpResponseException(self::envelope($status, "navigation.{$code}", $message ?? __("navigation.{$code}"), $errors, $extra));
    }

    /** A 422 on one field, with the stable code when the failure is structural. */
    public static function invalid(string $field, string $reason, ?string $code = null): never
    {
        $message = __("navigation.{$reason}");
        throw new HttpResponseException(self::envelope(422, $code === null ? 'validation_failed' : "navigation.{$code}", $message, [$field => [$message]]));
    }

    private static function envelope(int $status, string $code, string $message, array $details, array $extra = [])
    {
        return response()->json(['error' => [
            'code' => $code, 'message' => $message, 'request_id' => request()->attributes->get('request_id'), 'details' => $details ?: null,
        ] + $extra], $status);
    }
}
