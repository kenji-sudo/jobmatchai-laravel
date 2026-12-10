<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\WorkflowAudit;
use App\Rules\PersonName;
use App\Services\Auth\CodeThrottledException;
use App\Services\Auth\CSharpPasswordHasher;
use App\Services\Auth\MailNotConfiguredException;
use App\Services\Auth\VerificationCodes;
use App\Services\Profiles\StudentProfiles;
use App\Support\AcademicPrograms;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Sign-in, email-verified registration and password reset (port of the C# AccountController + AuthController). */
class AccountController extends Controller
{
    public function __construct(private readonly VerificationCodes $codes, private readonly CSharpPasswordHasher $passwords) {}

    public function login()
    {
        return Auth::check() ? redirect('/dashboard') : view('account.login');
    }

    public function authenticate(Request $request)
    {
        $data = $request->validate(['Email' => ['required', 'email'], 'Password' => ['required', 'string']]);
        $user = User::where('email', strtolower(trim($data['Email'])))->first();
        if (! $user || ! $this->passwords->verify($data['Password'], $user->password_hash)) {
            return back()->withInput($request->only('Email'))->withErrors(['Email' => 'Unable to sign in. Check your email and password, or contact the Placement Office.']);
        }
        if (! $user->is_active) {
            return back()->withInput($request->only('Email'))->withErrors(['Email' => 'Your account has been deactivated.']);
        }
        Auth::login($user);
        $request->session()->regenerate();
        $back = (string) $request->input('ReturnUrl');
        $local = str_starts_with($back, '/') && ! str_starts_with($back, '//') && ! str_starts_with($back, '/\\') && ! str_starts_with(strtolower($back), '/login');

        return redirect($local ? $back : '/dashboard');
    }

    public function register()
    {
        return Auth::check() ? redirect('/dashboard') : view('account.register');
    }

    /** Sends the six-digit code. Answers JSON for the registration script, or re-renders the form without it. */
    public function registrationCode(Request $request)
    {
        $email = strtolower(trim((string) $request->input('email')));
        $json = $request->boolean('json');
        $fail = function (string $message, int $status = 400, array $extra = []) use ($json, $request) {
            if ($json) {
                return response()->json(['message' => $message] + $extra, $status);
            }

            return back()->withInput($request->except('Password', 'ConfirmPassword'))->withErrors(['Email' => $message]);
        };
        if (! $request->boolean('privacyAccepted') || $email === '' || strlen($email) > 255 || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $fail('Enter a valid email and acknowledge the privacy notice.');
        }
        if (User::whereRaw('lower(email) = ?', [$email])->exists()) {
            return $fail('This email already has an account. Sign in or use Forgot password instead.', 409, ['code' => 'email_already_registered']);
        }
        try {
            $id = $this->codes->issue($email);
        } catch (CodeThrottledException $e) {
            return $fail("No new code was sent. Please wait {$e->retryAfter} seconds before requesting another code.", 429);
        } catch (MailNotConfiguredException) {
            return $fail('Verification email is not set up. Ask the JobMatchAI administrator to configure the email sender.', 503);
        } catch (\Throwable $e) {
            Log::warning('Registration code email failed', ['error' => $e->getMessage()]);

            return $fail('The mail server could not send the verification code. Ask the JobMatchAI administrator to check the sender settings and connection.', 503);
        }
        if ($json) {
            return response()->json(['verificationId' => $id]);
        }

        return back()->withInput(array_merge($request->except('Password', 'ConfirmPassword'), ['Email' => $email, 'VerificationId' => $id]))
            ->with('CodeSentNow', true);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'Role' => ['required', Rule::in(['1', '2', '3', 'Student', 'Alumni', 'Employer'])],
            'FirstName' => ['required', 'string', 'max:100', new PersonName],
            'MiddleName' => ['nullable', 'string', 'max:100', new PersonName],
            'LastName' => ['required', 'string', 'max:100', new PersonName],
            'Email' => ['required', 'email', 'max:255'],
            'Password' => ['required', 'string', 'min:8', 'max:100'],
            'ConfirmPassword' => ['required', 'same:Password'],
            'PrivacyAccepted' => ['accepted'],
            'VerificationId' => ['required', 'string'],
            'VerificationCode' => ['required', 'regex:/^[0-9]{6}$/'],
            'Program' => ['nullable', 'string', 'max:100'],
        ], [
            'PrivacyAccepted.accepted' => 'Read and acknowledge the privacy notice.',
            'VerificationCode.regex' => 'Enter the six-digit email code.',
            'VerificationId.required' => 'Request a verification code first.',
            'ConfirmPassword.same' => "The passwords don't match.",
        ], ['FirstName' => 'First name', 'MiddleName' => 'Middle name', 'LastName' => 'Last name']);
        $role = ['1' => User::STUDENT, '2' => User::ALUMNI, '3' => User::EMPLOYER][$data['Role']] ?? $data['Role'];
        $email = strtolower(trim($data['Email']));
        $keep = $request->except('Password', 'ConfirmPassword', 'VerificationCode');
        if (User::whereRaw('lower(email) = ?', [$email])->exists()) {
            return back()->withInput($keep)->withErrors(['Email' => 'This email already has an account. Sign in or reset your password.']);
        }
        if (! $this->codes->consume($email, $data['VerificationId'], $data['VerificationCode'])) {
            return back()->withInput($keep)->withErrors(['VerificationCode' => 'Registration could not be completed. Check the code and details, or request a new code if it expired or was already used.']);
        }
        $user = DB::transaction(function () use ($data, $role, $email) {
            $user = User::create([
                'first_name' => trim($data['FirstName']), 'middle_name' => ($m = trim((string) ($data['MiddleName'] ?? ''))) === '' ? null : $m,
                'last_name' => trim($data['LastName']), 'email' => $email, 'password_hash' => $this->passwords->hash($data['Password']),
                'role' => $role, 'is_active' => true, 'created_at' => now(),
            ]);
            $this->codes->recordAcknowledgement($user->id);
            if ($role === User::STUDENT && AcademicPrograms::knownCode($data['Program'] ?? null)) {
                app(StudentProfiles::class)->ensure($user, $data['Program']);
            }

            return $user;
        });
        Auth::login($user);
        $request->session()->regenerate();
        // Panel revision: right after a verified registration, employers set up their company profile.
        if ($role === User::EMPLOYER) {
            return redirect('/portal/company')->with('Success', 'Email verified and account created. Set up your company profile to start posting vacancies.');
        }

        return redirect('/portal/profile-photo');
    }

    public function forgotPassword()
    {
        return view('account.forgot-password');
    }

    /** Same answer whether or not the email has an account, so the form cannot reveal who is registered. */
    public function resetCode(Request $request)
    {
        $email = strtolower(trim((string) $request->input('email')));
        if ($email === '' || strlen($email) > 255 || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return back()->withErrors(['email' => 'Enter the email address you use to sign in.']);
        }
        $user = $this->resettable($email);
        $id = VerificationCodes::decoyId();
        if ($user) {
            try {
                $id = $this->codes->issue($email, VerificationCodes::RESET);
            } catch (CodeThrottledException $e) {
                return back()->withInput(['email' => $email, 'VerificationId' => $request->input('verificationId')])
                    ->withErrors(['email' => "No new code was sent. Please wait {$e->retryAfter} seconds before requesting another code."]);
            } catch (\Throwable $e) {
                Log::warning('Password reset email failed', ['error' => $e->getMessage()]);

                return back()->withInput(['email' => $email])->withErrors(['email' => 'Unable to send a code right now. Try again shortly. If it keeps failing, contact the Placement Office.']);
            }
        }

        return redirect('/forgot-password')->withInput(['email' => $email, 'VerificationId' => $id])->with('CodeSentNow', true);
    }

    public function resetPassword(Request $request)
    {
        $data = $request->validate([
            'Email' => ['required', 'email', 'max:255'],
            'VerificationId' => ['required'],
            'VerificationCode' => ['required', 'regex:/^\d{6}$/'],
            'NewPassword' => ['required', 'string', 'min:8', 'max:100'],
            'ConfirmPassword' => ['same:NewPassword'],
        ], ['VerificationId.required' => 'Request a code first.', 'VerificationCode.required' => 'Enter the six-digit code from your email.',
            'VerificationCode.regex' => 'The code has six digits.', 'NewPassword.min' => 'Use at least 8 characters.', 'ConfirmPassword.same' => "The passwords don't match."]);
        $email = strtolower(trim($data['Email']));
        $invalid = fn () => back()->withInput(['email' => $email, 'VerificationId' => $data['VerificationId']])
            ->withErrors(['VerificationCode' => 'The code is invalid, expired, or already used. Request a new code.']);
        if (! $this->codes->consume($email, $data['VerificationId'], $data['VerificationCode'], VerificationCodes::RESET)) {
            return $invalid();
        }
        $user = $this->resettable($email);
        if (! $user) {
            return $invalid();
        }
        DB::transaction(function () use ($user, $data) {
            $user->update(['password_hash' => $this->passwords->hash($data['NewPassword']), 'updated_at' => now()]);
            DB::table('refresh_tokens')->where('user_id', $user->id)->whereNull('revoked_at')->update(['revoked_at' => now()]);
            DB::table('sessions')->where('user_id', $user->id)->delete();
            WorkflowAudit::record($user->id, 'Password reset by email code', $user->id);
        });

        return redirect('/login')->with('Success', 'Your password was changed. Sign in with your new password. Any other devices were signed out.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    /** Staff passwords are not reset by email; an administrator resets them. */
    private function resettable(string $email): ?User
    {
        return User::whereRaw('lower(email) = ?', [$email])->where('is_active', true)->whereIn('role', User::SELF_SERVICE_ROLES)->first();
    }
}
