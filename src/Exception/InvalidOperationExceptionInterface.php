<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Exception;

/**
 * Domain marker interface indicating that an operation or business action cannot be performed
 * given the current domain state or invalid input arguments.
 *
 * Mapped to HTTP 400 Bad Request by the presentation layer.
 */
interface InvalidOperationExceptionInterface extends FrameworkExceptionInterface {}
