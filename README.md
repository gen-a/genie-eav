# genie/eav

A Laravel Eloquent Entity-Attribute-Value package with localized sets, attributes, values, and an optional detail record for each value. It includes Web and JSON API administration interfaces.

## Requirements

- PHP 8.3 or later
- Laravel 13.x

## Installation

```bash
composer require genie/eav
```

Laravel discovers the service provider automatically. The package registers its migrations, JSON translation dictionaries, and Admin routes. Run the host application's migrations:

```bash
php artisan migrate
```

## Configuration

Publish the package configuration when you need to customize it:

```bash
php artisan vendor:publish --tag=eav-config
```

This creates `config/eav.php`. Defaults are:

```php
return [
    'enabled' => true,
    'admin' => [
        'web_prefix' => 'admin',
        'api_prefix' => 'api',
        'api_admin_prefix' => 'admin',
        'middleware' => [
            'web' => ['web'],
            'api' => ['api'],
        ],
        'per_page' => 20,
    ],
];
```

Set `eav.enabled` to `false` to disable the package's Admin routes and views. The Web and API middleware lists can be changed to add authentication or authorization middleware. The package's migrations remain registered when Admin is disabled.

## Models

The models are in the `Genie\Eav\Models` namespace and use Genie Polyglot for translations:

- `EavSet`: translated `name` and `description`.
- `EavAttribute`: translated `name`, `description`, and `admin_notice`.
- `EavValue`: translated `name`.
- `EavValueDetail`: translated `info` and `href`, plus optional `color` and image data.

Relationships:

- `$set->attributes()` and `$set->attributes`.
- `$attribute->set()`, `$attribute->values()`, and their loaded properties.
- `$value->attribute()` and `$value->details()`.
- `$detail->value()`.

For example, create a set and an attribute with translations:

```php
use Genie\Eav\Models\EavAttribute;
use Genie\Eav\Models\EavSet;

$set = EavSet::create([
    'code' => 'products',
    'translations' => [
        'en' => ['name' => 'Products'],
        'uk' => ['name' => 'Товари'],
    ],
]);

$attribute = EavAttribute::create([
    'set_id' => $set->getKey(),
    'code' => 'color',
    'translations' => [
        'en' => ['name' => 'Color'],
        'uk' => ['name' => 'Колір'],
    ],
]);
```

`EavAttribute::set_id` and `EavValue::attribute_id` are required foreign keys. The Admin validation requires them for create and update requests, including PATCH.

## Locales

Configure supported locales with Genie Polyglot's `polyglot.locales.all` and `polyglot.locales.default` settings. Admin forms and API resources use the supported locale list. The default locale has no URL prefix; other locales are included in Web and API paths. Admin interface text has English and Ukrainian JSON dictionaries.

## Admin routes

Web routes use Blade views and support index, create, edit, update, and delete operations:

- `/admin/eav_sets`
- `/admin/eav_attributes`
- `/admin/eav_values`

JSON API routes support index, show, create, update, and delete operations:

- `/api/admin/eav_sets`
- `/api/admin/eav_attributes`
- `/api/admin/eav_values`

For a non-default locale such as Ukrainian, use `/uk/admin/...` for Web and `/api/uk/admin/...` for the API. Route names use `eav_sets.*`, `eav_attributes.*`, and `eav_values.*` for Web, and `api.eav_sets.*`, `api.eav_attributes.*`, and `api.eav_values.*` for the API. Localized route names have the `__.` prefix.

The API returns resources under `data`. List responses also include pagination metadata under `meta`; validation failures return JSON errors with HTTP 422. Successful creates return HTTP 201, successful deletes return HTTP 204, and missing records return HTTP 404.

### List queries

List endpoints accept `search`, `filters`, `params`, `order`, `per_page`, and `page`. Supported exact parent filters are `params[set]` for attributes and `params[attribute]` for values. Sort fields are `name`, `code`, and `position` for sets and attributes, and `name` and `position` for values. `per_page` is limited to 1–100. Web pagination links retain the current query parameters.

### Updates and value details

PATCH requests may omit fields to leave existing values unchanged. Translation updates preserve locales and individual translation fields that are not submitted. Attribute updates must include `set_id`; value updates must include `attribute_id`.

A value may include `details.color`, `details.image`, and per-locale `details.translations.{locale}.info` / `href`. Images are accepted as multipart form uploads up to 10 MB. An existing image remains unless a replacement is uploaded or `details.remove_image` is set. Image cleanup is deferred until the database transaction commits.

## Development

```bash
composer install
composer checkup
```

Individual checks are also available:

```bash
composer test
composer analyse
composer format
```

`composer format` checks formatting without changing files. `composer format:fix` applies formatting.

## License

MIT. See [LICENSE](LICENSE).
