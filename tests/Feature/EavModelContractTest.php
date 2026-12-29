<?php

declare(strict_types=1);

namespace Genie\Eav\Tests\Feature;

use Genie\Eav\Admin\Actions\Values\SaveEavValue;
use Genie\Eav\Models\EavAttribute;
use Genie\Eav\Models\EavSet;
use Genie\Eav\Models\EavValue;
use Genie\Eav\Tests\TestCase;
use Illuminate\Support\Facades\Artisan;
use PHPUnit\Framework\Attributes\Test;

class EavModelContractTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config()->set('polyglot.locales.all', ['en', 'uk']);
        config()->set('polyglot.locales.default', 'en');
        Artisan::call('migrate', ['--force' => true]);
    }

    #[Test]
    public function it_resolves_eav_relationships_and_casts_translated_value_names(): void
    {
        $set = EavSet::create(['code' => 'products']);
        $attribute = EavAttribute::create([
            'set_id' => $set->getKey(),
            'code' => 'quantity',
            'cast_type' => 'integer',
        ]);
        $value = (new SaveEavValue())->execute([
            'attribute_id' => $attribute->getKey(),
            'translations' => ['en' => ['name' => '42']],
            'details' => ['color' => '#ffffff'],
        ]);

        self::assertSame($set->getKey(), $attribute->set->getKey());
        self::assertSame($attribute->getKey(), $set->attributes->firstOrFail()->getKey());
        self::assertSame($attribute->getKey(), $value->attribute->getKey());
        self::assertSame($value->getKey(), $attribute->values->firstOrFail()->getKey());
        self::assertSame($value->getKey(), $value->details?->value?->getKey());

        $labeledValue = EavValue::query()
            ->where('eav_values.id', $value->getKey())
            ->labeled()
            ->firstOrFail();

        self::assertSame(42, $labeledValue->name);
        self::assertSame('42', $value->translate('name', 'en'));
    }
}
