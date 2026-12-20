<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Exception;

use InvalidArgumentException as SplInvalidArgumentException;

/**
 * Exception thrown when an argument does not conform to the expected type or value contract within the framework.
 */
class InvalidArgumentException extends SplInvalidArgumentException implements FrameworkExceptionInterface {}
