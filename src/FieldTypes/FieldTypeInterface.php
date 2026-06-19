<?php

namespace ACF\FieldTypes;

/**
 * FieldTypeInterface
 *
 * Every field type (text, number, select, image, etc.) implements
 * this contract. To add a brand-new field type to the plugin, create
 * a class implementing this interface and register it with
 * FieldTypeFactory::register('your_type', YourClass::class).
 */
interface FieldTypeInterface
{
    /**
     * Render the HTML input markup for this field.
     *
     * @param array $field Decoded field definition row (label, name, options, etc.)
     * @param mixed $value Current value to pre-fill, if any
     * @return string Raw HTML
     */
    public function render(array $field, $value = null): string;

    /**
     * Validate a submitted value against this field's rules.
     *
     * @param array $field Decoded field definition row
     * @param mixed $value Raw submitted value
     * @return string[] List of error messages (empty array = valid)
     */
    public function validate(array $field, $value): array;

    /**
     * Sanitize/normalize a value before it is persisted to the database.
     *
     * @param array $field Decoded field definition row
     * @param mixed $value Raw submitted value
     * @return mixed Cleaned value, ready to store
     */
    public function sanitize(array $field, $value);

    /**
     * Prepare a stored value for safe display in a template
     * (e.g. HTML-escaped string, formatted date, etc.)
     *
     * @param array $field Decoded field definition row
     * @param mixed $value Stored value
     * @return mixed
     */
    public function display(array $field, $value);
}
