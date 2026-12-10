<?php

namespace App\Services\Workflow;

use RuntimeException;

/** A user-facing workflow refusal; status mirrors the C# API's HTTP status (400, 403, 404, 409). */
final class WorkflowException extends RuntimeException
{
    public function __construct(string $message, public readonly int $status = 400)
    {
        parent::__construct($message);
    }
}
