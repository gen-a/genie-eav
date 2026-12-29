@extends('eav::admin.layout')

@section('title', __('EAV attributes'))

@section('content')
    <div class="actions">
        <h1>{{ __('EAV attributes') }}</h1>
        <a class="button" href="{{ route('eav_attributes.create') }}">{{ __('Create attribute') }}</a>
    </div>

    <form method="get" action="{{ route('eav_attributes.index') }}" class="actions">
        <label for="search">{{ __('Search') }}</label>
        <input id="search" type="text" name="search" value="{{ request('search') }}">
        <label for="set">{{ __('Set') }}</label>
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
        <select id="set" name="params[set]">
            <option value="">{{ __('All sets') }}</option>
            @foreach ($sets as $set)
                <option value="{{ $set->getKey() }}" @selected((string) request('params.set') === (string) $set->getKey())>
                    {{ $set->translate('name', config('polyglot.locales.default')) }}
                </option>
            @endforeach
        </select>
        <button type="submit">{{ __('Filter') }}</button>
        <a href="{{ route('eav_attributes.index') }}">{{ __('Clear') }}</a>
    </form>

    <table>
        <thead><tr>
            <th>{{ __('Set') }}</th><th>{{ __('Code') }}</th><th>{{ __('Name') }}</th><th>{{ __('Type') }}</th><th>{{ __('Actions') }}</th>
        </tr></thead>
        <tbody>
        @forelse ($attributes as $attribute)
            <tr>
                <td>@if ($attribute->set)<a href="{{ route('eav_sets.edit', $attribute->set) }}">{{ $attribute->set->translate('name', config('polyglot.locales.default')) }}</a>@endif</td>
                <td>{{ $attribute->code }}</td>
                <td>{{ $attribute->translate('name', config('polyglot.locales.default')) }}</td>
                <td>{{ $attribute->cast_type }}</td>
                <td>
                    <a href="{{ route('eav_attributes.edit', $attribute) }}">{{ __('Edit') }}</a>
                    <form method="post" action="{{ route('eav_attributes.destroy', $attribute) }}" style="display:inline" onsubmit="return confirm('{{ __('Delete this attribute?') }}')">
                        @csrf @method('DELETE')
                        <button type="submit">{{ __('Delete') }}</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="5">{{ __('No EAV attributes found.') }}</td></tr>
        @endforelse
        </tbody>
    </table>

    {{ $attributes->links() }}
@endsection
