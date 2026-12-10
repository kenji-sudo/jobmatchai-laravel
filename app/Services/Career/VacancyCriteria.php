<?php

namespace App\Services\Career;

use App\Support\AcademicPrograms;

/**
 * Matching criteria stored inside a vacancy's requirements text (port of C# VacancyCriteria).
 * "Program:" and "Certifications:" lines are read by the matching engine; everything else is free text.
 */
final class VacancyCriteria
{
    public const PROGRAM_PREFIX = 'Program:';
    public const CERTIFICATION_PREFIX = 'Certifications:';
    public const MAX_REQUIRED_SKILLS = 15;

    public function __construct(public string $notes = '', public array $programs = [], public array $certifications = []) {}

    public static function parse(?string $requirements): self
    {
        $notes = $programs = $certs = [];
        foreach (explode("\n", str_replace("\r\n", "\n", (string) $requirements)) as $raw) {
            $line = trim($raw);
            if (stripos($line, self::PROGRAM_PREFIX) === 0) {
                array_push($programs, ...self::splitList(substr($line, strlen(self::PROGRAM_PREFIX))));
            } elseif (stripos($line, self::CERTIFICATION_PREFIX) === 0) {
                array_push($certs, ...self::splitList(substr($line, strlen(self::CERTIFICATION_PREFIX))));
            } else {
                $notes[] = rtrim($raw);
            }
        }

        return new self(trim(implode("\n", $notes)), self::distinct($programs), self::distinct($certs));
    }

    public function compose(): string
    {
        $lines = [];
        if ($this->programs) {
            $lines[] = self::PROGRAM_PREFIX.' '.implode('; ', $this->programs);
        }
        if ($this->certifications) {
            $lines[] = self::CERTIFICATION_PREFIX.' '.implode('; ', $this->certifications);
        }
        if (trim($this->notes) !== '') {
            $lines[] = trim($this->notes);
        }

        return implode("\n", $lines);
    }

    public static function programsFrom(?array $checked, ?string $other): array
    {
        $known = array_filter($checked ?? [], fn ($c) => AcademicPrograms::knownCode($c) === $c);

        return self::distinct(array_merge($known, self::splitList($other)));
    }

    public static function splitList(?string $text): array
    {
        $items = preg_split('/[;\r\n]/', (string) $text);

        return array_values(array_filter(array_map('trim', $items), fn ($i) => $i !== '' && mb_strlen($i) <= 100));
    }

    public function otherPrograms(): string
    {
        return implode('; ', array_filter($this->programs, fn ($p) => AcademicPrograms::knownCode($p) === null));
    }

    public function hasProgram(string $code): bool
    {
        foreach ($this->programs as $p) {
            if (AcademicPrograms::knownCode($p) === $code) {
                return true;
            }
        }

        return false;
    }

    private static function distinct(array $items): array
    {
        $out = [];
        foreach ($items as $i) {
            $i = trim($i);
            if ($i !== '' && ! in_array(mb_strtolower($i), array_map('mb_strtolower', $out), true)) {
                $out[] = $i;
            }
        }

        return $out;
    }
}
