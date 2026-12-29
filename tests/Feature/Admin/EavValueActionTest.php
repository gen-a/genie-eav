<?php

declare(strict_types=1);

namespace Genie\Eav\Tests\Feature\Admin;

use Genie\Eav\Admin\Actions\Values\DeleteEavValue;
use Genie\Eav\Admin\Actions\Values\SaveEavValue;
use Genie\Eav\Models\EavAttribute;
use Genie\Eav\Models\EavSet;
use Genie\Eav\Tests\TestCase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;

class EavValueActionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('polyglot.locales.all', ['en', 'uk']);
        config()->set('polyglot.locales.default', 'en');
        Artisan::call('migrate', ['--force' => true]);
    }

    #[Test]
    public function it_saves_a_value_and_its_detail_translations_together(): void
    {
        $set = EavSet::create(['code' => 'products', 'translations' => ['en' => ['name' => 'Products'], 'uk' => ['name' => 'Товари']]]);
        $attribute = EavAttribute::create(['set_id' => $set->getKey(), 'code' => 'color', 'translations' => ['en' => ['name' => 'Color'], 'uk' => ['name' => 'Колір']]]);

        $value = (new SaveEavValue())->execute([
            'attribute_id' => $attribute->getKey(),
            'translations' => ['en' => ['name' => 'Red'], 'uk' => ['name' => 'Червоний']],
            'details' => [
                'color' => '#ff0000',
                'translations' => ['en' => ['info' => 'Warm red', 'href' => '/red'], 'uk' => ['info' => 'Теплий червоний', 'href' => '/red']],
            ],
        ]);

        self::assertSame('Red', $value->translate('name', 'en'));
        self::assertSame('Червоний', $value->translate('name', 'uk'));
        self::assertSame('#ff0000', $value->details?->color);
        self::assertSame('Warm red', $value->details?->translate('info', 'en'));
        self::assertSame('/red', $value->details?->translate('href', 'uk'));

        $updated = (new SaveEavValue())->execute([
            'attribute_id' => $attribute->getKey(),
            'translations' => ['en' => ['name' => 'Dark red'], 'uk' => ['name' => 'Темно-червоний']],
            'details' => ['color' => '#990000', 'translations' => ['en' => ['info' => 'Dark'], 'uk' => ['info' => 'Темний']]],
        ], $value);

        self::assertSame('Dark red', $updated->translate('name', 'en'));
        self::assertSame('#990000', $updated->details?->color);
        self::assertSame('Dark', $updated->details?->translate('info', 'en'));
    }

    #[Test]
    public function it_preserves_translations_and_details_when_a_partial_update_omits_them(): void
    {
        $set = EavSet::create(['code' => 'products']);
        $attribute = EavAttribute::create(['set_id' => $set->getKey(), 'code' => 'color']);
        $action = new SaveEavValue();
        $value = $action->execute([
            'attribute_id' => $attribute->getKey(),
            'translations' => ['en' => ['name' => 'Red'], 'uk' => ['name' => 'Червоний']],
            'details' => [
                'color' => '#ff0000',
                'translations' => ['en' => ['info' => 'Warm red'], 'uk' => ['info' => 'Теплий червоний']],
            ],
        ]);

        $updated = $action->execute(['position' => 2], $value);

        self::assertSame('Red', $updated->translate('name', 'en'));
        self::assertSame('Червоний', $updated->translate('name', 'uk'));
        self::assertSame('#ff0000', $updated->details?->color);
        self::assertSame('Warm red', $updated->details?->translate('info', 'en'));
        self::assertSame('Теплий червоний', $updated->details?->translate('info', 'uk'));
    }

    #[Test]
    public function it_preserves_unsubmitted_locales_and_fields_during_translation_updates(): void
    {
        $set = EavSet::create(['code' => 'products']);
        $attribute = EavAttribute::create(['set_id' => $set->getKey(), 'code' => 'color']);
        $action = new SaveEavValue();
        $value = $action->execute([
            'attribute_id' => $attribute->getKey(),
            'translations' => ['en' => ['name' => 'Red'], 'uk' => ['name' => 'Червоний']],
            'details' => [
                'translations' => [
                    'en' => ['info' => 'Warm red', 'href' => '/red'],
                    'uk' => ['info' => 'Теплий червоний', 'href' => '/chervonyi'],
                ],
            ],
        ]);

        $updated = $action->execute([
            'attribute_id' => $attribute->getKey(),
            'translations' => ['en' => ['name' => 'Crimson']],
            'details' => ['translations' => ['en' => ['info' => 'Deep red']]],
        ], $value);

        self::assertSame('Crimson', $updated->translate('name', 'en'));
        self::assertSame('Червоний', $updated->translate('name', 'uk'));
        self::assertSame('Deep red', $updated->details?->translate('info', 'en'));
        self::assertSame('/red', $updated->details?->translate('href', 'en'));
        self::assertSame('Теплий червоний', $updated->details?->translate('info', 'uk'));
        self::assertSame('/chervonyi', $updated->details?->translate('href', 'uk'));
    }

    #[Test]
    public function it_deletes_a_value_and_its_detail(): void
    {
        $set = EavSet::create(['code' => 'products', 'translations' => ['en' => ['name' => 'Products'], 'uk' => ['name' => 'Товари']]]);
        $attribute = EavAttribute::create(['set_id' => $set->getKey(), 'code' => 'size', 'translations' => ['en' => ['name' => 'Size'], 'uk' => ['name' => 'Розмір']]]);
        $value = (new SaveEavValue())->execute([
            'attribute_id' => $attribute->getKey(),
            'translations' => ['en' => ['name' => 'Large']],
            'details' => ['color' => '#ffffff'],
        ]);
        $detailId = $value->details?->getKey();

        (new DeleteEavValue())->execute($value);

        self::assertDatabaseMissing('eav_values', ['id' => $value->getKey()]);
        self::assertDatabaseMissing('eav_value_details', ['id' => $detailId]);
    }
    #[Test]
    public function it_replaces_and_removes_detail_images_without_leaving_old_files(): void
    {
        Storage::fake();

        $set = EavSet::create(['code' => 'products']);
        $attribute = EavAttribute::create(['set_id' => $set->getKey(), 'code' => 'image']);
        $action = new SaveEavValue();
        $value = $action->execute(
            ['attribute_id' => $attribute->getKey(), 'details' => []],
            null,
            UploadedFile::fake()->create('first.png', 10, 'image/png')
        );

        $firstImage = (string) $value->details?->image;
        $firstPath = 'public' . \Genie\Eav\Models\EavValueDetail::FILES_ROOT_DIR . '/' . $firstImage;
        self::assertNotSame('', $firstImage);
        Storage::assertExists($firstPath);

        $updated = $action->execute(
            ['details' => []],
            $value,
            UploadedFile::fake()->create('second.png', 10, 'image/png')
        );

        $secondImage = (string) $updated->details?->image;
        $secondPath = 'public' . \Genie\Eav\Models\EavValueDetail::FILES_ROOT_DIR . '/' . $secondImage;
        self::assertNotSame($firstImage, $secondImage);
        Storage::assertMissing($firstPath);
        Storage::assertExists($secondPath);

        $removed = $action->execute(['details' => ['remove_image' => true]], $updated);
        self::assertSame('', $removed->details?->image);
        Storage::assertMissing($secondPath);
    }

    #[Test]
    public function it_removes_detail_image_after_value_deletion(): void
    {
        Storage::fake();

        $set = EavSet::create(['code' => 'products']);
        $attribute = EavAttribute::create(['set_id' => $set->getKey(), 'code' => 'image']);
        $value = (new SaveEavValue())->execute(
            ['attribute_id' => $attribute->getKey(), 'details' => []],
            null,
            UploadedFile::fake()->create('image.png', 10, 'image/png')
        );
        $imagePath = 'public' . \Genie\Eav\Models\EavValueDetail::FILES_ROOT_DIR . '/' . $value->details?->image;
        Storage::assertExists($imagePath);

        (new DeleteEavValue())->execute($value);

        Storage::assertMissing($imagePath);
    }

}
