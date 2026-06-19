<?php

namespace ACF\FieldTypes;

/**
 * AbstractFieldType
 *
 * Shared helpers used by every concrete field type, so individual
 * field classes stay short and only implement what's actually
 * different about them.
 */
abstract class AbstractFieldType implements FieldTypeInterface
{
    /**
     * Standard "required" check used by most field types.
     * Concrete classes can call this from validate() and append
     * any type-specific rules of their own.
     */
    protected function validateRequired(array $field, $value): array
    {
        $errors = [];

        if (!empty($field['required']) && $this->isEmpty($value)) {
            $errors[] = sprintf('%s is required.', $field['label']);
        }

        return $errors;
    }

    protected function isEmpty($value): bool
    {
        if (is_array($value)) {
            return count($value) === 0;
        }

        return $value === null || $value === '';
    }

    protected function esc($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }

    protected function inputName(array $field): string
    {
        return $this->esc($field['name']);
    }

    protected function inputId(array $field): string
    {
        return 'acf-' . $this->esc($field['name']);
    }

    /**
     * Common wrapper markup so every field looks consistent: label,
     * instructions, the input itself, and a placeholder for errors.
     */
    protected function wrap(array $field, string $inputHtml): string
    {
        $label = $this->esc($field['label']);
        $required = !empty($field['required']) ? ' <span class="acf-required">*</span>' : '';
        $instructions = !empty($field['instructions'])
            ? '<p class="acf-instructions">' . $this->esc($field['instructions']) . '</p>'
            : '';

        return <<<HTML
<div class="acf-field acf-field-{$this->esc($field['type'])}">
    <label for="{$this->inputId($field)}">{$label}{$required}</label>
    {$instructions}
    {$inputHtml}
</div>
HTML;
    }
}
