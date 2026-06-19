<?php

namespace ACF;

use ACF\Core\Database;
use ACF\Core\UploadConfig;
use ACF\Core\FieldGroup;
use ACF\Core\Field;
use ACF\Core\FieldValue;
use ACF\FieldTypes\FieldTypeFactory;
use ACF\FieldTypes\FieldTypeInterface;
use ACF\Validation\Validator;
use ACF\Render\FormRenderer;
use ACF\Exceptions\ValidationException;

/**
 * ACF
 *
 * The single class most projects need to touch. Wraps field group
 * management, form rendering, validation, and value storage behind a
 * small, predictable API.
 *
 * Quick start:
 *
 *     ACF::configure([
 *         'host' => 'localhost', 'dbname' => 'mydb',
 *         'username' => 'root', 'password' => '',
 *     ]);
 *
 *     // one-time setup
 *     $groupId = ACF::createFieldGroup(['title' => 'Product Details', 'entity_type' => 'product']);
 *     ACF::addField($groupId, ['label' => 'Price', 'name' => 'price', 'type' => 'number', 'required' => true]);
 *
 *     // per-request usage
 *     echo ACF::renderForm('product', $productId);
 *     ACF::save('product', $productId, $_POST, $_FILES);
 *     $values = ACF::getValues('product', $productId);
 */
class ACF
{
    /**
     * Bootstrap the plugin. Call once per request, before anything else.
     *
     * @param array      $dbConfig     See Database::configure()
     * @param array|null $uploadConfig See UploadConfig::configure()
     */
    public static function configure(array $dbConfig, ?array $uploadConfig = null): void
    {
        Database::configure($dbConfig);

        if ($uploadConfig !== null) {
            UploadConfig::configure($uploadConfig);
        }
    }

    /**
     * Register a custom field type alongside the built-in ones.
     */
    public static function registerFieldType(string $type, string $className): void
    {
        FieldTypeFactory::register($type, $className);
    }

    // -----------------------------------------------------------------
    // Field group / field management
    // -----------------------------------------------------------------

    public static function createFieldGroup(array $data): int
    {
        return FieldGroup::create($data);
    }

    public static function updateFieldGroup(int $id, array $data): bool
    {
        return FieldGroup::update($id, $data);
    }

    public static function deleteFieldGroup(int $id): bool
    {
        return FieldGroup::delete($id);
    }

    public static function getFieldGroups(string $entityType): array
    {
        return FieldGroup::forEntityType($entityType);
    }

    public static function addField(int $fieldGroupId, array $data): int
    {
        return Field::create($fieldGroupId, $data);
    }

    public static function updateField(int $fieldId, array $data): bool
    {
        return Field::update($fieldId, $data);
    }

    public static function deleteField(int $fieldId): bool
    {
        return Field::delete($fieldId);
    }

    /**
     * Get all active fields for an entity type, optionally scoped to one
     * field group by slug.
     */
    public static function getFields(string $entityType, ?string $groupSlug = null): array
    {
        if ($groupSlug === null) {
            return Field::forEntityType($entityType);
        }

        $group = FieldGroup::findBySlug($groupSlug);
        if (!$group || $group['entity_type'] !== $entityType) {
            return [];
        }

        return Field::forGroup((int) $group['id']);
    }

    // -----------------------------------------------------------------
    // Form rendering
    // -----------------------------------------------------------------

    /**
     * Render ready-to-print HTML for all fields of an entity type,
     * pre-filled with existing values if $entityId is given.
     *
     * @param string   $entityType
     * @param int|null $entityId   Pass null for a "create" form with no existing values
     * @param array    $options    ['group_slug' => string, 'errors' => array, 'wrap_form' => bool, 'form_attrs' => array]
     */
    public static function renderForm(string $entityType, ?int $entityId = null, array $options = []): string
    {
        $fields = self::getFields($entityType, $options['group_slug'] ?? null);
        // Important: use RAW values here, not display-formatted ones — form inputs
        // need the underlying stored value (e.g. "electronics", "2026-05-01"), not
        // the human-readable display text (e.g. "Electronics", "May 1, 2026").
        $values = $entityId !== null ? self::getValues($entityType, $entityId, false) : [];

        return FormRenderer::render(
            $fields,
            $values,
            $options['errors'] ?? [],
            $options['wrap_form'] ?? false,
            $options['form_attrs'] ?? []
        );
    }

    // -----------------------------------------------------------------
    // Validation & saving
    // -----------------------------------------------------------------

    /**
     * Validate submitted data without saving. Returns an array of
     * errors keyed by field name (empty array = valid).
     *
     * @param int|null $entityId Pass the entity's ID when validating an EDIT (not a
     *                           create) so required file/image fields correctly treat
     *                           an already-stored file as satisfying "required" even
     *                           when no new file is uploaded in this request.
     */
    public static function validate(string $entityType, array $postData, array $files = [], ?int $entityId = null, ?string $groupSlug = null): array
    {
        $fields = self::getFields($entityType, $groupSlug);
        $errors = Validator::validate($fields, $postData, $files);
        $uploadErrors = self::checkRequiredUploads($fields, $files, $entityType, $entityId);

        return array_merge($errors, $uploadErrors);
    }

    /**
     * Validate and persist submitted data for an entity.
     *
     * @throws ValidationException if any field fails validation — call
     *         $e->getErrors() to get field => messages for re-rendering the form.
     */
    public static function save(string $entityType, int $entityId, array $postData, array $files = [], ?string $groupSlug = null): bool
    {
        $fields = self::getFields($entityType, $groupSlug);

        $errors = Validator::validate($fields, $postData, $files);
        $errors = array_merge($errors, self::checkRequiredUploads($fields, $files, $entityType, $entityId));

        if (!empty($errors)) {
            throw new ValidationException($errors);
        }

        foreach ($fields as $field) {
            $type = FieldTypeFactory::make($field['type']);
            $isUpload = in_array($field['type'], ['file', 'image'], true);

            $raw = $isUpload
                ? ($files[$field['name']] ?? null)
                : ($postData[$field['name']] ?? null);

            $sanitized = $type->sanitize($field, $raw);

            // For uploads, a null sanitized value means "no new file submitted" —
            // leave whatever was previously stored untouched.
            if ($isUpload && $sanitized === null) {
                continue;
            }

            FieldValue::save((int) $field['id'], $entityType, $entityId, $sanitized);
        }

        return true;
    }

    // -----------------------------------------------------------------
    // Reading values
    // -----------------------------------------------------------------

    /**
     * Get a single field's value for an entity.
     *
     * @param bool $forDisplay If true, returns template-ready output (e.g. an <img> tag,
     *                         a formatted date). If false, returns the raw stored value.
     */
    public static function getValue(string $entityType, int $entityId, string $fieldName, bool $forDisplay = false)
    {
        $field = self::findFieldByName($entityType, $fieldName);
        if (!$field) {
            return null;
        }

        $raw = FieldValue::get((int) $field['id'], $entityType, $entityId);

        if (!$forDisplay) {
            return self::decodeForRead($field, $raw);
        }

        $type = FieldTypeFactory::make($field['type']);
        return $type->display($field, $raw);
    }

    /**
     * Get every field value for an entity, keyed by field name.
     *
     * @param bool $forDisplay See getValue()
     * @return array<string,mixed>
     */
    public static function getValues(string $entityType, int $entityId, bool $forDisplay = false): array
    {
        $fields = self::getFields($entityType);
        $rawValues = FieldValue::getAllForEntity($entityType, $entityId);

        $result = [];
        foreach ($fields as $field) {
            $raw = $rawValues[$field['id']] ?? null;

            if ($forDisplay) {
                $type = FieldTypeFactory::make($field['type']);
                $result[$field['name']] = $type->display($field, $raw);
            } else {
                $result[$field['name']] = self::decodeForRead($field, $raw);
            }
        }

        return $result;
    }

    /**
     * Delete all stored field values for an entity (call this from your
     * own delete logic when the underlying entity itself is removed).
     */
    public static function deleteEntityValues(string $entityType, int $entityId): bool
    {
        return FieldValue::deleteAllForEntity($entityType, $entityId);
    }

    // -----------------------------------------------------------------
    // Internal helpers
    // -----------------------------------------------------------------

    /**
     * File/image field types can't tell on their own whether "required" is
     * satisfied when no new file is submitted, because that depends on
     * whether a value is already stored for this entity — context only
     * available here. A required upload is satisfied if EITHER a new file
     * was submitted this request OR a value already exists for the entity.
     *
     * @return array<string,string[]>
     */
    private static function checkRequiredUploads(array $fields, array $files, string $entityType, ?int $entityId): array
    {
        $errors = [];

        foreach ($fields as $field) {
            if (!in_array($field['type'], ['file', 'image'], true) || empty($field['required'])) {
                continue;
            }

            $submitted = $files[$field['name']] ?? null;
            $hasNewFile = is_array($submitted) && ($submitted['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;

            if ($hasNewFile) {
                continue; // The upload field type's own validate() already checked this file.
            }

            $hasExisting = $entityId !== null && !empty(FieldValue::get((int) $field['id'], $entityType, $entityId));

            if (!$hasExisting) {
                $errors[$field['name']] = [sprintf('%s is required.', $field['label'])];
            }
        }

        return $errors;
    }

    private static function findFieldByName(string $entityType, string $fieldName): ?array
    {
        foreach (self::getFields($entityType) as $field) {
            if ($field['name'] === $fieldName) {
                return $field;
            }
        }
        return null;
    }

    /**
     * Decode JSON-array-backed values (multi-select, checkbox groups)
     * back into PHP arrays for raw reads, leave everything else as-is.
     */
    private static function decodeForRead(array $field, $raw)
    {
        $isJsonArrayType = $field['type'] === 'checkbox'
            || ($field['type'] === 'select' && !empty($field['options']['multiple']));

        if ($isJsonArrayType && $raw !== null) {
            $decoded = json_decode($raw, true);
            return is_array($decoded) ? $decoded : $raw;
        }

        return $raw;
    }
}
