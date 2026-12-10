<?php

namespace App\Http\Controllers\Auth;

use App\Enums\SeekerType;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Rules\CompanyName;
use App\Rules\PersonName;
use Illuminate\Auth\Events\Registered;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

/** Thesis Process 1.0: registration, authentication and RA 10173 consent. */
class AuthController extends Controller
{
    public function showRegister()
    {
        return view('auth.register', ['programs' => config('programs')]);
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            // Public registration can never create an administrator.
            'role' => ['required', Rule::in([UserRole::JobSeeker->value, UserRole::Employer->value])],
            'name' => ['required', 'string', 'max:120', new PersonName],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'company_name' => ['required_if:role,employer', 'nullable', 'string', 'max:150', new CompanyName],
            'seeker_type' => ['required_if:role,job_seeker', 'nullable', new Enum(SeekerType::class)],
            'academic_program' => ['required_if:role,job_seeker', 'nullable', 'string', 'max:150'],
            'privacy_consent' => ['accepted'],
        ], ['privacy_consent.accepted' => 'You must consent to the processing of your personal data (RA 10173) to create an account.'],
            ['name' => 'full name', 'company_name' => 'company name']);

        $user = DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => Str::lower($data['email']),
                'password' => $data['password'],
                'role' => $data['role'],
                'company_name' => $data['role'] === UserRole::Employer->value ? $data['company_name'] : null,
            ]);
            $user->recordConsent();

            if ($user->role === UserRole::JobSeeker) {
                $user->profile()->create([
                    'seeker_type' => $data['seeker_type'],
                    'full_name' => $data['name'],
                    'academic_program' => $data['academic_program'],
                ]);
            }

            return $user;
        });

        event(new Registered($user)); // sends the verification email
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('verification.notice')->with('status', 'Account created. Your privacy consent was recorded on '.$user->privacy_consent_at->format('M d, Y g:i A').'. Check your email to verify your address.');
    }

    public function verifyNotice(Request $request)
    {
        return $request->user()->hasVerifiedEmail() ? redirect()->route('dashboard') : view('auth.verify');
    }

    /** Panel revision: right after verification, employers go straight to company profile setup. */
    public function verify(EmailVerificationRequest $request)
    {
        $request->fulfill();
        $user = $request->user();

        return match ($user->role) {
            UserRole::Employer => redirect()->route('employer.company')->with('status', 'Email verified! Set up your company profile to start posting vacancies.'),
            UserRole::JobSeeker => redirect()->route('seeker.profile')->with('status', 'Email verified! Complete your profile, then upload your resume.'),
            default => redirect()->route('dashboard'),
        };
    }

    public function resendVerification(Request $request)
    {
        $request->user()->sendEmailVerificationNotification();

        return back()->with('status', 'A new verification link has been sent to '.$request->user()->email.'.');
    }

    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate(['email' => ['required', 'email'], 'password' => ['required']]);
        $key = 'login:'.Str::lower($credentials['email']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['email' => 'Too many attempts. Try again in '.RateLimiter::availableIn($key).' seconds.']);
        }

        if (! Auth::attempt([...$credentials, 'is_active' => true], $request->boolean('remember'))) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['email' => 'These credentials do not match an active account.']);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
