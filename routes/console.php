<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

// Administrators can only be created from the server console, never via public registration.
Artisan::command('jobmatch:create-admin {email} {name}', function (string $email, string $name) {
    $password = $this->secret('Password (min 12 chars, letters and numbers)');
    $v = Validator::make(['email' => $email, 'password' => $password], [
        'email' => ['required', 'email', 'unique:users,email'],
        'password' => ['required', Password::min(12)->letters()->numbers()],
    ]);
    if ($v->fails()) {
        foreach ($v->errors()->all() as $error) {
            $this->error($error);
        }

        return 1;
    }
    $admin = User::create([
        'name' => $name, 'email' => strtolower($email), 'password' => $password, 'role' => UserRole::Admin,
        'privacy_consent_given' => true, 'privacy_consent_at' => now(), 'is_active' => true,
    ]);
    $admin->forceFill(['email_verified_at' => now()])->save();
    $this->info("Administrator {$email} created.");
})->purpose('Create a JobMatchAI administrator account');

Artisan::command('jobmatch:reprocess-resumes', function () {
    $count = 0;
    \App\Models\Resume::query()->each(function ($resume) use (&$count) {
        \App\Jobs\ProcessResume::dispatch($resume);
        $count++;
    });
    $this->info("Queued {$count} resumes for re-processing.");
})->purpose('Re-run extraction, masking, skill mapping and embeddings (e.g. after ontology changes)');

// Deployment bootstrap: creates the first Career Center administrator from environment variables
// (ADMIN_EMAIL, ADMIN_NAME, ADMIN_PASSWORD) when that account does not exist yet. Never changes an existing account.
Artisan::command('jobmatch:ensure-admin', function () {
    $email = strtolower(trim((string) getenv('ADMIN_EMAIL')));
    $password = (string) getenv('ADMIN_PASSWORD');
    if ($email === '' || $password === '') {
        return 0;
    }
    if (User::where('email', $email)->exists()) {
        $this->info("Administrator {$email} already exists; nothing changed. You can remove ADMIN_PASSWORD from the app settings.");

        return 0;
    }
    $v = Validator::make(['email' => $email, 'password' => $password], [
        'email' => ['required', 'email'],
        'password' => ['required', Password::min(12)->letters()->numbers()],
    ]);
    if ($v->fails()) {
        foreach ($v->errors()->all() as $error) {
            $this->error('ADMIN bootstrap skipped: '.$error);
        }

        return 0;
    }
    $admin = User::create([
        'name' => trim((string) getenv('ADMIN_NAME')) ?: 'Career Center', 'email' => $email, 'password' => $password, 'role' => UserRole::Admin,
        'privacy_consent_given' => true, 'privacy_consent_at' => now(), 'is_active' => true,
    ]);
    $admin->forceFill(['email_verified_at' => now()])->save();
    $this->info("Administrator {$email} created.");
})->purpose('Create the first administrator from ADMIN_EMAIL / ADMIN_NAME / ADMIN_PASSWORD (deployment)');
