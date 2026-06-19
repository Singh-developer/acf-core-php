<?php

namespace ACF\Exceptions;

use Exception;

/**
 * ACFException
 *
 * All exceptions thrown by the plugin use this class (or a subclass),
 * so host applications can catch plugin-specific errors distinctly
 * from their own application exceptions.
 */
class ACFException extends Exception
{
}
