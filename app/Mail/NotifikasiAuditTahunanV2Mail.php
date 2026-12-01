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

class NotifikasiAuditTahunanV2Mail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Surau $surau,
        public SurauKewanganV2PenyataTahunan $penyata,
        public int $tahun,
        public ?User $bendahari = null
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Tindakan Pengesahan & Audit AGM Bil. 2: Penyata Kewangan Tahunan {$this->tahun} — {$this->surau->nama_surau}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.kewangan_v2.notifikasi_audit_tahunan',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
