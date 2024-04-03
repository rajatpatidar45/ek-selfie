<?php

namespace App\Http\Middleware;

use App\Utils\ApiResponseHandler\NotFoundHandler;
use App\Utils\ApiResponseHandler\PagginationHandler;
use App\Utils\ApiResponseHandler\SimpleHandler;
use App\Utils\ApiResponseHandler\ValidationHandler;
use Closure;
use Illuminate\Http\Request;

class ApiResponse
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);
        $validation = new ValidationHandler();
        $notFound = new NotFoundHandler();
        $paggination = new PagginationHandler();
        $simple = new SimpleHandler();
        $validation
            ->setNext($notFound)
            ->setNext($paggination)
            ->setNext($simple);
        $builder = $validation->handle($response);
        return  response($builder->build(), $response->getStatusCode(), $response->headers->all());
    }
}
