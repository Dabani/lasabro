<?php

namespace Tests\Unit;

use Lasabro\Core\Services\OrganizationContext;
use Lasabro\Core\Support\PermissionGate;
use PHPUnit\Framework\TestCase;

/** Laravel's `can()` answers permission codes from the organization context and leaves every other ability to policies. */
class PermissionGateTest extends TestCase
{
    private function context(bool $resolved, array $codes, ?string $memberId = 'u1'): OrganizationContext
    {
        return new class($resolved, $codes, $memberId) extends OrganizationContext
        {
            public function __construct(private bool $isResolved, private array $codes, private ?string $memberId) {}

            public function resolved(): bool { return $this->isResolved; }

            public function userId(): ?string { return $this->memberId; }

            public function can(string $code): bool { return in_array($code, $this->codes, true); }
        };
    }

    private function user(string $id): object
    {
        return new class($id) { public function __construct(private string $id) {} public function getAuthIdentifier() { return $this->id; } };
    }

    public function test_a_permission_code_is_answered_from_the_context(): void
    {
        $ctx = $this->context(true, ['case.view_all']);
        $this->assertTrue(PermissionGate::check($this->user('u1'), 'case.view_all', $ctx));
        $this->assertFalse(PermissionGate::check($this->user('u1'), 'case.assign', $ctx));
    }

    public function test_an_ability_without_a_dot_is_left_to_the_policies(): void
    {
        $this->assertNull(PermissionGate::check($this->user('u1'), 'update', $this->context(true, ['update'])));
        $this->assertNull(PermissionGate::check(null, 'view', $this->context(false, [])));
    }

    public function test_without_a_resolved_organization_every_permission_is_denied(): void
    {
        $this->assertFalse(PermissionGate::check($this->user('u1'), 'case.view_all', $this->context(false, ['case.view_all'])));
    }

    public function test_the_context_of_another_user_never_answers(): void
    {
        $this->assertFalse(PermissionGate::check($this->user('u2'), 'case.view_all', $this->context(true, ['case.view_all'], 'u1')));
    }

    public function test_a_context_without_a_membership_still_answers_for_the_given_user(): void
    {
        $this->assertTrue(PermissionGate::check($this->user('u9'), 'case.view_all', $this->context(true, ['case.view_all'], null)));
    }
}
