<?php


namespace App\Utils\ApiResponseHandler;


use App\Utils\ApiResponse;
use App\Utils\ApiResponseBuilder;
use Symfony\Component\HttpFoundation\Response;

class SimpleHandler extends AbstractHandler
{

    public function handle(Response $response): ?ApiResponse
    {
        if (!isset($response->exception) && ($response->getStatusCode() >= 200 && $response->getStatusCode() < 300))
        return (new ApiResponseBuilder())
            ->setStatus(true)
            ->setData($response->getOriginalContent())
            ->setStatusCode($response->getStatusCode());
        else
            return (new ApiResponseBuilder())
                ->setStatus(false)
                ->setData($response->getOriginalContent());

        return parent::handle($response);
    }
}
