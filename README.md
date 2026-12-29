# genie/eav

EAV

## Requirements

- PHP 8.3+
- Laravel 13.x

## Installation

Install the package using Composer:

```bash
composer require genie/eav
```

The service provider is registered automatically through Laravel package discovery.

## Configuration

Publish the default configuration:

```bash
php artisan vendor:publish --tag=eav-config
```

The configuration file will be available at:

```text
config/eav.php
```

## Development

Install development dependencies:

```bash
composer install
```

Run tests:

```bash
composer test
```

Run static analysis:

```bash
composer analyse
```

Check code style:

```bash
composer format
```

Apply code formatting:

```bash
composer format:fix
```

## Development Status

This package provides an initial Laravel package foundation, including:

- Composer package configuration.
- Laravel service provider.
- Configuration publishing.
- Eight database migrations for EAV sets, attributes, dictionary values, value details, and their translations.
- PHPUnit testing environment.
- PHPStan static analysis.
- PHP-CS-Fixer code style configuration.

Package functionality can be developed incrementally with automated tests.

## License

MIT License. See [LICENSE](LICENSE).
## Models

The package provides four translatable Eloquent models: `EavSet`, `EavAttribute`, `EavValue`, and `EavValueDetail`. They extend `Genie\\Polyglot\\Model`; their translation records use dedicated Eloquent models.

Relationships:

- `EavSet::attributes()`
- `EavAttribute::set()` and `EavAttribute::values()`
- `EavValue::attribute()` and `EavValue::details()`
- `EavValueDetail::value()`

All EAV models are located in the `Genie\Eav\Models` namespace:

```php
use Genie\Eav\Models\\EavSet;
use Genie\Eav\Models\\EavAttribute;
use Genie\Eav\Models\\EavValue;
use Genie\Eav\Models\\EavValueDetail;
```

The translation models are in the same namespace.

## Admin

The package provides Web (Blade) and API (JSON) administration routes. Both interfaces use the same actions and input validation.

Default routes:

- Web: `/admin/eav_sets`
- API: `/api/eav_sets`

The route names are `eav_sets.*` and `api.eav_sets.*` respectively. The Web interface currently provides list, create, edit, update and delete operations. The API provides the corresponding resource endpoints.

Publish the package configuration with:

```bash
php artisan vendor:publish --tag=eav-config
```

Configure route middleware and prefixes in `config/eav.php`:

```php
'admin' => [
    'web_prefix' => 'admin',
    'api_prefix' => 'api',
    'middleware' => [
        'web' => ['web', 'auth'],
        'api' => ['api', 'auth'],
    ],
    'per_page' => 20,
],
```

Translation fields are generated from `config('polyglot.locales.all')`. The default locale is read from `config('polyglot.locales.default')` where a single localized label is needed.


## Admin

The package provides Web and JSON API CRUD interfaces for EAV sets and attributes. Attribute administration includes its parent set, code, validator, cast type, access modifier, sort order, unit, primary/unilingual flags, and localized name, description, and admin notice. Web routes use `/admin/eav_attributes`; API routes use `/api/eav_attributes`. Authorization middleware and route prefixes are configurable in `config/eav.php`.

### Admin: EAV values

The Admin layer provides Web and JSON API CRUD for EAV values. Each value is edited together with its optional detail data in one form and saved by one action inside a database transaction.

- Web routes: `/admin/eav_values`
- API routes: `/api/eav_values`
- Value translations: `name` for each configured Polyglot locale.
- Detail fields: `color`, `image`, and translated `info` / `href` fields.
- Image uploads are accepted as multipart form data; the existing image is retained unless a replacement is uploaded or `details.remove_image` is set.
- Deleting a value explicitly deletes its detail model first so the detail model's image-cleanup lifecycle handler runs. Deleting an attribute or set also traverses descendant values through their model actions, ensuring the same image cleanup runs for cascading Admin deletions.

### Partial API updates

The API supports partial `PATCH` updates. When `translations` or `details` are omitted, existing data is preserved. Attribute updates require `set_id`, and value updates require `attribute_id`, including for PATCH requests.

### EAV value detail images

The Admin layer validates uploaded detail images (up to 10 MB). Replacing or removing an image defers deletion of the previous file until the database transaction commits. If saving fails, the newly uploaded file is cleaned up. Admin deletion of a value also defers detail-image cleanup until commit.

### Admin interface translations

The Admin interface includes English and Ukrainian dictionaries for Blade labels, confirmation prompts, flash messages, validation errors, and pagination controls. These strings follow the current application locale. Form fields for EAV content continue to follow the locales configured by Genie Polyglot.
