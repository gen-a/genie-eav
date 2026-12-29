# Changelog

## Unreleased

## [0.1.0] - 2026-12-29

### Added
- Initial EAV Admin implementation for EAV sets, attributes, and values with Blade Web and JSON API CRUD.
- Bidirectional set-to-attribute and attribute-to-value Eloquent relationships.
- Shared request validation, save/delete actions, and API serialization for Admin resources.
- Configurable Admin route prefixes and Web/API middleware.
- Translation form fields based on Genie Polyglot locale configuration.
- English and Ukrainian dictionaries for Admin UI, validation messages, and pagination controls.
- Filtering and sorting for EAV set, attribute, and value lists, with selected filters preserved across pagination.
- Regression coverage for cascading deletion of attributes, values, details, and translation rows.

### Changed
- Attribute updates require `set_id`, and value updates require `attribute_id`, including for PATCH requests.
- Partial translation updates preserve unsubmitted locales and fields, and set or attribute updates can add a translation locale after creation.
- Attribute and set deletion traverse descendants through their model lifecycle handlers so EAV value detail image cleanup runs.

### Fixed
- Preserve existing translations and EAV value details when PATCH requests omit those sections.
- Determine EAV value creation state from the incoming model argument so partial updates do not overwrite omitted translations or details.
- Defer deletion of replaced, removed, or cascade-deleted detail images until the database transaction commits.
- Clean up newly uploaded files when saving fails and use unique filenames for uploaded detail images.
- Expand set and attribute searches to include their codes and link attributes to sets and values to attributes.
- Avoid duplicate translation joins when listing EAV values in a non-default locale.
- Reject malformed per-locale translation data consistently in Web and API requests.
