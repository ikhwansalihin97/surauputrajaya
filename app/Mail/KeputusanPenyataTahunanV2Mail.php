<?php

namespace App\Mail;

use App\Models\Surau;
use App\Models\SurauKewanganV2PenyataTahunan;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class KeputusanPenyataTahunanV2Mail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Surau $surau,
        public SurauKewanganV2PenyataTahunan $penyata,
        public int $tahun,
        public string $status, // 'DISAHKAN' atau 'KUIRI'
        public ?string $catatan = null,
        public ?User $pengerusi = null
    ) {}

    public function envelope(): Envelope
    {
        $statusTeks = $this->status === 'DISAHKAN' 
            ? 'DISAHKAN UNTUK AUDIT' 
            : 'KUIRI / PERLU PEMBETULAN';

        return new Envelope(
            subject: "[PENGESAHAN AGM BIL. 2] Penyata Kewangan Tahunan {$this->tahun}: {$statusTeks} — {$this->surau->nama_surau}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.kewangan_v2.keputusan_penyata_tahunan',
            with: [
                'namaSurau' => $this->surau->nama_surau,
                'tahun' => $this->tahun,
                'status' => $this->status,
                'catatan' => $this->catatan,
                'pengerusi' => $this->pengerusi,
                'penyata' => $this->penyata,
            ]
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
