<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Presentation\View\Exception;

use Lucasbmmn\Framework\Exception\FrameworkExceptionInterface;
use Lucasbmmn\Framework\Exception\RuntimeException;

/**
 * Base exception thrown when a view rendering or resolution error occurs.
 */
class ViewException extends RuntimeException implements FrameworkExceptionInterface {}
