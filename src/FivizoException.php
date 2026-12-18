<?php

declare(strict_types=1);

namespace Fivizo;

use RuntimeException;

class FivizoException extends RuntimeException
{
    public int $statusCode;
    public ?string $errorCode;
    public ?array $limit;

    public function __construct(
        string $message,
        int $statusCode = 500,
        ?string $errorCode = null,
        ?array $limit = null
    ) {
        parent::__construct($message, $statusCode);
        $this->statusCode = $statusCode;
        $this->errorCode = $errorCode;
        $this->limit = $limit;
    }
}
