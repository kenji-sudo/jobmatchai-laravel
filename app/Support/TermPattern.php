<?php

namespace App\Support;

/**
 * Regex body for a skill or criterion term in which a space and a hyphen between words are treated alike,
 * so "Problem Solving" also finds "problem-solving". (Improvement over the C# exact-text match; see the discrepancy report.)
 */
final class TermPattern
{
    public static function of(string $term): string
    {
        $words = preg_split('/[\s\-‐‑–]+/u', trim($term), -1, PREG_SPLIT_NO_EMPTY);

        return implode('[\s\-‐‑–]+', array_map(fn ($w) => preg_quote($w, '/'), $words));
    }
}
