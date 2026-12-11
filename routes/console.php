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
        $password = (string) $this->secret('Password (at least 12 characters, letters and numbers; hidden while you type)');
        if ($password !== (string) $this->secret('Type the same password again')) {
            $this->error('The two passwords do not match; nothing was created.');

            return 1;
        }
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

// Local testing only: with MAIL_MAILER=log the code email is written to storage/logs/laravel.log instead of an inbox.
Artisan::command('jobmatch:last-code {email? : Show only codes sent to this address}', function () {
    if (! app()->environment('local') || config('mail.default') !== 'log') {
        $this->error('Only available with APP_ENV=local and MAIL_MAILER=log. Real emails go to the inbox.');

        return 1;
    }
    $log = storage_path('logs/laravel.log');
    if (! is_file($log)) {
        $this->warn('No code has been sent yet. Click "Send verification code" first.');

        return 1;
    }
    $want = strtolower(trim((string) $this->argument('email')));
    // Read only the end of the log; each code email is a few KB.
    $size = filesize($log);
    $fh = fopen($log, 'rb');
    fseek($fh, max(0, $size - 2_000_000));
    $text = stream_get_contents($fh);
    fclose($fh);
    $found = [];
    foreach (preg_split('/^(?=\[\d{4}-\d\d-\d\d[ T])/m', $text) as $entry) {
        if (! preg_match('/JobMatchAI (registration|password reset) code is (\d{6})/', $entry, $m)) {
            continue;
        }
        preg_match('/^To: .*?([^\s<>"]+@[^\s<>"]+)/mi', $entry, $to);
        $address = strtolower($to[1] ?? '?');
        if ($want !== '' && $address !== $want) {
            continue;
        }
        preg_match('/^\[([^\]]+)\]/', $entry, $at);
        $found[] = [$at[1] ?? '?', $address, $m[1] === 'registration' ? 'Registration' : 'Password reset', $m[2]];
    }
    if (! $found) {
        $this->warn('No code found'.($want !== '' ? " for {$want}" : '').'. Click "Send verification code" first.');

        return 1;
    }
    $this->table(['Sent', 'To', 'Purpose', 'Code'], array_slice($found, -5));
    $this->line('Use the LAST code for that email. Codes expire after 10 minutes; a resend cancels older codes.');

    return 0;
})->purpose('Local testing: show the latest verification codes written to the mail log');

// Sends one test e-mail with the current MAIL_* settings and prints the mail server's own error if it fails.
Artisan::command('jobmatch:mail-test {to : Address that should receive the test e-mail}', function (string $to) {
    $mailer = (string) config('mail.default');
    $cfg = config("mail.mailers.{$mailer}", []);
    $this->line("Mailer: {$mailer}".(isset($cfg['host']) ? "  Host: {$cfg['host']}:{$cfg['port']}" : '').'  From: '.config('mail.from.address'));
    if (in_array($mailer, ['log', 'array'], true)) {
        $this->warn('MAIL_MAILER is "'.$mailer.'": nothing goes to an inbox. Set the SMTP lines in .env (see .env.example), then run php artisan config:clear.');

        return 1;
    }
    try {
        Illuminate\Support\Facades\Mail::raw('This is a JobMatchAI test e-mail. If you can read it, verification codes can be delivered.', function ($m) use ($to) {
            $m->to($to)->subject('JobMatchAI test e-mail');
        });
    } catch (\Throwable $e) {
        $this->error('Sending failed: '.$e->getMessage());
        $msg = $e->getMessage();
        if (str_contains($msg, '535') || stripos($msg, 'Username and Password not accepted') !== false) {
            $this->line('Gmail refused the login: use a 16-character App Password (2-Step Verification must be on), not the normal Gmail password.');
        } elseif (stripos($msg, 'Connection could not be established') !== false || stripos($msg, 'timed out') !== false) {
            $this->line('Could not reach the mail server: check MAIL_HOST/MAIL_PORT/MAIL_SCHEME, the internet connection and any firewall/antivirus.');
        } elseif (stripos($msg, 'certificate') !== false) {
            $this->line('TLS certificate problem: set curl.cainfo and openssl.cafile in php.ini to a current cacert.pem.');
        }

        return 1;
    }
    $this->info("Sent to {$to}. Check the inbox and the Spam folder.");

    return 0;
})->purpose('Send one test e-mail to check the MAIL_* settings');
