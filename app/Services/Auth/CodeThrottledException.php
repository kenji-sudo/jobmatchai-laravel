<?php

namespace App\Services\Auth;

class CodeThrottledException extends \RuntimeException
{
    public function __construct(public readonly int $retryAfter)
    {
        parent::__construct("Retry after {$retryAfter} seconds.");
    }
}
