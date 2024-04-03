<?php

namespace Tests\Unit;

use App\Utils\ApiResponseBuilder;
use Illuminate\Pagination\LengthAwarePaginator;
use PHPUnit\Framework\TestCase;

class ResponseBuilderTest extends TestCase
{
    /**
     * A basic unit test example.
     *
     * @return void
     */
    public function test_simple_response()
    {
        $response = (new ApiResponseBuilder())
            ->setData("content")
            ->setStatus(true)
            ->build();

       self::assertNotNull($response);
       self::assertEquals($response["data"], "content");
       self::assertEquals($response["status"], true);
    }

    public function test_paggination_data()
    {

        $response = (new ApiResponseBuilder())
            ->setCurrentPage(1)
            ->setPerPage(10)
            ->setTotal(20)
            ->setData(["item1", "item2"])
            ->setStatus(true)
            ->build();
        self::assertNotNull($response);
        self::assertEquals($response["data"], ["item1", "item2"]);
        self::assertEquals($response["status"], true);
        self::assertEquals($response["current_page"], 1);
        self::assertEquals($response["per_page"], 10);
        self::assertEquals($response["total"], 20);
    }

    public function test_build_from_pagginator()
    {
        $response = (new ApiResponseBuilder())->setPaginator(
            new LengthAwarePaginator(["item1", "item2"], 20, 10, 1)
        )->setStatus(true)
            ->build();
        self::assertNotNull($response);
        self::assertEquals($response["data"], ["item1", "item2"]);
        self::assertEquals($response["status"], true);
        self::assertEquals($response["current_page"], 1);
        self::assertEquals($response["per_page"], 10);
        self::assertEquals($response["total"], 20);
    }
}
