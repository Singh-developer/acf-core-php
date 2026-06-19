<?php

namespace ACF\Render;

use ACF\FieldTypes\FieldTypeFactory;

/**
 * FormRenderer
 *
 * Turns a list of field definitions into ready-to-print HTML, pulling
 * in existing values for edit forms and inline error messages after
 * a failed validation attempt.
 */
class FormRenderer
{
    /**
     * @param array $fields        Decoded field definitions (from Field::forGroup() etc.)
     * @param array $values        Existing values keyed by field name (for edit forms), e.g. ['price' => '19.99']
     * @param array $errors        Validation errors keyed by field name, e.g. ['price' => ['Price is required.']]
     * @param bool  $includeWrapper Wrap output in a <form> tag with enctype set for file uploads
     * @param array $formAttrs     Extra attributes for the <form> tag when $includeWrapper is true, e.g. ['action' => '/save', 'method' => 'post']
     */
    public static function render(
        array $fields,
        array $values = [],
        array $errors = [],
        bool $includeWrapper = false,
        array $formAttrs = []
    ): string {
        $html = '';

        foreach ($fields as $field) {
            $type = FieldTypeFactory::make($field['type']);
            $value = $values[$field['name']] ?? null;

            $fieldHtml = $type->render($field, $value);

            if (!empty($errors[$field['name']])) {
                $errorHtml = '<ul class="acf-errors">';
                foreach ($errors[$field['name']] as $message) {
                    $errorHtml .= '<li>' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</li>';
                }
                $errorHtml .= '</ul>';
                $fieldHtml .= $errorHtml;
            }

            $html .= $fieldHtml . "\n";
        }

        if (!$includeWrapper) {
            return $html;
        }

        $action = htmlspecialchars($formAttrs['action'] ?? '', ENT_QUOTES, 'UTF-8');
        $method = htmlspecialchars($formAttrs['method'] ?? 'post', ENT_QUOTES, 'UTF-8');
        $extraAttrs = '';
        foreach ($formAttrs as $key => $val) {
            if (in_array($key, ['action', 'method'], true)) {
                continue;
            }
            $extraAttrs .= ' ' . htmlspecialchars($key, ENT_QUOTES, 'UTF-8') . '="'
                . htmlspecialchars($val, ENT_QUOTES, 'UTF-8') . '"';
        }

        return "<form action=\"{$action}\" method=\"{$method}\" enctype=\"multipart/form-data\"{$extraAttrs}>\n"
            . $html
            . "</form>\n";
    }
}
