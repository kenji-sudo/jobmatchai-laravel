<?php

namespace App\Support;

/** Port of JobMatchAI.Domain.AcademicPrograms (used for program matching and filters). */
final class AcademicPrograms
{
    public const ALL = [
        'BSIT' => 'BS Information Technology',
        'BSBA' => 'BS Business Administration',
        'BSHM' => 'BS Hospitality Management',
        'BSTM' => 'BS Tourism Management',
        'BSN' => 'BS Nursing',
        'BSPsych' => 'BS Psychology',
        'BSA' => 'BS Accountancy',
        'BSMT' => 'BS Medical Technology',
        'BSPHARM' => 'BS Pharmacy',
        'BSPT' => 'BS Physical Therapy',
        'BSRT' => 'BS Radiologic Technology',
        'BSND' => 'BS Nutrition and Dietetics',
        'BPA' => 'Bachelor of Public Administration',
        'BSBIO' => 'BS Biology',
        'OTHER' => 'Other program / not listed',
    ];

    public static function label(?string $code): string
    {
        return isset(self::ALL[$code]) ? self::ALL[$code]." ({$code})" : (string) $code;
    }

    public static function canonical(?string $program): string
    {
        $key = self::normalize($program);
        if (in_array($key, ['bsnutritiondietetics', 'bsnutritionanddietetics'], true)) {
            return 'BSND';
        }
        if ($key === 'bspublicadministration') {
            return 'BPA';
        }
        if (in_array($key, ['bsmedicaltechnology', 'bsmedtech'], true)) {
            return 'BSMT';
        }
        foreach (self::ALL as $code => $name) {
            if ($key === self::normalize($code) || $key === self::normalize($name)) {
                return $code;
            }
        }

        return $key;
    }

    public static function knownCode(?string $program): ?string
    {
        $c = self::canonical($program);

        return isset(self::ALL[$c]) ? $c : null;
    }

    public static function same(?string $a, ?string $b): bool
    {
        return trim((string) $a) !== '' && trim((string) $b) !== '' && self::canonical($a) === self::canonical($b);
    }

    private static function normalize(?string $text): string
    {
        $v = strtolower(trim((string) $text));
        $v = preg_replace('/\bbachelor\s+of\s+science\b/', 'bs', $v);
        $v = preg_replace('/\bb\.\s*s\.?/', 'bs', $v);
        $v = preg_replace('/^bs\s+in\s+/', 'bs ', $v);

        return preg_replace('/[^a-z0-9]/', '', $v);
    }
}
