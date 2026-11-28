<?php

namespace Tests\Unit\Http;

use App\Http\Pagination;
use PHPUnit\Framework\TestCase;

final class PaginationTest extends TestCase
{
    private array $originalGet;
    private array $originalPost;

    protected function setUp(): void
    {
        $this->originalGet = $_GET;
        $this->originalPost = $_POST;
        $_GET = [];
        $_POST = [];
    }

    protected function tearDown(): void
    {
        $_GET = $this->originalGet;
        $_POST = $this->originalPost;
    }

    public function testFirstPageContainsAtMostTenItems(): void
    {
        $pagination = Pagination::fromRequest(range(1, 25));

        $this->assertSame(range(1, 10), $pagination->items);
        $this->assertSame(1, $pagination->currentPage);
        $this->assertSame(3, $pagination->totalPages);
        $this->assertSame(25, $pagination->totalItems);
    }

    public function testRequestedPageReturnsItsItems(): void
    {
        $_GET['page'] = '2';

        $pagination = Pagination::fromRequest(range(1, 25));

        $this->assertSame(range(11, 20), $pagination->items);
        $this->assertSame(2, $pagination->currentPage);
    }

    public function testInvalidOrOutOfRangePageIsHandledSafely(): void
    {
        $_GET['page'] = 'not-a-page';
        $invalidPage = Pagination::fromRequest(range(1, 12));
        $_GET['page'] = '99';
        $outOfRangePage = Pagination::fromRequest(range(1, 12));

        $this->assertSame(1, $invalidPage->currentPage);
        $this->assertSame(range(1, 10), $invalidPage->items);
        $this->assertSame(2, $outOfRangePage->currentPage);
        $this->assertSame([11, 12], $outOfRangePage->items);
    }
}
