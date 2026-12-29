@extends('eav::admin.layout')

@section('title', __('EAV sets'))

@section('content')
    <div class="actions">
        <h1>{{ __('EAV sets') }}</h1>
        <a class="button" href="{{ route('eav_sets.create') }}">{{ __('Create set') }}</a>
    </div>

    <form method="get" action="{{ route('eav_sets.index') }}" class="actions">
        <label for="search">{{ __('Search') }}</label>
        <input id="search" type="text" name="search" value="{{ request('search') }}">
        <label for="order">{{ __('Sort by') }}</label>
        <select id="order" name="order">
            <option value="">{{ __('Default order') }}</option>
            <option value="name-asc" @selected(request('order') === 'name-asc')>{{ __('Name (A–Z)') }}</option>
            <option value="name-desc" @selected(request('order') === 'name-desc')>{{ __('Name (Z–A)') }}</option>
            <option value="code-asc" @selected(request('order') === 'code-asc')>{{ __('Code (A–Z)') }}</option>
            <option value="code-desc" @selected(request('order') === 'code-desc')>{{ __('Code (Z–A)') }}</option>
            <option value="position-asc" @selected(request('order') === 'position-asc')>{{ __('Position (ascending)') }}</option>
            <option value="position-desc" @selected(request('order') === 'position-desc')>{{ __('Position (descending)') }}</option>
        </select>
        <button type="submit">{{ __('Search') }}</button>
    </form>

    <table>
        <thead>
            <tr>
                <th>{{ __('Code') }}</th>
                <th>{{ __('Name') }}</th>
                <th>{{ __('Position') }}</th>
                <th>{{ __('Actions') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($sets as $set)
                <tr>
                    <td>{{ $set->code }}</td>
                    <td>{{ $set->translate('name', config('polyglot.locales.default')) }}</td>
                    <td>{{ $set->position }}</td>
                    <td>
                        <a href="{{ route('eav_sets.edit', $set) }}">{{ __('Edit') }}</a>
                        <form method="post" action="{{ route('eav_sets.destroy', $set) }}" style="display:inline" onsubmit="return confirm('{{ __('Delete this set?') }}')">
                            @csrf
                            @method('DELETE')
                            <button type="submit">{{ __('Delete') }}</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4">{{ __('No EAV sets found.') }}</td></tr>
            @endforelse
        </tbody>
    </table>

    {{ $sets->links() }}
@endsection
