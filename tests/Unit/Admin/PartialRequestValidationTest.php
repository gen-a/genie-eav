<?php

declare(strict_types=1);

namespace Genie\Eav\Tests\Unit\Admin;

use Genie\Eav\Admin\Http\Requests\AttributeRequestData;
use Genie\Eav\Admin\Http\Requests\ValueRequestData;
use Genie\Eav\Tests\TestCase;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\Test;

class PartialRequestValidationTest extends TestCase
{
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
