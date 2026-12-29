<?php

declare(strict_types=1);

namespace Genie\Eav\Admin\Http\Controllers\Api;

use Genie\Eav\Admin\Actions\Sets\DeleteEavSet;
use Genie\Eav\Admin\Actions\Sets\SaveEavSet;
use Genie\Eav\Admin\Http\Requests\SetRequestData;
use Genie\Eav\Admin\Http\Resources\EavSetResource;
use Genie\Eav\Models\EavSet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class EavSetController extends Controller
{
    public function index(Request $request, EavSetResource $resource): JsonResponse
    {
        $baseQuery = EavSet::query()->with('translations');
        if ($request->filled('order')) {
            $baseQuery->withoutGlobalScope('ordered');
        }
        $query = (new EavSet())->scopeRequested(
            $baseQuery,
            $request->all()
        );

        $sets = $query
            ->paginate(max(1, min(100, (int) $request->query('per_page', config('eav.admin.per_page', 20)))));

        return response()->json([
            'data' => array_map(
                static fn (EavSet $set): array => $resource->toArray($set),
                $sets->items()
            ),
            'meta' => [
                'current_page' => $sets->currentPage(),
                'last_page' => $sets->lastPage(),
                'per_page' => $sets->perPage(),
                'total' => $sets->total(),
            ],
        ]);
    }

    public function show(EavSet $set, EavSetResource $resource): JsonResponse
    {
        $set->load('translations');

        return response()->json(['data' => $resource->toArray($set)]);
    }

    public function store(
        Request $request,
        SetRequestData $input,
        SaveEavSet $action,
        EavSetResource $resource
    ): JsonResponse {
        $set = $action->execute($input->validate($request));

        return response()->json(['data' => $resource->toArray($set)], 201);
    }

    public function update(
        Request $request,
        EavSet $set,
        SetRequestData $input,
        SaveEavSet $action,
        EavSetResource $resource
    ): JsonResponse {
        $set = $action->execute($input->validate($request), $set);

        return response()->json(['data' => $resource->toArray($set)]);
    }

    public function destroy(EavSet $set, DeleteEavSet $action): JsonResponse
    {
        $action->execute($set);

        return response()->json([], 204);
    }
}
