<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ImageUploadRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\UploadedFile;
use RuntimeException;

class ImageUploadController extends Controller
{
    public function __invoke(ImageUploadRequest $request): JsonResponse
    {
        /** @var UploadedFile $file */
        $file = $request->file('file');
        $path = $file->store('uploads/images/'.now()->format('Y/m'), 'public');
        if ($path === false) {
            throw new RuntimeException('图片写入失败');
        }

        return $this->success(['path' => '/storage/'.$path], status: 201);
    }
}
