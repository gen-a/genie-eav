<?php

declare(strict_types=1);

namespace Genie\Eav\Admin\Http\Resources;

use Genie\Eav\Models\EavAttribute;

/** Serialize an EAV attribute for the Admin API. */
class EavAttributeResource
{
    /** @return array<string, mixed> */
    public function toArray(EavAttribute $attribute): array
    {
        $translations = [];
        foreach (config('polyglot.locales.all', []) as $locale) {
            $translations[$locale] = [
                'name' => $attribute->translate('name', $locale),
                'description' => $attribute->translate('description', $locale),
                'admin_notice' => $attribute->translate('admin_notice', $locale),
            ];
        }

        return [
            'id' => $attribute->getKey(),
            'set_id' => $attribute->getAttribute('set_id'),
            'code' => $attribute->getAttribute('code'),
            'validator' => $attribute->getAttribute('validator'),
            'cast_type' => $attribute->getAttribute('cast_type'),
            'access_modifier' => $attribute->getAttribute('access_modifier'),
            'sort_order' => $attribute->getAttribute('sort_order'),
            'unit' => $attribute->getAttribute('unit'),
            'is_primary' => $attribute->getAttribute('is_primary'),
            'is_uni_lang' => $attribute->getAttribute('is_uni_lang'),
            'position' => $attribute->getAttribute('position'),
            'translations' => $translations,
            'created_at' => $attribute->getAttribute('created_at'),
            'updated_at' => $attribute->getAttribute('updated_at'),
        ];
    }
}
