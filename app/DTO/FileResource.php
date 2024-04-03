<?php

namespace App\DTO;

class FileResource implements \JsonSerializable
{
    private string $path;
    private string $url;

    /**
     * FileResource constructor.
     */
    public function __construct(string $path)
    {
        $this->path = $path;
        $this->url = env('APP_URL'). $path;
    }

    public function jsonSerialize()
    {
        return [
            'path' => $this->path,
            'url' => $this->url
        ];
    }

    public function getPath(){
        return $this->path;
    }

    public function geturl(){
        return $this->url;
    }
}
