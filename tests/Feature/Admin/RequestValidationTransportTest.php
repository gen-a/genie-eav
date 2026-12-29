<?php

declare(strict_types=1);

namespace Genie\Eav\Tests\Feature\Admin;

use Genie\Eav\Models\EavAttribute;
use Genie\Eav\Models\EavSet;
use Genie\Eav\Models\EavValue;
use Genie\Eav\Tests\TestCase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;

class RequestValidationTransportTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('polyglot.locales.all', ['en', 'uk']);
        config()->set('polyglot.locales.default', 'en');
        Artisan::call('migrate', ['--force' => true]);
    }

    #[Test]
    public function it_returns_equivalent_set_validation_errors_for_web_and_api(): void
    {
        $this->from('/admin/eav_sets/create')
            ->post('/admin/eav_sets', ['translations' => ['de' => ['name' => 'Products']]])
            ->assertRedirect('/admin/eav_sets/create')
            ->assertSessionHasErrors(['translations']);

        $this->postJson('/api/admin/eav_sets', ['translations' => ['de' => ['name' => 'Products']]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['translations']);
    }

    #[Test]
    public function it_returns_equivalent_attribute_validation_errors_for_web_and_api(): void
    {
        $this->from('/admin/eav_attributes/create')
            ->post('/admin/eav_attributes', ['code' => 'color'])
            ->assertRedirect('/admin/eav_attributes/create')
            ->assertSessionHasErrors(['set_id']);

        $this->postJson('/api/uk/admin/eav_attributes', ['code' => 'color'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['set_id']);
    }

    #[Test]
    public function it_returns_equivalent_value_validation_errors_for_web_and_api(): void
    {
        $this->from('/admin/eav_values/create')
            ->post('/admin/eav_values', ['translations' => ['en' => ['name' => 'Red']]])
            ->assertRedirect('/admin/eav_values/create')
            ->assertSessionHasErrors(['attribute_id']);

        $this->postJson('/api/admin/eav_values', ['translations' => ['en' => ['name' => 'Red']]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['attribute_id']);
    }

    #[Test]
    public function it_rejects_non_array_locale_translation_values_on_web_and_api(): void
    {
        $set = EavSet::create(['code' => 'products']);
        $attribute = EavAttribute::create(['set_id' => $set->getKey(), 'code' => 'color']);

        $setInput = ['translations' => ['en' => 'invalid']];
        $this->from('/admin/eav_sets/create')
            ->post('/admin/eav_sets', $setInput)
            ->assertRedirect('/admin/eav_sets/create')
            ->assertSessionHasErrors(['translations.en']);
        $this->postJson('/api/admin/eav_sets', $setInput)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['translations.en']);

        $attributeInput = ['set_id' => $set->getKey(), 'translations' => ['en' => 'invalid']];
        $this->from('/admin/eav_attributes/create')
            ->post('/admin/eav_attributes', $attributeInput)
            ->assertRedirect('/admin/eav_attributes/create')
            ->assertSessionHasErrors(['translations.en']);
        $this->postJson('/api/admin/eav_attributes', $attributeInput)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['translations.en']);

        $valueInput = [
            'attribute_id' => $attribute->getKey(),
            'translations' => ['en' => 'invalid'],
            'details' => ['translations' => ['en' => 'invalid']],
        ];
        $this->from('/admin/eav_values/create')
            ->post('/admin/eav_values', $valueInput)
            ->assertRedirect('/admin/eav_values/create')
            ->assertSessionHasErrors(['translations.en', 'details.translations.en']);
        $this->postJson('/api/admin/eav_values', $valueInput)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['translations.en', 'details.translations.en']);
    }

    #[Test]
    public function it_requires_parent_ids_for_attribute_and_value_patch_requests_on_web_and_api(): void
    {
        $set = EavSet::create(['code' => 'products']);
        $attribute = EavAttribute::create(['set_id' => $set->getKey(), 'code' => 'color']);
        $value = EavValue::create(['attribute_id' => $attribute->getKey()]);

        $this->from('/admin/eav_attributes/' . $attribute->getKey() . '/edit')
            ->patch('/admin/eav_attributes/' . $attribute->getKey(), ['code' => 'shade'])
            ->assertRedirect('/admin/eav_attributes/' . $attribute->getKey() . '/edit')
            ->assertSessionHasErrors(['set_id']);

        $this->patchJson('/api/admin/eav_attributes/' . $attribute->getKey(), ['code' => 'shade'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['set_id']);

        $this->from('/admin/eav_values/' . $value->getKey() . '/edit')
            ->patch('/admin/eav_values/' . $value->getKey(), ['position' => 2])
            ->assertRedirect('/admin/eav_values/' . $value->getKey() . '/edit')
            ->assertSessionHasErrors(['attribute_id']);

        $this->patchJson('/api/admin/eav_values/' . $value->getKey(), ['position' => 2])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['attribute_id']);
    }

    #[Test]
    public function it_rejects_malformed_or_missing_parent_ids_for_web_and_api_updates(): void
    {
        $set = EavSet::create(['code' => 'products']);
        $attribute = EavAttribute::create(['set_id' => $set->getKey(), 'code' => 'color']);
        $value = EavValue::create(['attribute_id' => $attribute->getKey()]);

        $this->from('/admin/eav_attributes/' . $attribute->getKey() . '/edit')
            ->patch('/admin/eav_attributes/' . $attribute->getKey(), ['set_id' => 'invalid'])
            ->assertRedirect('/admin/eav_attributes/' . $attribute->getKey() . '/edit')
            ->assertSessionHasErrors(['set_id']);

        $this->patchJson('/api/admin/eav_attributes/' . $attribute->getKey(), ['set_id' => 0])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['set_id']);

        $this->from('/admin/eav_values/' . $value->getKey() . '/edit')
            ->patch('/admin/eav_values/' . $value->getKey(), ['attribute_id' => 'invalid'])
            ->assertRedirect('/admin/eav_values/' . $value->getKey() . '/edit')
            ->assertSessionHasErrors(['attribute_id']);

        $this->patchJson('/api/admin/eav_values/' . $value->getKey(), ['attribute_id' => 0])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['attribute_id']);
    }

    #[Test]
    public function it_returns_not_found_for_missing_admin_records_on_web_and_api(): void
    {
        $this->get('/admin/eav_sets/999999/edit')->assertNotFound();
        $this->get('/admin/eav_attributes/999999/edit')->assertNotFound();
        $this->get('/admin/eav_values/999999/edit')->assertNotFound();

        $this->getJson('/api/admin/eav_sets/999999')->assertNotFound();
        $this->getJson('/api/admin/eav_attributes/999999')->assertNotFound();
        $this->getJson('/api/admin/eav_values/999999')->assertNotFound();
    }

    #[Test]
    public function it_returns_server_errors_when_detail_image_storage_fails_on_web_and_api(): void
    {
        $set = EavSet::create(['code' => 'products']);
        $attribute = EavAttribute::create(['set_id' => $set->getKey(), 'code' => 'image']);
        $existingValues = EavValue::query()->count();

        Storage::shouldReceive('putFileAs')
            ->twice()
            ->andThrow(new RuntimeException('Image storage is unavailable.'));

        $this->from('/admin/eav_values/create')
            ->post('/admin/eav_values', [
                'attribute_id' => $attribute->getKey(),
                'details' => ['image' => UploadedFile::fake()->create('image.png', 10, 'image/png')],
            ])
            ->assertStatus(500);

        $this->post('/api/admin/eav_values', [
            'attribute_id' => $attribute->getKey(),
            'details' => ['image' => UploadedFile::fake()->create('image.png', 10, 'image/png')],
        ], ['Accept' => 'application/json'])
            ->assertStatus(500);

        self::assertSame($existingValues, EavValue::query()->count());
    }

    #[Test]
    public function it_applies_explicit_order_to_api_set_and_attribute_lists(): void
    {
        $suffix = Str::lower(Str::random(12));
        $firstSet = EavSet::create(['code' => 'sort' . $suffix . 'zulu']);
        EavSet::create(['code' => 'sort' . $suffix . 'alpha']);
        EavAttribute::create(['set_id' => $firstSet->getKey(), 'code' => 'sort' . $suffix . 'zulu']);
        EavAttribute::create(['set_id' => $firstSet->getKey(), 'code' => 'sort' . $suffix . 'alpha']);

        $this->getJson('/api/admin/eav_sets?search=sort' . $suffix . '&order=code-asc&per_page=1')
            ->assertOk()
            ->assertJsonPath('data.0.code', 'sort' . $suffix . 'alpha')
            ->assertJsonPath('meta.per_page', 1)
            ->assertJsonPath('meta.total', 2);

        $this->get('/admin/eav_sets?search=sort' . $suffix . '&order=code-asc&per_page=1')
            ->assertOk()
            ->assertViewHas('sets', static fn ($sets): bool => $sets->first()?->code === 'sort' . $suffix . 'alpha');

        $this->getJson('/api/admin/eav_attributes?params[set]=' . $firstSet->getKey() . '&order=code-asc&per_page=20')
            ->assertOk()
            ->assertJsonPath('data.0.code', 'sort' . $suffix . 'alpha')
            ->assertJsonPath('data.1.code', 'sort' . $suffix . 'zulu');

        $this->get('/admin/eav_attributes?params[set]=' . $firstSet->getKey() . '&order=code-asc&per_page=20')
            ->assertOk()
            ->assertViewHas(
                'attributes',
                static fn ($attributes): bool =>
                $attributes->first()?->code === 'sort' . $suffix . 'alpha'
            );
    }

    #[Test]
    public function it_translates_validation_messages_and_all_admin_blade_pages(): void
    {
        app()->setLocale('uk');

        $this->from('/uk/admin/eav_attributes/create')
            ->post('/uk/admin/eav_attributes', ['code' => 'color'])
            ->assertRedirect('/uk/admin/eav_attributes/create')
            ->assertSessionHasErrors(['set_id']);
        $this->get('/uk/admin/eav_attributes/create')
            ->assertOk()
            ->assertSee('Поле «Набір» обов’язкове.');

        $this->postJson('/api/uk/admin/eav_attributes', ['code' => 'color'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.set_id.0', 'Поле «Набір» обов’язкове.');

        config()->set('polyglot.locales.all', []);
        $this->postJson('/api/uk/admin/eav_sets', [
            'translations' => ['en' => ['name' => 'Products']],
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.translations.0', 'Одна або кілька мов перекладу не підтримуються.');

        config()->set('polyglot.locales.all', ['en', 'uk']);
        $setResponse = $this->post('/uk/admin/eav_sets', ['code' => 'dictionary-set'])
            ->assertRedirect();
        $setResponse->assertSessionHas('status', 'Набір EAV створено.');
        $setId = EavSet::query()->where('code', 'dictionary-set')->value('id');
        $attribute = EavAttribute::create(['set_id' => $setId, 'code' => 'dictionary-attribute']);
        $value = EavValue::create(['attribute_id' => $attribute->getKey()]);
        $value->details()->create(['image' => 'dictionary-image.png']);

        $this->getJson('/api/uk/admin/eav_sets/' . $setId)
            ->assertOk()
            ->assertJsonPath('data.code', 'dictionary-set');
        $this->getJson('/api/uk/admin/eav_attributes/' . $attribute->getKey())
            ->assertOk()
            ->assertJsonPath('data.code', 'dictionary-attribute');
        $this->patchJson('/api/uk/admin/eav_attributes/' . $attribute->getKey(), [
            'set_id' => $setId,
            'code' => 'dictionary-attribute-updated',
        ])
            ->assertOk()
            ->assertJsonPath('data.code', 'dictionary-attribute-updated');
        $this->getJson('/api/uk/admin/eav_values/' . $value->getKey())
            ->assertOk()
            ->assertJsonPath('data.attribute_id', $attribute->getKey());

        $this->postJson('/api/uk/admin/eav_values', ['attribute_id' => 0])
            ->assertUnprocessable()
            ->assertJsonPath('errors.attribute_id.0', 'Вибране значення поля «Атрибут» недійсне.');
        $imageResponse = $this->post('/api/uk/admin/eav_values', [
            'attribute_id' => $attribute->getKey(),
            'details' => ['image' => UploadedFile::fake()->create('notes.txt', 1, 'text/plain')],
        ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['details.image']);
        self::assertSame(
            'Поле «Зображення» має містити зображення.',
            $imageResponse->json('errors')['details.image'][0] ?? null
        );

        $this->get('/uk/admin/eav_sets/create')
            ->assertOk()
            ->assertSee('Створити набір EAV')
            ->assertSee('Зберегти')
            ->assertSee('Скасувати');
        $this->get('/uk/admin/eav_sets/' . $setId . '/edit')
            ->assertOk()
            ->assertSee('Редагувати набір EAV');
        $this->get('/uk/admin/eav_attributes/create')
            ->assertOk()
            ->assertSee('Створити атрибут EAV')
            ->assertSee('Модифікатор доступу');
        $this->get('/uk/admin/eav_attributes/' . $attribute->getKey() . '/edit')
            ->assertOk()
            ->assertSee('Редагувати атрибут EAV');
        $this->get('/uk/admin/eav_values/create')
            ->assertOk()
            ->assertSee('Створити значення EAV')
            ->assertSee('Зображення');
        $this->get('/uk/admin/eav_values/' . $value->getKey() . '/edit')
            ->assertOk()
            ->assertSee('Редагувати значення EAV')
            ->assertSee('Поточне зображення значення')
            ->assertSee('Видалити поточне зображення');

        $suffix = Str::lower(Str::random(8));
        EavSet::create(['code' => 'dictionary' . $suffix . 'one']);
        EavSet::create(['code' => 'dictionary' . $suffix . 'two']);
        $this->get('/uk/admin/eav_sets?search=dictionary' . $suffix . '&per_page=1')
            ->assertOk()
            ->assertSee('Початковий порядок')
            ->assertSee('Навігація сторінками')
            ->assertSee('Наступна');
        $this->get('/uk/admin/eav_attributes')
            ->assertOk()
            ->assertSee('Усі набори')
            ->assertSee('Фільтрувати');
        $this->get('/uk/admin/eav_values')
            ->assertOk()
            ->assertSee('Усі атрибути')
            ->assertSee('Очистити');
    }
}
