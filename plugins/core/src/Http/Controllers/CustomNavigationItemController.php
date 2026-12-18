<?php

namespace Lasabro\Core\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Lasabro\Core\Services\Navigation\CustomItemService;
use Lasabro\Core\Support\Navigation\Limits;
use Lasabro\Core\Support\Navigation\Safe;

class CustomNavigationItemController extends Controller
{
    public function __construct(private CustomItemService $items) {}

    public function store(Request $request)
    {
        $data = $request->validate([
            'kind' => ['required', Rule::in(['group', 'route', 'external'])],
            ...$this->rules(true),
        ]);
        foreach (['route' => 'route', 'external' => 'external_url'] as $kind => $field) {
            if ($data['kind'] === $kind && ! isset($data[$field])) {
                $request->validate([$field => 'required']);
            }
        }

        return response()->json(['data' => $this->items->present($this->items->create($data)->load('permission'))], 201);
    }

    public function update(Request $request, string $item)
    {
        $request->validate(['kind' => 'prohibited']);
        $data = $request->validate($this->rules(false));

        return response()->json(['data' => $this->items->present($this->items->update($item, $data)->load('permission'))]);
    }

    public function destroy(string $item)
    {
        $this->items->delete($item);

        return response()->noContent();
    }

    private function rules(bool $creating): array
    {
        $required = $creating ? 'required' : 'sometimes';
        $safe = NavigationProfileController::class.'::safe';

        return [
            'label' => [$required, 'string', $safe(fn ($v) => Safe::label($v))],
            'labels' => 'sometimes|array',
            'labels.*' => ['string', $safe(fn ($v) => Safe::label($v))],
            'icon' => [$required, 'string', $safe(fn ($v) => Safe::icon($v))],
            'route' => ['sometimes', 'nullable', 'string', $safe(fn ($v) => Safe::route($v))],
            'external_url' => ['sometimes', 'nullable', 'string', $safe(fn ($v) => Safe::externalUrl($v))],
            'permission_code' => 'sometimes|nullable|string|max:120',
            'parent_id' => 'sometimes|nullable|string|size:26',
            'sort_order' => 'sometimes|integer|min:0|max:'.Limits::SORT_MAX,
        ];
    }
}
