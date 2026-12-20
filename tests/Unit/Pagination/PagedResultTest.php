<?php

declare(strict_types=1);

namespace Tests\Unit\Pagination;

use Lucasbmmn\Framework\Pagination\PagedResult;
use Lucasbmmn\Framework\Pagination\PageRequest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PagedResultTest extends TestCase
{
    public function testGettersAndPaginationCalculation(): void
    {
        $items = ['item1', 'item2'];
        $pageRequest = new PageRequest(page: 2, offset: 2, limit: 2);
        $result = new PagedResult($items, totalItems: 5, pageRequest: $pageRequest);

        self::assertSame($items, $result->getItems());
        self::assertSame(5, $result->getTotalItems());
        self::assertSame(2, $result->getPage());
        self::assertSame(2, $result->getOffset());
        self::assertSame(2, $result->getLimit());
        self::assertSame(3, $result->getTotalPages());
        self::assertTrue($result->hasNextPage());
        self::assertTrue($result->hasPreviousPage());
    }

    #[DataProvider('paginationBoundaryProvider')]
    public function testPaginationBoundaries(
        int $page,
        int $limit,
        int $totalItems,
        int $expectedTotalPages,
        bool $expectedHasNext,
        bool $expectedHasPrevious,
    ): void {
        $pageRequest = new PageRequest(page: $page, offset: ($page - 1) * $limit, limit: $limit);
        $result = new PagedResult([], totalItems: $totalItems, pageRequest: $pageRequest);

        self::assertSame($expectedTotalPages, $result->getTotalPages());
        self::assertSame($expectedHasNext, $result->hasNextPage());
        self::assertSame($expectedHasPrevious, $result->hasPreviousPage());
    }

    public static function paginationBoundaryProvider(): iterable
    {
        return [
            'first page of many' => [
                'page' => 1,
                'limit' => 10,
                'totalItems' => 35,
                'expectedTotalPages' => 4,
                'expectedHasNext' => true,
                'expectedHasPrevious' => false,
            ],
            'middle page' => [
                'page' => 2,
                'limit' => 10,
                'totalItems' => 35,
                'expectedTotalPages' => 4,
                'expectedHasNext' => true,
                'expectedHasPrevious' => true,
            ],
            'last page' => [
                'page' => 4,
                'limit' => 10,
                'totalItems' => 35,
                'expectedTotalPages' => 4,
                'expectedHasNext' => false,
                'expectedHasPrevious' => true,
            ],
            'single page exact items' => [
                'page' => 1,
                'limit' => 10,
                'totalItems' => 10,
                'expectedTotalPages' => 1,
                'expectedHasNext' => false,
                'expectedHasPrevious' => false,
            ],
            'empty items' => [
                'page' => 1,
                'limit' => 10,
                'totalItems' => 0,
                'expectedTotalPages' => 0,
                'expectedHasNext' => false,
                'expectedHasPrevious' => false,
            ],
        ];
    }

    public function testJsonSerialize(): void
    {
        $items = ['a', 'b'];
        $pageRequest = new PageRequest(page: 1, offset: 0, limit: 2);
        $result = new PagedResult($items, totalItems: 2, pageRequest: $pageRequest);

        $expectedJson = [
            'items' => ['a', 'b'],
            'meta' => [
                'total_items' => 2,
                'page' => 1,
                'offset' => 0,
                'limit' => 2,
                'total_pages' => 1,
                'has_next_page' => false,
                'has_previous_page' => false,
            ],
        ];

        self::assertSame($expectedJson, $result->jsonSerialize());
    }
}
