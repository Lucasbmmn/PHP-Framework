<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Exception;

use RuntimeException as SplRuntimeException;

/**
 * Exception thrown when an operational error occurs that can only be detected at runtime.
 */
class RuntimeException extends SplRuntimeException implements FrameworkExceptionInterface {}
