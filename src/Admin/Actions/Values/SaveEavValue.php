<?php

declare(strict_types=1);

namespace Genie\Eav\Admin\Actions\Values;

use Genie\Eav\Models\EavValue;
use Genie\Eav\Models\EavValueDetail;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

/** Save an EAV value and its optional detail record in one transaction. */
class SaveEavValue
{
    /**
     * @param array<string, mixed> $data
     */
    public function execute(array $data, ?EavValue $value = null, ?UploadedFile $image = null): EavValue
    {
        $locales = config('polyglot.locales.all', []);
        $hasTranslations = array_key_exists('translations', $data);
        $hasDetails = array_key_exists('details', $data);
        $translations = $data['translations'] ?? [];
        $details = $data['details'] ?? [];

        if (! is_array($translations) || ! is_array($details)) {
            throw new InvalidArgumentException('Translations and details must be arrays.');
        }

        foreach (array_keys($translations) as $locale) {
            if (! in_array($locale, $locales, true)) {
                throw new InvalidArgumentException(sprintf('Unsupported locale [%s].', $locale));
            }
        }

        $detailTranslations = $details['translations'] ?? [];
        if (! is_array($detailTranslations)) {
            throw new InvalidArgumentException('Detail translations must be an array.');
        }
        foreach (array_keys($detailTranslations) as $locale) {
            if (! in_array($locale, $locales, true)) {
                throw new InvalidArgumentException(sprintf('Unsupported locale [%s].', $locale));
            }
        }

        $isNew = $value === null;
        $valueAttributes = array_intersect_key($data, array_flip(['attribute_id', 'position']));
        $detailAttributes = array_intersect_key($details, array_flip(['color']));
        $removeImage = (bool) ($details['remove_image'] ?? false);

        $newImagePath = null;

        try {
            return DB::transaction(function () use ($value, $valueAttributes, $translations, $details, $detailAttributes, $detailTranslations, $locales, $image, $removeImage, $hasTranslations, $hasDetails, $isNew, &$newImagePath): EavValue {
                if ($value === null) {
                    /** @var EavValue $value */
                    $value = EavValue::create($valueAttributes);
                } else {
                    $value->update($valueAttributes);
                }

                if ($hasTranslations || $isNew) {
                    $translationLocales = $isNew ? $locales : array_keys($translations);
                    foreach ($translationLocales as $locale) {
                        $translation = $translations[$locale] ?? [];
                        if (! is_array($translation)) {
                            throw new InvalidArgumentException(sprintf('Translation for locale [%s] must be an array.', $locale));
                        }

                        if (! $isNew && ! array_key_exists('name', $translation)) {
                            continue;
                        }

                        DB::table('eav_values_translations')->updateOrInsert(
                            [
                                'parent_id' => $value->getKey(),
                                'locale' => $locale,
                            ],
                            ['name' => $translation['name'] ?? '']
                        );
                    }
                }

                if ($hasDetails || $isNew) {
                    /** @var EavValueDetail $detail */
                    $detail = $value->details()->firstOrNew([]);
                    $detail->fill($detailAttributes);
                    $detail->value_id = $value->getKey();
                    $oldImage = (string) ($detail->image ?? '');

                    if ($image !== null) {
                        $fileName = Str::uuid()->toString() . '.' . $image->extension();
                        $storedPath = Storage::putFileAs(
                            'public' . EavValueDetail::FILES_ROOT_DIR,
                            $image,
                            $fileName
                        );
                        if ($storedPath === false) {
                            throw new RuntimeException('Unable to store the EAV value detail image.');
                        }
                        $newImagePath = $storedPath;
                        $detail->image = $fileName;
                    } elseif ($removeImage) {
                        $detail->image = '';
                    }

                    $detail->save();

                    if ($oldImage !== '' && ($image !== null || $removeImage)) {
                        $oldImagePath = 'public' . EavValueDetail::FILES_ROOT_DIR . '/' . $oldImage;
                        DB::afterCommit(static function () use ($oldImagePath): void {
                            Storage::delete($oldImagePath);
                        });
                    }

                    if (array_key_exists('translations', $details) || $isNew) {
                        $detailTranslationLocales = $isNew ? $locales : array_keys($detailTranslations);
                        foreach ($detailTranslationLocales as $locale) {
                            $translation = $detailTranslations[$locale] ?? [];
                            if (! is_array($translation)) {
                                throw new InvalidArgumentException(sprintf('Detail translation for locale [%s] must be an array.', $locale));
                            }

                            $translationAttributes = [];
                            foreach (['info', 'href'] as $field) {
                                if ($isNew || array_key_exists($field, $translation)) {
                                    $translationAttributes[$field] = $translation[$field] ?? '';
                                }
                            }
                            if ($translationAttributes === []) {
                                continue;
                            }

                            DB::table('eav_value_details_translations')->updateOrInsert(
                                [
                                    'parent_id' => $detail->getKey(),
                                    'locale' => $locale,
                                ],
                                $translationAttributes
                            );
                        }
                    }
                }

                return $value->refresh()->load(['translations', 'attribute', 'details.translations']);
            });
        } catch (Throwable $exception) {
            if ($newImagePath !== null) {
                Storage::delete($newImagePath);
            }

            throw $exception;
        }
    }
}
