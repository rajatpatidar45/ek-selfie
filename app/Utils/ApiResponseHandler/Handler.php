<?php


namespace App\Utils\ApiResponseHandler;


use App\Utils\ApiResponse;
use Symfony\Component\HttpFoundation\Response;

interface Handler
{

    public function setNext(Handler $handler): Handler;

    public function handle(Response $response): ?ApiResponse;
}

