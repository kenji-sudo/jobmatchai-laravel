<?php

namespace App\Enums;

enum SeekerType: string
{
    case GraduatingStudent = 'graduating_student';
    case Alumni = 'alumni';

    public function label(): string
    {
        return $this === self::Alumni ? 'Alumni' : 'Graduating Student';
    }
}
