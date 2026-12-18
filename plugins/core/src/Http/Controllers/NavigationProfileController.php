<?php

namespace Lasabro\Core\Http\Controllers;

use Illuminate\Http\Request;
use Lasabro\Core\Services\Navigation\NavigationProfileService;
use Lasabro\Core\Support\Navigation\Limits;
use Lasabro\Core\Support\Navigation\NavigationError;
use Lasabro\Core\Support\Navigation\Safe;

class NavigationProfileController extends Controller
{
    public function __construct(private NavigationProfileService $profiles) {}

    /** A rule that applies one of the Safe checks to a string. */
    public static function safe(callable $check, string $message = 'invalid'): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) use ($check, $message) {
            if (! is_string($value) || ! $check($value)) {
                $fail(__("navigation.{$message}"));
            }
        };
    }

    public function index()
    {
        return response()->json(['data' => $this->profiles->list()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', self::safe(fn ($v) => Safe::text($v, Limits::PROFILE_NAME_MAX))],
            'description' => 'nullable|string|max:500',
            'base_profile_id' => 'nullable|string|size:26',
            'copy_from' => 'nullable|string|max:26',
        ]);

        return response()->json(['data' => $this->profiles->present($this->profiles->create($data))], 201);
    }

    public function update(Request $request, string $profile)
    {
        $data = $request->validate([
            'version' => 'required|integer|min:1',
            'name' => ['sometimes', 'string', self::safe(fn ($v) => Safe::text($v, Limits::PROFILE_NAME_MAX))],
            'description' => 'sometimes|nullable|string|max:500',
            'base_profile_id' => 'sometimes|nullable|string|size:26',
        ]);

        return response()->json(['data' => $this->profiles->present($this->profiles->update($profile, $data))]);
    }

    public function destroy(string $profile)
    {
        $this->profiles->delete($profile);

        return response()->noContent();
    }

    public function tree(string $profile)
    {
        $tree = $this->profiles->tree($profile);

        return response()->json(['data' => $tree['items'], 'profile' => $tree['profile']]);
    }

    public function saveItems(Request $request, string $profile)
    {
        $data = $request->validate([
            'version' => 'required|integer|min:0',
            'items' => 'present|array|max:500',
            'items.*' => 'array',
            'items.*.item_id' => 'required|string|size:26',
            'items.*.hidden' => 'sometimes|boolean',
            'items.*.parent_id' => 'sometimes|nullable|string|size:26',
            'items.*.sort_order' => 'sometimes|integer|min:0|max:'.Limits::SORT_MAX,
            'items.*.icon' => ['sometimes', 'string', self::safe(fn ($v) => Safe::icon($v))],
            'items.*.labels' => 'sometimes|array',
            'items.*.labels.*' => ['string', self::safe(fn ($v) => Safe::label($v))],
        ]);
        // Fields outside the list are caught by the service, which names them.
        $items = array_values(array_map(fn ($e) => $e, $request->input('items')));
        foreach ($items as $i => $entry) {
            if (! is_array($entry)) {
                NavigationError::invalid("items.{$i}", 'field_not_accepted');
            }
            if (isset($entry['hidden'])) {
                $items[$i]['hidden'] = filter_var($entry['hidden'], FILTER_VALIDATE_BOOLEAN);
            }
        }

        return response()->json(['data' => ['version' => $this->profiles->saveItems($profile, (int) $data['version'], $items)]]);
    }

    public function assignRoles(Request $request, string $profile)
    {
        $data = $request->validate(['role_ids' => 'present|array|max:200', 'role_ids.*' => 'string|size:26|distinct']);

        return response()->json(['data' => ['role_ids' => $this->profiles->assignRoles($profile, $data['role_ids'])]]);
    }

    public function preview(Request $request, string $profile)
    {
        $data = $request->validate(['role_id' => 'required|string|size:26']);

        return response()->json(['data' => ['items' => $this->profiles->preview($profile, $data['role_id'])]]);
    }

    public function setDefault(Request $request)
    {
        $data = $request->validate(['profile_id' => 'present|nullable|string|size:26']);
        $this->profiles->setDefault($data['profile_id']);

        return response()->noContent();
    }
}
