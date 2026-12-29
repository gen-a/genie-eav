<?php

declare(strict_types=1);

namespace Genie\Eav\Admin\Http\Controllers\Web;

use Genie\Eav\Admin\Actions\Attributes\DeleteEavAttribute;
use Genie\Eav\Admin\Actions\Attributes\SaveEavAttribute;
use Genie\Eav\Admin\Http\Requests\AttributeRequestData;
use Genie\Eav\Models\EavAttribute;
use Genie\Eav\Models\EavSet;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class EavAttributeController extends Controller
{
    public function index(Request $request): View
    {
        $baseQuery = EavAttribute::query()->with(['translations', 'set']);
        if ($request->filled('order')) {
            $baseQuery->withoutGlobalScope('ordered');
        }
        $query = (new EavAttribute())->scopeRequested(
            $baseQuery,
            $request->all()
        );
        $attributes = $query
            ->paginate(max(1, min(100, (int) $request->query('per_page', config('eav.admin.per_page', 20)))))
            ->withQueryString();

        return view('eav::admin.attributes.index', [
            'attributes' => $attributes,
            'sets' => EavSet::query()->with('translations')->get(),
        ]);
    }

    public function create(): View
    {
        return view('eav::admin.attributes.create', [
            'attribute' => (new EavAttribute())->getTemplate(),
            'sets' => EavSet::query()->get(),
        ]);
    }

    public function store(Request $request, AttributeRequestData $input, SaveEavAttribute $action): RedirectResponse
    {
        $attribute = $action->execute($input->validate($request));

        return redirect()->route('__.eav_attributes.edit', ['attribute' => $attribute])->with('status', __('EAV attribute created.'));
    }

    public function edit(EavAttribute $attribute): View
    {
        $attribute->load(['translations', 'set']);

        return view('eav::admin.attributes.edit', [
            'attribute' => $attribute->toArray(),
            'sets' => EavSet::query()->get(),
        ]);
    }

    public function update(
        Request $request,
        EavAttribute $attribute,
        AttributeRequestData $input,
        SaveEavAttribute $action
    ): RedirectResponse {
        $action->execute($input->validate($request), $attribute);

        return redirect()->route('__.eav_attributes.edit', ['attribute' => $attribute])->with('status', __('EAV attribute updated.'));
    }

    public function destroy(EavAttribute $attribute, DeleteEavAttribute $action): RedirectResponse
    {
        $action->execute($attribute);

        return redirect()->route('__.eav_attributes.index')->with('status', __('EAV attribute deleted.'));
    }
}
