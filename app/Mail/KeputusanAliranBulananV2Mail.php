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

class KeputusanAliranBulananV2Mail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Surau $surau,
        public SurauKewanganV2TutupBulan $tutup,
        public string $bulan,
        public string $status,
        public ?string $catatan = null,
        public ?User $pengerusi = null
    ) {}

    public function envelope(): Envelope
    {
        $bulanFormatted = \Carbon\Carbon::createFromFormat('Y-m', $this->bulan)->locale('ms')->translatedFormat('F Y');
        $statusTeks = $this->status === 'DISAHKAN' ? 'DISAHKAN' : 'KUIRI / PERLU PEMBETULAN';

        return new Envelope(
            subject: "[PENGESAHAN KEWANGAN] Keputusan Laporan Aliran {$bulanFormatted}: {$statusTeks} — {$this->surau->nama_surau}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.kewangan_v2.keputusan_aliran_bulanan',
            with: [
                'namaSurau' => $this->surau->nama_surau,
                'bulan' => $this->bulan,
                'status' => $this->status,
                'catatan' => $this->catatan,
                'pengerusi' => $this->pengerusi,
                'tutup' => $this->tutup,
            ]
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
