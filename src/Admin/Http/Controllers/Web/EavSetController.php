<?php

declare(strict_types=1);

namespace Genie\Eav\Admin\Http\Controllers\Web;

use Genie\Eav\Admin\Actions\Sets\DeleteEavSet;
use Genie\Eav\Admin\Actions\Sets\SaveEavSet;
use Genie\Eav\Admin\Http\Requests\SetRequestData;
use Genie\Eav\Models\EavSet;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class EavSetController extends Controller
{
    public function index(Request $request): View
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
            ->paginate(max(1, min(100, (int) $request->query('per_page', config('eav.admin.per_page', 20)))))
            ->withQueryString();

        return view('eav::admin.sets.index', compact('sets'));
    }

    public function create(): View
    {
        return view('eav::admin.sets.create', [
            'set' => (new EavSet())->getTemplate(),
        ]);
    }

    public function store(
        Request $request,
        SetRequestData $input,
        SaveEavSet $action
    ): RedirectResponse {
        $set = $action->execute($input->validate($request));

        return redirect()
            ->route('__.eav_sets.edit', ['set' => $set])
            ->with('status', __('EAV set created.'));
    }

    public function edit(EavSet $set): View
    {
        $set->load('translations');

        return view('eav::admin.sets.edit', ['set' => $set->toArray()]);
    }

    public function update(
        Request $request,
        EavSet $set,
        SetRequestData $input,
        SaveEavSet $action
    ): RedirectResponse {
        $action->execute($input->validate($request), $set);

        return redirect()
            ->route('__.eav_sets.edit', ['set' => $set])
            ->with('status', __('EAV set updated.'));
    }

    public function destroy(EavSet $set, DeleteEavSet $action): RedirectResponse
    {
        $action->execute($set);

        return redirect()
            ->route('__.eav_sets.index')
            ->with('status', __('EAV set deleted.'));
    }
}
