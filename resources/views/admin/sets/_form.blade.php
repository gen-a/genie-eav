@php($locales = config('polyglot.locales.all', []))

<label for="code">{{ __('Code') }}</label>
<input id="code" type="text" name="code" maxlength="36" value="{{ old('code', $set['code'] ?? '') }}">

@foreach ($locales as $locale)
    @php($translation = $set['translations'][$locale] ?? [])
    <fieldset>
        <legend>{{ strtoupper($locale) }}</legend>

        <label for="name-{{ $locale }}">{{ __('Name') }}</label>
        <input
            id="name-{{ $locale }}"
            type="text"
            name="translations[{{ $locale }}][name]"
            maxlength="255"
            value="{{ old("translations.$locale.name", $translation['name'] ?? '') }}"
        >

        <label for="description-{{ $locale }}">{{ __('Description') }}</label>
        <textarea
            id="description-{{ $locale }}"
            name="translations[{{ $locale }}][description]"
        >{{ old("translations.$locale.description", $translation['description'] ?? '') }}</textarea>
    </fieldset>
@endforeach

<div class="actions">
    <button type="submit">{{ __('Save') }}</button>
    <a href="{{ route('eav_sets.index') }}">{{ __('Cancel') }}</a>
</div>
