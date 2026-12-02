<?php

namespace App\Mail;

use App\Models\Application;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PermohonanDitolakZonMail extends Mailable
{
    use Queueable, SerializesModels;

    public Application $application;
    public string $pembetulanUrl;

    public function __construct(Application $application, ?string $pembetulanUrl = null)
    {
        $this->application   = $application;
        $this->pembetulanUrl = $pembetulanUrl ?: Application::correctionSignedUrl($application->id);
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Permohonan Dipulangkan untuk Pembetulan (Keputusan Akhir JAWI) - '
                . $this->application->reference_no,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.permohonan.ditolak-zon',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}