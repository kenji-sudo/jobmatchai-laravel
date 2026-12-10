<?php

namespace App\Enums;

enum SkillCategory: string
{
    case Technical = 'technical';
    case Soft = 'soft';
    case Certification = 'certification';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
