<?php

namespace Lasabro\Core\Services\Navigation;

use Illuminate\Support\Facades\Cache;
use Lasabro\Core\Services\OrganizationContext;
use Lasabro\Core\Support\Navigation\Limits;

/** Caches each user's resolved tree. Epoch numbers in the key make old entries unreachable without deleting them. */
class NavigationCache
{
    private const GLOBAL_EPOCH = 'nav:epoch:global';

    public function __construct(private NavigationResolver $resolver) {}

    public static function bumpGlobal(): void
    {
        self::bump(self::GLOBAL_EPOCH);
    }

    public static function bumpOrganization(string $organizationId): void
    {
        self::bump("nav:epoch:org:{$organizationId}");
    }

    private static function bump(string $key): void
    {
        Cache::add($key, 1);
        Cache::increment($key);
    }

    /** @return list<array<string, mixed>> */
    public function tree(OrganizationContext $ctx, ?string $profileId): array
    {
        $org = $ctx->organizationId();
        $permissions = $ctx->permissions();
        $roles = $ctx->roleIds();
        sort($permissions);
        sort($roles);
        $fingerprint = substr(sha1(implode(',', $permissions).'|'.implode(',', $roles)), 0, 16);
        $key = implode(':', [
            'nav:v1', Cache::get(self::GLOBAL_EPOCH, 1), Cache::get("nav:epoch:org:{$org}", 1), $ctx->userId(), $fingerprint,
        ]);

        // The key names neither the organization nor the profile, so both are checked against the entry: a person
        // with no roles in two organizations, or a changed role level, must never get a tree meant for another.
        $cached = Cache::get($key);
        if (is_array($cached) && $cached['organization'] === $org && $cached['profile'] === $profileId) {
            return $cached['items'];
        }
        $items = $this->resolver->resolve($org, $profileId, $ctx->permissions());
        Cache::put($key, ['organization' => $org, 'profile' => $profileId, 'items' => $items], Limits::CACHE_TTL_SECONDS);

        return $items;
    }

    public static function version(array $items): string
    {
        return substr(sha1(json_encode($items, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)), 0, 16);
    }
}
