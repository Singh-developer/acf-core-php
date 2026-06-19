<?php

namespace ACF\FieldTypes;

use ACF\Exceptions\ACFException;

/**
 * FieldTypeFactory
 *
 * Central registry mapping a field's `type` string (e.g. "text") to
 * the class that knows how to render/validate/sanitize/display it.
 *
 * To add a custom field type to your project:
 *
 *     FieldTypeFactory::register('color', \App\ACF\ColorField::class);
 *
 * ...where ColorField implements FieldTypeInterface (or extends
 * AbstractFieldType for the built-in helpers).
 */
class FieldTypeFactory
{
    /** @var array<string,string> type => fully-qualified class name */
    private static $map = [
        'text'      => TextField::class,
        'textarea'  => TextareaField::class,
        'number'    => NumberField::class,
        'email'     => EmailField::class,
        'url'       => UrlField::class,
        'select'    => SelectField::class,
        'checkbox'  => CheckboxField::class,
        'radio'     => RadioField::class,
        'file'      => FileField::class,
        'image'     => ImageField::class,
        'date'      => DateField::class,
        'richtext'  => RichTextField::class,
    ];

    /** @var array<string,FieldTypeInterface> cached instances */
    private static $instances = [];

    public static function register(string $type, string $className): void
    {
        if (!is_subclass_of($className, FieldTypeInterface::class) && $className !== FieldTypeInterface::class) {
            throw new ACFException("Cannot register '{$type}': {$className} must implement FieldTypeInterface.");
        }

        self::$map[$type] = $className;
        unset(self::$instances[$type]);
    }

    public static function isRegistered(string $type): bool
    {
        return isset(self::$map[$type]);
    }

    public static function make(string $type): FieldTypeInterface
    {
        if (!isset(self::$map[$type])) {
            throw new ACFException("Unknown field type '{$type}'. Register it with FieldTypeFactory::register().");
        }

        if (!isset(self::$instances[$type])) {
            $class = self::$map[$type];
            self::$instances[$type] = new $class();
        }

        return self::$instances[$type];
    }

    /**
     * @return string[] All currently registered type keys.
     */
    public static function registeredTypes(): array
    {
        return array_keys(self::$map);
    }
}
