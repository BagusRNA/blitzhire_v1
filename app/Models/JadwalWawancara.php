<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JadwalWawancara extends Model
{
    public const HRD_NOTE_MARKER = '[Catatan Wawancara HRD]:';

    protected $table = 'jadwal_wawancara';
    protected $primaryKey = 'id_wawancara';

    protected $fillable = [
        'id_lamaran', 'tanggal_wawancara', 'lokasi', 'interviewer', 
        'status_wawancara', 'format_wawancara', 'link_meeting', 'catatan', 'hasil_assigment'
    ];

    public function lamaran()
    {
        return $this->belongsTo(Lamaran::class, 'id_lamaran', 'id_lamaran');
    }

    /**
     * Extract only the HRD interview evaluation note from the catatan column,
     * ignoring applicant confirmation and reschedule system tags.
     */
    public static function extractHrdNote(?string $catatan): string
    {
        if ($catatan === null || trim($catatan) === '') {
            return '';
        }

        $pos = mb_strpos($catatan, self::HRD_NOTE_MARKER);
        if ($pos !== false) {
            return trim(mb_substr($catatan, $pos + mb_strlen(self::HRD_NOTE_MARKER)));
        }

        $lines = preg_split('/\R/', $catatan) ?: [];
        $kept = [];
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || self::isSystemTagLine($trimmed)) {
                continue;
            }
            $kept[] = $line;
        }

        return trim(implode("\n", $kept));
    }

    /**
     * Save or update the HRD interview note while preserving system tags
     * (applicant confirmation and reschedule history lines).
     */
    public static function mergeHrdNote(?string $existingCatatan, string $newNote): string
    {
        $cleanNote = trim($newNote);
        $systemLines = [];

        if ($existingCatatan !== null && trim($existingCatatan) !== '') {
            $base = $existingCatatan;
            $pos = mb_strpos($base, self::HRD_NOTE_MARKER);
            if ($pos !== false) {
                $base = mb_substr($base, 0, $pos);
            }

            $lines = preg_split('/\R/', $base) ?: [];
            foreach ($lines as $line) {
                $trimmed = trim($line);
                if ($trimmed !== '' && self::isSystemTagLine($trimmed)) {
                    $systemLines[] = $trimmed;
                }
            }
        }

        $noteBlock = self::HRD_NOTE_MARKER . "\n" . $cleanNote;
        if (empty($systemLines)) {
            return $noteBlock;
        }

        return implode("\n", $systemLines) . "\n" . $noteBlock;
    }

    private static function isSystemTagLine(string $trimmed): bool
    {
        return str_starts_with($trimmed, '[Pelamar]:')
            || str_starts_with($trimmed, '[Pengajuan Jadwal Ulang Pelamar')
            || str_starts_with($trimmed, '[Pengajuan Jadwal Ulang Ditolak HRD]')
            || str_starts_with($trimmed, 'Pengajuan jadwal ulang disetujui HRD.');
    }
}
