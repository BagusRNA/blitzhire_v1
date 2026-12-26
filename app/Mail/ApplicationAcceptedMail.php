<?php

namespace App\Mail;

use App\Models\Lamaran;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ApplicationAcceptedMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $namaPelamar;
    public string $posisi;
    public string $departemen;
    public string $refNo;
    public string $tanggalKeputusan;
    public string $dashboardUrl;

    public function __construct(
        public Lamaran $lamaran,
        public bool $isSkUpdate = false,
        protected ?string $skFilePath = null,
        protected ?string $skPdfBytes = null,
        protected ?string $skFileName = null,
    ) {
        $this->lamaran->loadMissing(['pelamar', 'lowongan']);
        $this->namaPelamar = $this->lamaran->pelamar->nama_lengkap ?? 'Kandidat';
        $this->posisi = $this->lamaran->lowongan->judul_lowongan
            ?? $this->lamaran->lowongan->posisi
            ?? 'Posisi yang Dilamar';
        $this->departemen = $this->lamaran->lowongan->departemen ?? '-';
        $this->refNo = '#' . str_pad((string) $this->lamaran->id_lamaran, 4, '0', STR_PAD_LEFT);
        $this->tanggalKeputusan = Carbon::parse($this->lamaran->updated_at ?? now())
            ->locale('id')
            ->translatedFormat('d F Y');
        $this->dashboardUrl = url('/pelamar/dashboard');
    }

    public function envelope(): Envelope
    {
        $subject = $this->isSkUpdate
            ? "Surat Keputusan (SK) Resmi Tersedia ({$this->posisi}) - BlitzHire"
            : "Selamat! Anda Resmi Diterima ({$this->posisi}) - BlitzHire";

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.application-accepted');
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        $fileName = $this->skFileName
            ?: 'Surat_Keputusan_Penerimaan_' . str_pad((string) $this->lamaran->id_lamaran, 4, '0', STR_PAD_LEFT) . '.pdf';

        if ($this->skFilePath && is_file($this->skFilePath)) {
            return [
                Attachment::fromPath($this->skFilePath)
                    ->as($fileName)
                    ->withMime('application/pdf'),
            ];
        }

        if ($this->skPdfBytes !== null && $this->skPdfBytes !== '') {
            return [
                Attachment::fromData(fn () => $this->skPdfBytes, $fileName)
                    ->withMime('application/pdf'),
            ];
        }

        return [];
    }
}
