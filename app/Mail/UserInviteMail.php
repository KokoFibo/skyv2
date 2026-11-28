<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class UserInviteMail extends Mailable
{
    public function __construct(public User $user, public string $token, public string $invitedBy)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'You have been invited to '.config('company.name'));
    }

    public function content(): Content
    {
        $minutes = (int) config('auth.passwords.users.expire', 60);

        return new Content(view: 'emails.invite', with: [
            'name' => $this->user->name,
            'role' => $this->user->role === 'super_admin' ? 'Super Admin' : 'Admin',
            'invitedBy' => $this->invitedBy,
            'url' => route('password.reset', ['token' => $this->token, 'email' => $this->user->email, 'invite' => 1]),
            'expiresIn' => $minutes >= 120 ? round($minutes / 60).' hours' : $minutes.' minutes',
        ]);
    }
}
