<?php

namespace App\Services\AI;

use RuntimeException;

final class GeminiException extends RuntimeException
{
    public function __construct(public readonly string $codeName, string $message)
    {
        parent::__construct($message);
    }
}
