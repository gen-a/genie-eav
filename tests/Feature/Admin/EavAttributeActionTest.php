<?php

declare(strict_types=1);

namespace Genie\Eav\Tests\Feature\Admin;

use Genie\Eav\Admin\Actions\Attributes\DeleteEavAttribute;
use Genie\Eav\Admin\Actions\Attributes\SaveEavAttribute;
use Genie\Eav\Admin\Actions\Values\SaveEavValue;
use Genie\Eav\Models\EavAttribute;
use Genie\Eav\Models\EavSet;
use Genie\Eav\Tests\TestCase;
use Illuminate\Support\Facades\Artisan;
use PHPUnit\Framework\Attributes\Test;

class EavAttributeActionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config()->set('polyglot.locales.all', ['en', 'uk']);
        config()->set('polyglot.locales.default', 'en');
        Artisan::call('migrate', ['--force' => true]);
    }

    #[Test]
    public function it_creates_and_updates_an_attribute_with_translations(): void
    {
        $set = EavSet::create([
            'code' => 'products',
            'translations' => [
                'en' => ['name' => 'Products', 'description' => ''],
                'uk' => ['name' => 'Товари', 'description' => ''],
            ],
        ]);

        $action = new SaveEavAttribute();
        $attribute = $action->execute([
            'set_id' => $set->getKey(),
            'code' => 'weight',
            'cast_type' => 'float',
            'access_modifier' => 'public',
            'sort_order' => 'name',
            'unit' => 'kg',
            'is_primary' => true,
            'is_uni_lang' => false,
            'translations' => [
                'en' => ['name' => 'Weight', 'description' => 'Product weight', 'admin_notice' => 'Use kilograms'],
                'uk' => ['name' => 'Вага', 'description' => 'Вага товару', 'admin_notice' => 'У кілограмах'],
            ],
        ]);

        self::assertSame('weight', $attribute->code);
        self::assertSame('Weight', $attribute->translate('name', 'en'));
        self::assertSame('Вага', $attribute->translate('name', 'uk'));
        self::assertTrue($attribute->is_primary);

        $attribute = $action->execute([
            'set_id' => $set->getKey(),
            'code' => 'mass',
            'translations' => [
                'en' => ['name' => 'Mass', 'description' => '', 'admin_notice' => ''],
                'uk' => ['name' => 'Маса', 'description' => '', 'admin_notice' => ''],
            ],
        ], $attribute);

        self::assertSame('mass', $attribute->code);
        self::assertSame('Mass', $attribute->translate('name', 'en'));
    }

    #[Test]
    public function it_preserves_translations_when_a_partial_update_omits_them(): void
    {
        $set = EavSet::create(['code' => 'products']);
        $action = new SaveEavAttribute();
        $attribute = $action->execute([
            'set_id' => $set->getKey(),
            'code' => 'color',
            'translations' => [
                'en' => ['name' => 'Color'],
                'uk' => ['name' => 'Колір'],
            ],
        ]);

        $updated = $action->execute(['code' => 'shade'], $attribute);

        self::assertSame('shade', $updated->code);
        self::assertSame('Color', $updated->translate('name', 'en'));
        self::assertSame('Колір', $updated->translate('name', 'uk'));
    }

    #[Test]
    public function it_can_add_a_translation_locale_after_creation(): void
    {
        $set = EavSet::create(['code' => 'products']);
        $action = new SaveEavAttribute();
        $attribute = $action->execute([
            'set_id' => $set->getKey(),
            'code' => 'color',
            'translations' => ['en' => ['name' => 'Color']],
        ]);

        $updated = $action->execute([
            'set_id' => $set->getKey(),
            'translations' => ['uk' => ['name' => 'Колір']],
        ], $attribute);

        self::assertSame('Color', $updated->translate('name', 'en'));
        self::assertSame('Колір', $updated->translate('name', 'uk'));
    }

    #[Test]
    public function it_deletes_an_attribute(): void
    {
        $set = EavSet::create(['code' => 'products']);
        $attribute = EavAttribute::create([
            'set_id' => $set->getKey(),
            'code' => 'temporary',
            'translations' => ['en' => ['name' => 'Temporary'], 'uk' => ['name' => 'Тимчасовий']],
        ]);

        $value = (new SaveEavValue())->execute([
            'attribute_id' => $attribute->getKey(),
            'translations' => ['en' => ['name' => 'Red']],
            'details' => [
                'color' => '#ff0000',
                'translations' => ['en' => ['info' => 'Warm red']],
            ],
        ]);
        $detailId = $value->details?->getKey();

        self::assertTrue((new DeleteEavAttribute())->execute($attribute));
        self::assertDatabaseMissing('eav_attributes', ['id' => $attribute->getKey()]);
        self::assertDatabaseMissing('eav_attributes_translations', ['parent_id' => $attribute->getKey()]);
        self::assertDatabaseMissing('eav_values', ['id' => $value->getKey()]);
        self::assertDatabaseMissing('eav_values_translations', ['parent_id' => $value->getKey()]);
        self::assertDatabaseMissing('eav_value_details', ['id' => $detailId]);
        self::assertDatabaseMissing('eav_value_details_translations', ['parent_id' => $detailId]);
    }
}
