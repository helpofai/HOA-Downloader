<?php

namespace App\Exceptions;

use RuntimeException;
use Throwable;

class TeraboxException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $statusCode = 400,
        public readonly ?int $teraboxErrno = null,
        public readonly string $errorCode = 'upstream_unavailable',
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $statusCode, $previous);
    }
}
