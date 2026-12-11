<?php

namespace Tests\Feature;

use App\Mail\VerificationCodeMail;
use App\Models\Certification;
use App\Models\Student;
use App\Models\StudentSkill;
use App\Models\User;
use App\Services\Auth\CSharpPasswordHasher;
use App\Services\Matching\MatchingEngine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Support\Builds;
use Tests\TestCase;

class AccountSecurityTest extends TestCase
{
    use Builds, RefreshDatabase;

    /** Produced by the C# Argon2PasswordHasher for the test password "Password123" (a known test vector, not a real account). */
    private const CSHARP_HASH = 'AQABAgMEBQYHCAkKCwwNDg+Q6NITgKDVt0lTxtFZO7hODyc3usVHe3IiA6qYe5ezVw==';

    private function lastCode(string $email): string
    {
        $code = null;
        Mail::assertSent(VerificationCodeMail::class, function (VerificationCodeMail $m) use ($email, &$code) {
            if ($m->hasTo($email)) {
                $code = $m->code;
            }

            return true;
        });

        return (string) $code;
    }

    public function test_an_account_hashed_by_the_csharp_system_signs_in(): void
    {
        $user = User::create(['first_name' => 'Migrated', 'last_name' => 'Student', 'email' => 'migrated@example.test',
            'password_hash' => self::CSHARP_HASH, 'role' => User::STUDENT]);

        $this->post('/login', ['Email' => 'migrated@example.test', 'Password' => 'Wrong-password1'])->assertSessionHasErrors('Email');
        $this->assertGuest();
        $this->post('/login', ['Email' => 'MIGRATED@example.test', 'Password' => 'Password123'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
        $this->assertSame(self::CSHARP_HASH, $user->fresh()->password_hash, 'The stored C# hash is not rewritten.');

        // New hashes keep the C# format, so the C# system could still verify them during a parallel run.
        $raw = base64_decode(app(CSharpPasswordHasher::class)->hash('Another-pass1'), true);
        $this->assertSame(49, strlen($raw));
        $this->assertSame("\x01", $raw[0]);
    }

    public function test_deactivated_accounts_cannot_sign_in(): void
    {
        $this->makeUser('Student', ['email' => 'off@example.test', 'is_active' => false]);
        $this->post('/login', ['Email' => 'off@example.test', 'Password' => 'Password123'])
            ->assertSessionHasErrors(['Email' => 'Your account has been deactivated.']);
        $this->assertGuest();
    }

    public function test_registration_needs_the_newest_email_code_and_a_resend_invalidates_the_old_one(): void
    {
        Mail::fake();
        $email = 'new.student@example.test';
        $first = $this->postJson('/registration/code', ['email' => $email, 'privacyAccepted' => true, 'json' => true])->assertOk()->json('verificationId');
        $firstCode = $this->lastCode($email);
        $this->postJson('/registration/code', ['email' => $email, 'privacyAccepted' => true, 'json' => true])->assertStatus(429);

        $this->travel(61)->seconds();
        $second = $this->postJson('/registration/code', ['email' => $email, 'privacyAccepted' => true, 'json' => true])->assertOk()->json('verificationId');
        $secondCode = $this->lastCode($email);
        $this->assertNotSame($first, $second);

        $form = ['Role' => 'Student', 'FirstName' => 'Ana', 'LastName' => 'Reyes', 'Email' => $email, 'Password' => 'Strong-pass1',
            'ConfirmPassword' => 'Strong-pass1', 'PrivacyAccepted' => '1'];
        $this->post('/register', $form + ['VerificationId' => $first, 'VerificationCode' => $firstCode])->assertSessionHasErrors('VerificationCode');
        $this->assertDatabaseMissing('users', ['email' => $email]);

        $this->post('/register', $form + ['VerificationId' => $second, 'VerificationCode' => $secondCode])->assertRedirect('/portal/profile-photo');
        $user = User::where('email', $email)->sole();
        $this->assertSame(User::STUDENT, $user->role);
        $this->assertTrue(app(CSharpPasswordHasher::class)->verify('Strong-pass1', $user->password_hash));
        $this->assertDatabaseHas('privacy_acknowledgements', ['user_id' => $user->id]);

        // Staff roles cannot be chosen at registration.
        $this->post('/logout');
        $this->post('/register', array_merge($form, ['Role' => 'Admin', 'Email' => 'x@example.test', 'VerificationId' => $second, 'VerificationCode' => $secondCode]))
            ->assertSessionHasErrors('Role');
    }

    public function test_a_code_locks_after_five_wrong_attempts(): void
    {
        Mail::fake();
        $email = 'guess@example.test';
        $id = $this->postJson('/registration/code', ['email' => $email, 'privacyAccepted' => true, 'json' => true])->json('verificationId');
        $code = $this->lastCode($email);
        $wrong = $code === '000000' ? '111111' : '000000';
        $form = ['Role' => 'Alumni', 'FirstName' => 'Ben', 'LastName' => 'Cruz', 'Email' => $email, 'Password' => 'Strong-pass1',
            'ConfirmPassword' => 'Strong-pass1', 'PrivacyAccepted' => '1', 'VerificationId' => $id];
        for ($i = 0; $i < 5; $i++) {
            $this->post('/register', $form + ['VerificationCode' => $wrong])->assertSessionHasErrors('VerificationCode');
        }
        $this->post('/register', $form + ['VerificationCode' => $code])->assertSessionHasErrors('VerificationCode');
        $this->assertDatabaseMissing('users', ['email' => $email]);
    }

    public function test_password_reset_by_email_code_without_revealing_accounts(): void
    {
        Mail::fake();
        $user = $this->makeUser('Alumni', ['email' => 'reset.me@example.test']);
        $this->makeUser('Admin', ['email' => 'staff@example.test']);

        // Unknown and staff addresses get the same answer and no e-mail.
        foreach (['nobody@example.test', 'staff@example.test'] as $other) {
            $this->post('/forgot-password/code', ['email' => $other])->assertRedirect('/forgot-password')->assertSessionHas('CodeSentNow');
        }
        Mail::assertNothingSent();

        $this->post('/forgot-password/code', ['email' => 'reset.me@example.test'])->assertRedirect('/forgot-password');
        $id = session()->getOldInput('VerificationId');
        $code = $this->lastCode('reset.me@example.test');

        // The new password must meet the rules (at least 8 characters).
        $this->post('/forgot-password', ['Email' => 'reset.me@example.test', 'VerificationId' => $id, 'VerificationCode' => $code,
            'NewPassword' => 'short', 'ConfirmPassword' => 'short'])->assertSessionHasErrors('NewPassword');
        $this->post('/forgot-password', ['Email' => 'reset.me@example.test', 'VerificationId' => $id, 'VerificationCode' => $code,
            'NewPassword' => 'Brand-new-pass2', 'ConfirmPassword' => 'Brand-new-pass2'])->assertRedirect('/login');
        $this->assertDatabaseHas('WorkflowAudits', ['Action' => 'Password reset by email code']);

        $this->post('/login', ['Email' => 'reset.me@example.test', 'Password' => 'Password123'])->assertSessionHasErrors('Email');
        $this->post('/login', ['Email' => 'reset.me@example.test', 'Password' => 'Brand-new-pass2'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
        $this->post('/logout');

        // The code is single-use.
        $this->post('/forgot-password', ['Email' => 'reset.me@example.test', 'VerificationId' => $id, 'VerificationCode' => $code,
            'NewPassword' => 'Third-pass-333', 'ConfirmPassword' => 'Third-pass-333'])->assertSessionHasErrors('VerificationCode');
    }

    public function test_sign_in_is_rate_limited(): void
    {
        for ($i = 0; $i < 30; $i++) {
            $this->post('/login', ['Email' => 'someone@example.test', 'Password' => 'Wrong-pass1'])->assertStatus(302);
        }
        $this->post('/login', ['Email' => 'someone@example.test', 'Password' => 'Wrong-pass1'])->assertStatus(429);
    }

    public function test_match_score_uses_50_25_15_10_weights_normalised_to_specified_criteria(): void
    {
        $job = $this->publishedJob(['Networking', 'Troubleshooting', 'Excel', 'Linux'], "Program: BSIT\nCertifications: CCNA; CompTIA A+", 4);
        $user = $this->makeUser('Student');
        $this->actingAs($user)->post('/portal/profile/career', ['Program' => 'BSIT']);
        $student = Student::where('user_id', $user->id)->sole();
        StudentSkill::create(['student_id' => $student->id, 'skill_id' => $this->skill('Networking')->id, 'proficiency_level' => 3, 'years_of_experience' => 2]);
        StudentSkill::create(['student_id' => $student->id, 'skill_id' => $this->skill('Excel')->id, 'proficiency_level' => 3, 'years_of_experience' => 1]);
        Certification::create(['student_id' => $student->id, 'name' => 'CCNA', 'issuing_authority' => 'Cisco', 'date_issued' => now()->subYear()]);
        Certification::create(['student_id' => $student->id, 'name' => 'CompTIA A+', 'issuing_authority' => 'CompTIA',
            'date_issued' => now()->subYears(4), 'expiry_date' => now()->subYear()]); // expired: not counted

        $m = app(MatchingEngine::class)->evaluateStudent($student->fresh(), $job->fresh());
        $values = array_column($m['components'], 'value', 'name');
        // Skills 2/4 of 50 = 25; program 25; certifications 1/2 of 15 = 7.5; experience 2/4 years of 10 = 5.
        $this->assertSame(['Required skills' => 25.0, 'Program' => 25.0, 'Certifications' => 7.5, 'Experience' => 5.0], $values);
        $this->assertSame(100, $m['specified_weight']);
        $this->assertSame(62.5, $m['score']);

        // Criteria a vacancy does not specify are left out and the score is normalised to the rest: 25 of 50 = 50%.
        $skillsOnly = $this->publishedJob(['Networking', 'Linux']);
        $m = app(MatchingEngine::class)->evaluateStudent($student->fresh(), $skillsOnly->fresh());
        $this->assertSame(50, $m['specified_weight']);
        $this->assertSame(50.0, $m['score']);
        $this->assertSame(['Networking'], $m['strengths']);
        $this->assertSame(['Linux'], $m['weaknesses']);
    }

    public function test_error_pages_use_the_jobmatch_design(): void
    {
        $this->get('/no-such-page')->assertNotFound()->assertSee('Page not found | WCC JobMatchAI', false)->assertSee('Return home');
        $this->actingAs($this->makeUser('Student'))->get('/staff')->assertForbidden()->assertSee('Your account does not have access to this page.');
        $html = view('errors.500')->render();
        $this->assertStringContainsString('We could not complete that request.', $html);
        $this->assertStringContainsString('/css/jobmatch-current.css', $html);
        $this->assertStringContainsString('JobMatchAI is being updated', view('errors.503')->render());
    }
}
