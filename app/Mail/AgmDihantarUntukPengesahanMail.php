<?php

namespace App\Mail;

use App\Models\SurauAgmMesyuarat;
use App\Models\SurauAgmPengesahan;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Pemakluman kepada Pentadbir JAWI apabila Surau menghantar Keputusan Mesyuarat AGM untuk disahkan.
 */
class AgmDihantarUntukPengesahanMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public SurauAgmMesyuarat $mesyuarat,
        public SurauAgmPengesahan $pusingan,
    ) {
    }

    public function envelope(): Envelope
    {
        $surau = $this->mesyuarat->sesi->surau->nama_surau;
        $jenis = $this->pusingan->pusingan > 1 ? 'Penyerahan Semula' : 'Penyerahan Baharu';

        if ($this->mesyuarat->isBawaKeHadapan()) {
            return new Envelope(
                subject: "[PENGESAHAN AJK SEDIA ADA] {$jenis} Rekod AJK Penggal Semasa: {$surau} (Sesi {$this->mesyuarat->sesi->label})"
            );
        }

        return new Envelope(
            subject: "[PENGESAHAN AGM] {$jenis} Keputusan Mesyuarat: {$surau} (Bil. {$this->mesyuarat->bilangan}/{$this->mesyuarat->tahun})"
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.jawi.pengesahan-agm-baharu',
            with: [
                'url' => route('admin.jawi.agm.show', $this->mesyuarat),
            ]
        );
    }
}
