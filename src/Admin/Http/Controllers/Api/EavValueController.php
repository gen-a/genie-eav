<?php

declare(strict_types=1);

namespace Genie\Eav\Admin\Http\Controllers\Api;

use Genie\Eav\Admin\Actions\Values\DeleteEavValue;
use Genie\Eav\Admin\Actions\Values\SaveEavValue;
use Genie\Eav\Admin\Http\Requests\ValueRequestData;
use Genie\Eav\Admin\Http\Resources\EavValueResource;
use Genie\Eav\Models\EavValue;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Controller;

class EavValueController extends Controller
{
    public function index(Request $request, EavValueResource $resource): JsonResponse
    {
        $baseQuery = EavValue::query()->with(['translations', 'attribute', 'details.translations']);
        if ($request->filled('order')) {
            $baseQuery->withoutGlobalScope('ordered');
        }
        $query = (new EavValue())->scopeRequested(
            $baseQuery,
            $request->all()
        );
        $values = $query->paginate(max(1, min(100, (int) $request->query('per_page', config('eav.admin.per_page', 20)))));

        return response()->json([
            'data' => array_map(static fn (EavValue $value): array => $resource->toArray($value), $values->items()),
            'meta' => [
                'current_page' => $values->currentPage(),
                'last_page' => $values->lastPage(),
                'per_page' => $values->perPage(),
                'total' => $values->total(),
            ],
        ]);
    }

    public function show(EavValue $value, EavValueResource $resource): JsonResponse
    {
        $value->load(['translations', 'attribute', 'details.translations']);

        return response()->json(['data' => $resource->toArray($value)]);
    }

    public function store(Request $request, ValueRequestData $input, SaveEavValue $action, EavValueResource $resource): JsonResponse
    {
        $data = $input->validate($request);
        $image = $data['details']['image'] ?? null;
        if (! $image instanceof UploadedFile) {
            $image = null;
        }
        $value = $action->execute($data, null, $image);

        return response()->json(['data' => $resource->toArray($value)], 201);
    }

    public function update(Request $request, EavValue $value, ValueRequestData $input, SaveEavValue $action, EavValueResource $resource): JsonResponse
    {
        $data = $input->validate($request);
        $image = $data['details']['image'] ?? null;
        if (! $image instanceof UploadedFile) {
            $image = null;
        }
        $value = $action->execute($data, $value, $image);

        return response()->json(['data' => $resource->toArray($value)]);
    }

    public function destroy(EavValue $value, DeleteEavValue $action): JsonResponse
    {
        $action->execute($value);

        return response()->json([], 204);
    }
}
