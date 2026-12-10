<?php

namespace App\Services\Career;

use App\Models\JobPosting;
use App\Models\JobSkill;
use App\Models\Skill;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;

/**
 * Validates a vacancy form the way the C# web app does (JobPostingDto rules + VacancyFormInput.Apply
 * + the controller's deadline and salary checks) and returns field-keyed errors for highlighting.
 */
final class VacancyForm
{
    /** @return array{0: array, 1: array<string>, 2: array<string, array<string>>} [job attributes, required skill ids, errors] */
    public static function read(array $input, bool $checkDeadline = true): array
    {
        $job = [
            'title' => trim((string) ($input['Title'] ?? '')),
            'description' => trim((string) ($input['Description'] ?? '')),
            'preferred_skills' => self::nullable($input['PreferredSkills'] ?? null),
            'min_experience_years' => (int) ($input['MinExperienceYears'] ?? 0),
            'min_salary' => self::money($input['MinSalary'] ?? null),
            'max_salary' => self::money($input['MaxSalary'] ?? null),
            'location' => trim((string) ($input['Location'] ?? '')),
            'employment_type' => (string) ($input['EmploymentType'] ?? 'FullTime'),
            'deadline_input' => self::nullable($input['Deadline'] ?? null),
        ];
        $errors = Validator::make($input, [
            'Title' => ['required', 'string', 'max:50'],
            'Description' => ['required', 'string'],
            'PreferredSkills' => ['nullable', 'string', 'max:150'],
            'MinExperienceYears' => ['nullable', 'integer', 'between:0,50'],
            'MinSalary' => ['nullable', 'numeric', 'min:0', 'max:9999999.99'],
            'MaxSalary' => ['nullable', 'numeric', 'min:0', 'max:9999999.99'],
            'Location' => ['required', 'string', 'max:100'],
            'EmploymentType' => ['required', 'in:'.implode(',', array_keys(JobPosting::TYPES))],
            'Deadline' => ['nullable', 'date_format:Y-m-d'],
        ], [
            'Title.required' => 'Job title is required.', 'Title.max' => 'Job title cannot exceed 50 characters.',
            'Description.required' => 'Description is required.',
            'PreferredSkills.max' => 'Preferred skills cannot exceed 150 characters.',
            'MinExperienceYears.between' => 'Minimum experience must be between 0 and 50 years.',
            'MinSalary.min' => 'Salary cannot be negative.', 'MaxSalary.min' => 'Salary cannot be negative.',
            'Location.required' => 'Location is required.', 'Location.max' => 'Location cannot exceed 100 characters.',
            'EmploymentType.in' => 'Choose a valid employment type.',
            'Deadline.date_format' => 'Enter a valid deadline date.',
        ])->errors()->toArray();

        $criteria = new VacancyCriteria(
            (string) ($input['Requirements'] ?? ''),
            VacancyCriteria::programsFrom((array) ($input['Programs'] ?? []), $input['OtherPrograms'] ?? null),
            VacancyCriteria::splitList($input['RequiredCertifications'] ?? null),
        );
        $job['requirements'] = $criteria->compose();
        if ($job['requirements'] === '') {
            $errors['Requirements'][] = 'Enter the qualifications, or choose accepted programs or certifications.';
        } elseif (mb_strlen($job['requirements']) > 1000) {
            $errors['Requirements'][] = 'Keep qualifications, programs and certifications within 1,000 characters in total.';
        }

        $chosen = array_values(array_unique(array_filter(array_map('strval', (array) ($input['RequiredSkillIds'] ?? [])))));
        $skills = $chosen ? Skill::query()->whereIn('id', $chosen)->pluck('id')->map(fn ($id) => (string) $id)->all() : [];
        if (count($skills) !== count($chosen)) {
            $errors['RequiredSkillIds'][] = 'One of the selected skills is no longer in the catalog. Review the required skills.';
        }
        if (! $chosen) {
            $errors['RequiredSkillIds'][] = 'Select at least one required skill.';
        }
        if (count($skills) > VacancyCriteria::MAX_REQUIRED_SKILLS) {
            $errors['RequiredSkillIds'][] = 'Choose up to '.VacancyCriteria::MAX_REQUIRED_SKILLS.' required skills.';
        }

        if ($checkDeadline && $job['deadline_input'] && ! isset($errors['Deadline'])
            && $job['deadline_input'] < self::philippineToday()) {
            $errors['Deadline'][] = 'Choose today or a future date in Philippine time.';
        }
        if ($job['min_salary'] !== null && $job['max_salary'] !== null && $job['max_salary'] < $job['min_salary']) {
            $errors['MaxSalary'][] = 'Maximum salary must be at least the minimum salary.';
        }

        return [$job, $skills, $errors];
    }

    /** The listing closes at the end of the chosen day in Philippine time (C# DeadlineRules.EndOfPhilippineDayUtc). */
    public static function deadline(?string $date): ?Carbon
    {
        return $date ? Carbon::createFromFormat('Y-m-d', $date, 'Asia/Manila')->endOfDay()->utc() : null;
    }

    public static function philippineToday(): string
    {
        return now('Asia/Manila')->format('Y-m-d');
    }

    /** Keeps only the required-skill links that were chosen (C# CareerApi.SyncRequiredSkills). */
    public static function syncSkills(string $jobId, array $skillIds): void
    {
        $current = JobSkill::query()->where('job_posting_id', $jobId)->get();
        foreach ($current as $link) {
            if (! in_array((string) $link->skill_id, $skillIds, true)) {
                $link->delete();
            } elseif (! $link->is_required) {
                $link->update(['is_required' => true]);
            }
        }
        $have = $current->pluck('skill_id')->map(fn ($id) => (string) $id)->all();
        foreach (array_diff($skillIds, $have) as $skillId) {
            JobSkill::create(['job_posting_id' => $jobId, 'skill_id' => $skillId, 'is_required' => true]);
        }
    }

    /** The form values for a saved vacancy, in the C# field names. */
    public static function fromJob(?JobPosting $job): array
    {
        if (! $job) {
            return ['EmploymentType' => 'FullTime', 'MinExperienceYears' => 0];
        }

        return [
            'Title' => $job->title, 'Description' => $job->description, 'Requirements' => $job->requirements,
            'PreferredSkills' => $job->preferred_skills, 'MinExperienceYears' => $job->min_experience_years,
            'MinSalary' => $job->min_salary, 'MaxSalary' => $job->max_salary, 'Location' => $job->location,
            'EmploymentType' => $job->employment_type,
            'Deadline' => $job->deadline?->copy()->setTimezone('Asia/Manila')->format('Y-m-d'),
        ];
    }

    private static function nullable(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private static function money(mixed $value): ?float
    {
        $value = trim((string) $value);

        return $value === '' || ! is_numeric($value) ? null : (float) $value;
    }
}
