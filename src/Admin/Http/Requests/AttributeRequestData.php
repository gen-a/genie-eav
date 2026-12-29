<?php

declare(strict_types=1);

namespace Genie\Eav\Admin\Http\Requests;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/** Validate and normalize EAV attribute input shared by Web and API. */
class AttributeRequestData
{
    /**
     * @return array<string, mixed>
     * @throws ValidationException
     */
    public function validate(Request $request): array
    {
        $locales = config('polyglot.locales.all', []);
        $locales = is_array($locales) ? $locales : [];
        $translationRules = [];

        foreach ($locales as $locale) {
            $translationRules["translations.{$locale}"] = ['sometimes', 'array:name,description,admin_notice'];
            $translationRules["translations.{$locale}.name"] = ['nullable', 'string', 'max:255'];
            $translationRules["translations.{$locale}.description"] = ['nullable', 'string'];
            $translationRules["translations.{$locale}.admin_notice"] = ['nullable', 'string'];
        }

        $validator = Validator::make($request->all(), [
            'set_id' => ['required', 'integer', 'exists:eav_sets,id'],
            'code' => ['nullable', 'string', 'max:36'],
            'validator' => ['nullable', 'string'],
            'cast_type' => ['nullable', 'string', 'max:36'],
            'access_modifier' => ['nullable', 'string', 'max:36'],
            'sort_order' => ['nullable', 'string', 'max:36'],
            'unit' => ['nullable', 'string', 'max:36'],
            'is_primary' => ['sometimes', 'boolean'],
            'is_uni_lang' => ['sometimes', 'boolean'],
            'translations' => $locales === []
                ? ['sometimes', 'array']
                : ['sometimes', 'array:' . implode(',', $locales)],
            ...$translationRules,
        ], AdminValidationMessages::messages(), AdminValidationMessages::attributes($locales));

        $data = $validator->validate();

        if (isset($data['translations']) && is_array($data['translations'])) {
            $unknownLocales = array_diff(array_keys($data['translations']), $locales);
            if ($unknownLocales !== []) {
                throw ValidationException::withMessages([
                    'translations' => [__('One or more translation locales are not supported.')],
                ]);
            }
        }

        foreach (['is_primary', 'is_uni_lang'] as $field) {
            if (array_key_exists($field, $data)) {
                $data[$field] = filter_var($data[$field], FILTER_VALIDATE_BOOLEAN);
            }
        }

        return $data;
    }
}
