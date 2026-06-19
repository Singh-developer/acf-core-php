<?php

namespace ACF\FieldTypes;

class NumberField extends AbstractFieldType
{
    public function render(array $field, $value = null): string
    {
        $value = $this->esc($value ?? $field['default_value'] ?? '');
        $required = !empty($field['required']) ? ' required' : '';
        $rules = $field['validation_rules'] ?? [];

        $min = isset($rules['min']) ? ' min="' . $this->esc($rules['min']) . '"' : '';
        $max = isset($rules['max']) ? ' max="' . $this->esc($rules['max']) . '"' : '';
        $step = isset($rules['step']) ? ' step="' . $this->esc($rules['step']) . '"' : ' step="any"';

        $input = '<input type="number" name="' . $this->inputName($field) . '" '
            . 'id="' . $this->inputId($field) . '" '
            . 'value="' . $value . '"'
            . $min . $max . $step . $required . '>';

        return $this->wrap($field, $input);
    }

    public function validate(array $field, $value): array
    {
        $errors = $this->validateRequired($field, $value);
        $rules = $field['validation_rules'] ?? [];

        if (!$this->isEmpty($value)) {
            if (!is_numeric($value)) {
                $errors[] = sprintf('%s must be a number.', $field['label']);
                return $errors;
            }

            $num = $value + 0;

            if (isset($rules['min']) && $num < $rules['min']) {
                $errors[] = sprintf('%s must be at least %s.', $field['label'], $rules['min']);
            }
            if (isset($rules['max']) && $num > $rules['max']) {
                $errors[] = sprintf('%s must be no more than %s.', $field['label'], $rules['max']);
            }
        }

        return $errors;
    }

    public function sanitize(array $field, $value)
    {
        if ($value === '' || $value === null) {
            return null;
        }
        return $value + 0; // normalizes to int or float
    }

    public function display(array $field, $value)
    {
        return $this->esc($value);
    }
}
