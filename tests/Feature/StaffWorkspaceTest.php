<?php

namespace Tests\Feature;

use App\Models\Employer;
use App\Models\EmployerVerification;
use App\Models\JobApproval;
use App\Models\JobPosting;
use App\Models\RecruitmentApplication;
use App\Models\WorkflowAudit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\Builds;
use Tests\TestCase;

class StaffWorkspaceTest extends TestCase
{
    use Builds, RefreshDatabase;

    private function pendingJob(): JobPosting
    {
        $owner = $this->makeUser('Employer');
        $company = Employer::create(['user_id' => $owner->id, 'company_name' => 'Pending Co', 'industry' => 'Others']);

        return JobPosting::create(['employer_id' => $company->id, 'title' => 'Clerk', 'description' => 'Filing.', 'requirements' => 'Program: BSBA',
            'min_experience_years' => 0, 'location' => 'Quezon City', 'employment_type' => 'FullTime', 'posted_date' => now(),
            'deadline' => now()->addMonth(), 'is_active' => true, 'views' => 0, 'applications' => 0]);
    }

    public function test_staff_pages_render_and_roles_are_enforced(): void
    {
        $this->get('/staff')->assertRedirect('/login');
        $officer = $this->makeUser('PlacementOfficer');
        $admin = $this->makeUser('Admin');
        foreach (['/staff', '/staff/reports', '/staff/activity', '/staff/operations'] as $url) {
            $this->actingAs($officer)->get($url)->assertOk();
            $this->actingAs($admin)->get($url)->assertOk();
        }
        foreach (['/staff/users', '/staff/alumni'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
            $this->actingAs($officer)->get($url)->assertForbidden();
        }
        $this->actingAs($this->makeUser('Employer'))->get('/staff')->assertForbidden();
        $this->actingAs($this->makeUser('Student'))->get('/staff/reports.csv')->assertForbidden();
    }

    public function test_only_a_placement_officer_verifies_and_approves_after_review(): void
    {
        $job = $this->pendingJob();
        $admin = $this->makeUser('Admin');
        $officer = $this->makeUser('PlacementOfficer');

        $this->actingAs($admin)->post("/staff/employers/{$job->employer_id}/verify", ['resolved' => 'true', 'reviewed' => 'true'])->assertSessionHas('Error');
        $this->actingAs($officer)->post("/staff/employers/{$job->employer_id}/verify", ['resolved' => 'true'])->assertSessionHas('Error');
        $this->assertFalse(EmployerVerification::query()->where('Verified', true)->exists());

        // A vacancy cannot be approved before its employer is verified.
        $this->actingAs($officer)->post("/staff/jobs/{$job->id}/approve", ['resolved' => 'true', 'reviewed' => 'true'])
            ->assertSessionHas('Error', 'Verify the employer before approving a vacancy.');
        $this->actingAs($officer)->post("/staff/employers/{$job->employer_id}/verify", ['resolved' => 'true', 'reviewed' => 'true'])->assertSessionHas('Success');
        $this->actingAs($officer)->post("/staff/jobs/{$job->id}/approve", ['resolved' => 'true', 'reviewed' => 'true'])->assertSessionHas('Success');
        $this->assertTrue(JobPosting::query()->published()->whereKey($job->id)->exists());

        // An administrator may withhold publication; it leaves the public board.
        $this->actingAs($admin)->post("/staff/jobs/{$job->id}/approve", ['resolved' => 'false'])->assertSessionHas('Success');
        $this->assertSame('Publication withheld', JobApproval::find($job->id)->Note);
        $this->assertFalse(JobPosting::query()->published()->exists());
        $this->assertSame(3, WorkflowAudit::count());
    }

    public function test_account_state_rules(): void
    {
        $admin = $this->makeUser('Admin');
        $student = $this->makeUser('Student');
        $this->actingAs($admin)->post("/staff/users/{$admin->id}/state", ['active' => 'false'])->assertSessionHas('Error', 'You cannot change your own active status here.');
        $this->actingAs($admin)->post("/staff/users/{$student->id}/state", ['active' => 'false'])->assertSessionHas('Success');
        $this->assertFalse($student->fresh()->is_active);
        $this->actingAs($student->fresh())->get('/dashboard')->assertRedirect('/login');

        $other = $this->makeUser('Admin');
        $this->actingAs($other)->post("/staff/users/{$admin->id}/state", ['active' => 'false'])->assertSessionHas('Success');
        $this->assertFalse($admin->fresh()->is_active);
        // The other admin is now the last active one and cannot be deactivated by anyone.
        $third = $this->makeUser('Admin', ['is_active' => true]);
        $this->actingAs($third)->post("/staff/users/{$other->id}/state", ['active' => 'false'])->assertSessionHas('Success');
        $this->actingAs($third)->post("/staff/users/{$third->id}/state", ['active' => 'false'])->assertSessionHas('Error');
    }

    public function test_csv_export_is_private_and_guards_formulas(): void
    {
        $job = $this->publishedJob();
        $job->update(['title' => '=HYPERLINK("http://bad")']);
        $candidate = $this->makeUser('Student');
        RecruitmentApplication::create(['CandidateUserId' => $candidate->id, 'JobId' => $job->id, 'CandidateName' => 'Real Candidate Name',
            'CoverNote' => 'Hello', 'Status' => 'Submitted', 'CreatedAt' => now(), 'UpdatedAt' => now()]);
        $csv = $this->actingAs($this->makeUser('PlacementOfficer'))->get('/staff/reports.csv')->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename="jobmatch-recruitment.csv"')->getContent();
        $this->assertStringContainsString("\"'=HYPERLINK", $csv);
        $this->assertStringNotContainsString('Real Candidate Name', $csv);
        $this->assertStringContainsString('Private candidate', $csv);
    }
}
