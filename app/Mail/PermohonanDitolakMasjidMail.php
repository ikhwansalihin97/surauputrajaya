<?php

namespace App\Mail;

use App\Models\Application;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PermohonanDitolakMasjidMail extends Mailable
{
    use Queueable, SerializesModels;

    public Application $application;
    public string $pembetulanUrl;

    /**
     * Create a new message instance.
     */
    public function __construct(Application $application, ?string $pembetulanUrl = null)
    {
        $this->application   = $application;
        $this->pembetulanUrl = $pembetulanUrl ?: Application::correctionSignedUrl($application->id);
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Permohonan Dipulangkan untuk Pembetulan - '
                . $this->application->reference_no,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.permohonan.ditolak-masjid',
        );
    }

    /**
     * Get the attachments for the message.
     */
    public function attachments(): array
    {
        return [];
    }
}