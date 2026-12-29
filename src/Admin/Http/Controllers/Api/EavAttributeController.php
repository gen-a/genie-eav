<?php

declare(strict_types=1);

namespace Genie\Eav\Admin\Http\Controllers\Api;

use Genie\Eav\Admin\Actions\Attributes\DeleteEavAttribute;
use Genie\Eav\Admin\Actions\Attributes\SaveEavAttribute;
use Genie\Eav\Admin\Http\Requests\AttributeRequestData;
use Genie\Eav\Admin\Http\Resources\EavAttributeResource;
use Genie\Eav\Models\EavAttribute;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class EavAttributeController extends Controller
{
    public function index(Request $request, EavAttributeResource $resource): JsonResponse
    {
        $baseQuery = EavAttribute::query()->with(['translations', 'set']);
        if ($request->filled('order')) {
            $baseQuery->withoutGlobalScope('ordered');
        }
        $query = (new EavAttribute())->scopeRequested(
            $baseQuery,
            $request->all()
        );
        $attributes = $query->paginate(max(1, min(100, (int) $request->query('per_page', config('eav.admin.per_page', 20)))));

        return response()->json([
            'data' => array_map(static fn (EavAttribute $attribute): array => $resource->toArray($attribute), $attributes->items()),
            'meta' => [
                'current_page' => $attributes->currentPage(),
                'last_page' => $attributes->lastPage(),
                'per_page' => $attributes->perPage(),
                'total' => $attributes->total(),
            ],
        ]);
    }

    public function show(EavAttribute $attribute, EavAttributeResource $resource): JsonResponse
    {
        $attribute->load(['translations', 'set']);

        return response()->json(['data' => $resource->toArray($attribute)]);
    }

    public function store(
        Request $request,
        AttributeRequestData $input,
        SaveEavAttribute $action,
        EavAttributeResource $resource
    ): JsonResponse {
        $attribute = $action->execute($input->validate($request));

        return response()->json(['data' => $resource->toArray($attribute)], 201);
    }

    public function update(
        Request $request,
        EavAttribute $attribute,
        AttributeRequestData $input,
        SaveEavAttribute $action,
        EavAttributeResource $resource
    ): JsonResponse {
        $attribute = $action->execute($input->validate($request), $attribute);

        return response()->json(['data' => $resource->toArray($attribute)]);
    }

    public function destroy(EavAttribute $attribute, DeleteEavAttribute $action): JsonResponse
    {
        $action->execute($attribute);

        return response()->json([], 204);
    }
}
