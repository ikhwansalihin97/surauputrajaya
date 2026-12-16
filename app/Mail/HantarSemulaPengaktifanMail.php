<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class HantarSemulaPengaktifanMail extends Mailable
{
    use Queueable, SerializesModels;

    public User $user;
    public string $activationUrl;
    public string $tarikhTamat;

    public function __construct(User $user, string $activationUrl)
    {
        $this->user = $user;
        $this->activationUrl = $activationUrl;
        $this->tarikhTamat = ($user->activation_token_expires_at ?? now()->addDays(User::ACTIVATION_TOKEN_TTL_DAYS))
            ->translatedFormat('j F Y, g:i A');
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Pautan Pengaktifan Akaun Baharu - Sistem Pengurusan Surau Jumaat dan Surau Komuniti JAWI Putrajaya',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.auth.hantar-semula-pengaktifan',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
