<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Pagination;

/**
 * Immutable value object representing a pagination request with page number, offset, and limit.
 */
final readonly class PageRequest
{
    /**
     * @param int $page   1-based page number.
     * @param int $offset 0-based item offset.
     * @param int $limit  Maximum number of items per page.
     */
    public function __construct(
        private int $page,
        private int $offset,
        private int $limit,
    ) {}

    public function getPage(): int
    {
        return $this->page;
    }

    public function getOffset(): int
    {
        return $this->offset;
    }

    public function getLimit(): int
    {
        return $this->limit;
    }
}
