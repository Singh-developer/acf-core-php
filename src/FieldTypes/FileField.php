<?php

namespace ACF\FieldTypes;

class FileField extends AbstractUploadField
{
    protected function defaultAllowedExtensions(): array
    {
        return ['.pdf', '.doc', '.docx', '.xls', '.xlsx', '.txt', '.csv', '.zip'];
    }

    public function render(array $field, $value = null): string
    {
        $required = !empty($field['required']) ? ' required' : '';
        $accept = !empty($field['options']['accept']) ? ' accept="' . $this->esc($field['options']['accept']) . '"' : '';

        $existing = '';
        if (!empty($value)) {
            $existing = '<p class="acf-existing-file">Current file: <a href="' . $this->esc($this->buildUrl($value))
                . '" target="_blank" rel="noopener">' . $this->esc(basename($value)) . '</a></p>';
        }

        $input = $existing . '<input type="file" name="' . $this->inputName($field) . '" '
            . 'id="' . $this->inputId($field) . '"' . $accept . $required . '>';

        return $this->wrap($field, $input);
    }

    public function display(array $field, $value)
    {
        if (empty($value)) {
            return '';
        }
        $url = $this->esc($this->buildUrl($value));
        $name = $this->esc(basename($value));

        return "<a href=\"{$url}\" target=\"_blank\" rel=\"noopener\">{$name}</a>";
    }
}
