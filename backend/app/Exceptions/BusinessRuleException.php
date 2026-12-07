<?php

namespace App\Exceptions;

use RuntimeException;

class BusinessRuleException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $statusCode = 409,
        public readonly mixed $errors = null,
    ) {
        parent::__construct($message);
    }
}
