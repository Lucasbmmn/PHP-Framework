<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Exception;

/**
 * Domain marker interface indicating that a business quota, rate limit, or allowance has been exceeded.
 *
 * Mapped to HTTP 429 Too Many Requests by the presentation layer.
 */
interface QuotaExceededExceptionInterface extends FrameworkExceptionInterface {}
