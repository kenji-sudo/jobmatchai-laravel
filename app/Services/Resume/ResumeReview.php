<?php

namespace App\Services\Resume;

/** Sections shown in the resume review step (port of the C# web ResumeReview). */
final class ResumeReview
{
    public const HEADINGS = [
        'Professional summary' => ['summary', 'professional summary', 'profile', 'objective', 'career objective', 'about me', 'career summary', 'professional objective'],
        'Skills' => ['skills', 'technical skills', 'core skills', 'competencies', 'core competencies', 'technical competencies', 'skills and competencies', 'skills & competencies', 'technical proficiency', 'professional skills', 'clinical skills', 'areas of expertise', 'practical skills', 'transferable skills', 'soft skills'],
        'Certifications' => ['certification', 'certificate', 'certifications', 'certificates', 'certifications & licenses', 'certifications and licenses', 'licenses', 'licenses and certifications', 'training and certifications', 'seminars and training', 'certifications and achievements', 'certifications & achievements', 'professional certifications', 'licensure', 'licenses and training', 'training', 'seminars', 'workshops'],
        'Experience' => ['experience', 'work experience', 'employment history', 'professional experience', 'internship', 'internships', 'projects', 'ojt', 'clinical experience', 'clinical rotations', 'practicum', 'volunteer experience', 'professional training', 'field experience', 'research experience', 'employment', 'work history'],
        'Education' => ['education', 'educational background', 'academic background', 'academic qualifications', 'educational attainment', 'qualifications', 'academic history'],
        'Achievements' => ['awards', 'achievements', 'honors', 'honours', 'awards and achievements', 'honors and awards'],
        'Languages' => ['language proficiency', 'spoken languages', 'languages spoken'],
    ];

    /** @return array<string, string[]> */
    public static function extract(?string $text): array
    {
        $result = array_fill_keys(array_keys(self::HEADINGS), []);
        $section = null;
        $add = function (string $k, string $line) use (&$result) {
            if ($line !== '' && count($result[$k]) < 25) {
                $result[$k][] = mb_strlen($line) > 500 ? mb_substr($line, 0, 500).'…' : $line;
            }
        };
        foreach (explode("\n", str_replace(["\r\n", "\r"], "\n", (string) $text)) as $raw) {
            $line = trim($raw);
            if ($line === '') {
                continue;
            }
            $sep = strpos($line, ':');
            $head = preg_replace('/\s+/', ' ', trim($sep !== false ? substr($line, 0, $sep) : $line));
            $known = null;
            foreach (self::HEADINGS as $k => $names) {
                if (in_array(mb_strtolower($head), $names, true)) {
                    $known = $k;
                    break;
                }
            }
            if ($known !== null) {
                $section = $known;
                if ($sep !== false) {
                    $add($section, trim(substr($line, $sep + 1)));
                }
                continue;
            }
            if (preg_match('/^(references|contact|personal information|interests|hobbies)$/i', $head) || (strcasecmp($head, 'languages') === 0 && $section !== 'Skills')) {
                $section = null;
                continue;
            }
            if ($section !== null) {
                $add($section, $line);
            }
        }

        return $result;
    }

    /** Credentials listed in the resume. Empty when there are none, so the certification step can be skipped. */
    public static function certificationCandidates(?string $text): array
    {
        $out = [];
        foreach (self::extract($text)['Certifications'] as $line) {
            $line = trim(ltrim(trim($line), '•-*– '));
            if ($line !== '' && ! preg_match('/^(none|nil|n\/?a|not applicable|no (certificates?|certifications?|licenses?|credentials?)( yet| available)?|not yet|[-–—]+)[.!]?$/i', $line)
                && ! in_array(mb_strtolower($line), array_map('mb_strtolower', $out), true)) {
                $out[] = $line;
            }
        }

        return $out;
    }

    public static function nameCandidate(?string $text): ?string
    {
        $lines = array_slice(array_values(array_filter(array_map('trim', explode("\n", str_replace("\r", '', (string) $text))), fn ($l) => $l !== '')), 0, 6);
        foreach ($lines as $line) {
            if (preg_match('/^(?:full name|name)\s*:\s*(.+)$/i', $line, $m) && self::looksLikeName($m[1])) {
                return trim($m[1]);
            }
        }

        return $lines && self::looksLikeName($lines[0]) ? $lines[0] : null;
    }

    private static function looksLikeName(string $v): bool
    {
        $v = trim($v);
        if (mb_strlen($v) > 100 || ! preg_match("/^\p{L}[\p{L}.'’\-]*(?:\s+\p{L}[\p{L}.'’\-]*){1,5}$/u", $v)) {
            return false;
        }

        return ! preg_match('/\b(resume|curriculum|vitae|profile|student|engineer|developer|manager|nurse|assistant|university|college|objective|summary|professional|experience|skills|contact|education|certificate|certification)\b/i', $v);
    }

    public static function nameDiffers(?string $candidate, ?string $registered): bool
    {
        if (trim((string) $candidate) === '' || trim((string) $registered) === '') {
            return false;
        }
        $n = fn ($v) => mb_strtoupper(preg_replace('/[\s.]+/', '', $v));

        return $n($candidate) !== $n($registered);
    }
}
