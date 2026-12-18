<?php

namespace Lasabro\Core\Support\Navigation;

/** Every limit of the navigation feature. No other file repeats these numbers (R-01). */
final class Limits
{
    public const MAX_DEPTH = 3;

    public const MAX_FAVORITES = 12;

    public const MAX_RECENTS = 20;           // stored per user per organization

    public const RECENTS_RETURNED = 8;       // returned by GET /navigation

    public const MAX_PROFILES_PER_ORG = 20;

    public const MAX_CUSTOM_ITEMS_PER_ORG = 200;

    public const LABEL_MAX = 80;

    public const URL_MAX = 500;

    public const ROUTE_MAX = 200;

    public const CACHE_TTL_SECONDS = 300;

    public const PROFILE_NAME_MAX = 120;

    public const PROFILE_CODE_MAX = 60;

    public const SORT_MAX = 65535;
}
