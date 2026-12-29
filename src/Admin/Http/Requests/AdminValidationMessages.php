<?php

declare(strict_types=1);

namespace Genie\Eav\Admin\Http\Requests;

/** Shared translated validation messages and field labels for Admin inputs. */
final class AdminValidationMessages
{
    /** @return array<string, string> */
    public static function messages(): array
    {
        return [
            'required' => __('The :attribute field is required.'),
            'integer' => __('The :attribute must be an integer.'),
            'exists' => __('The selected :attribute is invalid.'),
            'string' => __('The :attribute must be a string.'),
            'array' => __('The :attribute must be an array.'),
            'boolean' => __('The :attribute must be true or false.'),
            'image' => __('The :attribute must be an image.'),
            'max' => __('The :attribute may not be greater than :max.'),
            'details.image.max' => __('The image may not be greater than :max kilobytes.'),
            'min' => __('The :attribute must be at least :min.'),
        ];
    }

    /**
     * @param array<int, mixed> $locales
     * @return array<string, string>
     */
    public static function attributes(array $locales): array
    {
        $attributes = [
            'code' => __('Code'),
            'position' => __('Position'),
            'set_id' => __('Set'),
            'attribute_id' => __('Attribute'),
            'validator' => __('Validator'),
            'cast_type' => __('Cast type'),
            'access_modifier' => __('Access modifier'),
            'sort_order' => __('Sort order'),
            'unit' => __('Unit'),
            'is_primary' => __('Primary attribute'),
            'is_uni_lang' => __('Unilingual'),
            'translations' => __('Translations'),
            'details' => __('Details'),
            'details.color' => __('Color'),
            'details.remove_image' => __('Remove current image'),
            'details.image' => __('Image'),
            'details.translations' => __('Translations'),
        ];

        foreach ($locales as $locale) {
            if (! is_string($locale)) {
                continue;
            }

            foreach (['name', 'description', 'admin_notice'] as $field) {
                $attributes["translations.{$locale}.{$field}"] = __(match ($field) {
                    'name' => 'Name',
                    'description' => 'Description',
                    default => 'Admin notice',
                });
            }

            foreach (['info', 'href'] as $field) {
                $attributes["details.translations.{$locale}.{$field}"] = __($field === 'info' ? 'Info' : 'Link');
            }
        }

        return $attributes;
    }
}
