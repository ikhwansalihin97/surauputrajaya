<?php

namespace App\Mail;

use App\Models\Application;
use App\Services\SuratPengesahanPendaftaranService;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class PermohonanDisahkanZonMail extends Mailable
{
    use Queueable, SerializesModels;

    public Application $application;
    public ?string $catatan;

    public function __construct(Application $application, ?string $catatan = null)
    {
        $this->application = $application;
        $this->catatan = $catatan;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: ($this->application->isRevision()
                    ? 'Kemaskini Maklumat Surau Telah Diluluskan - '
                    : 'Permohonan Pendaftaran Surau Telah Diluluskan - ')
                . $this->application->reference_no,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.permohonan.disahkan-zon',
        );
    }

    /**
     * Lampirkan Surat Pengesahan Pendaftaran Surau (PDF) bagi permohonan pendaftaran baharu.
     */
    public function attachments(): array
    {
        if (!$this->application->bolehCetakSuratPendaftaran()) {
            return [];
        }

        try {
            $servis = app(SuratPengesahanPendaftaranService::class);
            $pdfBytes = $servis->pdf($this->application)->output();
            $namaFail = $servis->namaFail($this->application);

            return [
                Attachment::fromData(fn () => $pdfBytes, $namaFail)
                    ->withMime('application/pdf'),
            ];
        } catch (\Throwable $e) {
            Log::error('Gagal melampirkan Surat Pengesahan Pendaftaran PDF: ' . $e->getMessage());

            return [];
        }
    }
}
