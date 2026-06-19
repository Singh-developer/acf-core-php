<?php

namespace ACF\FieldTypes;

use ACF\Core\UploadConfig;
use ACF\Exceptions\ACFException;

/**
 * AbstractUploadField
 *
 * Shared logic for File and Image fields: both accept a $_FILES-style
 * sub-array as their "value", validate it, and move the upload into
 * place on save. Concrete classes only differ in default accepted
 * mime types and how they render/preview the stored file.
 *
 * Field options recognized:
 *   - accept     string  comma-separated extensions, e.g. ".pdf,.docx" (optional)
 *   - max_size   int     max upload size in bytes (default 5MB)
 *   - subdir     string  subfolder under the configured upload base path
 */
abstract class AbstractUploadField extends AbstractFieldType
{
    protected function defaultMaxSize(): int
    {
        return 5 * 1024 * 1024; // 5MB
    }

    /** Default allowed extensions if the field doesn't specify its own. */
    abstract protected function defaultAllowedExtensions(): array;

    protected function subdir(array $field): string
    {
        return trim($field['options']['subdir'] ?? '', '/');
    }

    public function validate(array $field, $value): array
    {
        // No new file submitted this request. Whether that's actually an error depends
        // on whether an existing value is already stored for this entity — context this
        // field-type class doesn't have. The caller (ACF::validate/save) handles the
        // "required on create, optional on edit-without-replacing" check itself.
        if (empty($value) || !is_array($value) || ($value['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return [];
        }

        $errors = [];

        if ($value['error'] !== UPLOAD_ERR_OK) {
            $errors[] = sprintf('%s failed to upload (error code %d).', $field['label'], $value['error']);
            return $errors;
        }

        $maxSize = (int) ($field['validation_rules']['max_size'] ?? $field['options']['max_size'] ?? $this->defaultMaxSize());
        if ($value['size'] > $maxSize) {
            $errors[] = sprintf('%s exceeds the maximum size of %s.', $field['label'], $this->formatBytes($maxSize));
        }

        $allowed = $this->resolveAllowedExtensions($field);
        $ext = strtolower(pathinfo($value['name'], PATHINFO_EXTENSION));
        if (!in_array(".{$ext}", $allowed, true)) {
            $errors[] = sprintf('%s must be one of: %s', $field['label'], implode(', ', $allowed));
        }

        return $errors;
    }

    /**
     * Moves the uploaded file into place and returns the relative
     * path to store in the database. Returns null if no new file was
     * submitted (caller should preserve the previous stored value).
     */
    public function sanitize(array $field, $value)
    {
        if (empty($value) || !is_array($value) || ($value['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        if ($value['error'] !== UPLOAD_ERR_OK) {
            throw new ACFException("Upload error for field '{$field['name']}': error code {$value['error']}.");
        }

        $subdir = $this->subdir($field);
        $targetDir = UploadConfig::getBasePath() . ($subdir ? "/{$subdir}" : '');

        if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
            throw new ACFException("Could not create upload directory: {$targetDir}");
        }

        $ext = strtolower(pathinfo($value['name'], PATHINFO_EXTENSION));
        $safeBaseName = preg_replace('/[^a-zA-Z0-9_-]/', '-', pathinfo($value['name'], PATHINFO_FILENAME));
        $filename = $safeBaseName . '-' . uniqid() . ($ext ? ".{$ext}" : '');

        $destination = "{$targetDir}/{$filename}";
        $source = $value['tmp_name'];

        $moved = is_uploaded_file($source)
            ? move_uploaded_file($source, $destination)
            : copy($source, $destination); // allows non-HTTP test contexts

        if (!$moved) {
            throw new ACFException("Failed to move uploaded file for field '{$field['name']}'.");
        }

        $relativePath = ($subdir ? "{$subdir}/" : '') . $filename;
        return $relativePath;
    }

    protected function resolveAllowedExtensions(array $field): array
    {
        if (!empty($field['options']['accept'])) {
            $list = array_map('trim', explode(',', $field['options']['accept']));
            return array_map(fn($e) => '.' . ltrim(strtolower($e), '.'), $list);
        }
        return $this->defaultAllowedExtensions();
    }

    protected function buildUrl(string $relativePath): string
    {
        return UploadConfig::getBaseUrl() . '/' . ltrim($relativePath, '/');
    }

    protected function formatBytes(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 1) . 'MB';
        }
        return round($bytes / 1024) . 'KB';
    }
}
