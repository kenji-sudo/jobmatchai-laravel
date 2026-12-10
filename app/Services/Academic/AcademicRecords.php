<?php

namespace App\Services\Academic;

use App\Models\AcademicRecord;
use App\Models\Alumnus;
use App\Models\Student;
use App\Models\User;
use App\Support\AcademicPrograms;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Normalizer;
use RuntimeException;

/** Registrar roster import and profile verification (port of C# AcademicRecordService). */
class AcademicRecords
{
    public const VERIFIED = 'Verified';

    public const NOT_VERIFIED = 'Not verified';

    public const MAX_ROWS = 20000;

    public static function samePerson(AcademicRecord $record, User $user): bool
    {
        $first = self::firstToken($record->first_name);

        return self::key($record->last_name) === self::key($user->last_name) && $first !== '' && $first === self::firstToken($user->first_name);
    }

    public static function matchesStudent(AcademicRecord $r, Student $s): bool
    {
        return AcademicPrograms::same($r->program, $s->program)
            && ($r->year_level ?? 'Graduating') === $s->year_level
            && optional($r->graduation_date)->toDateString() === optional($s->graduation_date)->toDateString()
            && ($r->gwa === null || (float) $r->gwa === (float) $s->gwa);
    }

    public static function matchesAlumnus(AcademicRecord $r, Alumnus $a): bool
    {
        return AcademicPrograms::same($r->program, $a->program)
            && ($r->graduation_date === null || $r->graduation_date->year === Carbon::parse($a->graduation_year)->year);
    }

    public function status(string $userId): string
    {
        return $this->statuses([$userId])[$userId] ?? self::NOT_VERIFIED;
    }

    /** @return array<string,string> userId => status. Null ids means every user. */
    public function statuses(?iterable $userIds): array
    {
        $ids = $userIds === null ? null : array_values(array_unique(is_array($userIds) ? $userIds : iterator_to_array($userIds)));
        $users = User::query()->when($ids !== null, fn ($q) => $q->whereIn('id', $ids))->get()->keyBy('id');
        $students = Student::query()->when($ids !== null, fn ($q) => $q->whereIn('user_id', $ids))->get();
        $alumni = Alumnus::query()->when($ids !== null, fn ($q) => $q->whereIn('user_id', $ids))->get();
        $byNumber = AcademicRecord::query()->whereIn('student_id_number', $students->pluck('student_id_number'))->get()->keyBy('student_id_number');
        $graduates = $alumni->isEmpty() ? collect() : AcademicRecord::query()->where('graduated', true)->get();

        $result = array_fill_keys($ids ?? $users->keys()->all(), self::NOT_VERIFIED);
        foreach ($students as $s) {
            $u = $users[$s->user_id] ?? null;
            $r = $byNumber[$s->student_id_number] ?? null;
            if ($u && $r && ! $r->graduated && self::samePerson($r, $u) && self::matchesStudent($r, $s)) {
                $result[$s->user_id] = self::VERIFIED;
            }
        }
        $studentUsers = $students->pluck('user_id')->all();
        foreach ($alumni as $a) {
            $u = $users[$a->user_id] ?? null;
            if (! $u || in_array($a->user_id, $studentUsers, true)) {
                continue;
            }
            $match = $graduates->filter(fn ($r) => self::samePerson($r, $u))->take(2);
            if ($match->count() === 1 && self::matchesAlumnus($match->first(), $a)) {
                $result[$a->user_id] = self::VERIFIED;
            }
        }

        return $result;
    }

    public function summary(): array
    {
        $statuses = $this->statuses(null);
        $count = fn ($ids, $verified) => collect($ids)->filter(fn ($id) => (($statuses[$id] ?? null) === self::VERIFIED) === $verified)->count();
        $studentIds = Student::query()->pluck('user_id')->all();
        $alumniIds = Alumnus::query()->pluck('user_id')->all();

        return [
            'records' => AcademicRecord::query()->count(),
            'graduates' => AcademicRecord::query()->where('graduated', true)->count(),
            'last_upload' => AcademicRecord::query()->max('uploaded_at'),
            'students_verified' => $count($studentIds, true), 'students_not_verified' => $count($studentIds, false),
            'alumni_verified' => $count($alumniIds, true), 'alumni_not_verified' => $count($alumniIds, false),
        ];
    }

    /** @return array{added:int, updated:int, skipped:int, errors:string[], synced:int} */
    public function importCsv(string $path): array
    {
        $handle = fopen($path, 'r');
        if (! $handle) {
            throw new RuntimeException('The file could not be read.');
        }
        $headerLine = (string) fgets($handle);
        $headerLine = preg_replace('/^\xEF\xBB\xBF/', '', $headerLine);
        $columns = [];
        foreach (str_getcsv(rtrim($headerLine, "\r\n"), ',', '"', '') as $i => $name) {
            $columns[preg_replace('/[^a-z]/', '', strtolower($name))] ??= $i;
        }
        $col = function (string ...$names) use ($columns) {
            foreach ($names as $n) {
                if (isset($columns[$n])) {
                    return $columns[$n];
                }
            }

            return -1;
        };
        $c = ['id' => $col('studentid', 'studentidnumber', 'studentno', 'idnumber'), 'first' => $col('firstname', 'givenname'), 'last' => $col('lastname', 'surname', 'familyname'),
            'program' => $col('program', 'degreeprogram', 'course'), 'year' => $col('yearlevel', 'year'), 'grad' => $col('graduationdate', 'expectedgraduation', 'expectedgraduationdate', 'dategraduated'),
            'gwa' => $col('gwa', 'generalweightedaverage'), 'status' => $col('status', 'enrollmentstatus')];
        if ($c['id'] < 0 || $c['first'] < 0 || $c['last'] < 0 || $c['program'] < 0) {
            fclose($handle);
            throw new RuntimeException('The file needs these columns: Student ID, First name, Last name, Program. Optional: Year level, Graduation date, GWA, Status.');
        }
        $errors = [];
        $rows = [];
        $line = 1;
        $skipped = 0;
        while (($text = fgets($handle)) !== false) {
            $line++;
            if (trim($text) === '') {
                continue;
            }
            if (count($rows) >= self::MAX_ROWS) {
                $errors[] = "Stopped at line {$line}: a file can have up to ".self::MAX_ROWS.' rows.';
                break;
            }
            $f = str_getcsv(rtrim($text, "\r\n"), ',', '"', '');
            $cell = fn ($k) => $c[$k] >= 0 ? trim((string) ($f[$c[$k]] ?? '')) : '';
            [$problem, $record] = self::validate($cell('id'), $cell('first'), $cell('last'), $cell('program'), $cell('year'), $cell('grad'), $cell('gwa'), $cell('status'));
            if ($problem !== null) {
                $skipped++;
                if (count($errors) < 25) {
                    $errors[] = "Line {$line}: {$problem}";
                }

                continue;
            }
            if (isset($rows[$record['student_id_number']])) {
                $skipped++;
                if (count($errors) < 25) {
                    $errors[] = "Line {$line}: Student ID {$record['student_id_number']} appears more than once; the first row was kept.";
                }

                continue;
            }
            $rows[$record['student_id_number']] = $record;
        }
        fclose($handle);

        $added = $updated = 0;
        $synced = DB::transaction(function () use ($rows, &$added, &$updated) {
            $now = now();
            $existing = AcademicRecord::query()->whereIn('student_id_number', array_keys($rows))->get()->keyBy('student_id_number');
            foreach ($rows as $id => $row) {
                if ($current = $existing[$id] ?? null) {
                    $current->fill($row + ['uploaded_at' => $now])->save();
                    $updated++;
                } else {
                    AcademicRecord::create($row + ['uploaded_at' => $now]);
                    $added++;
                }
            }

            return $this->syncProfiles(array_keys($rows));
        });
        Log::info("Registrar roster import: {$added} added, {$updated} updated, {$skipped} skipped, {$synced} profiles synced");

        return compact('added', 'updated', 'skipped', 'errors', 'synced');
    }

    private function syncProfiles(array $ids): int
    {
        $records = AcademicRecord::query()->whereIn('student_id_number', $ids)->get()->keyBy('student_id_number');
        $synced = 0;
        foreach (Student::query()->with('user')->whereIn('student_id_number', $ids)->get() as $s) {
            $r = $records[$s->student_id_number] ?? null;
            if ($r && ! $r->graduated && $s->user && self::samePerson($r, $s->user) && ! self::matchesStudent($r, $s)) {
                $s->program = AcademicPrograms::canonical($r->program);
                $s->year_level = $r->year_level ?? 'Graduating';
                $s->graduation_date = $r->graduation_date;
                if ($r->gwa !== null) {
                    $s->gwa = $r->gwa;
                }
                $s->save();
                $synced++;
            }
        }
        if ($records->contains(fn ($r) => $r->graduated)) {
            $graduates = AcademicRecord::query()->where('graduated', true)->get();
            foreach (Alumnus::query()->with('user')->get() as $a) {
                if (! $a->user) {
                    continue;
                }
                $match = $graduates->filter(fn ($r) => self::samePerson($r, $a->user))->take(2);
                if ($match->count() === 1 && in_array($match->first()->student_id_number, $ids, true) && ! self::matchesAlumnus($match->first(), $a)) {
                    $a->program = AcademicPrograms::canonical($match->first()->program);
                    if ($match->first()->graduation_date) {
                        $a->graduation_year = $match->first()->graduation_date->year.'-01-01';
                    }
                    $a->save();
                    $synced++;
                }
            }
        }

        return $synced;
    }

    /** @return array{0:?string, 1:?array} */
    public static function validate(string $id, string $first, string $last, string $program, string $year, string $grad, string $gwa, string $status): array
    {
        $id = strtoupper($id);
        if (! preg_match('/^\d{2}-[A-Z]{2}\d{5}$/', $id)) {
            return ["Student ID \"{$id}\" must look like 22-QC12345.", null];
        }
        if ($first === '' || mb_strlen($first) > 100 || $last === '' || mb_strlen($last) > 100) {
            return ['First and last name are required (up to 100 characters).', null];
        }
        $code = AcademicPrograms::canonical($program);
        if (! array_key_exists($code, AcademicPrograms::ALL)) {
            return ["Unknown program \"{$program}\". Use one of: ".implode(', ', array_keys(AcademicPrograms::ALL)).'.', null];
        }
        $graduated = preg_match('/^(graduated|graduate|alumni|alumnus|alumna)$/i', $status) || preg_match('/^(alumni|graduated)$/i', $year);
        $level = null;
        if (! $graduated) {
            if ($year === '' || preg_match('/^(graduating|4|4th|4th year|fourth year|5|5th|5th year)$/i', $year)) {
                $level = 'Graduating';
            } else {
                return ["Year level \"{$year}\" isn't supported. JobMatchAI is for graduating students (Graduating) and graduates (Alumni).", null];
            }
        }
        $date = null;
        if ($grad !== '') {
            foreach (['Y-m-d', 'n/j/Y', 'm/d/Y', 'Y-m', 'Y'] as $format) {
                $parsed = \DateTime::createFromFormat('!'.$format, $grad);
                $problems = \DateTime::getLastErrors();
                if ($parsed && (! $problems || ($problems['warning_count'] === 0 && $problems['error_count'] === 0))) {
                    $date = $parsed->format('Y-m-d');
                    break;
                }
            }
            if ($date === null) {
                return ["Graduation date \"{$grad}\" must look like 2026-06-15.", null];
            }
        } elseif ($graduated) {
            return ['Graduation date is required for graduates.', null];
        }
        $gwaValue = null;
        if ($gwa !== '') {
            if (! is_numeric($gwa) || (float) $gwa < 1 || (float) $gwa > 5) {
                return ["GWA \"{$gwa}\" must be between 1.00 and 5.00.", null];
            }
            $gwaValue = round((float) $gwa, 2);
        }

        return [null, ['student_id_number' => $id, 'first_name' => $first, 'last_name' => $last, 'program' => $code,
            'year_level' => $level, 'graduation_date' => $date, 'gwa' => $gwaValue, 'graduated' => (bool) $graduated]];
    }

    private static function fold(?string $name): string
    {
        $d = Normalizer::normalize((string) $name, Normalizer::FORM_D) ?: (string) $name;
        $d = preg_replace('/\p{Mn}/u', '', $d);
        $d = preg_replace('/[^\p{L}]/u', ' ', mb_strtolower($d));

        return trim(preg_replace('/\s+/', ' ', $d));
    }

    private static function firstToken(?string $n): string
    {
        return explode(' ', self::fold($n))[0] ?? '';
    }

    private static function key(?string $n): string
    {
        return str_replace(' ', '', self::fold($n));
    }
}
