<?php

namespace App\Exceptions;

use Illuminate\Contracts\Debug\ShouldntReport;
use InvalidArgumentException;
use RuntimeException;

class BusinessException extends RuntimeException implements ShouldntReport
{
    public function __construct(string $message, int $status = 400, public readonly mixed $data = null)
    {
        if ($status < 400 || $status >= 500) {
            throw new InvalidArgumentException('Expected a 4xx HTTP status.');
        }

        parent::__construct($message, $status);
    }
}
