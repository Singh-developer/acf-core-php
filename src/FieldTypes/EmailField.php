<?php

namespace ACF\FieldTypes;

class EmailField extends AbstractFieldType
{
    public function render(array $field, $value = null): string
    {
        $value = $this->esc($value ?? $field['default_value'] ?? '');
        $placeholder = $this->esc($field['placeholder'] ?? '');
        $required = !empty($field['required']) ? ' required' : '';

        $input = '<input type="email" name="' . $this->inputName($field) . '" '
            . 'id="' . $this->inputId($field) . '" '
            . 'value="' . $value . '" '
            . 'placeholder="' . $placeholder . '"'
            . $required . '>';

        return $this->wrap($field, $input);
    }

    public function validate(array $field, $value): array
    {
        $errors = $this->validateRequired($field, $value);

        if (!$this->isEmpty($value) && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
            $errors[] = sprintf('%s must be a valid email address.', $field['label']);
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
