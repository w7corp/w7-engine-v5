<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use InvalidArgumentException;

abstract class Controller
{
    protected function success(mixed $data = null, ?string $message = null, int $status = 200): JsonResponse
    {
        if (! in_array($status, [200, 201, 202], true)) {
            throw new InvalidArgumentException('Expected HTTP 200, 201 or 202.');
        }

        if ($data instanceof LengthAwarePaginator) {
            $data = [
                'list' => array_values($data->items()),
                'total' => $data->total(),
                'page' => $data->currentPage(),
                'page_size' => $data->perPage(),
                'last_page' => $data->lastPage(),
            ];
        }

        return response()->json([
            'code' => 0,
            'message' => $message ?? '操作成功',
            'data' => $data,
        ], $status);
    }
}
