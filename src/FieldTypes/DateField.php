<?php

namespace ACF\FieldTypes;

/**
 * DateField
 *
 * Stores dates as 'Y-m-d'. Renders a native <input type="date">,
 * which gives every modern browser a built-in date picker for free
 * with zero JS dependencies.
 */
class DateField extends AbstractFieldType
{
    private const FORMAT = 'Y-m-d';

    public function render(array $field, $value = null): string
    {
        $value = $this->esc($value ?? $field['default_value'] ?? '');
        $required = !empty($field['required']) ? ' required' : '';
        $rules = $field['validation_rules'] ?? [];

        $min = isset($rules['min_date']) ? ' min="' . $this->esc($rules['min_date']) . '"' : '';
        $max = isset($rules['max_date']) ? ' max="' . $this->esc($rules['max_date']) . '"' : '';

        $input = '<input type="date" name="' . $this->inputName($field) . '" '
            . 'id="' . $this->inputId($field) . '" '
            . 'value="' . $value . '"'
            . $min . $max . $required . '>';

        return $this->wrap($field, $input);
    }

    public function validate(array $field, $value): array
    {
        $errors = $this->validateRequired($field, $value);
        $rules = $field['validation_rules'] ?? [];

        if (!$this->isEmpty($value)) {
            $date = \DateTime::createFromFormat(self::FORMAT, $value);
            if (!$date || $date->format(self::FORMAT) !== $value) {
                $errors[] = sprintf('%s must be a valid date (YYYY-MM-DD).', $field['label']);
                return $errors;
            }

            if (isset($rules['min_date']) && $value < $rules['min_date']) {
                $errors[] = sprintf('%s must be on or after %s.', $field['label'], $rules['min_date']);
            }
            if (isset($rules['max_date']) && $value > $rules['max_date']) {
                $errors[] = sprintf('%s must be on or before %s.', $field['label'], $rules['max_date']);
            }
        }

        return $errors;
    }

    public function sanitize(array $field, $value)
    {
        return $this->isEmpty($value) ? null : trim((string) $value);
    }

    public function display(array $field, $value)
    {
        if (!$value) {
            return '';
        }
        $format = $field['options']['display_format'] ?? 'F j, Y';
        $date = \DateTime::createFromFormat(self::FORMAT, $value);

        return $date ? $this->esc($date->format($format)) : $this->esc($value);
    }
}
