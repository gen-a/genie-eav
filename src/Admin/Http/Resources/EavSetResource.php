<?php

declare(strict_types=1);

namespace Genie\Eav\Admin\Http\Resources;

use Genie\Eav\Models\EavSet;

/**
 * Serialize an EAV set for the Admin API.
 */
class EavSetResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(EavSet $set): array
    {
        $translations = [];

        foreach (config('polyglot.locales.all', []) as $locale) {
            $translations[$locale] = [
                'name' => $set->translate('name', $locale),
                'description' => $set->translate('description', $locale),
            ];
        }

        return [
            'id' => $set->getKey(),
            'code' => $set->getAttribute('code'),
            'position' => $set->getAttribute('position'),
            'translations' => $translations,
            'created_at' => $set->getAttribute('created_at'),
            'updated_at' => $set->getAttribute('updated_at'),
        ];
    }
}
