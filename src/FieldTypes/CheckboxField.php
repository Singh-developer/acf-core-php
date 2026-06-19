<?php

namespace ACF\FieldTypes;

/**
 * CheckboxField
 *
 * A checkbox GROUP allowing one or more selections, e.g. "Amenities":
 * field['options'] = ['choices' => ['wifi' => 'WiFi', 'pool' => 'Pool']]
 * Stored value is always a JSON-encoded array, even for a single check.
 */
class CheckboxField extends AbstractFieldType
{
    public function render(array $field, $value = null): string
    {
        $choices = $field['options']['choices'] ?? [];
        $required = !empty($field['required']) ? ' required' : '';

        $selected = $value ?? $field['default_value'] ?? [];
        if (!is_array($selected)) {
            $selected = $this->isEmpty($selected) ? [] : (json_decode((string) $selected, true) ?: [$selected]);
        }
        $selected = array_map('strval', $selected);

        $name = $this->inputName($field) . '[]';
        $itemsHtml = '';
        $i = 0;

        foreach ($choices as $val => $label) {
            $id = $this->inputId($field) . '-' . $i++;
            $checked = in_array((string) $val, $selected, true) ? ' checked' : '';

            $itemsHtml .= '<label class="acf-checkbox-option" for="' . $id . '">'
                . '<input type="checkbox" name="' . $name . '" id="' . $id . '" '
                . 'value="' . $this->esc($val) . '"' . $checked . $required . '> '
                . $this->esc($label) . '</label>';
        }

        return $this->wrap($field, '<div class="acf-checkbox-group">' . $itemsHtml . '</div>');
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
        $values = is_array($value) ? array_values($value) : ($this->isEmpty($value) ? [] : [$value]);
        return json_encode(array_map('strval', $values));
    }

    public function display(array $field, $value)
    {
        $choices = $field['options']['choices'] ?? [];
        $values = json_decode((string) $value, true) ?: [];
        $labels = array_map(fn($v) => $choices[$v] ?? $v, $values);

        return $this->esc(implode(', ', $labels));
    }
}
