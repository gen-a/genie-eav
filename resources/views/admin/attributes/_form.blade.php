@php($locales = config('polyglot.locales.all', []))

<label for="set_id">{{ __('Set') }}</label>
<select id="set_id" name="set_id" required>
    <option value="">{{ __('Select a set') }}</option>
    @foreach ($sets as $setOption)
        <option value="{{ $setOption->id }}" @selected((string) old('set_id', $attribute['set_id'] ?? '') === (string) $setOption->id)>
            {{ $setOption->translate('name', config('polyglot.locales.default')) }} ({{ $setOption->code }})
        </option>
    @endforeach
</select>

<label for="code">{{ __('Code') }}</label>
<input id="code" type="text" name="code" maxlength="36" value="{{ old('code', $attribute['code'] ?? '') }}">

<label for="cast_type">{{ __('Cast type') }}</label>
<input id="cast_type" type="text" name="cast_type" maxlength="36" value="{{ old('cast_type', $attribute['cast_type'] ?? '') }}">

<label for="validator">{{ __('Validator') }}</label>
<textarea id="validator" name="validator">{{ old('validator', $attribute['validator'] ?? '') }}</textarea>

<label for="access_modifier">{{ __('Access modifier') }}</label>
<input id="access_modifier" type="text" name="access_modifier" maxlength="36" value="{{ old('access_modifier', $attribute['access_modifier'] ?? 'public') }}">

<label for="sort_order">{{ __('Sort order') }}</label>
<input id="sort_order" type="text" name="sort_order" maxlength="36" value="{{ old('sort_order', $attribute['sort_order'] ?? 'name') }}">

<label for="unit">{{ __('Unit') }}</label>
<input id="unit" type="text" name="unit" maxlength="36" value="{{ old('unit', $attribute['unit'] ?? '') }}">

<label><input type="checkbox" name="is_primary" value="1" @checked(old('is_primary', $attribute['is_primary'] ?? false))> {{ __('Primary attribute') }}</label>
<label><input type="checkbox" name="is_uni_lang" value="1" @checked(old('is_uni_lang', $attribute['is_uni_lang'] ?? false))> {{ __('Unilingual') }}</label>

@foreach ($locales as $locale)
    @php($translation = $attribute['translations'][$locale] ?? [])
    <fieldset>
        <legend>{{ strtoupper($locale) }}</legend>
        <label for="name-{{ $locale }}">{{ __('Name') }}</label>
        <input id="name-{{ $locale }}" type="text" name="translations[{{ $locale }}][name]" maxlength="255" value="{{ old("translations.$locale.name", $translation['name'] ?? '') }}">

        <label for="description-{{ $locale }}">{{ __('Description') }}</label>
        <textarea id="description-{{ $locale }}" name="translations[{{ $locale }}][description]">{{ old("translations.$locale.description", $translation['description'] ?? '') }}</textarea>

        <label for="admin-notice-{{ $locale }}">{{ __('Admin notice') }}</label>
        <textarea id="admin-notice-{{ $locale }}" name="translations[{{ $locale }}][admin_notice]">{{ old("translations.$locale.admin_notice", $translation['admin_notice'] ?? '') }}</textarea>
    </fieldset>
@endforeach

<div class="actions">
    <button type="submit">{{ __('Save') }}</button>
    <a href="{{ route('eav_attributes.index') }}">{{ __('Cancel') }}</a>
</div>
