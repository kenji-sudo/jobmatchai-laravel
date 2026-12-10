<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/** Human-readable labels, ported from the C# Labels class. Dates are shown in Philippine time. */
final class Labels
{
    public const TYPES = ['FullTime' => 'Full-time', 'PartTime' => 'Part-time', 'Internship' => 'Internship / OJT', 'Contract' => 'Contract', 'Freelance' => 'Freelance'];

    public static function type(?string $type): string
    {
        return self::TYPES[$type] ?? (string) $type;
    }

    private static function ph(CarbonInterface $utc): CarbonInterface
    {
        return Carbon::parse($utc->format('Y-m-d H:i:s'), 'UTC')->setTimezone('Asia/Manila');
    }

    private static function today(): CarbonInterface
    {
        return now('Asia/Manila')->startOfDay();
    }

    public static function posted(?CarbonInterface $utc): string
    {
        if (! $utc) {
            return '';
        }
        $days = (int) self::ph($utc)->startOfDay()->diffInDays(self::today(), false);

        return match (true) {
            $days <= 0 => 'Posted today',
            $days === 1 => 'Posted yesterday',
            $days < 30 => "Posted {$days} days ago",
            default => 'Posted '.self::ph($utc)->format('M j, Y'),
        };
    }

    public static function closes(?CarbonInterface $utc): ?string
    {
        if (! $utc) {
            return null;
        }
        $days = (int) self::today()->diffInDays(self::ph($utc)->startOfDay(), false);

        return match (true) {
            $days <= 0 => 'Closes today',
            $days === 1 => 'Closes tomorrow',
            $days <= 7 => "Closes in {$days} days",
            default => 'Closes '.self::ph($utc)->format('M j'),
        };
    }

    public static function closingSoon(?CarbonInterface $utc): bool
    {
        return $utc !== null && self::today()->diffInDays(self::ph($utc)->startOfDay(), false) <= 7;
    }

    public static function salary($min, $max, ?string $period = null): ?string
    {
        $peso = fn ($v) => '₱'.number_format((float) $v);
        $range = match (true) {
            $min !== null && $max !== null && (float) $min === (float) $max => $peso($min),
            $min !== null && $max !== null => $peso($min).'–'.$peso($max),
            $min !== null => 'From '.$peso($min),
            $max !== null => 'Up to '.$peso($max),
            default => null,
        };
        if ($range === null) {
            return null;
        }
        $unit = ['Monthly' => ' / month', 'Hourly' => ' / hour', 'Daily' => ' / day', 'Annual' => ' / year', 'Per project' => ' / project'][$period] ?? '';

        return $range.$unit;
    }

    public static function ago(?CarbonInterface $utc): string
    {
        if (! $utc) {
            return '';
        }
        $minutes = Carbon::parse($utc->format('Y-m-d H:i:s'), 'UTC')->diffInMinutes(now('UTC'));

        return match (true) {
            $minutes < 1 => 'Just now',
            $minutes < 60 => ((int) $minutes).'m',
            $minutes < 1440 => ((int) ($minutes / 60)).'h',
            $minutes < 10080 => ((int) ($minutes / 1440)).'d',
            default => self::ph($utc)->format(self::ph($utc)->year === self::today()->year ? 'M j' : 'M j, Y'),
        };
    }

    public static function exact(?CarbonInterface $utc): string
    {
        return $utc ? self::ph($utc)->format('F j, Y g:i A').' PHT' : '';
    }

    public static function initials(?string $name): string
    {
        $words = array_values(array_filter(preg_split('/\s+/', trim((string) $name)), fn ($w) => $w !== '' && preg_match('/^[\p{L}\p{N}]/u', $w)));

        return match (count($words)) {
            0 => '?',
            1 => mb_strtoupper(mb_substr($words[0], 0, 2)),
            default => mb_strtoupper(mb_substr($words[0], 0, 1).mb_substr($words[1], 0, 1)),
        };
    }

    /** Plain-language bands for a weighted match score (C# MatchBands). */
    public static function band(float $score): array
    {
        return $score >= 70 ? ['Strong match', 'strong'] : ($score >= 40 ? ['Partial match', 'partial'] : ['Low match', 'low']);
    }
}
