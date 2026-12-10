<?php

namespace Database\Seeders;

use App\Enums\PostingStatus;
use App\Enums\UserRole;
use App\Models\JobPosting;
use App\Models\Skill;
use App\Models\User;
use App\Services\Resume\ResumeProcessor;
use Illuminate\Database\Seeder;

/**
 * LOCAL DEMO DATA ONLY. Creates demo accounts with the password "Password123".
 * Never run in production (DatabaseSeeder only calls it when APP_ENV=local).
 */
class DemoSeeder extends Seeder
{
    public function run(ResumeProcessor $processor): void
    {
        $make = function (string $email, UserRole $role, string $name, ?string $company = null) {
            $user = User::updateOrCreate(['email' => $email], [
                'name' => $name, 'password' => 'Password123', 'role' => $role, 'company_name' => $company,
                'privacy_consent_given' => true, 'privacy_consent_at' => now(), 'is_active' => true,
            ]);
            $user->forceFill(['email_verified_at' => now()])->save();

            return $user;
        };

        $make('admin@jobmatch.test', UserRole::Admin, 'JobMatchAI Administrator');
        $employer = $make('employer@jobmatch.test', UserRole::Employer, 'Demo Recruiter', 'Demo Tech Solutions Inc.');
        $employer->companyProfile()->updateOrCreate([], [
            'industry' => 'Information Technology', 'description' => 'Demo software and IT services company used for local testing.',
            'address' => 'Quezon City, Metro Manila', 'website' => 'https://example.com',
            'contact_person' => 'Demo Recruiter', 'contact_number' => '09171234567',
        ]);
        $seeker = $make('seeker@jobmatch.test', UserRole::JobSeeker, 'Juan Dela Cruz');
        $seeker->profile()->updateOrCreate([], [
            'seeker_type' => 'graduating_student', 'full_name' => 'Juan Dela Cruz',
            'academic_program' => 'BS Information Technology', 'graduation_year' => 2027, 'years_of_experience' => 0.5,
        ]);

        $vacancies = [
            ['IT Help Desk Associate', 'Provide technical support and troubleshooting for employees. Handle help desk tickets, networking issues and Microsoft Office questions. Strong communication and customer service required.',
                ['Technical Support' => [1, 5], 'Troubleshooting' => [1, 4], 'Networking' => [1, 3], 'Communication' => [1, 3], 'CompTIA A+' => [0, 2]], ['BS Information Technology', 'BS Computer Science'], 0],
            ['Junior Web Developer (Laravel)', 'Build and maintain web applications using PHP, Laravel, MySQL, JavaScript, HTML and CSS. Work with Git and REST APIs in an Agile team.',
                ['PHP' => [1, 5], 'Laravel' => [1, 5], 'MySQL' => [1, 3], 'JavaScript' => [1, 3], 'Git' => [1, 2], 'Teamwork' => [0, 1]], ['BS Information Technology', 'BS Computer Science'], 0.5],
            ['Junior Data Analyst', 'Clean and analyse business data using SQL, Excel and Power BI. Present insights clearly to stakeholders. Attention to detail is essential.',
                ['SQL' => [1, 4], 'Microsoft Excel' => [1, 4], 'Power BI' => [1, 3], 'Data Analysis' => [1, 5], 'Attention to Detail' => [0, 2]], ['BS Information Technology', 'BS Computer Science', 'BS Business Administration'], 0],
            ['Customer Service Representative', 'Assist customers through voice and chat. Requires excellent English proficiency, customer service skills and problem solving.',
                ['Customer Service' => [1, 5], 'English Proficiency' => [1, 4], 'Problem Solving' => [1, 3], 'Data Entry' => [0, 1]], [], 0],
        ];

        foreach ($vacancies as [$title, $description, $skills, $programs, $years]) {
            $job = JobPosting::updateOrCreate(['employer_id' => $employer->id, 'title' => $title], [
                'description' => $description, 'employment_type' => 'full_time', 'location' => 'Quezon City',
                'salary_benefits' => 'Competitive salary, HMO', 'target_programs' => $programs,
                'min_experience_years' => $years, 'deadline' => now()->addMonths(2)->toDateString(),
                'status' => PostingStatus::Approved,
            ]);
            $job->skills()->sync(collect($skills)->mapWithKeys(fn ($v, $name) => [
                Skill::where('canonical_name', $name)->value('id') => ['is_required' => (bool) $v[0], 'priority_weight' => $v[1]],
            ])->all());
            $processor->embedJob($job);
        }
    }
}
