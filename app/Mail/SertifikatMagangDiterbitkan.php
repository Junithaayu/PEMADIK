<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SertifikatMagangDiterbitkan extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $namaPeserta,
        public string $nomorSertifikat,
        public string $tanggalTerbit,
        public string $urlSuratPenerimaan,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Sertifikat Magang Telah Diterbitkan',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.sertifikat-magang-diterbitkan',
            with: [
                'namaPeserta' => $this->namaPeserta,
                'nomorSertifikat' => $this->nomorSertifikat,
                'tanggalTerbit' => $this->tanggalTerbit,
                'urlSuratPenerimaan' => $this->urlSuratPenerimaan,
            ],
        );
    }
}
