<?php

namespace Tests\Feature;

use App\Services\AI\EmbeddingService;
use App\Services\AI\MatchingEngine;
use App\Services\AI\SkillExtractor;
use Tests\TestCase;

class MatchingEngineTest extends TestCase
{
    public function test_skill_mentions_use_whole_words(): void
    {
        $this->assertTrue(SkillExtractor::mentions('I know C# and SQL.', 'C#'));
        $this->assertTrue(SkillExtractor::mentions('Node.js developer', 'Node.js'));
        $this->assertFalse(SkillExtractor::mentions('JavaScript', 'Java'));
        $this->assertFalse(SkillExtractor::mentions('MySQL', 'SQL'));
    }

    public function test_program_matching_ignores_formatting(): void
    {
        $this->assertTrue(MatchingEngine::sameProgram('BS Information Technology', 'Bachelor of Science in Information Technology'));
        $this->assertFalse(MatchingEngine::sameProgram('BS Information Technology', 'BS Computer Science'));
    }

    public function test_cosine(): void
    {
        $this->assertEqualsWithDelta(1.0, EmbeddingService::cosine([1, 2, 3], [2, 4, 6]), 1e-9);
        $this->assertEqualsWithDelta(0.0, EmbeddingService::cosine([1, 0], [0, 1]), 1e-9);
        $this->assertSame(0.0, EmbeddingService::cosine(null, [1]));
    }
}
