<?php

namespace ACF\Examples;

use ACF\FieldTypes\AbstractFieldType;

/**
 * CustomColorField
 *
 * Example of adding a brand-new field type to the plugin without
 * touching any core files. Register it with:
 *
 *     ACF::registerFieldType('color', \ACF\Examples\CustomColorField::class);
 *
 * ...then use 'type' => 'color' when calling ACF::addField().
 */
class CustomColorField extends AbstractFieldType
{
    public function render(array $field, $value = null): string
    {
        $value = $this->esc($value ?? $field['default_value'] ?? '#000000');
        $required = !empty($field['required']) ? ' required' : '';

        $input = '<input type="color" name="' . $this->inputName($field) . '" '
            . 'id="' . $this->inputId($field) . '" value="' . $value . '"' . $required . '>';

        return $this->wrap($field, $input);
    }

    public function validate(array $field, $value): array
    {
        $errors = $this->validateRequired($field, $value);

        if (!$this->isEmpty($value) && !preg_match('/^#[0-9a-fA-F]{6}$/', $value)) {
            $errors[] = sprintf('%s must be a valid hex color (e.g. #ff0000).', $field['label']);
        }

        return $errors;
    }

    public function sanitize(array $field, $value)
    {
        return $value === null ? null : strtolower(trim((string) $value));
    }

    public function display(array $field, $value)
    {
        $value = $this->esc($value);
        return '<span style="display:inline-block;width:14px;height:14px;background:' . $value . ';border-radius:3px;"></span> ' . $value;
    }
}
