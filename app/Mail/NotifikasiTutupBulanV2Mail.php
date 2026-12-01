<?php

namespace App\Mail;

use App\Models\Surau;
use App\Models\SurauKewanganV2TutupBulan;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class NotifikasiTutupBulanV2Mail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Surau $surau,
        public SurauKewanganV2TutupBulan $tutup,
        public string $bulan,
        public ?User $bendahari = null
    ) {}

    public function envelope(): Envelope
    {
        $bulanFormatted = \Carbon\Carbon::createFromFormat('Y-m', $this->bulan)->locale('ms')->translatedFormat('F Y');

        return new Envelope(
            subject: "Tindakan Pengesahan Diperlukan: Tutup Akaun & Laporan Aliran {$bulanFormatted} — {$this->surau->nama_surau}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.kewangan_v2.notifikasi_tutup_bulan',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
