<?php

namespace App\Mail;

use App\Models\Surau;
use App\Models\SurauKewanganPengesahan;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class KeputusanAliranBulananMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Surau $surau,
        public SurauKewanganPengesahan $pengesahan,
        public string $bulan,
        public string $status,
        public ?string $catatan = null,
        public ?User $pengerusi = null,
    ) {
    }

    public function envelope(): Envelope
    {
        $bulanFormat = \Carbon\Carbon::createFromFormat('Y-m', $this->bulan)->locale('ms')->translatedFormat('F Y');
        $statusTeks = $this->status === 'DISAHKAN' ? 'DISAHKAN' : 'KUIRI / PERLU PEMBETULAN';

        return new Envelope(
            subject: "[PENGESAHAN KEWANGAN] Keputusan Laporan Aliran Tunai ({$bulanFormat}): {$statusTeks} - {$this->surau->nama_surau}"
        );
    }

    public function content(): Content
    {
        $bulanFormat = \Carbon\Carbon::createFromFormat('Y-m', $this->bulan)->locale('ms')->translatedFormat('F Y');

        return new Content(
            view: 'emails.surau.keputusan_aliran_bulanan',
            with: [
                'namaSurau' => $this->surau->nama_surau,
                'bulanFormat' => $bulanFormat,
                'bulan' => $this->bulan,
                'status' => $this->status,
                'catatan' => $this->catatan,
                'namaPengerusi' => $this->pengerusi?->name ?? 'Pengerusi Surau',
                'urlKewangan' => route('surau.kewangan.index', ['tab' => 'aliran', 'bulan' => $this->bulan]),
            ]
        );
    }
}
