@php($locales = config('polyglot.locales.all', []))
@php($detail = $value['details'] ?? [])

<label for="attribute_id">{{ __('Attribute') }}</label>
<select id="attribute_id" name="attribute_id" required>
    <option value="">{{ __('Select an attribute') }}</option>
    @foreach ($attributes as $attributeOption)
        <option value="{{ $attributeOption->id }}" @selected((string) old('attribute_id', $value['attribute_id'] ?? '') === (string) $attributeOption->id)>
            {{ $attributeOption->translate('name', config('polyglot.locales.default')) }}
        </option>
    @endforeach
</select>

<label for="position">{{ __('Position') }}</label>
<input id="position" type="number" min="0" name="position" value="{{ old('position', $value['position'] ?? 0) }}">

@foreach ($locales as $locale)
    @php($translation = $value['translations'][$locale] ?? [])
    @php($detailTranslation = $detail['translations'][$locale] ?? [])
    <fieldset>
        <legend>{{ strtoupper($locale) }}</legend>
        <label for="name-{{ $locale }}">{{ __('Name') }}</label>
        <input id="name-{{ $locale }}" type="text" name="translations[{{ $locale }}][name]" maxlength="255" value="{{ old("translations.$locale.name", $translation['name'] ?? '') }}">

        <label for="info-{{ $locale }}">{{ __('Info') }}</label>
        <textarea id="info-{{ $locale }}" name="details[translations][{{ $locale }}][info]">{{ old("details.translations.$locale.info", $detailTranslation['info'] ?? '') }}</textarea>

        <label for="href-{{ $locale }}">{{ __('Link') }}</label>
        <input id="href-{{ $locale }}" type="text" name="details[translations][{{ $locale }}][href]" maxlength="255" value="{{ old("details.translations.$locale.href", $detailTranslation['href'] ?? '') }}">
    </fieldset>
@endforeach

<label for="color">{{ __('Color') }}</label>
<input id="color" type="text" name="details[color]" maxlength="30" value="{{ old('details.color', $detail['color'] ?? '') }}">

@if (!empty($detail['src']))
    <p><img src="{{ $detail['src'] }}" alt="{{ __('Current value image') }}" style="max-width: 180px; max-height: 180px"></p>
    <label><input type="checkbox" name="details[remove_image]" value="1"> {{ __('Remove current image') }}</label>
@endif
<label for="image">{{ __('Image') }}</label>
<input id="image" type="file" name="details[image]" accept="image/*">

<div class="actions">
    <button type="submit">{{ __('Save') }}</button>
    <a href="{{ route('eav_values.index') }}">{{ __('Cancel') }}</a>
</div>
