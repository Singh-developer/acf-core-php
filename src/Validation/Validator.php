<?php

namespace ACF\Validation;

use ACF\FieldTypes\FieldTypeFactory;

/**
 * Validator
 *
 * Runs a batch of submitted values (and, separately, uploaded files)
 * against a list of field definitions, delegating the actual rule
 * checks to each field's own type class.
 */
class Validator
{
    /**
     * @param array $fields  Decoded field definitions (from Field::forGroup() etc.)
     * @param array $postData Submitted $_POST-style data, keyed by field name
     * @param array $files    Submitted $_FILES-style data, keyed by field name (for file/image fields)
     * @return array<string,string[]> field name => list of error messages (empty if all valid)
     */
    public static function validate(array $fields, array $postData, array $files = []): array
    {
        $errors = [];

        foreach ($fields as $field) {
            $type = FieldTypeFactory::make($field['type']);
            $isUpload = in_array($field['type'], ['file', 'image'], true);

            $value = $isUpload
                ? ($files[$field['name']] ?? null)
                : ($postData[$field['name']] ?? null);

            $fieldErrors = $type->validate($field, $value);

            if (!empty($fieldErrors)) {
                $errors[$field['name']] = $fieldErrors;
            }
        }

        return $errors;
    }
}
