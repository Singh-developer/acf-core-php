<?php

namespace ACF\FieldTypes;

/**
 * RichTextField
 *
 * Renders a plain <textarea> with a hook class (`acf-richtext`) that
 * your front-end can boot any WYSIWYG library against (TinyMCE,
 * Quill, CKEditor, etc.) — the plugin intentionally doesn't bundle a
 * JS editor so it stays dependency-free. Stored HTML is sanitized
 * against an allow-list of safe formatting tags on save.
 */
class RichTextField extends AbstractFieldType
{
    /** Tags permitted in saved rich-text content. */
    private const ALLOWED_TAGS = '<p><br><strong><b><em><i><u><ul><ol><li><a><h1><h2><h3><h4><blockquote><span>';

    public function render(array $field, $value = null): string
    {
        $value = $value ?? $field['default_value'] ?? '';
        $required = !empty($field['required']) ? ' required' : '';
        $rows = $field['options']['rows'] ?? 8;

        // Value already sanitized HTML — output as-is inside the textarea.
        $input = '<textarea class="acf-richtext" name="' . $this->inputName($field) . '" '
            . 'id="' . $this->inputId($field) . '" '
            . 'rows="' . (int) $rows . '"'
            . $required . '>' . $value . '</textarea>';

        return $this->wrap($field, $input);
    }

    public function validate(array $field, $value): array
    {
        $errors = $this->validateRequired($field, $value);
        $rules = $field['validation_rules'] ?? [];

        if (!$this->isEmpty($value)) {
            $textLength = mb_strlen(strip_tags((string) $value));
            if (isset($rules['max_length']) && $textLength > (int) $rules['max_length']) {
                $errors[] = sprintf('%s must be no more than %d characters (excluding formatting).', $field['label'], $rules['max_length']);
            }
        }

        return $errors;
    }

    public function sanitize(array $field, $value)
    {
        if ($this->isEmpty($value)) {
            return null;
        }

        // Strip anything outside the allow-list (scripts, iframes, event handlers via tags, etc.)
        $clean = strip_tags((string) $value, self::ALLOWED_TAGS);

        // Strip dangerous attributes (onclick, onerror, javascript: hrefs, style)
        $clean = preg_replace('/\s(on\w+|style)\s*=\s*(["\']).*?\2/i', '', $clean);
        $clean = preg_replace('/href\s*=\s*(["\'])\s*javascript:.*?\1/i', 'href="#"', $clean);

        return $clean;
    }

    public function display(array $field, $value)
    {
        // Already sanitized on save — safe to output raw for rendering formatted content.
        return (string) $value;
    }
}
