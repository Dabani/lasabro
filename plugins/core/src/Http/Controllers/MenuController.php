<?php

namespace Lasabro\Core\Http\Controllers;

use Lasabro\Core\Services\Navigation\NavigationCache;
use Lasabro\Core\Services\Navigation\NavigationProfileSelector;
use Lasabro\Core\Services\OrganizationContext;

class MenuController extends Controller
{
    /** The 1.0.0 menu shape, built by the navigation resolver for the person's profile. */
    public function index(OrganizationContext $ctx, NavigationProfileSelector $selector, NavigationCache $cache)
    {
        return response()->json(['data' => $this->legacy($cache->tree($ctx, $selector->forUser($ctx)))]);
    }

    /** External links are left out (old clients cannot open them), and so is a group they leave empty. */
    private function legacy(array $nodes): array
    {
        $out = [];
        foreach ($nodes as $n) {
            if ($n['external_url'] !== null) {
                continue;
            }
            $children = $this->legacy($n['children']);
            if ($n['route'] === null && $children === []) {
                continue;
            }
            $out[] = ['id' => $n['id'], 'code' => $n['code'], 'label_key' => $n['label_key'], 'label' => $n['label'],
                'icon' => $n['icon'], 'route' => $n['route'], 'children' => $children];
        }

        return $out;
    }
}
