<?php

namespace Tests\Support;

use App\Models\Employer;
use App\Models\EmployerVerification;
use App\Models\JobApproval;
use App\Models\JobPosting;
use App\Models\JobSkill;
use App\Models\Skill;
use App\Models\User;
use App\Services\Auth\CSharpPasswordHasher;

/** Test-only builders. They create rows in the in-memory test database, never in a real one. */
trait Builds
{
    protected function makeUser(string $role, array $attrs = []): User
    {
        static $n = 0;
        $n++;

        return User::create($attrs + [
            'first_name' => 'Test', 'last_name' => 'User'.chr(64 + ($n % 26 ?: 26)), 'email' => strtolower($role).$n.'@example.test',
            'password_hash' => app(CSharpPasswordHasher::class)->hash('Password123'), 'role' => $role,
        ]);
    }

    protected function skill(string $name, string $category = 'Technical'): Skill
    {
        return Skill::firstOrCreate(['name' => $name], ['category' => $category]);
    }

    /** A verified employer with one approved, open vacancy requiring the given skills. */
    protected function publishedJob(array $requiredSkills = [], string $requirements = '', int $minYears = 0, array $attrs = []): JobPosting
    {
        $owner = $this->makeUser('Employer');
        $employer = Employer::create(['user_id' => $owner->id, 'company_name' => 'Acme Health Services', 'industry' => 'Healthcare']);
        EmployerVerification::create(['EmployerId' => $employer->id, 'Verified' => true, 'ReviewedBy' => $owner->id, 'ReviewedAt' => now()]);
        $job = JobPosting::create($attrs + [
            'employer_id' => $employer->id, 'title' => 'Junior Analyst', 'description' => 'Analyze records.', 'requirements' => $requirements,
            'min_experience_years' => $minYears, 'location' => 'Quezon City', 'employment_type' => 'FullTime',
            'posted_date' => now(), 'deadline' => now()->addMonth(), 'is_active' => true, 'views' => 0, 'applications' => 0,
        ]);
        JobApproval::create(['JobId' => $job->id, 'Approved' => true, 'Note' => 'Approved', 'ReviewedBy' => $owner->id, 'ReviewedAt' => now()]);
        foreach ($requiredSkills as $name) {
            JobSkill::create(['job_posting_id' => $job->id, 'skill_id' => $this->skill($name)->id, 'is_required' => true]);
        }

        return $job;
    }
}
