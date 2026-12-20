<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Pagination;

use JsonSerializable;
use Override;

/**
 * Generic container for paginated dataset collections with total counts and pagination metadata.
 *
 * @template T
 */
final readonly class PagedResult implements JsonSerializable
{
    /**
     * @param list<T>     $items       Items for the current page.
     * @param int         $totalItems  Total number of records across all pages.
     * @param PageRequest $pageRequest Original pagination parameters.
     */
    public function __construct(
        private array $items,
        private int $totalItems,
        private PageRequest $pageRequest,
    ) {}

    /**
     * @return list<T>
     */
    public function getItems(): array
    {
        return $this->items;
    }

    public function getTotalItems(): int
    {
        return $this->totalItems;
    }

    public function getPage(): int
    {
        return $this->pageRequest->getPage();
    }

    public function getOffset(): int
    {
        return $this->pageRequest->getOffset();
    }

    public function getLimit(): int
    {
        return $this->pageRequest->getLimit();
    }

    public function getTotalPages(): int
    {
        $limit = $this->getLimit();

        return $limit > 0 ? (int) ceil($this->totalItems / $limit) : 0;
    }

    public function hasNextPage(): bool
    {
        return $this->getPage() < $this->getTotalPages();
    }

    public function hasPreviousPage(): bool
    {
        return $this->getPage() > 1;
    }

    /**
     * @return array{
     *     items: list<T>,
     *     meta: array{
     *         total_items: int,
     *         page: int,
     *         offset: int,
     *         limit: int,
     *         total_pages: int,
     *         has_next_page: bool,
     *         has_previous_page: bool
     *     }
     * }
     */
    #[Override]
    public function jsonSerialize(): array
    {
        return [
            'items' => $this->items,
            'meta' => [
                'total_items' => $this->totalItems,
                'page' => $this->getPage(),
                'offset' => $this->getOffset(),
                'limit' => $this->getLimit(),
                'total_pages' => $this->getTotalPages(),
                'has_next_page' => $this->hasNextPage(),
                'has_previous_page' => $this->hasPreviousPage(),
            ],
        ];
    }
}
