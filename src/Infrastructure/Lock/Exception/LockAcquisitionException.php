<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Infrastructure\Lock\Exception;

/**
 * Exception thrown when a lock could not be acquired because another process holds it.
 */
final class LockAcquisitionException extends LockException {}
