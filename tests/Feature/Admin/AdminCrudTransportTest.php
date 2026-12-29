<?php

declare(strict_types=1);

namespace Genie\Eav\Tests\Feature\Admin;

use Genie\Eav\Admin\Actions\Values\SaveEavValue;
use Genie\Eav\Models\EavAttribute;
use Genie\Eav\Models\EavSet;
use Genie\Eav\Models\EavValue;
use Genie\Eav\Tests\TestCase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;

class AdminCrudTransportTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('polyglot.locales.all', ['en', 'uk']);
        config()->set('polyglot.locales.default', 'en');
        Artisan::call('migrate', ['--force' => true]);
    }

    #[Test]
    public function it_performs_api_crud_for_sets_attributes_and_values(): void
    {
        $suffix = Str::lower(Str::random(10));

        $set = $this->postJson('/api/uk/admin/eav_sets', [
            'code' => $suffix . '-set',
            'translations' => ['en' => ['name' => 'Catalog'], 'uk' => ['name' => 'Каталог']],
        ])->assertCreated()
            ->assertJsonPath('data.code', $suffix . '-set')
            ->json('data');
        $setId = $set['id'];

        $this->patchJson('/api/uk/admin/eav_sets/' . $setId, ['code' => $suffix . '-set-updated'])
            ->assertOk()
            ->assertJsonPath('data.code', $suffix . '-set-updated');
        $this->getJson('/api/uk/admin/eav_sets/' . $setId)
            ->assertOk()
            ->assertJsonPath('data.translations.en.name', 'Catalog');

        $attribute = $this->postJson('/api/uk/admin/eav_attributes', [
            'set_id' => $setId,
            'code' => $suffix . '-color',
            'translations' => ['en' => ['name' => 'Color'], 'uk' => ['name' => 'Колір']],
        ])->assertCreated()
            ->assertJsonPath('data.set_id', $setId)
            ->json('data');
        $attributeId = $attribute['id'];

        $this->patchJson('/api/uk/admin/eav_attributes/' . $attributeId, [
            'set_id' => $setId,
            'code' => $suffix . '-shade',
        ])->assertOk()
            ->assertJsonPath('data.code', $suffix . '-shade');
        $this->getJson('/api/uk/admin/eav_attributes/' . $attributeId)
            ->assertOk()
            ->assertJsonPath('data.translations.en.name', 'Color');

        $value = $this->postJson('/api/uk/admin/eav_values', [
            'attribute_id' => $attributeId,
            'translations' => ['en' => ['name' => 'Red'], 'uk' => ['name' => 'Червоний']],
            'details' => [
                'color' => '#ff0000',
                'translations' => ['en' => ['info' => 'Warm red'], 'uk' => ['info' => 'Теплий червоний']],
            ],
        ])->assertCreated()
            ->assertJsonPath('data.details.color', '#ff0000')
            ->json('data');
        $valueId = $value['id'];

        $this->patchJson('/api/uk/admin/eav_values/' . $valueId, [
            'attribute_id' => $attributeId,
        ])->assertOk()
            ->assertJsonPath('data.attribute_id', $attributeId)
            ->assertJsonPath('data.translations.en.name', 'Red');
        $this->getJson('/api/uk/admin/eav_values/' . $valueId)
            ->assertOk()
            ->assertJsonPath('data.details.translations.en.info', 'Warm red');

        $this->deleteJson('/api/uk/admin/eav_values/' . $valueId)->assertNoContent();
        $this->deleteJson('/api/uk/admin/eav_attributes/' . $attributeId)->assertNoContent();
        $this->deleteJson('/api/uk/admin/eav_sets/' . $setId)->assertNoContent();

        self::assertDatabaseMissing('eav_values', ['id' => $valueId]);
        self::assertDatabaseMissing('eav_attributes', ['id' => $attributeId]);
        self::assertDatabaseMissing('eav_sets', ['id' => $setId]);
    }

    #[Test]
    public function it_performs_web_crud_for_sets_attributes_and_values(): void
    {
        $suffix = Str::lower(Str::random(10));

        $this->from('/uk/admin/eav_sets/create')
            ->post('/uk/admin/eav_sets', [
                'code' => $suffix . '-set',
                'translations' => ['en' => ['name' => 'Catalog'], 'uk' => ['name' => 'Каталог']],
            ])
            ->assertRedirect();
        $setId = EavSet::query()->where('code', $suffix . '-set')->value('id');

        $this->put('/uk/admin/eav_sets/' . $setId, ['code' => $suffix . '-set-updated'])
            ->assertRedirect('/uk/admin/eav_sets/' . $setId . '/edit');
        $this->get('/uk/admin/eav_sets/' . $setId . '/edit')
            ->assertOk()
            ->assertSee($suffix . '-set-updated');

        $this->post('/uk/admin/eav_attributes', [
            'set_id' => $setId,
            'code' => $suffix . '-color',
            'translations' => ['en' => ['name' => 'Color'], 'uk' => ['name' => 'Колір']],
        ])->assertRedirect();
        $attributeId = EavAttribute::query()->where('code', $suffix . '-color')->value('id');

        $this->put('/uk/admin/eav_attributes/' . $attributeId, [
            'set_id' => $setId,
            'code' => $suffix . '-shade',
        ])->assertRedirect('/uk/admin/eav_attributes/' . $attributeId . '/edit');
        $this->get('/uk/admin/eav_attributes/' . $attributeId . '/edit')
            ->assertOk()
            ->assertSee($suffix . '-shade');

        $this->post('/uk/admin/eav_values', [
            'attribute_id' => $attributeId,
            'translations' => ['en' => ['name' => 'Red'], 'uk' => ['name' => 'Червоний']],
            'details' => ['color' => '#ff0000'],
        ])->assertRedirect();
        $valueId = EavValue::query()->latest('id')->value('id');

        $this->put('/uk/admin/eav_values/' . $valueId, [
            'attribute_id' => $attributeId,
            'position' => 4,
            'details' => ['color' => '#cc0000'],
        ])->assertRedirect('/uk/admin/eav_values/' . $valueId . '/edit');
        $this->get('/uk/admin/eav_values/' . $valueId . '/edit')
            ->assertOk()
            ->assertSee('#cc0000');

        $this->delete('/uk/admin/eav_values/' . $valueId)->assertRedirect('/uk/admin/eav_values');
        $this->delete('/uk/admin/eav_attributes/' . $attributeId)->assertRedirect('/uk/admin/eav_attributes');
        $this->delete('/uk/admin/eav_sets/' . $setId)->assertRedirect('/uk/admin/eav_sets');

        self::assertDatabaseMissing('eav_values', ['id' => $valueId]);
        self::assertDatabaseMissing('eav_attributes', ['id' => $attributeId]);
        self::assertDatabaseMissing('eav_sets', ['id' => $setId]);
    }

    #[Test]
    public function it_filters_sorts_and_paginates_each_admin_list_on_both_transports(): void
    {
        $suffix = Str::lower(Str::random(10));
        $set = EavSet::create(['code' => $suffix . '-set']);
        EavSet::create(['code' => $suffix . '-set-zulu']);
        EavSet::create(['code' => $suffix . '-set-alpha']);

        EavAttribute::create([
            'set_id' => $set->getKey(),
            'code' => $suffix . '-attribute-zulu',
            'translations' => ['en' => ['name' => 'Zulu']],
        ]);
        EavAttribute::create([
            'set_id' => $set->getKey(),
            'code' => $suffix . '-attribute-alpha',
            'translations' => ['en' => ['name' => 'Alpha']],
        ]);

        $valueAttribute = EavAttribute::create([
            'set_id' => $set->getKey(),
            'code' => $suffix . '-value-attribute',
        ]);
        $saveValue = new SaveEavValue();
        $saveValue->execute([
            'attribute_id' => $valueAttribute->getKey(),
            'translations' => [
                'en' => ['name' => $suffix . '-value-zulu'],
                'uk' => ['name' => $suffix . '-value-zulu'],
            ],
        ]);
        $saveValue->execute([
            'attribute_id' => $valueAttribute->getKey(),
            'translations' => [
                'en' => ['name' => $suffix . '-value-alpha'],
                'uk' => ['name' => $suffix . '-value-alpha'],
            ],
        ]);

        $this->getJson('/api/uk/admin/eav_sets?search=' . $suffix . '-set&order=code-asc&per_page=1')
            ->assertOk()
            ->assertJsonPath('data.0.code', $suffix . '-set')
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('meta.per_page', 1);
        $this->get('/uk/admin/eav_sets?search=' . $suffix . '-set&order=code-asc&per_page=1')
            ->assertOk()
            ->assertViewHas('sets', static fn ($sets): bool => $sets->total() === 3 && $sets->perPage() === 1);

        $this->getJson('/api/uk/admin/eav_attributes?params[set]=' . $set->getKey() . '&order=code-asc&per_page=1')
            ->assertOk()
            ->assertJsonPath('data.0.code', $suffix . '-attribute-alpha')
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('meta.per_page', 1);
        $this->get('/uk/admin/eav_attributes?params[set]=' . $set->getKey() . '&order=code-asc&per_page=1')
            ->assertOk()
            ->assertViewHas(
                'attributes',
                static fn ($attributes): bool =>
                $attributes->total() === 3 && $attributes->first()?->code === $suffix . '-attribute-alpha'
            );

        $this->getJson('/api/uk/admin/eav_values?params[attribute]=' . $valueAttribute->getKey() . '&order=name-asc&per_page=1')
            ->assertOk()
            ->assertJsonPath('data.0.translations.en.name', $suffix . '-value-alpha')
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.per_page', 1);
        $this->get('/uk/admin/eav_values?params[attribute]=' . $valueAttribute->getKey() . '&order=name-asc&per_page=1')
            ->assertOk()
            ->assertViewHas(
                'values',
                static fn ($values): bool =>
                $values->total() === 2 && $values->first()?->translate('name', 'en') === $suffix . '-value-alpha'
            );
    }
}
