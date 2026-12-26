<?php

namespace App\Services;

use App\Mail\ApplicationAcceptedMail;
use App\Mail\InterviewResultMail;
use App\Mail\InterviewScheduledMail;
use App\Mail\ScreeningResultMail;
use App\Models\JadwalWawancara;
use App\Models\Lamaran;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class ApplicationNotificationService
{
    public function sendScreeningResult(
        Lamaran $lamaran,
        bool $passed,
        bool $skipInterview = false,
        ?string $catatan = null,
    ): bool {
        $email = $this->resolveRecipientEmail($lamaran);
        if (!$email) {
            return false;
        }

        $rejectionPdfBytes = null;
        $rejectionFileName = null;
        if (!$passed) {
            try {
                $rejectionPdfBytes = app(SuratKeputusanPdfGenerator::class)->generateRejection($lamaran, 'Screening', $catatan);
                $rejectionFileName = 'Surat_Pemberitahuan_Hasil_Screening_' . str_pad((string) $lamaran->id_lamaran, 4, '0', STR_PAD_LEFT) . '.pdf';
            } catch (\Throwable $e) {
                Log::error('Gagal membuat PDF Surat Penolakan Screening', [
                    'id_lamaran' => $lamaran->id_lamaran,
                    'error'      => $e->getMessage(),
                ]);
            }
        }

        return $this->safeSend(
            $email,
            new ScreeningResultMail($lamaran, $passed, $skipInterview, $catatan, $rejectionPdfBytes, $rejectionFileName),
            'screening_result',
            $lamaran->id_lamaran
        );
    }

    /**
     * @param  'baru'|'jadwal_ulang'|'tolak_jadwal_ulang'  $mode
     */
    public function sendInterviewScheduled(
        Lamaran $lamaran,
        JadwalWawancara $jadwal,
        string $mode = 'baru',
        ?string $catatanHrd = null,
    ): bool {
        $email = $this->resolveRecipientEmail($lamaran);
        if (!$email) {
            return false;
        }

        return $this->safeSend(
            $email,
            new InterviewScheduledMail($lamaran, $jadwal, $mode, $catatanHrd),
            "interview_scheduled_{$mode}",
            $lamaran->id_lamaran
        );
    }

    public function sendInterviewResult(
        Lamaran $lamaran,
        bool $passed,
        ?string $catatan = null,
    ): bool {
        $email = $this->resolveRecipientEmail($lamaran);
        if (!$email) {
            return false;
        }

        $rejectionPdfBytes = null;
        $rejectionFileName = null;
        if (!$passed) {
            try {
                $rejectionPdfBytes = app(SuratKeputusanPdfGenerator::class)->generateRejection($lamaran, 'Wawancara', $catatan);
                $rejectionFileName = 'Surat_Pemberitahuan_Hasil_Wawancara_' . str_pad((string) $lamaran->id_lamaran, 4, '0', STR_PAD_LEFT) . '.pdf';
            } catch (\Throwable $e) {
                Log::error('Gagal membuat PDF Surat Penolakan Wawancara', [
                    'id_lamaran' => $lamaran->id_lamaran,
                    'error'      => $e->getMessage(),
                ]);
            }
        }

        return $this->safeSend(
            $email,
            new InterviewResultMail($lamaran, $passed, $catatan, $rejectionPdfBytes, $rejectionFileName),
            'interview_result',
            $lamaran->id_lamaran
        );
    }

    public function sendAcceptedWithSk(Lamaran $lamaran, bool $isSkUpdate = false): bool
    {
        $email = $this->resolveRecipientEmail($lamaran);
        if (!$email) {
            return false;
        }

        $lamaran->loadMissing(['pelamar', 'lowongan', 'dokumen']);

        [$skFilePath, $skFileName] = $this->findUploadedSkFile($lamaran);
        $skPdfBytes = null;

        if (!$skFilePath) {
            try {
                $skPdfBytes = app(SuratKeputusanPdfGenerator::class)->generate($lamaran);
                $skFileName = 'Surat_Keputusan_Penerimaan_' . str_pad((string) $lamaran->id_lamaran, 4, '0', STR_PAD_LEFT) . '.pdf';
            } catch (\Throwable $e) {
                Log::error('Gagal membuat PDF Surat Keputusan untuk lampiran email', [
                    'id_lamaran' => $lamaran->id_lamaran,
                    'error'      => $e->getMessage(),
                ]);
            }
        }

        return $this->safeSend(
            $email,
            new ApplicationAcceptedMail(
                $lamaran,
                $isSkUpdate,
                $skFilePath,
                $skPdfBytes,
                $skFileName
            ),
            $isSkUpdate ? 'sk_updated' : 'application_accepted',
            $lamaran->id_lamaran
        );
    }

    private function resolveRecipientEmail(Lamaran $lamaran): ?string
    {
        $lamaran->loadMissing('pelamar');
        $email = trim((string) ($lamaran->pelamar->email ?? ''));

        return filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null;
    }

    /**
     * @return array{0: ?string, 1: ?string}
     */
    private function findUploadedSkFile(Lamaran $lamaran): array
    {
        $skDoc = $lamaran->dokumen->first(function ($doc) {
            $jenis = strtolower(trim($doc->jenis_dokumen ?? ''));
            return $jenis === 'sk'
                || str_contains($jenis, 'surat keputusan')
                || (bool) preg_match('/\bsk\b/i', $jenis);
        });

        if (!$skDoc || empty($skDoc->path_file)) {
            return [null, null];
        }

        $candidates = [
            Storage::disk('local')->path($skDoc->path_file),
            storage_path('app/' . $skDoc->path_file),
            storage_path('app/public/' . $skDoc->path_file),
            storage_path('app/private/' . $skDoc->path_file),
            public_path('storage/' . $skDoc->path_file),
        ];

        foreach ($candidates as $path) {
            if (is_file($path)) {
                return [$path, $skDoc->file_dokumen ?: 'Surat_Keputusan_Penerimaan.pdf'];
            }
        }

        return [null, null];
    }

    private function safeSend(string $email, $mailable, string $context, int $idLamaran): bool
    {
        try {
            Mail::to($email)->send($mailable);
            return true;
        } catch (\Throwable $e) {
            Log::error("Gagal mengirim email notifikasi ({$context})", [
                'id_lamaran' => $idLamaran,
                'email'      => $email,
                'error'      => $e->getMessage(),
            ]);
            return false;
        }
    }
}
