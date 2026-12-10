<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** The registration / password-reset code email, same wording and design as the C# system. */
class VerificationCodeMail extends Mailable
{
    use Queueable;

    public function __construct(public readonly string $code, public readonly bool $reset = false) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->reset ? 'Reset your JobMatchAI password' : 'Your JobMatchAI verification code');
    }

    public function content(): Content
    {
        $text = $this->reset
            ? "Your JobMatchAI password reset code is {$this->code}. It expires in 10 minutes and can be used once. Do not share this code; JobMatchAI staff will never ask for it. If you did not request a reset, ignore this email and your password stays the same."
            : "Your JobMatchAI registration code is {$this->code}. It expires in 10 minutes and can be used once. Do not share this code. If you did not request it, ignore this email.";

        return new Content(
            view: 'mail.verification-code',
            text: 'mail.verification-code-text',
            with: ['title' => $this->reset ? 'Reset your password' : 'Verify your email', 'code' => $this->code, 'plain' => $text],
        );
    }
}
