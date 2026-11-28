<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class PasswordResetMail extends Mailable
{
    public function __construct(public User $user, public string $token)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Reset your '.config('company.name').' password');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.password-reset', with: [
            'name' => $this->user->name,
            'url' => route('password.reset', ['token' => $this->token, 'email' => $this->user->email]),
            'expiresIn' => $this->humanExpiry(),
        ]);
    }

    private function humanExpiry(): string
    {
        $minutes = (int) config('auth.passwords.users.expire', 60);

        return $minutes >= 120 ? round($minutes / 60).' hours' : $minutes.' minutes';
    }
}
