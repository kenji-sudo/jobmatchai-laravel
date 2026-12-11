<?php

use App\Models\User;
use App\Rules\PersonName;
use App\Services\Auth\CSharpPasswordHasher;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/*
 * Staff accounts (Admin, PlacementOfficer) are never created by public registration and never seeded.
 * They are created by an operator, from the server console or from deployment variables, and only when
 * the e-mail address is not in use yet. Existing accounts are never changed by these commands.
 */
$createStaff = function (string $email, string $first, string $last, string $role, string $password): array {
    $email = strtolower(trim($email));
    $v = Validator::make(compact('email', 'first', 'last', 'role', 'password'), [
        'email' => ['required', 'email', 'max:255'],
        'first' => ['required', 'max:100', new PersonName],
        'last' => ['required', 'max:100', new PersonName],
        'role' => ['required', 'in:'.User::ADMIN.','.User::PLACEMENT_OFFICER],
        'password' => ['required', Password::min(12)->letters()->numbers()],
    ]);
    if ($v->fails()) {
        return [false, $v->errors()->all()];
    }
    if (User::whereRaw('lower(email) = ?', [$email])->exists()) {
        return [null, ["An account with {$email} already exists; nothing was changed."]];
    }
    User::create([
        'first_name' => trim($first), 'last_name' => trim($last), 'email' => $email, 'role' => $role,
        'password_hash' => app(CSharpPasswordHasher::class)->hash($password), 'is_active' => true,
    ]);

    return [true, ["{$role} account {$email} created."]];
};

Artisan::command('jobmatch:create-staff {email} {first_name} {last_name} {--role=Admin : Admin or PlacementOfficer}',
    function (string $email, string $first_name, string $last_name) use ($createStaff) {
        $password = (string) $this->secret('Password (at least 12 characters, letters and numbers)');
        [$ok, $messages] = $createStaff($email, $first_name, $last_name, (string) $this->option('role'), $password);
        foreach ($messages as $m) {
            $ok ? $this->info($m) : ($ok === null ? $this->warn($m) : $this->error($m));
        }

        return $ok === false ? 1 : 0;
    })->purpose('Create an Admin or Placement Officer account (password is asked for, never passed on the command line)');

// Deployment bootstrap for hosts without a console (for example Render free): reads ADMIN_EMAIL,
// ADMIN_FIRST_NAME, ADMIN_LAST_NAME and ADMIN_PASSWORD. Does nothing when they are missing or the account exists.
Artisan::command('jobmatch:ensure-admin', function () use ($createStaff) {
    $email = (string) getenv('ADMIN_EMAIL');
    $password = (string) getenv('ADMIN_PASSWORD');
    if (trim($email) === '' || $password === '') {
        return 0;
    }
    [$ok, $messages] = $createStaff($email, (string) (getenv('ADMIN_FIRST_NAME') ?: 'Career'),
        (string) (getenv('ADMIN_LAST_NAME') ?: 'Center'), User::ADMIN, $password);
    foreach ($messages as $m) {
        $this->line(($ok === false ? 'Admin bootstrap skipped: ' : '').$m);
    }
    if ($ok !== false) {
        $this->line('You can now remove ADMIN_PASSWORD from the host settings.');
    }

    return 0;
})->purpose('Create the first administrator from ADMIN_* variables when that account does not exist (deployment)');

// Read-only report used before and after a data migration (docs/DATA-MIGRATION.md). Changes nothing.
Artisan::command('jobmatch:migration-check', function () {
    $tables = ['users', 'students', 'alumni', 'employers', 'job_postings', 'skills', 'student_skills', 'job_skills',
        'candidate_resumes', 'match_results', 'portfolio_items', 'academic_records', 'RecruitmentApplications',
        'EmployerVerifications', 'JobApprovals', 'WorkflowAudits', 'Conversations', 'InboxMessages',
        'feed_posts', 'feed_comments', 'company_follows'];
    $rows = [];
    $missing = 0;
    foreach ($tables as $t) {
        if (! Schema::hasTable($t)) {
            $rows[] = [$t, 'MISSING'];
            $missing++;

            continue;
        }
        $rows[] = [$t, DB::table($t)->count()];
    }
    $this->table(['Table', 'Rows'], $rows);

    $hashes = ['C# Argon2id' => 0, 'PHP password_hash' => 0, 'Unrecognised' => 0];
    DB::table('users')->select('password_hash')->orderBy('id')->chunk(500, function ($users) use (&$hashes) {
        foreach ($users as $u) {
            $raw = base64_decode((string) $u->password_hash, true);
            if (str_starts_with((string) $u->password_hash, '$')) {
                $hashes['PHP password_hash']++;
            } elseif ($raw !== false && strlen($raw) === 49 && $raw[0] === "\x01") {
                $hashes['C# Argon2id']++;
            } else {
                $hashes['Unrecognised']++;
            }
        }
    });
    $this->table(['Password hash format', 'Accounts'], collect($hashes)->map(fn ($n, $k) => [$k, $n])->values()->all());
    $this->table(['Role', 'Accounts'], DB::table('users')->selectRaw('role, count(*) as n')->groupBy('role')->orderBy('role')
        ->get()->map(fn ($r) => [$r->role, $r->n])->all());
    $this->line('Active administrators: '.DB::table('users')->where('role', User::ADMIN)->where('is_active', true)->count());

    if ($missing > 0 || $hashes['Unrecognised'] > 0) {
        $this->error('Check failed: missing tables or unrecognised password hashes (those accounts must use Forgot password).');

        return 1;
    }
    $this->info('Check passed.');

    return 0;
})->purpose('Read-only: count records per table and check password hash formats (before/after a data migration)');
