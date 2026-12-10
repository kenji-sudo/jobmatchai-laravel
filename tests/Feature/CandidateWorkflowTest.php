<?php

namespace Tests\Feature;

use App\Models\Alumnus;
use App\Models\Conversation;
use App\Models\EmploymentHistory;
use App\Models\InboxMessage;
use App\Models\PlacementRecord;
use App\Models\PortfolioItem;
use App\Models\RecruitmentApplication;
use App\Models\Student;
use App\Models\WorkflowAudit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\Builds;
use Tests\TestCase;

class CandidateWorkflowTest extends TestCase
{
    use Builds, RefreshDatabase;

    public function test_alumni_pages_render_and_profile_saves(): void
    {
        $user = $this->makeUser('Alumni');
        foreach (['/portal/alumni', '/portal/alumni-resume', '/portal/profile', '/dashboard', '/portal/recommendations'] as $url) {
            $this->actingAs($user)->get($url)->assertOk();
        }
        $this->actingAs($user)->get('/portal/employment')->assertRedirect('/portal/alumni');
        $this->actingAs($user)->post('/portal/alumni', ['Program' => 'BSHM', 'GraduationYear' => now()->year + 5])->assertSessionHasErrors('GraduationYear');
        $this->actingAs($user)->post('/portal/alumni', ['Program' => 'BSHM', 'GraduationYear' => 2022, 'SkillsSummary' => 'Front desk, Housekeeping'])
            ->assertRedirect('/portal/alumni');
        $this->assertSame('BSHM', Alumnus::sole()->program);
        $this->actingAs($user)->get('/portal/employment')->assertOk();
    }

    public function test_employment_history_validates_dates_and_is_owner_scoped(): void
    {
        $user = $this->makeUser('Alumni');
        $other = $this->makeUser('Alumni');
        foreach ([$user, $other] as $u) {
            $this->actingAs($u)->post('/portal/alumni', ['Program' => 'BSBA', 'GraduationYear' => 2020]);
        }
        $this->actingAs($user)->post('/portal/employment', ['CompanyName' => 'Shop', 'Position' => 'Clerk', 'StartDate' => '2021-01-01'])
            ->assertSessionHasErrors('EndDate');
        $this->actingAs($user)->post('/portal/employment', ['CompanyName' => 'Shop', 'Position' => 'Clerk', 'StartDate' => '2021-01-01', 'IsCurrent' => 'true'])
            ->assertRedirect('/portal/employment');
        $row = EmploymentHistory::sole();
        $this->assertTrue($row->is_current);
        $this->assertNull($row->end_date);
        $this->actingAs($other)->post("/portal/employment/{$row->id}/remove")->assertForbidden();
    }

    public function test_portfolio_rejects_script_links_and_caps_entries(): void
    {
        $user = $this->makeUser('Student');
        $this->actingAs($user)->post('/portal/portfolio', ['Title' => 'X', 'ItemType' => 'Project', 'LinkUrl' => 'javascript:alert(1)'])->assertSessionHasErrors('LinkUrl');
        for ($i = 0; $i < 20; $i++) {
            PortfolioItem::create(['user_id' => $user->id, 'title' => "P{$i}", 'item_type' => 'Project', 'created_at' => now()]);
        }
        $this->actingAs($user)->post('/portal/portfolio', ['Title' => 'One more', 'ItemType' => 'Project'])->assertSessionHasErrors('Title');
        $this->actingAs($user)->get('/portal/portfolio')->assertOk();
    }

    public function test_account_name_rejects_digits(): void
    {
        $user = $this->makeUser('Student');
        $this->actingAs($user)->post('/portal/account', ['FirstName' => 'Ana2', 'LastName' => 'Cruz'])->assertSessionHasErrors('FirstName');
        $this->actingAs($user)->post('/portal/account', ['FirstName' => 'Ana', 'LastName' => 'Dela Cruz'])->assertSessionHas('Success');
        $this->assertSame('Dela Cruz', $user->fresh()->last_name);
    }

    public function test_application_lifecycle_messages_audits_and_placement(): void
    {
        $job = $this->publishedJob(['Excel']);
        $employer = $job->employer->user;
        $candidate = $this->makeUser('Student');
        $this->actingAs($candidate)->post('/portal/profile/career', ['Program' => 'BSA']);

        $this->actingAs($candidate)->post("/portal/applications/{$job->id}", ['coverNote' => 'short'])->assertSessionHas('Error');
        $this->actingAs($candidate)->post("/portal/applications/{$job->id}", ['coverNote' => 'I would like to apply for this role.'])->assertRedirect('/portal/applications');
        $this->actingAs($candidate)->post("/portal/applications/{$job->id}", ['coverNote' => 'Applying a second time here.'])->assertSessionHas('Error');
        $app = RecruitmentApplication::sole();
        $this->assertSame(1, $job->fresh()->applications);

        // Employers cannot skip steps or withdraw; candidates cannot advance their own application.
        $this->actingAs($employer)->post("/portal/applications/{$app->Id}/status", ['status' => 'Hired'])->assertSessionHas('Error');
        $this->actingAs($employer)->post("/portal/applications/{$app->Id}/status", ['status' => 'Withdrawn'])->assertSessionHas('Error');
        $this->actingAs($candidate)->post("/portal/applications/{$app->Id}/status", ['status' => 'Shortlisted'])->assertSessionHas('Error');
        foreach (['Shortlisted', 'Interview', 'Offered', 'Hired'] as $s) {
            $this->actingAs($employer)->post("/portal/applications/{$app->Id}/status", ['status' => $s, 'note' => 'Next step'])->assertSessionHas('Success');
        }
        $this->assertSame('Hired', $app->fresh()->Status);
        $this->assertSame('Hired', PlacementRecord::sole()->placement_status);
        $this->assertSame(5, InboxMessage::count());
        $this->assertSame(5, WorkflowAudit::count());

        $thread = Conversation::sole();
        $this->actingAs($candidate)->get("/portal/inbox/{$thread->Id}")->assertOk()->assertSee('Application status: Hired');
        $this->actingAs($this->makeUser('Student'))->get("/portal/inbox/{$thread->Id}")->assertRedirect('/portal/inbox');
        $this->actingAs($employer)->get('/portal/applications')->assertOk()->assertSee('/portal/candidates/'.$candidate->id, false);
        $this->actingAs($employer)->get('/portal/candidates/'.$candidate->id)->assertOk();
        $this->actingAs($this->makeUser('Employer'))->get('/portal/candidates/'.$candidate->id)->assertNotFound();
    }

    public function test_cannot_apply_to_unapproved_vacancy(): void
    {
        $job = $this->publishedJob();
        $job->approval->update(['Approved' => false]);
        $candidate = $this->makeUser('Student');
        $this->actingAs($candidate)->post('/portal/profile/career', ['Program' => 'BSA']);
        $this->actingAs($candidate)->post("/portal/applications/{$job->id}", ['coverNote' => 'I would like to apply for this role.'])
            ->assertSessionHas('Error', 'This job is not accepting applications.');
        $this->assertSame(0, RecruitmentApplication::count());
    }

    public function test_support_request_and_staff_resolution(): void
    {
        $student = $this->makeUser('Student');
        $this->actingAs($student)->post('/portal/contact-placement', ['Subject' => 'Help', 'Message' => 'I need help with my resume.', 'AiExcerpt' => 'chat text'])
            ->assertSessionHasErrors('ShareAiExcerpt');
        $this->actingAs($student)->post('/portal/contact-placement', ['Subject' => 'Help', 'Message' => 'I need help with my resume.']);
        $t = Conversation::sole();
        $officer = $this->makeUser('PlacementOfficer');
        $this->actingAs($officer)->get('/portal/inbox')->assertOk()->assertSee('Help');
        $this->actingAs($officer)->post("/portal/inbox/{$t->Id}/resolve", ['resolved' => 'true']);
        $this->assertSame('Resolved', $t->fresh()->Status);
        $this->actingAs($student)->post("/portal/inbox/{$t->Id}", ['message' => 'Thanks'])->assertSessionHas('Error');
        $this->actingAs($student)->post("/portal/inbox/{$t->Id}/resolve", ['resolved' => 'false'])->assertForbidden();
    }
}
