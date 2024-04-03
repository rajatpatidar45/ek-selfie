<?php

namespace App\Services;

use App\DTO\FileResource;
use Illuminate\Http\File;
use Illuminate\Http\UploadedFile;

interface ImageUploadService
{
    function upload(UploadedFile $file): FileResource;

    function uploadFile(UploadedFile $file, string $folder): FileResource;

    function removeFile(string $path): void;
}
