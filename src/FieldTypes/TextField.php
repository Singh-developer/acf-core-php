<?php

namespace ACF\FieldTypes;

class TextField extends AbstractFieldType
{
    public function render(array $field, $value = null): string
    {
        $value = $this->esc($value ?? $field['default_value'] ?? '');
        $placeholder = $this->esc($field['placeholder'] ?? '');
        $required = !empty($field['required']) ? ' required' : '';
        $rules = $field['validation_rules'] ?? [];

        $maxlength = isset($rules['max_length']) ? ' maxlength="' . (int) $rules['max_length'] . '"' : '';

        $input = '<input type="text" name="' . $this->inputName($field) . '" '
            . 'id="' . $this->inputId($field) . '" '
            . 'value="' . $value . '" '
            . 'placeholder="' . $placeholder . '"'
            . $maxlength . $required . '>';

        return $this->wrap($field, $input);
    }

    public function validate(array $field, $value): array
    {
        $errors = $this->validateRequired($field, $value);
        $rules = $field['validation_rules'] ?? [];

        if (!$this->isEmpty($value)) {
            $length = mb_strlen((string) $value);

            if (isset($rules['min_length']) && $length < (int) $rules['min_length']) {
                $errors[] = sprintf('%s must be at least %d characters.', $field['label'], $rules['min_length']);
            }
            if (isset($rules['max_length']) && $length > (int) $rules['max_length']) {
                $errors[] = sprintf('%s must be no more than %d characters.', $field['label'], $rules['max_length']);
            }
            if (isset($rules['pattern']) && !preg_match($rules['pattern'], (string) $value)) {
                $errors[] = sprintf('%s is not in a valid format.', $field['label']);
            }
        }

        return $errors;
    }

    public function sanitize(array $field, $value)
    {
        return trim((string) $value);
    }

    public function display(array $field, $value)
    {
        return $this->esc($value);
    }
}
