<?php

declare(strict_types=1);

namespace Tests\Unit\Pagination;

use Lucasbmmn\Framework\Pagination\PageRequest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PageRequestTest extends TestCase
{
    #[DataProvider('pageRequestProvider')]
    public function testGetters(int $page, int $offset, int $limit): void
    {
        $pageRequest = new PageRequest(page: $page, offset: $offset, limit: $limit);

        self::assertSame($page, $pageRequest->getPage());
        self::assertSame($offset, $pageRequest->getOffset());
        self::assertSame($limit, $pageRequest->getLimit());
    }

    /**
     * @return array<string, array{0: int, 1: int, 2: int}>
     */
    public static function pageRequestProvider(): iterable
    {
        return [
            'first page default' => [1, 0, 10],
            'second page with limit' => [2, 10, 10],
            'custom larger limit' => [5, 100, 25],
        ];
    }
}
