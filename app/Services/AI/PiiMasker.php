<?php

namespace App\Services\AI;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Early-screening privacy masking (RA 10173). Uses Microsoft Presidio when
 * configured; always also applies deterministic masking for the profile's own
 * identifiers, so a Presidio miss on the candidate's name/address is still caught.
 */
class PiiMasker
{
    public function mask(?string $text, ?string $fullName = null, ?string $address = null): string
    {
        $text = (string) $text;
        if (trim($text) === '') {
            return '';
        }
        if (config('jobmatch.pii.driver') === 'presidio') {
            $text = $this->presidio($text) ?? $text;
        }

        return $this->regex($text, $fullName, $address);
    }

    private function presidio(string $text): ?string
    {
        try {
            $timeout = config('jobmatch.pii.timeout');
            $analysis = Http::timeout($timeout)->post(rtrim(config('jobmatch.pii.presidio_analyzer_url'), '/').'/analyze', [
                'text' => $text,
                'language' => 'en',
                'entities' => ['PERSON', 'EMAIL_ADDRESS', 'PHONE_NUMBER', 'LOCATION', 'URL', 'DATE_TIME'],
            ])->throw()->json();

            $result = Http::timeout($timeout)->post(rtrim(config('jobmatch.pii.presidio_anonymizer_url'), '/').'/anonymize', [
                'text' => $text,
                'analyzer_results' => $analysis,
            ])->throw()->json();

            return is_string($result['text'] ?? null) ? $result['text'] : null;
        } catch (\Throwable $e) {
            Log::warning('Presidio unavailable, using built-in masking only.', ['error' => $e->getMessage()]);

            return null;
        }
    }

    private function regex(string $text, ?string $fullName, ?string $address): string
    {
        $patterns = [
            '/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i' => '<EMAIL_ADDRESS>',
            '~\b(?:https?://|www\.)\S+~i' => '<URL>',
            '~\b(?:linkedin|github|facebook)\.com/\S+~i' => '<URL>',
            // Philippine mobile/landline and generic international numbers.
            '/(?<!\w)(?:\+?63[\s-]?|0)9\d{2}[\s-]?\d{3}[\s-]?\d{4}(?!\w)/' => '<PHONE_NUMBER>',
            '/(?<!\w)\+?\d{1,3}?[\s.-]?\(?\d{2,4}\)?[\s.-]?\d{3,4}[\s.-]?\d{3,4}(?!\w)/' => '<PHONE_NUMBER>',
        ];
        $text = preg_replace(array_keys($patterns), array_values($patterns), $text);
        $text = $this->maskHeaderAddresses($text);

        if ($address) {
            $text = str_ireplace($address, '<LOCATION>', $text);
        }
        if ($fullName) {
            foreach ($this->nameVariants($fullName) as $variant) {
                $text = preg_replace('/(?<![\p{L}])'.preg_quote($variant, '/').'(?![\p{L}])/iu', '<PERSON>', $text);
            }
            $text = preg_replace('/<PERSON>(\s*<PERSON>)+/', '<PERSON>', $text);
        }

        return $text;
    }

    /**
     * Resume headers usually hold the address. In the first lines, any "|"- or
     * bullet-separated segment that looks like a street/barangay/city address is masked.
     */
    private function maskHeaderAddresses(string $text): string
    {
        $lines = explode("\n", $text);
        $keywords = '/\b(st|street|ave|avenue|road|rd|blvd|brgy|barangay|subd|subdivision|village|purok|city|province|zip)\b\.?/i';
        foreach (array_slice(array_keys($lines), 0, 8) as $i) {
            $segments = preg_split('/(\s*[|•·]\s*)/u', $lines[$i], -1, PREG_SPLIT_DELIM_CAPTURE);
            foreach ($segments as $k => $segment) {
                if ($k % 2 === 0 && preg_match($keywords, $segment) && preg_match('/\d|,/', $segment)) {
                    $segments[$k] = '<LOCATION>';
                }
            }
            $lines[$i] = implode('', $segments);
        }

        return implode("\n", $lines);
    }

    /** Full name first, then individual name parts of 3+ letters. */
    private function nameVariants(?string $fullName): array
    {
        $fullName = trim((string) $fullName);
        if ($fullName === '') {
            return [];
        }
        $parts = array_filter(preg_split('/[\s,.]+/u', $fullName), fn ($p) => mb_strlen($p) >= 3);

        return array_values(array_unique(array_merge([$fullName], $parts)));
    }
}
