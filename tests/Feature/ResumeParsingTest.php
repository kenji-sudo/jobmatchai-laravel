<?php

namespace Tests\Feature;

use App\Services\Matching\MatchingEngine;
use App\Services\Resume\ResumeSkillDiscovery;
use App\Services\Resume\ResumeTextExtractor;
use Tests\TestCase;
use ZipArchive;

/** Regressions found when a real DOCX resume was tested (synthetic content here, no personal data). */
class ResumeParsingTest extends TestCase
{
    public function test_docx_drawing_offsets_and_fallback_copies_are_not_read_as_text(): void
    {
        $body = '<w:document xmlns:w="w" xmlns:wp="wp" xmlns:mc="mc"><w:body>'
            .'<w:p><w:r><w:drawing><wp:anchor><wp:positionH><wp:posOffset>31750</wp:posOffset></wp:positionH><wp:positionV><wp:posOffset>-22860</wp:posOffset></wp:positionV></wp:anchor></w:drawing>'
            .'<w:t>JUAN DELA CRUZ</w:t></w:r></w:p>'
            .'<w:p><mc:AlternateContent><mc:Choice><w:t>Text box once</w:t></mc:Choice><mc:Fallback><w:t>Text box once</w:t></mc:Fallback></mc:AlternateContent></w:p>'
            .'<w:p><w:r><w:t>SOFT SKILLS: Problem-solving, teamwork and clear written communication.</w:t></w:r></w:p></w:body></w:document>';
        $path = tempnam(sys_get_temp_dir(), 'cv').'.docx';
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE);
        $zip->addFromString('word/document.xml', $body);
        $zip->close();

        $text = app(ResumeTextExtractor::class)->extract($path, 'docx');
        @unlink($path);

        $this->assertStringStartsWith('JUAN DELA CRUZ', $text);
        $this->assertStringNotContainsString('31750', $text);
        $this->assertSame(1, substr_count($text, 'Text box once'));
    }

    public function test_hyphen_and_space_between_words_match_alike(): void
    {
        $this->assertTrue(ResumeSkillDiscovery::mentions('Problem-solving skills', 'Problem Solving'));
        $this->assertTrue(MatchingEngine::mentions('problem solving', 'Problem-Solving'));
        $this->assertTrue(MatchingEngine::mentions('C++ and C#', 'C#'));
        $this->assertFalse(ResumeSkillDiscovery::mentions('JavaScript', 'Java'));
    }
}
