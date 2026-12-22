<?php

namespace App\Mail;

use App\Models\Surau;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * E-mel peringatan daripada Pentadbir JAWI kepada Pentadbir Surau untuk
 * melengkapkan atau mengesahkan profil surau di sistem.
 */
class PeringatanLengkapProfilSurauMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Surau $surau,
        public User $user,
        public string $pautanMaklumat,
    ) {
    }

    public function envelope(): Envelope
    {
        $tajuk = $this->surau->isSediaAda()
            ? 'Peringatan Pelengkapan Profil Surau - ' . $this->surau->nama_surau
            : 'Peringatan Pengesahan Profil Surau - ' . $this->surau->nama_surau;

        return new Envelope(subject: $tajuk);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.surau.peringatan-lengkap-profil');
    }
}
