<?php

declare(strict_types=1);

namespace Genie\Eav\Tests\Feature\Admin;

use Genie\Eav\Admin\Actions\Sets\DeleteEavSet;
use Genie\Eav\Admin\Actions\Sets\SaveEavSet;
use Genie\Eav\Admin\Actions\Values\SaveEavValue;
use Genie\Eav\Models\EavAttribute;
use Genie\Eav\Models\EavSet;
use Genie\Eav\Tests\TestCase;
use Illuminate\Support\Facades\Artisan;
use PHPUnit\Framework\Attributes\Test;

class EavSetActionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('polyglot.locales.all', ['en', 'uk']);
        config()->set('polyglot.locales.default', 'en');
        Artisan::call('migrate', ['--force' => true]);
    }

    #[Test]
    public function it_creates_and_updates_a_set_with_translations(): void
    {
        $action = new SaveEavSet();
        $set = $action->execute([
            'code' => 'products',
            'translations' => [
                'en' => ['name' => 'Products', 'description' => 'Product attributes'],
                'uk' => ['name' => 'Товари', 'description' => 'Атрибути товарів'],
            ],
        ]);

        self::assertSame('products', $set->code);
        self::assertSame('Products', $set->translate('name', 'en'));
        self::assertSame('Товари', $set->translate('name', 'uk'));

        $set = $action->execute([
            'code' => 'catalog',
            'translations' => [
                'en' => ['name' => 'Catalog', 'description' => ''],
                'uk' => ['name' => 'Каталог', 'description' => ''],
            ],
        ], $set);

        self::assertSame('catalog', $set->code);
        self::assertSame('Catalog', $set->translate('name', 'en'));
        self::assertSame('Каталог', $set->translate('name', 'uk'));
    }

    #[Test]
    public function it_preserves_translations_when_a_partial_update_omits_them(): void
    {
        $action = new SaveEavSet();
        $set = $action->execute([
            'code' => 'products',
            'translations' => [
                'en' => ['name' => 'Products'],
                'uk' => ['name' => 'Товари'],
            ],
        ]);

        $updated = $action->execute(['code' => 'catalog'], $set);

        self::assertSame('catalog', $updated->code);
        self::assertSame('Products', $updated->translate('name', 'en'));
        self::assertSame('Товари', $updated->translate('name', 'uk'));
    }

    #[Test]
    public function it_can_add_a_translation_locale_after_creation(): void
    {
        $action = new SaveEavSet();
        $set = $action->execute([
            'code' => 'products',
            'translations' => ['en' => ['name' => 'Products']],
        ]);

        $updated = $action->execute([
            'translations' => ['uk' => ['name' => 'Товари']],
        ], $set);

        self::assertSame('Products', $updated->translate('name', 'en'));
        self::assertSame('Товари', $updated->translate('name', 'uk'));
    }

    #[Test]
    public function it_deletes_a_set(): void
    {
        $set = EavSet::create([
            'code' => 'temporary',
            'translations' => [
                'en' => ['name' => 'Temporary', 'description' => ''],
                'uk' => ['name' => 'Тимчасовий', 'description' => ''],
            ],
        ]);

        $attribute = EavAttribute::create([
            'set_id' => $set->getKey(),
            'code' => 'color',
            'translations' => ['en' => ['name' => 'Color']],
        ]);
        $value = (new SaveEavValue())->execute([
            'attribute_id' => $attribute->getKey(),
            'translations' => ['en' => ['name' => 'Red']],
            'details' => ['color' => '#ff0000'],
        ]);
        $detailId = $value->details?->getKey();

        self::assertTrue((new DeleteEavSet())->execute($set));
        self::assertDatabaseMissing('eav_sets', ['id' => $set->getKey()]);
        self::assertDatabaseMissing('eav_sets_translations', ['parent_id' => $set->getKey()]);
        self::assertDatabaseMissing('eav_attributes', ['id' => $attribute->getKey()]);
        self::assertDatabaseMissing('eav_values', ['id' => $value->getKey()]);
        self::assertDatabaseMissing('eav_value_details', ['id' => $detailId]);
    }
}
