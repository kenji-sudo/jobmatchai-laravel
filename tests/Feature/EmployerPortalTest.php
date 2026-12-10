<?php

namespace Tests\Feature;

use App\Models\Employer;
use App\Models\EmployerVerification;
use App\Models\JobApproval;
use App\Models\JobPosting;
use App\Models\JobSkill;
use App\Models\WorkflowAudit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\Builds;
use Tests\TestCase;

class EmployerPortalTest extends TestCase
{
    use Builds, RefreshDatabase;

    private function vacancy(array $override = []): array
    {
        return $override + [
            'Title' => 'Front Desk Associate', 'Location' => 'Pasig City', 'EmploymentType' => 'FullTime',
            'Description' => 'Welcome guests. Apply through the portal.', 'MinExperienceYears' => 1,
            'RequiredSkillIds' => [(string) $this->skill('Customer Service', 'Soft')->id], 'Programs' => ['BSHM'],
            'Deadline' => now('Asia/Manila')->addDays(10)->format('Y-m-d'),
        ];
    }

    public function test_company_profile_is_required_before_vacancies_and_validates_fields(): void
    {
        $user = $this->makeUser('Employer');
        $this->actingAs($user)->get('/portal/manage-jobs')->assertRedirect('/portal/company');
        $this->actingAs($user)->get('/portal/company')->assertOk()->assertSee('Profile not created');

        $this->actingAs($user)->post('/portal/company', ['CompanyName' => 'Bayview Hotel', 'Industry' => 'Space Mining'])->assertSessionHasErrors('Industry');
        $this->actingAs($user)->post('/portal/company', ['CompanyName' => 'Bayview Hotel', 'Industry' => 'Hospitality and Hotels', 'Website' => 'javascript:alert(1)'])
            ->assertSessionHasErrors('Website');

        $other = $this->makeUser('Employer');
        Employer::create(['user_id' => $other->id, 'company_name' => 'Bayview Hotel', 'industry' => 'Others']);
        $this->actingAs($user)->post('/portal/company', ['CompanyName' => 'BAYVIEW HOTEL', 'Industry' => 'Hospitality and Hotels'])->assertSessionHasErrors('CompanyName');

        $this->actingAs($user)->post('/portal/company', ['CompanyName' => 'Harbor Suites', 'Industry' => 'hospitality and hotels', 'Website' => 'https://harbor.example'])
            ->assertRedirect('/portal/company')->assertSessionHas('Success');
        $company = Employer::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertSame('Hospitality and Hotels', $company->industry);
        $this->actingAs($user)->get('/portal/manage-jobs')->assertOk()->assertSee('awaiting verification');
    }

    public function test_editing_a_verified_company_sends_it_back_for_review(): void
    {
        $user = $this->makeUser('Employer');
        $company = Employer::create(['user_id' => $user->id, 'company_name' => 'Harbor Suites', 'industry' => 'Hospitality and Hotels']);
        EmployerVerification::create(['EmployerId' => $company->id, 'Verified' => true, 'ReviewedBy' => $user->id, 'ReviewedAt' => now()]);
        $this->actingAs($user)->post('/portal/company', ['CompanyName' => 'Harbor Suites Inc', 'Industry' => 'Hospitality and Hotels'])->assertSessionHas('Success');
        $this->assertFalse(EmployerVerification::find($company->id)->Verified);
        $this->assertTrue(WorkflowAudit::query()->where('Action', 'Company updated; verification required')->exists());
    }

    public function test_vacancy_rules_skills_deadline_and_salary(): void
    {
        $user = $this->makeUser('Employer');
        Employer::create(['user_id' => $user->id, 'company_name' => 'Harbor Suites', 'industry' => 'Hospitality and Hotels']);

        $this->actingAs($user)->post('/portal/manage-jobs', $this->vacancy(['RequiredSkillIds' => []]))
            ->assertRedirect('/portal/manage-jobs#create')->assertSessionHas('FieldErrors', fn ($e) => isset($e['RequiredSkillIds']));
        $many = array_map(fn ($i) => (string) $this->skill("Skill {$i}")->id, range(1, 16));
        $this->actingAs($user)->post('/portal/manage-jobs', $this->vacancy(['RequiredSkillIds' => $many]))
            ->assertSessionHas('FieldErrors', fn ($e) => in_array('Choose up to 15 required skills.', $e['RequiredSkillIds'] ?? [], true));
        $this->actingAs($user)->post('/portal/manage-jobs', $this->vacancy(['Deadline' => now('Asia/Manila')->subDay()->format('Y-m-d')]))
            ->assertSessionHas('FieldErrors', fn ($e) => isset($e['Deadline']));
        $this->actingAs($user)->post('/portal/manage-jobs', $this->vacancy(['MinSalary' => 30000, 'MaxSalary' => 20000]))
            ->assertSessionHas('FieldErrors', fn ($e) => isset($e['MaxSalary']));
        $this->actingAs($user)->post('/portal/manage-jobs', $this->vacancy(['Programs' => [], 'Requirements' => '']))
            ->assertSessionHas('FieldErrors', fn ($e) => isset($e['Requirements']));
        // The rejected draft is kept and shown with the highlighted error list.
        $this->actingAs($user)->get('/portal/manage-jobs')->assertOk()->assertSee('Front Desk Associate');
        $this->assertSame(0, JobPosting::count());

        $this->actingAs($user)->post('/portal/manage-jobs', $this->vacancy(['Requirements' => 'Good communication.']))
            ->assertRedirect('/portal/manage-jobs')->assertSessionHas('Success');
        $job = JobPosting::firstOrFail();
        $this->assertSame("Program: BSHM\nGood communication.", $job->requirements);
        $this->assertTrue($job->is_active);
        $this->assertSame('23:59', $job->deadline->copy()->setTimezone('Asia/Manila')->format('H:i'));
        $this->assertSame(1, JobSkill::query()->where('job_posting_id', $job->id)->where('is_required', true)->count());
        $this->assertFalse(JobPosting::query()->published()->exists(), 'A new vacancy is not public before staff approval.');
        $this->actingAs($user)->get('/portal/manage-jobs')->assertOk()->assertSee('Awaiting review');
    }

    public function test_only_the_owner_can_edit_close_and_reopen_and_edits_reset_approval(): void
    {
        $job = $this->publishedJob(['Customer Service']);
        $owner = $job->employer->user;
        $stranger = $this->makeUser('Employer');
        Employer::create(['user_id' => $stranger->id, 'company_name' => 'Other Co', 'industry' => 'Others']);

        $this->actingAs($stranger)->get("/portal/manage-jobs/{$job->id}/edit")->assertForbidden();
        $this->actingAs($stranger)->post("/portal/manage-jobs/{$job->id}/close")->assertForbidden();
        $this->actingAs($this->makeUser('Student'))->get('/portal/manage-jobs')->assertForbidden();

        $this->actingAs($owner)->post("/portal/manage-jobs/{$job->id}/close")->assertSessionHas('Success');
        $this->assertFalse($job->fresh()->is_active);
        $job->update(['deadline' => now()->subDay()]);
        $this->actingAs($owner)->post("/portal/manage-jobs/{$job->id}/reopen")->assertSessionHas('Error');
        $this->assertFalse($job->fresh()->is_active);

        $this->actingAs($owner)->get("/portal/manage-jobs/{$job->id}/edit")->assertOk()->assertSee('Junior Analyst');
        $sql = (string) $this->skill('SQL')->id;
        $this->actingAs($owner)->post("/portal/manage-jobs/{$job->id}/edit", $this->vacancy(['Title' => 'Data Analyst', 'RequiredSkillIds' => [$sql]]))
            ->assertRedirect('/portal/manage-jobs')->assertSessionHas('Success');
        $job->refresh();
        $this->assertSame('Data Analyst', $job->title);
        $this->assertSame([$sql], JobSkill::query()->where('job_posting_id', $job->id)->pluck('skill_id')->map(fn ($s) => (string) $s)->all());
        $this->assertFalse(JobApproval::find($job->id)->Approved);
        $this->assertTrue(WorkflowAudit::query()->where('Action', 'Vacancy updated; review required')->exists());
        $this->actingAs($owner)->post("/portal/manage-jobs/{$job->id}/reopen")->assertSessionHas('Success');
        $this->assertTrue($job->fresh()->is_active);
    }
}
