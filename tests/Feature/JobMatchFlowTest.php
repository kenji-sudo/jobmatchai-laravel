<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Enums\PostingStatus;
use App\Enums\UserRole;
use App\Models\JobApplication;
use App\Models\JobPosting;
use App\Models\Resume;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Database\Seeders\SkillsOntologySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Support\BuildsResumes;
use Tests\TestCase;

class JobMatchFlowTest extends TestCase
{
    use BuildsResumes, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed(SkillsOntologySeeder::class);
        $this->seed(DemoSeeder::class);
    }

    private function seeker(): User
    {
        return User::where('email', 'seeker@jobmatch.test')->first();
    }

    private function employer(): User
    {
        return User::where('email', 'employer@jobmatch.test')->first();
    }

    public function test_registration_requires_privacy_consent_and_records_it(): void
    {
        $payload = ['role' => 'job_seeker', 'name' => 'Maria Santos', 'email' => 'maria@example.com',
            'password' => 'secret123', 'password_confirmation' => 'secret123',
            'seeker_type' => 'alumni', 'academic_program' => 'BS Information Technology'];

        $this->post('/register', $payload)->assertSessionHasErrors('privacy_consent');
        $this->assertGuest();

        $this->post('/register', [...$payload, 'privacy_consent' => '1'])->assertRedirect('/email/verify');
        $user = User::where('email', 'maria@example.com')->first();
        $this->assertTrue($user->privacy_consent_given);
        $this->assertNotNull($user->privacy_consent_at);
        $this->assertSame('alumni', $user->profile->seeker_type->value);
    }

    public function test_public_registration_cannot_create_admin(): void
    {
        $this->post('/register', ['role' => 'admin', 'name' => 'X', 'email' => 'x@example.com', 'password' => 'secret123',
            'password_confirmation' => 'secret123', 'privacy_consent' => '1'])->assertSessionHasErrors('role');
        $this->assertDatabaseMissing('users', ['email' => 'x@example.com']);
    }

    public function test_resume_upload_extracts_masks_and_maps_skills(): void
    {
        $this->actingAs($this->seeker())
            ->post('/seeker/resumes', ['resume' => $this->docx('juan.docx', $this->itResumeLines())])
            ->assertRedirect();

        $resume = Resume::with('skills')->firstOrFail();
        $this->assertTrue($resume->is_primary);
        $this->assertStringContainsString('Laravel', $resume->extracted_text);

        // PII masking
        $this->assertStringNotContainsString('juan.delacruz@example.com', $resume->anonymized_text);
        $this->assertStringNotContainsString('0917 123 4567', $resume->anonymized_text);
        $this->assertStringNotContainsString('Dela Cruz', $resume->anonymized_text);
        $this->assertStringContainsString('<EMAIL_ADDRESS>', $resume->anonymized_text);
        $this->assertStringContainsString('<PERSON>', $resume->anonymized_text);
        $this->assertStringNotContainsString('Sampaguita', $resume->anonymized_text);

        // Ontology: aliases map to canonical skills ("JS" -> JavaScript, "IT Support" -> Technical Support)
        $skills = $resume->skills->pluck('canonical_name')->all();
        foreach (['PHP', 'Laravel', 'JavaScript', 'Technical Support', 'CompTIA A+', 'Communication', 'Teamwork'] as $expected) {
            $this->assertContains($expected, $skills);
        }
        $this->assertSame('skills', $resume->skills->firstWhere('canonical_name', 'Laravel')->pivot->source_section);
        $this->assertCount(384, $resume->embedding);
    }

    public function test_unreadable_files_are_rejected(): void
    {
        $this->actingAs($this->seeker())
            ->post('/seeker/resumes', ['resume' => $this->docx('empty.docx', ['Hi'])])
            ->assertSessionHasErrors('resume');
        $this->assertDatabaseCount('resumes', 0);
    }

    public function test_recommendations_are_ranked_and_explained(): void
    {
        $this->actingAs($this->seeker())->post('/seeker/resumes', ['resume' => $this->docx('juan.docx', $this->itResumeLines())]);

        $this->get('/seeker/recommendations')->assertOk()->assertSee('Junior Web Developer (Laravel)');

        $web = JobPosting::where('title', 'like', 'Junior Web Developer%')->first();
        $csr = JobPosting::where('title', 'Customer Service Representative')->first();
        $resume = Resume::first();
        $webScore = $resume->matchScores()->where('job_posting_id', $web->id)->first();
        $csrScore = $resume->matchScores()->where('job_posting_id', $csr->id)->first();

        $this->assertGreaterThan($csrScore->rf_match_score, $webScore->rf_match_score);
        // Shapley contributions add up to the score.
        $this->assertEqualsWithDelta($webScore->rf_match_score, collect($webScore->shap_feature_weights)->sum('shap_value'), 0.1);

        $this->get('/seeker/match/'.$csr->id)->assertOk()->assertSee('Customer Service')->assertSee('Skill gaps');
    }

    public function test_application_unmasking_requires_candidate_approval(): void
    {
        $this->actingAs($this->seeker())->post('/seeker/resumes', ['resume' => $this->docx('juan.docx', $this->itResumeLines())]);
        $job = JobPosting::where('title', 'like', 'Junior Web Developer%')->first();
        $resume = Resume::first();

        $this->post("/seeker/jobs/{$job->id}/apply", ['resume_id' => $resume->id])->assertRedirect('/seeker/applications');
        $this->post("/seeker/jobs/{$job->id}/apply", ['resume_id' => $resume->id])->assertSessionHasErrors('resume_id');
        $application = JobApplication::firstOrFail();

        // Employer sees a masked candidate.
        $this->actingAs($this->employer())->get("/employer/jobs/{$job->id}/applicants")
            ->assertOk()->assertSee($application->profile->anonymousCode())->assertDontSee('Juan Dela Cruz');
        $this->get("/employer/applications/{$application->id}")->assertOk()->assertDontSee('juan.delacruz@example.com');
        $this->get("/employer/applications/{$application->id}/resume")->assertForbidden();

        $this->post("/employer/applications/{$application->id}/interview")->assertRedirect();
        $application->refresh();
        $this->assertSame(ApplicationStatus::InterviewRequested, $application->status);
        $this->assertNotNull($application->unmask_requested_at);
        $this->assertFalse($application->is_identity_unmasked);
        $this->get("/employer/applications/{$application->id}")->assertDontSee('seeker@jobmatch.test');

        // Candidate approves.
        $this->actingAs($this->seeker())->post("/seeker/applications/{$application->id}/unmask/approve")->assertRedirect();
        $this->assertTrue($application->refresh()->is_identity_unmasked);
        $this->assertNotNull($application->unmask_approved_at);

        $this->actingAs($this->employer())->get("/employer/applications/{$application->id}")->assertSee('Juan Dela Cruz')->assertSee('seeker@jobmatch.test');
        $this->get("/employer/applications/{$application->id}/resume")->assertOk();
    }

    public function test_role_and_ownership_boundaries(): void
    {
        $this->actingAs($this->seeker())->get('/employer')->assertForbidden();
        $this->actingAs($this->seeker())->get('/admin')->assertForbidden();
        $this->actingAs($this->employer())->get('/seeker')->assertForbidden();

        $other = User::create(['name' => 'Other Co', 'email' => 'other@example.com', 'password' => 'secret123',
            'role' => UserRole::Employer, 'company_name' => 'Other Co']);
        $other->forceFill(['email_verified_at' => now()])->save();
        $other->companyProfile()->create(['industry' => 'Others', 'description' => 'Another company for testing.', 'address' => 'Makati',
            'contact_person' => 'Ana Reyes', 'contact_number' => '09181234567']);
        $job = JobPosting::first();
        $this->actingAs($other)->get("/employer/jobs/{$job->id}/applicants")->assertNotFound();
        $this->actingAs($other)->get("/employer/jobs/{$job->id}/edit")->assertNotFound();
    }

    public function test_new_vacancy_is_hidden_until_admin_approves(): void
    {
        $skillId = \App\Models\Skill::where('canonical_name', 'Python')->value('id');
        $this->actingAs($this->employer())->post('/employer/jobs', [
            'title' => 'Python Intern', 'description' => 'Write Python scripts for internal automation tasks.', 'employment_type' => 'part_time',
            'location' => 'Quezon City', 'deadline' => now()->addMonth()->toDateString(),
            'skills' => [$skillId => ['id' => $skillId, 'selected' => '1', 'required' => '1', 'weight' => '4']],
        ])->assertRedirect('/employer');

        $job = JobPosting::where('title', 'Python Intern')->firstOrFail();
        $this->assertSame(PostingStatus::Pending, $job->status);
        $this->assertCount(1, $job->skills);
        $this->assertCount(384, $job->embedding);

        auth()->logout();
        $this->get("/jobs/{$job->id}")->assertNotFound();

        $admin = User::where('role', UserRole::Admin)->first();
        $this->actingAs($admin)->post("/admin/jobs/{$job->id}/approve")->assertRedirect();
        auth()->logout();
        $this->get("/jobs/{$job->id}")->assertOk()->assertSee('Python Intern');
    }

    public function test_every_portal_page_renders(): void
    {
        $this->get('/')->assertOk();
        $this->get('/jobs?q=developer&type=full_time')->assertOk()->assertSee('Junior Web Developer');
        $this->get('/privacy')->assertOk();
        $this->get('/login')->assertOk();
        $this->get('/register')->assertOk();

        $this->actingAs($this->seeker());
        foreach (['/seeker', '/seeker/profile', '/seeker/resumes', '/seeker/applications'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->actingAs($this->employer());
        foreach (['/employer', '/employer/jobs/create', '/employer/jobs/'.JobPosting::first()->id.'/edit'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->actingAs(User::where('role', UserRole::Admin)->first());
        foreach (['/admin', '/admin/users', '/admin/users?role=employer&q=demo', '/admin/skills', '/admin/skills?edit=1'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_deactivated_account_is_signed_out(): void
    {
        $seeker = $this->seeker();
        $seeker->update(['is_active' => false]);
        $this->actingAs($seeker)->get('/seeker')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_api_token_and_recommendations(): void
    {
        $this->actingAs($this->seeker())->post('/seeker/resumes', ['resume' => $this->docx('juan.docx', $this->itResumeLines())]);
        auth()->logout();

        $token = $this->postJson('/api/auth/token', ['email' => 'seeker@jobmatch.test', 'password' => 'Password123', 'device_name' => 'test'])
            ->assertOk()->json('token');

        $this->getJson('/api/jobs')->assertOk()->assertJsonCount(4, 'data');
        $this->withToken($token)->getJson('/api/me/recommendations')->assertOk()
            ->assertJsonStructure([['job' => ['id', 'title'], 'match_score', 'cosine_similarity', 'shap_feature_weights']]);
    }
}
