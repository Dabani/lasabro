<?php

namespace Lasabro\Core\Http\Controllers;

use Illuminate\Http\Request;
use Lasabro\Core\Services\Navigation\PersonalNavigationService;
use Lasabro\Core\Support\Navigation\Limits;

/** A person's own navigation state. Needs a sign-in and a membership, and no permission: it is only theirs. */
class MeNavigationController extends Controller
{
    public function __construct(private PersonalNavigationService $personal) {}

    public function preferences(Request $request)
    {
        $data = $request->validate(['panel_collapsed' => 'required|boolean']);

        return response()->json(['data' => ['panel_collapsed' => $this->personal->setPanelCollapsed($request->boolean('panel_collapsed'))]]);
    }

    public function favorites(Request $request)
    {
        $data = $request->validate([
            'codes' => 'present|array|max:'.Limits::MAX_FAVORITES,
            'codes.*' => 'string|distinct|max:80',
        ]);

        return response()->json(['data' => ['codes' => $this->personal->setFavorites($data['codes'])]]);
    }

    public function recordRecent(Request $request)
    {
        $data = $request->validate(['code' => 'required|string|max:80']);
        $this->personal->recordVisit($data['code']);

        return response()->noContent();
    }

    public function clearRecents()
    {
        $this->personal->clearRecents();

        return response()->noContent();
    }
}
