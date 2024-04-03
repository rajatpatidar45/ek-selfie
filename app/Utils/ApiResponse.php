<?php


namespace App\Utils;


interface ApiResponse
{
    public function getData();

    public function getStatusCode();

    public function getStatus();

    public function getPerPage();

    public function getCurrentPage();

    public function build(): array;
}
