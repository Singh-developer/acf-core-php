<?php

namespace ACF\FieldTypes;

/**
 * RadioField
 *
 * Single choice from a list. field['options'] = ['choices' => ['yes' => 'Yes', 'no' => 'No']]
 */
class RadioField extends AbstractFieldType
{
    public function render(array $field, $value = null): string
    {
        $choices = $field['options']['choices'] ?? [];
        $required = !empty($field['required']) ? ' required' : '';
        $selected = (string) ($value ?? $field['default_value'] ?? '');

        $name = $this->inputName($field);
        $itemsHtml = '';
        $i = 0;

        foreach ($choices as $val => $label) {
            $id = $this->inputId($field) . '-' . $i++;
            $checked = (string) $val === $selected ? ' checked' : '';

            $itemsHtml .= '<label class="acf-radio-option" for="' . $id . '">'
                . '<input type="radio" name="' . $name . '" id="' . $id . '" '
                . 'value="' . $this->esc($val) . '"' . $checked . $required . '> '
                . $this->esc($label) . '</label>';
        }

        return $this->wrap($field, '<div class="acf-radio-group">' . $itemsHtml . '</div>');
    }

    public function validate(array $field, $value): array
    {
        $errors = $this->validateRequired($field, $value);
        $choices = $field['options']['choices'] ?? [];
        $validKeys = array_map('strval', array_keys($choices));

        if (!$this->isEmpty($value) && !in_array((string) $value, $validKeys, true)) {
            $errors[] = sprintf('%s contains an invalid selection.', $field['label']);
        }

        return $errors;
    }

    public function sanitize(array $field, $value)
    {
        return $value === null ? null : (string) $value;
    }

    public function display(array $field, $value)
    {
        $choices = $field['options']['choices'] ?? [];
        return $this->esc($choices[$value] ?? $value);
    }
}
