<?php

declare(strict_types=1);

namespace Genie\Eav\Admin\Http\Requests;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/** Validate and normalize EAV value and detail input for Web and API. */
class ValueRequestData
{
    /** @return array<string, mixed> */
    public function validate(Request $request): array
    {
        $locales = config('polyglot.locales.all', []);
        $locales = is_array($locales) ? $locales : [];
        $rules = [
            'attribute_id' => ['required', 'integer', 'exists:eav_attributes,id'],
            'position' => ['sometimes', 'integer', 'min:0'],
            'translations' => $locales === [] ? ['sometimes', 'array'] : ['sometimes', 'array:' . implode(',', $locales)],
            'details' => ['sometimes', 'array'],
            'details.color' => ['nullable', 'string', 'max:30'],
            'details.remove_image' => ['sometimes', 'boolean'],
            'details.image' => ['sometimes', 'nullable', 'image', 'max:10240'],
            'details.translations' => $locales === [] ? ['sometimes', 'array'] : ['sometimes', 'array:' . implode(',', $locales)],
        ];

        foreach ($locales as $locale) {
            $rules["translations.{$locale}"] = ['sometimes', 'array:name'];
            $rules["details.translations.{$locale}"] = ['sometimes', 'array:info,href'];
            $rules["translations.{$locale}.name"] = ['nullable', 'string', 'max:255'];
            $rules["details.translations.{$locale}.info"] = ['nullable', 'string'];
            $rules["details.translations.{$locale}.href"] = ['nullable', 'string', 'max:255'];
        }

        $data = Validator::make(
            $request->all(),
            $rules,
            AdminValidationMessages::messages(),
            AdminValidationMessages::attributes($locales)
        )->validate();

        foreach ([
            'translations' => $data['translations'] ?? [],
            'details.translations' => $data['details']['translations'] ?? [],
        ] as $field => $translations) {
            if (! is_array($translations)) {
                continue;
            }

            $unknownLocales = array_diff(array_keys($translations), $locales);
            if ($unknownLocales !== []) {
                throw ValidationException::withMessages([
                    $field => [__('One or more translation locales are not supported.')],
                ]);
            }
        }

        if ($request->hasFile('details.image')) {
            $data['details']['image'] = $request->file('details.image');
        }

        return $data;
    }
}
