<?php

namespace App\Services\Profiles;

use App\Models\Student;
use App\Models\User;
use App\Support\AcademicPrograms;

/**
 * Creates the student career profile. Student ID number, year level, GWA and graduation date are not asked for
 * (panel revision: unnecessary mandatory fields removed). The columns stay in the database, so existing data is
 * kept; new profiles get the same neutral placeholders the C# system uses: "CAREER-…" ID, year level "Unknown",
 * GWA 0. Registrar verification fills real values later through academic records.
 */
class StudentProfiles
{
    public const PLACEHOLDER_PREFIX = 'CAREER-';

    public function ensure(User $user, ?string $program = null): Student
    {
        $code = AcademicPrograms::knownCode($program);
        $student = Student::where('user_id', $user->id)->first();
        if (! $student) {
            return Student::create([
                'user_id' => $user->id,
                'student_id_number' => self::PLACEHOLDER_PREFIX.substr(str_replace('-', '', $user->id), 0, 23),
                'program' => $code ?? '',
                'year_level' => 'Unknown',
                'gwa' => 0,
            ]);
        }
        if ($code && str_starts_with($student->student_id_number, self::PLACEHOLDER_PREFIX)) {
            $student->update(['program' => $code]);
        }

        return $student;
    }

    public static function hasPlaceholderId(Student $student): bool
    {
        return str_starts_with((string) $student->student_id_number, self::PLACEHOLDER_PREFIX);
    }
}
