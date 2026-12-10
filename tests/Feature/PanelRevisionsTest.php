<?php

namespace Tests\Feature;

use App\Enums\PostingStatus;
use App\Enums\UserRole;
use App\Models\JobApplication;
use App\Models\JobPosting;
use App\Models\Resume;
use App\Models\Skill;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Database\Seeders\SkillsOntologySeeder;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\Support\BuildsResumes;
use Tests\TestCase;

/** Panel revisions from the Dec 9, 2026 final defense. */
class PanelRevisionsTest extends TestCase
{
    use BuildsResumes, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed(SkillsOntologySeeder::class);
        $this->seed(DemoSeeder::class);
    }

    private function user(string $email): User
    {
        return User::where('email', $email)->first();
    }

    private function register(array $overrides = [])
    {
        return $this->post('/register', [
            'role' => 'job_seeker', 'name' => 'Maria Santos', 'email' => 'maria@example.com',
            'password' => 'secret123', 'password_confirmation' => 'secret123', 'seeker_type' => 'alumni',
            'academic_program' => 'BS Information Technology', 'privacy_consent' => '1', ...$overrides,
        ]);
    }

    // 1. Numbers, symbols and spaces in names
    public function test_names_with_numbers_symbols_or_double_spaces_are_rejected(): void
    {
        foreach (['Maria2 Santos', 'Maria@Santos', 'Maria_Santos!', 'Maria  Santos', 'Ma. Santos', '12345'] as $bad) {
            $this->register(['name' => $bad])->assertSessionHasErrors('name');
            $this->assertGuest();
        }
        $this->register(['name' => 'María Niña Dela Cruz'])->assertSessionHasNoErrors();
    }

    public function test_profile_edit_rejects_invalid_names(): void
    {
        $seeker = $this->user('seeker@jobmatch.test');
        $data = ['seeker_type' => 'graduating_student', 'academic_program' => 'BS Information Technology'];
        $this->actingAs($seeker)->put('/seeker/profile', [...$data, 'full_name' => 'Juan 3rd'])->assertSessionHasErrors('full_name');
        $this->put('/seeker/profile', [...$data, 'full_name' => 'Juan#Cruz'])->assertSessionHasErrors('full_name');
        $this->put('/seeker/profile', [...$data, 'full_name' => 'Juan  Cruz'])->assertSessionHasErrors('full_name');
        $this->put('/seeker/profile', [...$data, 'full_name' => 'Juan Miguel Cruz'])->assertSessionHasNoErrors();
        $this->assertSame('Juan Miguel Cruz', $seeker->refresh()->name);
    }

    // 2. After verification, immediately set up company profile (+ 3. industry dropdown)
    public function test_employer_goes_to_company_profile_right_after_verification(): void
    {
        Notification::fake();
        $this->register(['role' => 'employer', 'name' => 'Ana Reyes', 'email' => 'hr@acme.ph', 'company_name' => 'Acme Corp.'])
            ->assertRedirect('/email/verify');
        $employer = $this->user('hr@acme.ph');
        Notification::assertSentTo($employer, VerifyEmail::class);

        $this->get('/employer')->assertRedirect('/email/verify'); // blocked until verified

        $link = URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $employer->id, 'hash' => sha1($employer->email)]);
        $this->get($link)->assertRedirect('/employer/company');
        $this->assertTrue($employer->refresh()->hasVerifiedEmail());

        $this->get('/employer')->assertRedirect('/employer/company');
        $this->get('/employer/jobs/create')->assertRedirect('/employer/company');
        $this->get('/employer/company')->assertOk()->assertSee('Set up your company profile')->assertSee('Select industry')->assertSee('Business Process Outsourcing (BPO)');

        $profile = ['company_name' => 'Acme Corp.', 'industry' => 'Information Technology', 'description' => 'We build accounting software for SMEs.',
            'address' => 'Quezon City', 'contact_person' => 'Ana Reyes', 'contact_number' => '0917 123 4567'];
        $this->put('/employer/company', [...$profile, 'industry' => 'Space Mining'])->assertSessionHasErrors('industry');
        $this->put('/employer/company', $profile)->assertRedirect('/employer');
        $this->assertSame('09171234567', $employer->companyProfile->contact_number);
        $this->get('/employer/jobs/create')->assertOk();
    }

    // 4. Career Center inputs data instead of employer
    public function test_career_center_adds_company_and_encodes_published_vacancy(): void
    {
        $admin = $this->user('admin@jobmatch.test');
        $this->actingAs($admin)->post('/admin/companies', [
            'company_name' => 'Jollibee Foods Corp.', 'industry' => 'Food and Beverage', 'email' => 'hr@jfc.example',
            'description' => 'Partner company encoded by the Career Center.', 'address' => 'Pasig City',
            'contact_person' => 'Liza Cruz', 'contact_number' => '09181112222',
        ])->assertRedirect();
        $company = $this->user('hr@jfc.example');
        $this->assertTrue($company->companyProfile->managed_by_career_center);

        $skill = Skill::where('canonical_name', 'Customer Service')->value('id');
        $this->post('/employer/jobs', [
            'employer_id' => $company->id, 'title' => 'Service Crew', 'description' => 'Serve customers and keep the store clean and organized.',
            'employment_type' => 'part_time', 'location' => 'Quezon City', 'deadline' => now()->addMonth()->toDateString(),
            'skills' => [$skill => ['id' => $skill, 'selected' => '1', 'required' => '1', 'weight' => '5']],
        ])->assertRedirect('/admin/vacancies');

        $job = JobPosting::where('title', 'Service Crew')->firstOrFail();
        $this->assertSame($company->id, $job->employer_id);
        $this->assertSame($admin->id, $job->posted_by);
        $this->assertSame(PostingStatus::Approved, $job->status);
        $this->get('/admin/vacancies')->assertOk()->assertSee('Service Crew')->assertSee('Career Center');
        $this->get("/employer/jobs/{$job->id}/applicants")->assertOk();
        $this->get('/admin/companies')->assertOk()->assertSee('Encoded by Career Center');
    }

    // 5. Portfolio in students
    public function test_portfolio_links_hidden_from_employer_until_unmasked(): void
    {
        $seeker = $this->user('seeker@jobmatch.test');
        $this->actingAs($seeker)->post('/seeker/portfolio', ['title' => 'JobMatchAI Capstone', 'project_type' => 'Capstone / Thesis',
            'description' => 'Built a Laravel job matching system.', 'url' => 'https://github.com/juandelacruz/jobmatch', 'year' => 2026])
            ->assertRedirect('/seeker/portfolio');
        $this->get('/seeker/portfolio')->assertSee('JobMatchAI Capstone');

        $this->post('/seeker/resumes', ['resume' => $this->docx('juan.docx', $this->itResumeLines())]);
        $job = JobPosting::where('title', 'like', 'Junior Web Developer%')->first();
        $this->post("/seeker/jobs/{$job->id}/apply", ['resume_id' => Resume::first()->id]);
        $application = JobApplication::first();

        $this->actingAs($this->user('employer@jobmatch.test'))->get("/employer/applications/{$application->id}")
            ->assertSee('JobMatchAI Capstone')->assertDontSee('github.com/juandelacruz');

        $application->update(['unmask_requested_at' => now(), 'is_identity_unmasked' => true, 'unmask_approved_at' => now()]);
        $this->get("/employer/applications/{$application->id}")->assertSee('github.com/juandelacruz');
    }

    // 7. Highlight required fields; 8. required skills must be required; 10. no curriculum / unneeded fields
    public function test_job_form_highlights_missing_fields_and_requires_a_required_skill(): void
    {
        $employer = $this->user('employer@jobmatch.test');
        $python = Skill::where('canonical_name', 'Python')->value('id');

        $this->actingAs($employer)->from('/employer/jobs/create')->followingRedirects()
            ->post('/employer/jobs', ['employment_type' => 'full_time'])
            ->assertSee('Please fix the highlighted fields')
            ->assertSee('is-invalid', false)
            ->assertSee('Select at least one required skill');

        $this->from('/employer/jobs/create')->post('/employer/jobs', [
            'title' => 'Python Intern', 'description' => 'Write Python scripts for internal automation tasks.', 'employment_type' => 'full_time',
            'location' => 'QC', 'deadline' => now()->addMonth()->toDateString(),
            'skills' => [$python => ['id' => $python, 'selected' => '1', 'required' => '0', 'weight' => '3']], // preferred only
        ])->assertSessionHasErrors('skills');
        $this->assertDatabaseMissing('job_postings', ['title' => 'Python Intern']);

        $form = $this->get('/employer/jobs/create')->assertOk();
        foreach (['curriculum', 'experience_level', 'insurance'] as $removed) {
            $form->assertDontSee($removed);
        }
    }

    // 9. Breakdown must have percentages
    public function test_breakdown_shows_percentages(): void
    {
        $this->actingAs($this->user('seeker@jobmatch.test'))->post('/seeker/resumes', ['resume' => $this->docx('juan.docx', $this->itResumeLines())]);
        $job = JobPosting::where('title', 'like', 'Junior Web Developer%')->first();
        $this->get("/seeker/match/{$job->id}")->assertOk()
            ->assertSee('Requirement met')->assertSee('Contribution')->assertSee('100%')->assertSee('Total match score');
    }
}
