<?php

namespace App\Mail;

use App\Models\Surau;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class LantikanAkaunKewanganMail extends Mailable
{
    use Queueable, SerializesModels;

    public Surau $surau;
    public User $user;
    public string $jawatan;
    public ?string $activationUrl;

    public function __construct(
        Surau $surau,
        User $user,
        string $jawatan,
        ?string $activationToken = null
    ) {
        $this->surau = $surau;
        $this->user = $user;
        $this->jawatan = $jawatan;
        $this->activationUrl = $activationToken ? route('account.activate', ['token' => $activationToken]) : null;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Notifikasi Pelantikan {$this->jawatan} & Pengaktifan Akaun - {$this->surau->nama_surau}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.auth.pengaktifan-kewangan',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
