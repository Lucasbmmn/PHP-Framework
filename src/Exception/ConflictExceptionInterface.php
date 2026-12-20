<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Exception;

/**
 * Marker interface for domain state, duplicate entity, or concurrency conflict exceptions.
 */
interface ConflictExceptionInterface extends FrameworkExceptionInterface {}
