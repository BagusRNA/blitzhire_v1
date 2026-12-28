<?php

namespace App\Mail;

use App\Models\Lamaran;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ScreeningResultMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $namaPelamar;
    public string $posisi;
    public string $refNo;
    public bool $isInternship;

    public function __construct(
        public Lamaran $lamaran,
        public bool $passed,
        public bool $skipInterview = false,
        public ?string $catatan = null,
        protected ?string $rejectionPdfBytes = null,
        protected ?string $rejectionFileName = null,
    ) {
        $this->lamaran->loadMissing(['pelamar', 'lowongan']);
        $this->namaPelamar = $this->lamaran->pelamar->nama_lengkap ?? 'Kandidat';
        $this->posisi = $this->lamaran->lowongan->judul_lowongan
            ?? $this->lamaran->lowongan->posisi
            ?? 'Posisi yang Dilamar';
        $this->refNo = '#' . str_pad((string) $this->lamaran->id_lamaran, 4, '0', STR_PAD_LEFT);
        $this->isInternship = (bool) $this->lamaran->lowongan?->isInternship();
    }

    public function envelope(): Envelope
    {
        $subject = $this->passed
            ? "Selamat! Anda Lolos Tahap Screening ({$this->posisi}) - BlitzHire"
            : "Update Hasil Tahap Screening ({$this->posisi}) - BlitzHire";

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.screening-result');
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        if ($this->passed || !$this->rejectionPdfBytes) {
            return [];
        }

        $fileName = $this->rejectionFileName
            ?: 'Surat_Pemberitahuan_Hasil_Screening_' . str_pad((string) $this->lamaran->id_lamaran, 4, '0', STR_PAD_LEFT) . '.pdf';

        return [
            Attachment::fromData(fn () => $this->rejectionPdfBytes, $fileName)
                ->withMime('application/pdf'),
        ];
    }
}
