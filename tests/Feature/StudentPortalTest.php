<?php

namespace Tests\Feature;

use App\Models\Certification;
use App\Models\Student;
use App\Models\StudentSkill;
use App\Services\Profiles\StudentProfiles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Builds;
use Tests\TestCase;

class StudentPortalTest extends TestCase
{
    use Builds, RefreshDatabase;

    private function docx(string $text): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'cv').'.docx';
        $zip = new \ZipArchive;
        $zip->open($path, \ZipArchive::CREATE);
        $body = implode('', array_map(fn ($l) => '<w:p><w:r><w:t>'.htmlspecialchars($l, ENT_XML1).'</w:t></w:r></w:p>', explode("\n", $text)));
        $zip->addFromString('word/document.xml', '<?xml version="1.0"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body>'.$body.'</w:body></w:document>');
        $zip->close();

        return new UploadedFile($path, 'resume.docx', null, null, true);
    }

    public function test_student_pages_render_without_a_profile(): void
    {
        $student = $this->makeUser('Student');
        foreach (['/dashboard', '/portal/profile', '/portal/profile/edit', '/portal/resume', '/portal/skills', '/portal/recommendations', '/portal/placements'] as $url) {
            $this->actingAs($student)->get($url)->assertOk();
        }
    }

    public function test_other_roles_cannot_open_student_tools(): void
    {
        $employer = $this->makeUser('Employer');
        $this->actingAs($employer)->get('/portal/resume')->assertForbidden();
        $this->actingAs($employer)->get('/portal/skills')->assertForbidden();
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_career_program_creates_placeholder_profile_without_registrar_fields(): void
    {
        $user = $this->makeUser('Student');
        $this->actingAs($user)->post('/portal/profile/career', ['Program' => 'BSN'])->assertRedirect('/portal/profile/edit');
        $student = Student::where('user_id', $user->id)->sole();
        $this->assertSame('BSN', $student->program);
        $this->assertTrue(StudentProfiles::hasPlaceholderId($student));
        $this->assertSame('Unknown', $student->year_level);
        $this->assertNull($student->graduation_date);
    }

    public function test_resume_upload_masks_text_links_catalog_skills_and_skips_unknown_ones(): void
    {
        Storage::fake('local');
        $user = $this->makeUser('Student', ['first_name' => 'Maria', 'last_name' => 'Santos']);
        $this->skill('Patient Care');
        $text = "Maria Santos\nmaria.santos@example.com\n+63 917 123 4567\nSkills: Patient Care, Vital Signs Monitoring\nEducation\nBS Nursing";
        $this->actingAs($user)->post('/portal/resume', ['file' => $this->docx($text)])->assertRedirect('/portal/resume');

        $student = Student::where('user_id', $user->id)->sole();
        $this->assertStringNotContainsString('maria.santos@example.com', $student->resume_text);
        $this->assertStringNotContainsString('917 123 4567', $student->resume_text);
        $linked = StudentSkill::with('skill')->where('student_id', $student->id)->get()->pluck('skill.name')->all();
        $this->assertSame(['Patient Care'], $linked, 'Only catalog skills are linked without the share consent.');
        $this->assertDatabaseMissing('skills', ['name' => 'Vital Signs Monitoring']);
        $this->actingAs($user)->get('/portal/resume')->assertOk()->assertSee('Background &amp; credentials', false);
    }

    public function test_resume_upload_rejects_other_file_types(): void
    {
        $user = $this->makeUser('Student');
        $this->actingAs($user)->from('/portal/resume')
            ->post('/portal/resume', ['file' => UploadedFile::fake()->create('cv.txt', 10)])
            ->assertRedirect('/portal/resume')->assertSessionHasErrors('file');
    }

    public function test_certification_step_is_optional_when_none_detected(): void
    {
        Storage::fake('local');
        $user = $this->makeUser('Student');
        $this->actingAs($user)->post('/portal/resume', ['file' => $this->docx("Skills: Communication\nExperience\nCashier at a store for two years")]);
        $this->actingAs($user)->get('/portal/resume')->assertSee('Skip for now');
    }

    public function test_skill_and_certification_crud_is_scoped_to_owner(): void
    {
        $user = $this->makeUser('Student');
        $other = $this->makeUser('Student');
        $skill = $this->skill('Excel');
        $this->actingAs($user)->post('/portal/profile/career', ['Program' => 'BSA']);
        $this->actingAs($other)->post('/portal/profile/career', ['Program' => 'BSA']);
        $this->actingAs($user)->post('/portal/skills', ['skillId' => $skill->id, 'proficiencyLevel' => 3, 'yearsOfExperience' => 1])->assertSessionHas('Success');
        $this->actingAs($user)->post('/portal/skills', ['skillId' => $skill->id, 'proficiencyLevel' => 9])->assertSessionHas('Error');
        $entry = StudentSkill::sole();
        $this->actingAs($other)->post("/portal/skills/{$entry->id}/remove")->assertForbidden();

        $this->actingAs($user)->post('/portal/certifications', ['Name' => 'CPA', 'IssuingAuthority' => 'PRC', 'DateIssued' => now()->addDay()->toDateString()])->assertSessionHas('Error');
        $this->actingAs($user)->post('/portal/certifications', ['Name' => 'CPA', 'IssuingAuthority' => 'PRC', 'DateIssued' => now()->subYear()->toDateString()])->assertSessionHas('Success');
        $this->assertSame(1, Certification::count());
        $this->actingAs($user)->post("/portal/skills/{$entry->id}/remove")->assertSessionHas('Success');
    }

    public function test_recommendations_show_percentage_breakdown(): void
    {
        $job = $this->publishedJob(['Excel', 'Accounting'], "Program: BSA\nCertifications: CPA");
        $user = $this->makeUser('Student');
        $this->actingAs($user)->post('/portal/profile/career', ['Program' => 'BSA']);
        $student = Student::where('user_id', $user->id)->sole();
        StudentSkill::create(['student_id' => $student->id, 'skill_id' => $this->skill('Excel')->id, 'proficiency_level' => 3]);

        // Skills 1/2 of 50 = 25, program 25, certifications 0 of 15 -> 50 of 90 specified = 55.56%.
        $this->actingAs($user)->get('/portal/recommendations?jobId='.$job->id)->assertOk()
            ->assertSee('56%')->assertSee('Score breakdown')->assertSee('Contribution')->assertSee('Accounting');
    }
}
