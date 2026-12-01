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

class KeputusanAuditPenyataTahunanV2Mail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Surau $surau,
        public SurauKewanganV2PenyataTahunan $penyata,
        public int $tahun,
        public int $pemeriksaNo, // 1 atau 2
        public string $status, // 'DIPERAKUKAN' atau 'KUIRI'
        public bool $lengkapKeduaDua, // sama ada kedua-dua telah sahkan
        public ?string $catatan = null,
        public ?User $pemeriksaUser = null
    ) {}

    public function envelope(): Envelope
    {
        if ($this->status === 'KUIRI') {
            $tajuk = "[AUDIT KEWANGAN] Kuiri Audit Penyata Tahunan {$this->tahun} oleh Pemeriksa Kira-Kira {$this->pemeriksaNo} — {$this->surau->nama_surau}";
        } elseif ($this->lengkapKeduaDua) {
            $tajuk = "[AUDIT SELESAI] Penyata Kewangan Tahunan {$this->tahun} Telah Lengkap Diperakukan oleh Kedua-dua Pemeriksa Kira-Kira — {$this->surau->nama_surau}";
        } else {
            $tajuk = "[AUDIT KEWANGAN] Perakuan Penyata Tahunan {$this->tahun} oleh Pemeriksa Kira-Kira {$this->pemeriksaNo} — {$this->surau->nama_surau}";
        }

        return new Envelope(
            subject: $tajuk,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.kewangan_v2.keputusan_audit_tahunan',
            with: [
                'namaSurau' => $this->surau->nama_surau,
                'tahun' => $this->tahun,
                'pemeriksaNo' => $this->pemeriksaNo,
                'status' => $this->status,
                'lengkapKeduaDua' => $this->lengkapKeduaDua,
                'catatan' => $this->catatan,
                'pemeriksaUser' => $this->pemeriksaUser,
                'penyata' => $this->penyata,
            ]
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
