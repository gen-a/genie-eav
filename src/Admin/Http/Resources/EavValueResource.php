<?php

declare(strict_types=1);

namespace Genie\Eav\Admin\Http\Resources;

use Genie\Eav\Models\EavValue;

/** Serialize an EAV value and its detail for the Admin API. */
class EavValueResource
{
    /** @return array<string, mixed> */
    public function toArray(EavValue $value): array
    {
        $translations = [];
        $details = $value->details;
        foreach (config('polyglot.locales.all', []) as $locale) {
            $translations[$locale] = ['name' => $value->translate('name', $locale)];
        }

        $detailTranslations = [];
        foreach (config('polyglot.locales.all', []) as $locale) {
            $detailTranslations[$locale] = [
                'info' => $details?->translate('info', $locale),
                'href' => $details?->translate('href', $locale),
            ];
        }

        return [
            'id' => $value->getKey(),
            'attribute_id' => $value->getAttribute('attribute_id'),
            'position' => $value->getAttribute('position'),
            'translations' => $translations,
            'details' => [
                'color' => $details?->getAttribute('color') ?? '',
                'image' => $details?->getAttribute('image') ?? '',
                'src' => $details?->getAttribute('src') ?? '',
                'translations' => $detailTranslations,
            ],
            'created_at' => $value->getAttribute('created_at'),
            'updated_at' => $value->getAttribute('updated_at'),
        ];
    }
}
