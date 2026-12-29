<?php

declare(strict_types=1);

namespace Genie\Eav\Admin\Actions\Attributes;

use Genie\Eav\Models\EavAttribute;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** Create or update an EAV attribute together with its translations. */
class SaveEavAttribute
{
    /**
     * @param array<string, mixed> $data
     */
    public function execute(array $data, ?EavAttribute $attribute = null): EavAttribute
    {
        $locales = config('polyglot.locales.all', []);
        $hasTranslations = array_key_exists('translations', $data);
        $translations = $data['translations'] ?? [];

        if (! is_array($translations)) {
            throw new InvalidArgumentException('The translations value must be an array.');
        }

        foreach ($translations as $locale => $translation) {
            if (! in_array($locale, $locales, true)) {
                throw new InvalidArgumentException(sprintf('Unsupported locale [%s].', $locale));
            }
            if (! is_array($translation)) {
                throw new InvalidArgumentException(sprintf('Translation for locale [%s] must be an array.', $locale));
            }
        }

        $fields = [
            'set_id', 'code', 'validator', 'cast_type', 'access_modifier',
            'sort_order', 'unit', 'is_primary', 'is_uni_lang',
        ];
        $attributes = array_intersect_key($data, array_flip($fields));

        return DB::transaction(function () use ($attribute, $attributes, $translations, $hasTranslations): EavAttribute {
            if ($attribute === null) {
                /** @var EavAttribute $attribute */
                $attribute = EavAttribute::create([
                    ...$attributes,
                    'translations' => $translations,
                ]);

                return $attribute->load('translations');
            }

            $attribute->update($attributes);
            if ($hasTranslations) {
                foreach ($translations as $locale => $translation) {
                    DB::table('eav_attributes_translations')->updateOrInsert(
                        ['parent_id' => $attribute->getKey(), 'locale' => $locale],
                        array_intersect_key($translation, array_flip(['name', 'description', 'admin_notice']))
                    );
                }
            }

            return $attribute->refresh()->load('translations');
        });
    }
}
