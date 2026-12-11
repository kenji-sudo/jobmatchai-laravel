<?php

namespace Tests\Feature;

use App\Mail\VerificationCodeMail;
use App\Models\Employer;
use App\Models\PortfolioItem;
use App\Models\RecruitmentApplication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Support\Builds;
use Tests\TestCase;

/** Panel revisions (final defense, 9 Dec 2026) not covered by the other feature tests. */
class PanelRevisionsTest extends TestCase
{
    use Builds, RefreshDatabase;

    /** Revision 2: right after a verified registration, employers set up their company profile. */
    public function test_a_new_employer_goes_straight_to_company_profile_setup(): void
    {
        Mail::fake();
        $email = 'hr@bayview.example.test';
        $id = $this->postJson('/registration/code', ['email' => $email, 'privacyAccepted' => true, 'json' => true])->json('verificationId');
        $code = null;
        Mail::assertSent(VerificationCodeMail::class, function ($m) use (&$code) {
            $code = $m->code;

            return true;
        });
        $this->post('/register', ['Role' => 'Employer', 'FirstName' => 'Liza', 'LastName' => 'Santos', 'Email' => $email,
            'Password' => 'Strong-pass1', 'ConfirmPassword' => 'Strong-pass1', 'PrivacyAccepted' => '1', 'VerificationId' => $id, 'VerificationCode' => $code])
            ->assertRedirect('/portal/company')->assertSessionHas('Success');
        $this->get('/portal/company')->assertOk()->assertSee('Industry');
    }

    /** Revisions 6 and 10: curriculum, benefits, insurance and salary-period fields are not on the vacancy form; the columns stay. */
    public function test_vacancy_form_omits_removed_fields_but_keeps_the_columns(): void
    {
        $user = $this->makeUser('Employer');
        Employer::create(['user_id' => $user->id, 'company_name' => 'Harbor Suites', 'industry' => 'Hospitality and Hotels']);
        $this->skill('Customer Service', 'Soft');
        $html = $this->actingAs($user)->get('/portal/manage-jobs')->assertOk()->getContent();
        foreach (['CurriculumEligibility', 'CurriculumNotes', 'Benefits', 'HealthInsurance', 'LifeInsurance', 'SalaryPeriod'] as $field) {
            $this->assertStringNotContainsString('name="'.$field.'"', $html, "$field should not be on the form");
        }
        $this->assertStringContainsString('name="RequiredSkillIds[]"', $html);
        foreach (['curriculum_eligibility', 'curriculum_notes', 'benefits', 'health_insurance', 'life_insurance', 'salary_period'] as $column) {
            $this->assertTrue(\Illuminate\Support\Facades\Schema::hasColumn('job_postings', $column), "$column column is kept");
        }
    }

    /** Revision 5: employers see a candidate's portfolio links only after shortlisting. */
    public function test_portfolio_links_are_revealed_to_the_employer_only_from_shortlisted(): void
    {
        $job = $this->publishedJob(['Excel']);
        $employer = $job->employer->user;
        $candidate = $this->makeUser('Student');
        $this->actingAs($candidate)->post('/portal/profile/career', ['Program' => 'BSA']);
        PortfolioItem::create(['user_id' => $candidate->id, 'title' => 'Budget tracker', 'item_type' => 'Project',
            'link_url' => 'https://example.org/budget-tracker', 'year' => 2026, 'created_at' => now()]);
        $this->actingAs($candidate)->post("/portal/applications/{$job->id}", ['coverNote' => 'I would like to apply for this role.']);
        $app = RecruitmentApplication::sole();

        $this->actingAs($employer)->get('/portal/candidates/'.$candidate->id)->assertOk()
            ->assertSee('Budget tracker')->assertDontSee('https://example.org/budget-tracker');
        $this->actingAs($employer)->post("/portal/applications/{$app->Id}/status", ['status' => 'Shortlisted', 'note' => 'Next step'])->assertSessionHas('Success');
        $this->actingAs($employer)->get('/portal/candidates/'.$candidate->id)->assertOk()->assertSee('https://example.org/budget-tracker');
    }
}
