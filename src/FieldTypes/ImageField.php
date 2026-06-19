<?php

namespace ACF\FieldTypes;

class ImageField extends AbstractUploadField
{
    protected function defaultAllowedExtensions(): array
    {
        return ['.jpg', '.jpeg', '.png', '.gif', '.webp'];
    }

    public function validate(array $field, $value): array
    {
        $errors = parent::validate($field, $value);

        // Extra check: confirm the upload is actually a valid image, not just a renamed file.
        if (empty($errors) && is_array($value) && ($value['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            if (@getimagesize($value['tmp_name']) === false) {
                $errors[] = sprintf('%s must be a valid image file.', $field['label']);
            }
        }

        return $errors;
    }

    public function render(array $field, $value = null): string
    {
        $required = !empty($field['required']) ? ' required' : '';
        $accept = $field['options']['accept'] ?? '.jpg,.jpeg,.png,.gif,.webp';

        $preview = '';
        if (!empty($value)) {
            $preview = '<div class="acf-image-preview"><img src="' . $this->esc($this->buildUrl($value))
                . '" alt="" style="max-width:200px;max-height:200px;"></div>';
        }

        $input = $preview . '<input type="file" name="' . $this->inputName($field) . '" '
            . 'id="' . $this->inputId($field) . '" accept="' . $this->esc($accept) . '"' . $required . '>';

        return $this->wrap($field, $input);
    }

    public function display(array $field, $value)
    {
        if (empty($value)) {
            return '';
        }
        $url = $this->esc($this->buildUrl($value));

        return "<img src=\"{$url}\" alt=\"\">";
    }
}
