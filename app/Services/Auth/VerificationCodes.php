<?php

namespace App\Services\Auth;

use App\Mail\VerificationCodeMail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Email one-time codes for registration and password reset. Same rules as the C# RegistrationVerification:
 *
 * - six random digits, stored only as HMAC-SHA256(id|email|code) with the application key;
 * - valid for 10 minutes, five attempts, one use;
 * - one new code per 60 seconds and at most five per hour for each email and purpose;
 * - a successful resend invalidates every earlier code, and only the newest code can be used;
 * - registration and reset codes are stored under different keys, so one can never be used for the other.
 */
class VerificationCodes
{
    public const RESET = 'reset';
    private const LIFETIME = 600;
    private const COOLDOWN = 60;
    private const HOURLY = 5;
    private const ATTEMPTS = 5;

    public static function decoyId(): string
    {
        return str_replace('-', '', (string) Str::uuid());
    }

    /** @throws CodeThrottledException|MailNotConfiguredException|\Throwable when the code could not be sent. */
    public function issue(string $email, ?string $purpose = null): string
    {
        $address = strtolower(trim($email));
        $key = $this->key($address, $purpose);
        $now = now()->getTimestamp();

        return DB::transaction(function () use ($address, $key, $now, $purpose) {
            DB::table('registration_codes')->where('issued', '<', $now - 86400)->delete();
            $recent = DB::table('registration_codes')->where('email', $key)->where('issued', '>', $now - 3600)
                ->selectRaw('COUNT(*) as n, COALESCE(MAX(issued),0) as latest, COALESCE(MIN(issued),0) as earliest')->first();
            $cooldown = (int) $recent->latest + self::COOLDOWN - $now;
            $hourly = (int) $recent->n >= self::HOURLY ? (int) $recent->earliest + 3600 - $now : 0;
            if (max($cooldown, $hourly) > 0) {
                throw new CodeThrottledException(max($cooldown, $hourly));
            }
            $this->ensureMailConfigured();

            $previous = DB::table('registration_codes')->where('email', $key)->get(['id', 'hash']);
            do {
                $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            } while ($previous->contains(fn ($p) => hash_equals($p->hash, $this->hash($p->id, $key, $code))));

            $id = self::decoyId();
            // Inserted as used; it becomes the only active code once the email has been sent.
            DB::table('registration_codes')->insert(['id' => $id, 'email' => $key, 'hash' => $this->hash($id, $key, $code),
                'issued' => $now, 'expires' => $now + self::LIFETIME, 'attempts' => 0, 'used' => true]);
            Mail::to($address)->send(new VerificationCodeMail($code, $purpose === self::RESET));
            DB::table('registration_codes')->where('email', $key)->update(['used' => true]);
            DB::table('registration_codes')->where('id', $id)->update(['used' => false]);

            return $id;
        });
    }

    public function consume(string $email, ?string $id, ?string $code, ?string $purpose = null): bool
    {
        if (! is_string($id) || ! preg_match('/^[0-9a-f]{32}$/', $id) || ! is_string($code) || ! preg_match('/^\d{6}$/', $code)) {
            return false;
        }
        $key = $this->key(strtolower(trim($email)), $purpose);

        return DB::transaction(function () use ($key, $id, $code) {
            $newest = DB::table('registration_codes')->where('email', $key)->where('used', false)
                ->orderByDesc('issued')->orderByDesc('id')->lockForUpdate()->first();
            if (! $newest || $newest->id !== $id || $newest->attempts >= self::ATTEMPTS || $newest->expires <= now()->getTimestamp()) {
                return false;
            }
            $valid = hash_equals($newest->hash, $this->hash($id, $key, $code));
            DB::table('registration_codes')->where('id', $id)->update(['attempts' => $newest->attempts + 1, 'used' => $valid]);
            if ($valid) {
                DB::table('registration_codes')->where('email', $key)->update(['used' => true]);
            }

            return $valid;
        });
    }

    public function recordAcknowledgement(string $userId): void
    {
        DB::table('privacy_acknowledgements')->updateOrInsert(['user_id' => $userId], ['version' => '2026-11-21', 'accepted_at' => now()]);
    }

    private function key(string $email, ?string $purpose): string
    {
        return $purpose === self::RESET ? 'reset:'.$email : $email;
    }

    private function hash(string $id, string $key, string $code): string
    {
        return hash_hmac('sha256', $id.'|'.$key.'|'.$code, (string) config('app.key'));
    }

    /** A "log" or "array" mailer never reaches anyone's inbox; outside local/testing that counts as not set up. */
    private function ensureMailConfigured(): void
    {
        $mailer = config('mail.default');
        if (in_array($mailer, ['log', 'array'], true) && ! app()->environment('local', 'testing') && ! config('jobmatch.allow_log_mail')) {
            throw new MailNotConfiguredException;
        }
    }
}
