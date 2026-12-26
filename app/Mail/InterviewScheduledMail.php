<?php

namespace App\Mail;

use App\Models\JadwalWawancara;
use App\Models\Lamaran;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class InterviewScheduledMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $namaPelamar;
    public string $posisi;
    public string $refNo;
    public string $tanggalFormatted;
    public string $waktuFormatted;

    /**
     * @param  'baru'|'jadwal_ulang'|'tolak_jadwal_ulang'  $mode
     */
    public function __construct(
        public Lamaran $lamaran,
        public JadwalWawancara $jadwal,
        public string $mode = 'baru',
        public ?string $catatanHrd = null,
    ) {
        $this->lamaran->loadMissing(['pelamar', 'lowongan']);
        $this->namaPelamar = $this->lamaran->pelamar->nama_lengkap ?? 'Kandidat';
        $this->posisi = $this->lamaran->lowongan->judul_lowongan
            ?? $this->lamaran->lowongan->posisi
            ?? 'Posisi yang Dilamar';
        $this->refNo = '#' . str_pad((string) $this->lamaran->id_lamaran, 4, '0', STR_PAD_LEFT);

        try {
            $dt = Carbon::parse($this->jadwal->tanggal_wawancara)->locale('id');
            $this->tanggalFormatted = $dt->translatedFormat('l, d F Y');
            $this->waktuFormatted = $dt->format('H:i') . ' WIB';
        } catch (\Throwable $e) {
            $this->tanggalFormatted = (string) $this->jadwal->tanggal_wawancara;
            $this->waktuFormatted = '-';
        }
    }

    public function envelope(): Envelope
    {
        $subject = match ($this->mode) {
            'jadwal_ulang'       => "Pembaruan Jadwal Wawancara ({$this->posisi}) - BlitzHire",
            'tolak_jadwal_ulang' => "Informasi Pengajuan Jadwal Ulang ({$this->posisi}) - BlitzHire",
            default              => "Undangan Jadwal Wawancara ({$this->posisi}) - BlitzHire",
        };

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.interview-scheduled');
    }
}
