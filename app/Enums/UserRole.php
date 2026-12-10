<?php

namespace App\Enums;

enum UserRole: string
{
    case JobSeeker = 'job_seeker';
    case Employer = 'employer';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::JobSeeker => 'Job Seeker',
            self::Employer => 'Employer',
            self::Admin => 'Career Center (Admin)',
        };
    }
}
