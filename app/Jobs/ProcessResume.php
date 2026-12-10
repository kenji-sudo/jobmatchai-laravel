<?php

namespace App\Jobs;

use App\Models\Resume;
use App\Services\Resume\ResumeProcessor;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Heavy parsing/embedding runs outside the web request when a real queue is configured. */
class ProcessResume implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public function __construct(public Resume $resume) {}

    public function handle(ResumeProcessor $processor): void
    {
        $processor->process($this->resume);
    }

    public function failed(\Throwable $e): void
    {
        $this->resume->update(['processing_error' => mb_substr($e->getMessage(), 0, 250)]);
    }
}
