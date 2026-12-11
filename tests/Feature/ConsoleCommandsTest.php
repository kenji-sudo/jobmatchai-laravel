<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Auth\CSharpPasswordHasher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Support\Builds;
use Tests\TestCase;

/** Commands used by the Windows launcher (tools/start-jobmatchai.ps1). */
class ConsoleCommandsTest extends TestCase
{
    use Builds, RefreshDatabase;

    public function test_doctor_reports_missing_mail_gemini_and_staff_then_ok(): void
    {
        config(['mail.default' => 'log', 'jobmatch.gemini.api_key' => '']);
        $this->artisan('jobmatch:doctor')
            ->expectsOutputToContain('E-mail is in test mode')
            ->expectsOutputToContain('GEMINI_API_KEY is empty')
            ->expectsOutputToContain('No active Admin account')
            ->assertExitCode(1);

        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => 'smtp.gmail.com', 'mail.mailers.smtp.username' => 'a@gmail.com',
            'mail.mailers.smtp.password' => 'secretvalue', 'jobmatch.gemini.api_key' => 'test-key-value']);
        $this->makeUser('Admin');
        $this->makeUser('PlacementOfficer');
        $this->artisan('jobmatch:doctor')
            ->expectsOutputToContain('E-mail sender: smtp via smtp.gmail.com')
            ->expectsOutputToContain('Gemini key is set')
            ->doesntExpectOutputToContain('secretvalue')
            ->doesntExpectOutputToContain('test-key-value');
    }

    public function test_reset_staff_password_only_for_staff_and_checks_strength(): void
    {
        $officer = $this->makeUser('PlacementOfficer');
        $student = $this->makeUser('Student');
        $hasher = app(CSharpPasswordHasher::class);

        $this->artisan('jobmatch:reset-staff-password', ['email' => $student->email])->assertExitCode(1);
        $this->artisan('jobmatch:reset-staff-password', ['email' => $officer->email])
            ->expectsQuestion('New password (at least 12 characters, letters and numbers; hidden while you type)', 'short1')
            ->expectsQuestion('Type the same password again', 'short1')
            ->assertExitCode(1);
        $this->artisan('jobmatch:reset-staff-password', ['email' => strtoupper($officer->email)])
            ->expectsQuestion('New password (at least 12 characters, letters and numbers; hidden while you type)', 'Placement2026Office')
            ->expectsQuestion('Type the same password again', 'Placement2026Office')
            ->assertExitCode(0);
        $this->assertTrue($hasher->verify('Placement2026Office', User::find($officer->id)->password_hash));
    }

    public function test_gemini_quick_check_reports_rejected_key_without_printing_it(): void
    {
        config(['jobmatch.gemini.api_key' => 'not-a-real-key-123', 'jobmatch.gemini.model' => 'gemini-2.5-flash']);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::sequence()
            ->push(['error' => ['code' => 400]], 400)
            ->push(['name' => 'models/gemini-2.5-flash'], 200)]);
        $this->artisan('jobmatch:gemini-test --quick')
            ->expectsOutputToContain('Gemini rejected the key')
            ->doesntExpectOutputToContain('not-a-real-key-123')
            ->assertExitCode(1);

        $this->artisan('jobmatch:gemini-test --quick')->expectsOutputToContain('Gemini key accepted')->assertExitCode(0);
    }

    public function test_last_code_is_refused_outside_local_log_mode(): void
    {
        config(['mail.default' => 'smtp']);
        $this->artisan('jobmatch:last-code')->assertExitCode(1);
    }
}
