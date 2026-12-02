<?php

namespace App\Mail;

use App\Models\Application;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PembetulanDihantarJawiMail extends Mailable
{
    use Queueable, SerializesModels;

    public Application $application;
    public string $returnStage;

    public function __construct(Application $application, string $returnStage = 'JAWI')
    {
        $this->application = $application;
        $this->returnStage = $returnStage;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'HANTAR SEMULA (PEMBETULAN JAWI): Permohonan ' . $this->application->reference_no,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.permohonan.pembetulan-jawi',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
