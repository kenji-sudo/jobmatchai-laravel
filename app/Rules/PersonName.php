<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Panel revision: names may not contain numbers, symbols or extra spaces.
 * Allowed: letters (including Ñ/ñ and accented letters) separated by single spaces.
 * Leading/trailing spaces are already trimmed by Laravel's TrimStrings middleware.
 */
class PersonName implements ValidationRule
{
    public const PATTERN = '/^\p{L}+( \p{L}+)*$/u';

    /** Same rule for the browser's pattern attribute (HTML uses the "v" flag, no delimiters). */
    public const HTML_PATTERN = '[\p{L}]+( [\p{L}]+)*';

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $value = (string) $value;
        if (preg_match('/\d/u', $value)) {
            $fail('The :attribute may not contain numbers.');
        } elseif (preg_match('/ {2,}/', $value)) {
            $fail('The :attribute may not contain double spaces.');
        } elseif (! preg_match(self::PATTERN, $value)) {
            $fail('The :attribute may only contain letters and single spaces — symbols are not allowed.');
        }
    }
}
