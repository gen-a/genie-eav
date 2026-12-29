<?php

declare(strict_types=1);

namespace Genie\Eav\Admin\Actions\Sets;

use Genie\Eav\Models\EavSet;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Create or update an EAV set together with its translations.
 */
class SaveEavSet
{
    /**
     * Save an EAV set.
     *
     * Expected translation format:
     * [
     *     'en' => ['name' => '...', 'description' => '...'],
     *     'uk' => ['name' => '...', 'description' => ''],
     * ]
     *
     * @param array<string, mixed> $data
     */
    public function execute(array $data, ?EavSet $set = null): EavSet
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

        $attributes = array_intersect_key($data, array_flip(['code', 'position']));

        return DB::transaction(function () use ($set, $attributes, $translations, $hasTranslations): EavSet {
            if ($set === null) {
                /** @var EavSet $set */
                $set = EavSet::create([
                    ...$attributes,
                    'translations' => $translations,
                ]);

                return $set;
            }

            $set->update($attributes);
            if ($hasTranslations) {
                foreach ($translations as $locale => $translation) {
                    DB::table('eav_sets_translations')->updateOrInsert(
                        ['parent_id' => $set->getKey(), 'locale' => $locale],
                        array_intersect_key($translation, array_flip(['name', 'description']))
                    );
                }
            }

            return $set->refresh()->load('translations');
        });
    }
}
