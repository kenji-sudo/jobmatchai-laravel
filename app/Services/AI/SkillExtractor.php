<?php

namespace App\Services\AI;

use App\Models\Skill;
use Illuminate\Support\Collection;

/**
 * Skills ontology mapping: finds canonical skills (or any alias) in text using the
 * same whole-word matching rule as the C# MatchingEngineService.Mentions().
 */
class SkillExtractor
{
    private const SECTIONS = [
        'skills' => '/^\s*((technical|core|key)\s+)?(skills|competenc\w*|proficienc\w*|tools)\b/i',
        'experience' => '/^\s*((work|professional|relevant)\s+)?(experience|employment|internships?|projects?)\b/i',
        'education' => '/^\s*(education|academic\s+background)\b/i',
        'certifications' => '/^\s*(certifications?|licen[cs]es?|trainings?)\b/i',
    ];

    /** @var Collection<int, Skill>|null */
    private ?Collection $ontology = null;

    /**
     * @return array<int, array{skill: Skill, source_section: string, mentions: int}> keyed by skill id
     */
    public function extract(string $text): array
    {
        $found = [];
        $section = 'summary';

        foreach (preg_split('/\n/', $text) as $line) {
            if (mb_strlen(trim($line)) < 40) {
                foreach (self::SECTIONS as $name => $pattern) {
                    if (preg_match($pattern, $line)) {
                        $section = $name;
                        break;
                    }
                }
            }
            foreach ($this->ontology() as $skill) {
                foreach ($skill->terms() as $term) {
                    if (self::mentions($line, $term)) {
                        $found[$skill->id] ??= ['skill' => $skill, 'source_section' => $section, 'mentions' => 0];
                        $found[$skill->id]['mentions']++;
                        break;
                    }
                }
            }
        }

        return $found;
    }

    /** Rewrites aliases to canonical names so embeddings share one vocabulary. */
    public function canonicalize(string $text): string
    {
        foreach ($this->ontology() as $skill) {
            foreach ($skill->aliases ?? [] as $alias) {
                $text = preg_replace(self::pattern($alias), $skill->canonical_name, $text) ?? $text;
            }
        }

        return $text;
    }

    public static function mentions(string $text, string $term): bool
    {
        return trim($term) !== '' && preg_match(self::pattern($term), $text) === 1;
    }

    private static function pattern(string $term): string
    {
        return '/(?<![\p{L}\p{N}_])'.preg_quote(trim($term), '/').'(?![\p{L}\p{N}_])/iu';
    }

    private function ontology(): Collection
    {
        return $this->ontology ??= Skill::query()->orderByRaw('LENGTH(canonical_name) DESC')->get();
    }

    public function forget(): void
    {
        $this->ontology = null;
    }
}
