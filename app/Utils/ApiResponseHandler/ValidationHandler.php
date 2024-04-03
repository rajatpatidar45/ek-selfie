<?php


namespace App\Utils\ApiResponseHandler;


use App\Utils\ApiResponse;
use App\Utils\ApiResponseBuilder;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Validation\ValidationException;

class ValidationHandler extends AbstractHandler
{

    public function handle(Response $response): ?ApiResponse
    {
        if ($response->exception instanceof ValidationException){
            return  (new ApiResponseBuilder())
                ->setStatus(false)
                ->setData($response->exception->getMessage() . " valid")
                ->setStatusCode($response->getStatusCode());
        }
        return parent::handle($response);
    }
}
