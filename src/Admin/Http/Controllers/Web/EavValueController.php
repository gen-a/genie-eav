<?php

declare(strict_types=1);

namespace Genie\Eav\Admin\Http\Controllers\Web;

use Genie\Eav\Admin\Actions\Values\DeleteEavValue;
use Genie\Eav\Admin\Actions\Values\SaveEavValue;
use Genie\Eav\Admin\Http\Requests\ValueRequestData;
use Genie\Eav\Models\EavAttribute;
use Genie\Eav\Models\EavValue;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Controller;

class EavValueController extends Controller
{
    public function index(Request $request): View
    {
        $baseQuery = EavValue::query()->with(['translations', 'attribute', 'details.translations']);
        if ($request->filled('order')) {
            $baseQuery->withoutGlobalScope('ordered');
        }
        $query = (new EavValue())->scopeRequested(
            $baseQuery,
            $request->all()
        );
        $values = $query->paginate(max(1, min(100, (int) $request->query('per_page', config('eav.admin.per_page', 20)))))->withQueryString();

        return view('eav::admin.values.index', [
            'values' => $values,
            'attributes' => EavAttribute::query()->with('translations', 'set.translations')->get(),
        ]);
    }

    public function create(): View
    {
        return view('eav::admin.values.create', [
            'value' => (new EavValue())->getTemplate(),
            'attributes' => EavAttribute::query()->with('translations')->get(),
        ]);
    }

    public function store(Request $request, ValueRequestData $input, SaveEavValue $action): RedirectResponse
    {
        $data = $input->validate($request);
        $image = $data['details']['image'] ?? null;
        if (! $image instanceof UploadedFile) {
            $image = null;
        }
        $value = $action->execute($data, null, $image);

        return redirect()->route('__.eav_values.edit', ['value' => $value])->with('status', __('EAV value created.'));
    }

    public function edit(EavValue $value): View
    {
        $value->load(['translations', 'attribute', 'details.translations']);

        return view('eav::admin.values.edit', [
            'value' => $value->toArray(),
            'attributes' => EavAttribute::query()->with('translations')->get(),
        ]);
    }

    public function update(Request $request, EavValue $value, ValueRequestData $input, SaveEavValue $action): RedirectResponse
    {
        $data = $input->validate($request);
        $image = $data['details']['image'] ?? null;
        if (! $image instanceof UploadedFile) {
            $image = null;
        }
        $action->execute($data, $value, $image);

        return redirect()->route('__.eav_values.edit', ['value' => $value])->with('status', __('EAV value updated.'));
    }

    public function destroy(EavValue $value, DeleteEavValue $action): RedirectResponse
    {
        $action->execute($value);

        return redirect()->route('__.eav_values.index')->with('status', __('EAV value deleted.'));
    }
}
