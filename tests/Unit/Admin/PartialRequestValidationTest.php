<?php

declare(strict_types=1);

namespace Genie\Eav\Tests\Unit\Admin;

use Genie\Eav\Admin\Http\Requests\AttributeRequestData;
use Genie\Eav\Admin\Http\Requests\ValueRequestData;
use Genie\Eav\Models\EavAttribute;
use Genie\Eav\Models\EavSet;
use Genie\Eav\Tests\TestCase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\Test;

class PartialRequestValidationTest extends TestCase
{
    private EavAttribute $attribute;

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('polyglot.locales.all', ['en', 'uk']);
        Artisan::call('migrate', ['--force' => true]);

        $set = EavSet::create(['code' => 'products']);
        $this->attribute = EavAttribute::create([
            'set_id' => $set->getKey(),
            'code' => 'color',
        ]);
    }

    #[Test]
    public function it_requires_set_id_for_attribute_patch(): void
    {
        $request = Request::create('/api/eav_attributes/1', 'PATCH', ['code' => 'shade']);

        try {
            (new AttributeRequestData())->validate($request);
            self::fail('Expected missing set_id to fail validation.');
        } catch (ValidationException $exception) {
            self::assertArrayHasKey('set_id', $exception->errors());
        }
    }

    #[Test]
    public function it_requires_attribute_id_for_value_patch(): void
    {
        $request = Request::create('/api/eav_values/1', 'PATCH', ['position' => 3]);

        try {
            (new ValueRequestData())->validate($request);
            self::fail('Expected missing attribute_id to fail validation.');
        } catch (ValidationException $exception) {
            self::assertArrayHasKey('attribute_id', $exception->errors());
        }
    }

    #[Test]
    public function it_rejects_unsupported_value_translation_locales_as_validation_errors(): void
    {
        config()->set('polyglot.locales.all', []);
        $request = Request::create('/api/eav_values/1', 'PATCH', [
            'attribute_id' => $this->attribute->getKey(),
            'translations' => ['de' => ['name' => 'Rot']],
        ]);

        try {
            (new ValueRequestData())->validate($request);
            self::fail('Expected unsupported locale validation to fail.');
        } catch (ValidationException $exception) {
            self::assertArrayHasKey('translations', $exception->errors());
        }
    }

    #[Test]
    public function it_rejects_unsupported_detail_translation_locales_as_validation_errors(): void
    {
        config()->set('polyglot.locales.all', []);
        $request = Request::create('/api/eav_values/1', 'PATCH', [
            'attribute_id' => $this->attribute->getKey(),
            'details' => [
                'translations' => ['de' => ['info' => 'Rot']],
            ],
        ]);

        try {
            (new ValueRequestData())->validate($request);
            self::fail('Expected unsupported locale validation to fail.');
        } catch (ValidationException $exception) {
            self::assertArrayHasKey('details.translations', $exception->errors());
        }
    }

    #[Test]
    public function it_handles_a_missing_locale_list_in_set_and_attribute_validation(): void
    {
        config()->set('polyglot.locales.all', null);

        $setRequest = Request::create('/admin/eav_sets', 'POST', [
            'translations' => ['en' => ['name' => 'Products']],
        ]);
        try {
            (new \Genie\Eav\Admin\Http\Requests\SetRequestData())->validate($setRequest);
            self::fail('Expected unsupported locale validation to fail.');
        } catch (ValidationException $exception) {
            self::assertArrayHasKey('translations', $exception->errors());
        }

        $attributeRequest = Request::create('/admin/eav_attributes', 'POST', [
            'set_id' => $this->attribute->set_id,
            'translations' => ['en' => ['name' => 'Color']],
        ]);
        try {
            (new AttributeRequestData())->validate($attributeRequest);
            self::fail('Expected unsupported locale validation to fail.');
        } catch (ValidationException $exception) {
            self::assertArrayHasKey('translations', $exception->errors());
        }
    }

}
