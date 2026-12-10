<?php

namespace App\Services\Resume;

use App\Support\AcademicPrograms;

/** Conservative, discipline-neutral skill discovery from explicit skill lists (port of C# ResumeSkillDiscovery). */
final class ResumeSkillDiscovery
{
    private const SKILL_HEADING = '/^(skills|technical skills|professional skills|clinical skills|core skills|core competencies|competencies|skills\s*(?:and|&)\s*competencies|technical proficiency|areas of expertise|practical skills|transferable skills|soft skills)(?:\s*:\s*(.*)|\s*)$/iu';
    private const END_HEADING = '/^(education|educational background|academic background|experience|work experience|professional experience|employment history|projects|certifications|certificates|licenses|training|awards|achievements|references|contact|personal information|objective|summary|professional summary|interests|hobbies|volunteer experience|internships?|clinical rotations|clinical experience|practicum|field experience|research experience|employment|work history|honors|honours|spoken languages|language proficiency)(?:\s*:.*)?$/iu';
    private const SUBHEADING = '/^(languages|programming languages|frameworks|databases|tools(?: and os)?|networking(?: and foundations)?|ai and data tools|software|clinical|clinical skills|laboratory|accounting|technical|soft skills|communication|hospitality|business|computer skills|equipment|systems)\s*:\s*/iu';

    public static function mentions(string $text, ?string $name): bool
    {
        $name = trim((string) $name);

        return $name !== '' && (bool) preg_match('/(?<![\p{L}\p{N}_])'.\App\Support\TermPattern::of($name).'(?![\p{L}\p{N}_])/iu', $text);
    }

    public static function safeSkill(?string $name): bool
    {
        $name = (string) $name;

        return trim($name) !== '' && mb_strlen($name) <= 80 && count(preg_split('/\s+/', trim($name))) <= 8
            && preg_match("/^[\p{L}\p{N}][\p{L}\p{N} .+#\/()&’'\-]*$/u", $name)
            && ! preg_match('/\b(?:email|phone|address|contact|reference|password|https?|www|redacted)\b|\d{5,}/iu', $name);
    }

    /** @return string[] */
    public static function discover(string $text, iterable $catalog, iterable $aiSkills = []): array
    {
        $names = [];
        $add = function (string $n) use (&$names) {
            $key = mb_strtolower($n);
            $names[$key] ??= $n;
        };
        foreach ($catalog as $n) {
            if (trim((string) $n) !== '' && self::mentions($text, $n)) {
                $add($n);
            }
        }
        $inside = false;
        foreach (explode("\n", str_replace(["\r\n", "\r"], "\n", $text)) as $raw) {
            $line = trim(ltrim(trim($raw), '•-▪–*'));
            if ($line === '') {
                continue;
            }
            if (preg_match(self::SKILL_HEADING, $line, $m)) {
                $inside = true;
                $line = $m[2] ?? '';
            } elseif (preg_match(self::END_HEADING, $line)) {
                $inside = false;
                continue;
            }
            if (! $inside) {
                continue;
            }
            $line = preg_replace(self::SUBHEADING, '', $line);
            $line = preg_split('/\b(?:email|phone|address|contact)\s*:/iu', $line)[0];
            foreach (preg_split('/[,;|•▪\t]+/u', $line) as $piece) {
                $name = trim(rtrim(trim($piece), '.'));
                if (self::safeSkill($name)) {
                    $add($name);
                }
            }
        }
        foreach ($aiSkills as $n) {
            if (self::safeSkill($n) && self::mentions($text, $n)) {
                $add(trim($n));
            }
        }

        return array_slice(array_values($names), 0, 100);
    }

    /** The one listed program the resume names, or null when none or several are named. */
    public static function missingProgram(string $text): ?string
    {
        $found = [];
        foreach (AcademicPrograms::ALL as $code => $name) {
            if ($code !== 'OTHER' && (self::mentions($text, $code) || self::mentions($text, $name) || self::mentions($text, str_replace('BS ', 'Bachelor of Science in ', $name)))) {
                $found[$code] = true;
            }
        }

        return count($found) === 1 ? array_key_first($found) : null;
    }
}
