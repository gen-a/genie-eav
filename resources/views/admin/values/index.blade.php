@extends('eav::admin.layout')
@section('title', __('EAV values'))
@section('content')
    <div class="actions">
        <h1>{{ __('EAV values') }}</h1>
        <a class="button" href="{{ route('eav_values.create') }}">{{ __('Create value') }}</a>
    </div>
    <form method="get" action="{{ route('eav_values.index') }}" class="actions">
        <label for="search">{{ __('Search') }}</label>
        <input id="search" type="text" name="search" value="{{ request('search') }}">
        <label for="attribute">{{ __('Attribute') }}</label>
        <label for="order">{{ __('Sort by') }}</label>
        <select id="order" name="order">
            <option value="">{{ __('Default order') }}</option>
            <option value="name-asc" @selected(request('order') === 'name-asc')>{{ __('Name (A–Z)') }}</option>
            <option value="name-desc" @selected(request('order') === 'name-desc')>{{ __('Name (Z–A)') }}</option>
            <option value="position-asc" @selected(request('order') === 'position-asc')>{{ __('Position (ascending)') }}</option>
            <option value="position-desc" @selected(request('order') === 'position-desc')>{{ __('Position (descending)') }}</option>
        </select>
        <select id="attribute" name="params[attribute]">
            <option value="">{{ __('All attributes') }}</option>
            @foreach ($attributes as $attribute)
                <option value="{{ $attribute->getKey() }}" @selected((string) request('params.attribute') === (string) $attribute->getKey())>
                    {{ $attribute->set?->translate('name', config('polyglot.locales.default')) }}:
                    {{ $attribute->translate('name', config('polyglot.locales.default')) }}
                </option>
            @endforeach
        </select>
        <button type="submit">{{ __('Filter') }}</button>
        <a href="{{ route('eav_values.index') }}">{{ __('Clear') }}</a>
    </form>
    <table>
        <thead><tr><th>{{ __('Attribute') }}</th><th>{{ __('Name') }}</th><th>{{ __('Position') }}</th><th>{{ __('Color') }}</th><th>{{ __('Actions') }}</th></tr></thead>
        <tbody>
        @forelse ($values as $value)
            <tr>
                <td>@if ($value->attribute)<a href="{{ route('eav_attributes.edit', $value->attribute) }}">{{ $value->attribute->translate('name', config('polyglot.locales.default')) }}</a>@endif</td>
                <td>{{ $value->translate('name', config('polyglot.locales.default')) }}</td>
                <td>{{ $value->position }}</td>
                <td>{{ $value->details?->color }}</td>
                <td>
                    <a href="{{ route('eav_values.edit', $value) }}">{{ __('Edit') }}</a>
                    <form method="post" action="{{ route('eav_values.destroy', $value) }}" style="display:inline" onsubmit="return confirm('{{ __('Delete this value?') }}')">
                        @csrf @method('DELETE')
                        <button type="submit">{{ __('Delete') }}</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="5">{{ __('No EAV values found.') }}</td></tr>
        @endforelse
        </tbody>
    </table>
    {{ $values->links() }}
@endsection
