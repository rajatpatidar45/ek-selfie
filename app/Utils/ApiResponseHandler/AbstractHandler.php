<?php


namespace App\Utils\ApiResponseHandler;


use App\Utils\ApiResponse;
use Symfony\Component\HttpFoundation\Response;

abstract class AbstractHandler implements Handler
{

    private self $nextHandler;
    public function setNext(Handler $handler): Handler
    {
        // TODO: Implement setNext() method.
        $this->nextHandler = $handler;
        return $this->nextHandler;
    }

    public function handle(Response $response): ?ApiResponse
    {
        if ($this->nextHandler)
            return $this->nextHandler->handle($response);
        return null;
    }
}
