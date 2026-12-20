<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Exception;

use LogicException as SplLogicException;

/**
 * Exception representing an error in program logic that should lead directly to a fix in code.
 */
class LogicException extends SplLogicException implements FrameworkExceptionInterface {}
