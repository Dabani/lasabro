<?php

namespace Lasabro\Core\Support;

use Lasabro\Core\Services\OrganizationContext;

/**
 * Lets Laravel's authorization ask the question the application already answers: "does the signed-in member hold this permission
 * in the current organization?". An ability that looks like a permission code (it contains a dot, such as `case.view_all`) is answered
 * from the organization context; every other ability, such as `view` or `update`, is left to the policies a plugin registers.
 *
 * Nothing in the application calls Gate yet: the routes keep their `perm:` middleware. This is the standard door for plugins that
 * want `$user->can('case.view_all')`, `Gate::allows(...)` or `@can` in their own code.
 */
final class PermissionGate
{
    /** @return bool|null true or false for a permission code, null to let policies decide */
    public static function check(?object $user, string $ability, OrganizationContext $context): ?bool
    {
        if (! str_contains($ability, '.')) {
            return null;
        }
        if (! $context->resolved()) {
            return false;
        }
        $member = $context->userId();
        if ($user !== null && $member !== null && method_exists($user, 'getAuthIdentifier') && (string) $user->getAuthIdentifier() !== (string) $member) {
            return false;   // the context belongs to somebody else: never answer for another user
        }

        return $context->can($ability);
    }
}
