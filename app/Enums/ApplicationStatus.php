<?php

namespace App\Enums;

/** Statuses named in the thesis (Process 5.0). */
enum ApplicationStatus: string
{
    case Submitted = 'submitted';
    case Shortlisted = 'shortlisted';
    case InterviewRequested = 'interview_requested';
    case Withdrawn = 'withdrawn';

    public function label(): string
    {
        return match ($this) {
            self::Submitted => 'Submitted',
            self::Shortlisted => 'Shortlisted',
            self::InterviewRequested => 'Interview Requested',
            self::Withdrawn => 'Withdrawn',
        };
    }
}
