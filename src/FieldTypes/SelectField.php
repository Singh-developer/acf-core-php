<?php

namespace ACF\FieldTypes;

/**
 * SelectField
 *
 * Expects field['options'] = ['choices' => ['value' => 'Label', ...], 'multiple' => bool]
 * When 'multiple' is true, the value is stored/returned as a JSON array.
 */
class SelectField extends AbstractFieldType
{
    public function render(array $field, $value = null): string
    {
        $choices = $field['options']['choices'] ?? [];
        $multiple = !empty($field['options']['multiple']);
        $required = !empty($field['required']) ? ' required' : '';

        $selected = $value ?? $field['default_value'] ?? ($multiple ? [] : '');
        if ($multiple && !is_array($selected)) {
            $selected = $this->isEmpty($selected) ? [] : [$selected];
        }

        $optionsHtml = '';
        foreach ($choices as $val => $label) {
            $isSelected = $multiple
                ? in_array((string) $val, array_map('strval', $selected), true)
                : (string) $val === (string) $selected;

            $optionsHtml .= '<option value="' . $this->esc($val) . '"'
                . ($isSelected ? ' selected' : '') . '>'
                . $this->esc($label) . '</option>';
        }

        $name = $this->inputName($field) . ($multiple ? '[]' : '');

        $input = '<select name="' . $name . '" id="' . $this->inputId($field) . '"'
            . ($multiple ? ' multiple' : '') . $required . '>'
            . (!$multiple ? '<option value="">— Select —</option>' : '')
            . $optionsHtml
            . '</select>';

        return $this->wrap($field, $input);
    }

    public function validate(array $field, $value): array
    {
        $errors = $this->validateRequired($field, $value);
        $choices = $field['options']['choices'] ?? [];
        $validKeys = array_map('strval', array_keys($choices));

        if (!$this->isEmpty($value)) {
            $values = is_array($value) ? $value : [$value];
            foreach ($values as $v) {
                if (!in_array((string) $v, $validKeys, true)) {
                    $errors[] = sprintf('%s contains an invalid selection.', $field['label']);
                    break;
                }
            }
        }

        return $errors;
    }

    public function sanitize(array $field, $value)
    {
        $multiple = !empty($field['options']['multiple']);

        if ($multiple) {
            $values = is_array($value) ? array_values($value) : ($this->isEmpty($value) ? [] : [$value]);
            return json_encode(array_map('strval', $values));
        }

        return $value === null ? null : (string) $value;
    }

    public function display(array $field, $value)
    {
        $choices = $field['options']['choices'] ?? [];
        $multiple = !empty($field['options']['multiple']);

        if ($multiple) {
            $values = json_decode((string) $value, true) ?: [];
            $labels = array_map(fn($v) => $choices[$v] ?? $v, $values);
            return $this->esc(implode(', ', $labels));
        }

        return $this->esc($choices[$value] ?? $value);
    }
}
