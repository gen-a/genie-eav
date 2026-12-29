<?php

declare(strict_types=1);

namespace Genie\Eav\Admin\Http\Requests;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Validate and normalize EAV set input shared by Web and API controllers.
 */
class SetRequestData
{
    /**
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    public function validate(Request $request): array
    {
        $locales = config('polyglot.locales.all', []);
        $locales = is_array($locales) ? $locales : [];
        $translationRules = [];

        foreach ($locales as $locale) {
            $translationRules["translations.{$locale}"] = ['sometimes', 'array:name,description'];
            $translationRules["translations.{$locale}.name"] = ['nullable', 'string', 'max:255'];
            $translationRules["translations.{$locale}.description"] = ['nullable', 'string'];
        }

        $validator = Validator::make($request->all(), [
            'code' => ['nullable', 'string', 'max:36'],
            'position' => ['sometimes', 'integer', 'min:0'],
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

        return $data;
    }
}
