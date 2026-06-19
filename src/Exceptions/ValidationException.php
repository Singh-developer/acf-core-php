<?php

namespace ACF\Exceptions;

/**
 * ValidationException
 *
 * Thrown when submitted field values fail validation. Carries the
 * full array of per-field error messages so the caller can re-render
 * the form with inline errors instead of just a single message.
 */
class ValidationException extends ACFException
{
    /** @var array<string,string[]> field name => list of error messages */
    private $errors;

    public function __construct(array $errors, string $message = 'Validation failed.')
    {
        parent::__construct($message);
        $this->errors = $errors;
    }

    /**
     * @return array<string,string[]>
     */
    public function getErrors(): array
    {
        return $this->errors;
    }
}
