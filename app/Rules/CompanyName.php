<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Company names: letters, numbers and single spaces, plus only the punctuation
 * legal business names use (& . , ' -). Other symbols and double spaces are rejected.
 */
class CompanyName implements ValidationRule
{
    public const PATTERN = "/^[\p{L}\p{N}&.,'-]+( [\p{L}\p{N}&.,'-]+)*$/u";

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $value = (string) $value;
        if (preg_match('/ {2,}/', $value)) {
            $fail('The :attribute may not contain double spaces.');
        } elseif (! preg_match(self::PATTERN, $value) || ! preg_match('/\p{L}/u', $value)) {
            $fail('The :attribute may only contain letters, numbers, single spaces and & . , \' -');
        }
    }
}
