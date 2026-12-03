<?php

namespace App\Exceptions;

use RuntimeException;

class HandcapApiException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $statusCode = 502,
        public readonly ?array $payload = null,
    ) {
        parent::__construct($message, $statusCode);
    }
}
