<?php

namespace Tests\Feature;

use App\Models\AcademicRecord;
use App\Models\Employer;
use App\Models\JobPosting;
use App\Models\JobSkill;
use App\Models\Skill;
use App\Models\Student;
use App\Models\StudentSkill;
use App\Models\User;
use App\Support\StarterSkills;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\Support\Builds;
use Tests\TestCase;

class StaffToolsTest extends TestCase
{
    use Builds, RefreshDatabase;

    private function company(array $override = []): array
    {
        return ['Company' => $override + ['CompanyName' => 'Harbor Medical Center', 'Industry' => 'Healthcare and Medical Services',
            'Website' => 'https://harbor.example.test', 'ContactFirstName' => 'Maria', 'ContactLastName' => 'Santos', 'ContactEmail' => 'HR@harbor.example.test']];
    }

    public function test_placement_officer_encodes_a_verified_company_and_published_vacancy(): void
    {
        $officer = $this->makeUser('PlacementOfficer');
        $this->actingAs($officer)->get('/staff/encode')->assertOk()->assertSee('No companies yet');

        $this->actingAs($officer)->post('/staff/encode/company', $this->company(['ContactFirstName' => 'Mar1a']))
            ->assertSessionHas('FieldErrors', fn ($e) => isset($e['Company[ContactFirstName]']));
        $this->actingAs($officer)->post('/staff/encode/company', $this->company(['Website' => 'ftp://x']))
            ->assertSessionHas('FieldErrors', fn ($e) => isset($e['Company[Website]']));
        $this->actingAs($officer)->post('/staff/encode/company', $this->company())->assertSessionHas('Success');

        $employer = Employer::query()->where('company_name', 'Harbor Medical Center')->firstOrFail();
        $contact = User::find($employer->user_id);
        $this->assertSame('hr@harbor.example.test', $contact->email);
        $this->assertSame('Employer', $contact->role);
        $this->assertTrue($employer->isVerified());
        $this->assertFalse(\Illuminate\Support\Facades\Auth::validate(['email' => $contact->email, 'password' => '']), 'The contact has no usable password.');
        $this->actingAs($officer)->post('/staff/encode/company', $this->company(['ContactEmail' => 'other@harbor.example.test']))
            ->assertSessionHas('FieldErrors', fn ($e) => isset($e['Company[CompanyName]']));

        $skill = $this->skill('Troubleshooting');
        $this->actingAs($officer)->post('/staff/encode/job', ['Title' => 'IT Officer', 'Location' => 'Quezon City', 'EmploymentType' => 'FullTime',
            'Description' => 'IT support.', 'MinExperienceYears' => 3, 'Programs' => ['BSIT', 'BSCS'], 'RequiredSkillIds' => [(string) $skill->id]])
            ->assertSessionHas('FieldErrors', fn ($e) => isset($e['employerId']));
        $this->actingAs($officer)->post('/staff/encode/job', ['employerId' => $employer->id, 'Title' => 'IT Officer', 'Location' => 'Quezon City',
            'EmploymentType' => 'FullTime', 'Description' => 'IT support.', 'MinExperienceYears' => 3, 'Programs' => ['BSIT'], 'OtherPrograms' => 'BS Computer Science',
            'RequiredSkillIds' => [(string) $skill->id]])->assertSessionHas('Success', '"IT Officer" is encoded and published to matching candidates.');
        $job = JobPosting::query()->published()->firstOrFail();
        $this->assertSame('Program: BSIT; BS Computer Science', $job->requirements);
        $this->assertSame(1, JobSkill::query()->where('job_posting_id', $job->id)->count());
    }

    public function test_an_admin_encodes_but_does_not_verify_or_publish(): void
    {
        $admin = $this->makeUser('Admin');
        $this->actingAs($admin)->post('/staff/encode/company', $this->company())->assertSessionHas('Success');
        $employer = Employer::firstOrFail();
        $this->assertFalse($employer->isVerified());
        $this->actingAs($admin)->post('/staff/encode/job', ['employerId' => $employer->id, 'Title' => 'Nurse', 'Location' => 'Manila',
            'EmploymentType' => 'FullTime', 'Description' => 'Ward care.', 'Programs' => ['BSN'], 'RequiredSkillIds' => [(string) $this->skill('Patient Care')->id]])
            ->assertSessionHas('Success');
        $this->assertSame(1, JobPosting::count());
        $this->assertFalse(JobPosting::query()->published()->exists());
        $this->actingAs($this->makeUser('Employer'))->get('/staff/encode')->assertForbidden();
    }

    public function test_skills_catalog_add_edit_remove_and_starter(): void
    {
        $officer = $this->makeUser('PlacementOfficer');
        $this->actingAs($officer)->get('/staff/skills')->assertOk()->assertSee('The catalog is empty');
        $this->actingAs($officer)->post('/staff/skills', ['name' => 'Front Office Operations', 'category' => 'Technical'])->assertSessionHas('Success');
        $this->actingAs($officer)->post('/staff/skills', ['name' => 'front office operations', 'category' => 'Technical'])->assertSessionHas('Error');
        $this->actingAs($officer)->post('/staff/skills', ['name' => 'X', 'category' => 'Magic'])->assertSessionHas('Error', 'Choose a category.');
        $skill = Skill::firstOrFail();
        $this->actingAs($officer)->post("/staff/skills/{$skill->id}/edit", ['name' => 'Front Desk', 'category' => 'Soft'])->assertSessionHas('Success');
        $this->assertSame('Soft', $skill->fresh()->category);

        $student = $this->makeUser('Student');
        $profile = Student::create(['user_id' => $student->id, 'student_id_number' => 'CAREER-'.substr(str_replace('-', '', (string) $student->id), 0, 23),
            'program' => 'BSHM', 'year_level' => 'Unknown', 'gwa' => 0]);
        StudentSkill::create(['student_id' => $profile->id, 'skill_id' => $skill->id, 'proficiency_level' => 2, 'years_of_experience' => 0]);
        $this->actingAs($officer)->post("/staff/skills/{$skill->id}/remove")->assertSessionHas('Success');
        $this->assertSame(0, StudentSkill::count(), 'Removing a catalog skill also removes it from profiles.');

        $this->actingAs($officer)->post('/staff/skills/starter')->assertSessionHas('Success');
        $this->assertSame(count(StarterSkills::ALL), Skill::count());
        $this->actingAs($officer)->post('/staff/skills/starter')->assertSessionHas('Success', 'Every starter skill is already in the catalog.');
    }

    public function test_roster_upload_and_template(): void
    {
        $officer = $this->makeUser('PlacementOfficer');
        $this->actingAs($officer)->get('/staff/academic-records')->assertOk();
        $this->actingAs($officer)->get('/staff/academic-records/template.csv')->assertOk()->assertSee('Student ID,First name');
        $this->actingAs($officer)->post('/staff/academic-records', ['file' => UploadedFile::fake()->createWithContent('roster.txt', 'x')])->assertSessionHas('Error');
        $csv = "Student ID,First name,Last name,Program,Year level,Graduation date,GWA,Status\n22-QC12345,Juan,Dela Cruz,BSIT,Graduating,2026-06-15,1.75,Enrolled\nbad,Ana,Reyes,BSIT,,,9,\n";
        $this->actingAs($officer)->post('/staff/academic-records', ['file' => UploadedFile::fake()->createWithContent('roster.csv', $csv)])
            ->assertSessionHas('Success', fn ($m) => str_contains($m, '1 added') && str_contains($m, '1 skipped'))
            ->assertSessionHas('RosterErrors', fn ($e) => count($e) === 1);
        $this->assertSame(1, AcademicRecord::count());
    }

    public function test_sample_data_is_only_removed_never_created(): void
    {
        $officer = $this->makeUser('PlacementOfficer');
        $real = $this->makeUser('Student');
        $sample = $this->makeUser('Employer', ['email' => 'acme@sample.wcc-jobmatch.test']);
        Employer::create(['user_id' => $sample->id, 'company_name' => 'Sample Co', 'industry' => 'Others']);
        $this->actingAs($officer)->get('/staff/sample-data')->assertOk()->assertDontSee('Add sample data');
        $this->actingAs($officer)->post('/staff/sample-data')->assertStatus(405);
        $this->actingAs($officer)->post('/staff/sample-data/remove')->assertSessionHas('Error');
        $this->actingAs($officer)->post('/staff/sample-data/remove', ['confirm' => 'true'])->assertSessionHas('Success');
        $this->assertNull(User::find($sample->id));
        $this->assertSame(0, Employer::count());
        $this->assertNotNull(User::find($real->id));
    }
}
