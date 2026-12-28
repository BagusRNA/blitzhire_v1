<?php

namespace App\Http\Controllers;

use App\Models\Lamaran;
use App\Models\JadwalWawancara;
use App\Services\ApplicationNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Carbon\Carbon;

class LamaranDetailController extends Controller
{
    // ─── Helpers ─────────────────────────────────────────────────────────────

    private function getLamaran($id_lamaran)
    {
        $relations = [
            Schema::hasTable('sosial_media') ? 'pelamar.sosialMedia' : 'pelamar',
            'lowongan',
            'dokumen',
            'wawancara',
            'penawaran',
        ];

        $lamaran = Lamaran::with($relations)->findOrFail($id_lamaran);

        // Jika dokumen pada lamaran ini kosong, cari dokumen terbaru dari pelamar (HRD 6)
        if ($lamaran->dokumen->isEmpty() && $lamaran->pelamar) {
            $fallbackDocs = \App\Models\DokumenPelamar::whereHas('lamaran', function ($q) use ($lamaran) {
                $q->where('id_pelamar', $lamaran->id_pelamar);
            })->latest('id_dokumen')->get();

            if ($fallbackDocs->isNotEmpty()) {
                $lamaran->setRelation('dokumen', $fallbackDocs);
            }
        }

        return $lamaran;
    }

    // ─── 1. Detail Pelamar ───────────────────────────────────────────────────

    public function detail(Request $request, $id_lamaran)
    {
        $lamaran = $this->getLamaran($id_lamaran);

        $from = $request->query('from');
        $referer = (string) $request->headers->get('referer', '');
        $fromDashboard = $from === 'dashboard' || ($from === null && str_contains($referer, '/hrd/dashboard'));

        return Inertia::render('HRD/Kandidat/DetailPelamar', [
            'lamaran' => $lamaran,
            'backUrl' => $fromDashboard ? '/hrd/dashboard' : '/hrd/manajemen-kandidat',
        ]);
    }

    // ─── 2. Jadwal Wawancara (buat baru dari Screening) ─────────────────────

    public function jadwalWawancara($id_lamaran)
    {
        $lamaran = $this->getLamaran($id_lamaran);

        return Inertia::render('HRD/Kandidat/JadwalWawancara', [
            'lamaran' => $lamaran,
        ]);
    }

    /** POST: Jadwalkan wawancara baru */
    public function jadwalkan(Request $request, $id_lamaran)
    {
        $request->validate([
            'tanggal_wawancara' => ['required', 'date', 'regex:/\d{2}:\d{2}/'],
            'link_meeting'      => 'required|string|max:225',
            'lokasi'            => 'nullable|string|max:150',
            'format_wawancara'  => 'required|in:Online',
            'interviewer'       => 'required|string|max:100',
        ], [
            'tanggal_wawancara.required' => 'Tanggal dan waktu wawancara wajib diisi.',
            'tanggal_wawancara.regex'    => 'Waktu wawancara wajib diisi lengkap (tanggal & jam).',
            'link_meeting.required'      => 'Link wawancara wajib diisi.',
            'interviewer.required'       => 'Nama pewawancara wajib diisi.',
        ]);

        $lamaran = $this->getLamaran($id_lamaran);
        $wasScreening = strtolower(trim((string) $lamaran->status_lamaran)) === 'screening';

        $jadwal = JadwalWawancara::create([
            'id_lamaran'        => $id_lamaran,
            'tanggal_wawancara' => $request->tanggal_wawancara,
            'lokasi'            => $request->lokasi ?? '-',
            'interviewer'       => trim((string) $request->interviewer),
            'status_wawancara'  => 'Terjadwal',
            'format_wawancara'  => $request->format_wawancara,
            'link_meeting'      => trim((string) $request->link_meeting),
        ]);

        $lamaran->update(['status_lamaran' => 'Wawancara']);

        $notifier = app(ApplicationNotificationService::class);
        if ($wasScreening) {
            $notifier->sendScreeningResult($lamaran, true, false);
        }
        $notifier->sendInterviewScheduled($lamaran, $jadwal, 'baru');

        return redirect()->route('hrd.manajemen-kandidat')
            ->with('success', 'Jadwal wawancara berhasil dibuat.');
    }

    /** POST: Lanjut tanpa wawancara (skip ke Penawaran, atau Status Kandidat untuk PKL/Magang) */
    public function lanjutTanpaWawancara($id_lamaran)
    {
        $lamaran = $this->getLamaran($id_lamaran);
        $isInternship = (bool) $lamaran->lowongan?->isInternship();
        $lamaran->update(['status_lamaran' => $isInternship ? 'Pending' : 'Penawaran']);

        app(ApplicationNotificationService::class)->sendScreeningResult($lamaran, true, true);

        return redirect()->route('hrd.manajemen-kandidat')
            ->with('success', $isInternship
                ? 'Kandidat PKL/Magang dilanjutkan tanpa wawancara langsung ke Status Kandidat.'
                : 'Kandidat dilanjutkan tanpa wawancara.');
    }

    // ─── 3. Jadwal Ulang ────────────────────────────────────────────────────

    public function jadwalUlang($id_lamaran)
    {
        $lamaran = $this->getLamaran($id_lamaran);
        $jadwalTerakhir = $lamaran->wawancara->last();

        $pengajuanPelamar = null;
        $usulanPelamar = null;
        $rescheduleCount = 0;

        foreach ($lamaran->wawancara as $w) {
            if (preg_match_all('/\[Pengajuan Jadwal Ulang Pelamar(?:\s*#(\d+))?\]/i', $w->catatan ?? '', $matches)) {
                foreach ($matches[1] as $num) {
                    if ($num !== '') {
                        $rescheduleCount = max($rescheduleCount, (int)$num);
                    } else {
                        $rescheduleCount++;
                    }
                }
            }
        }

        if ($jadwalTerakhir && str_contains($jadwalTerakhir->catatan ?? '', '[Pengajuan Jadwal Ulang Pelamar')) {
            // Ambil bagian [Pengajuan Jadwal Ulang Pelamar...]
            if (preg_match('/\[Pengajuan Jadwal Ulang Pelamar[^\]]*\]:[^\n]*/i', $jadwalTerakhir->catatan, $m)) {
                $pengajuanPelamar = $m[0];
            } else {
                $pengajuanPelamar = $jadwalTerakhir->catatan;
            }

            // Ekstrak usulan tanggal dan waktu
            preg_match('/Tanggal Baru:\s*([^|]+)/i', $pengajuanPelamar, $matchTgl);
            preg_match('/Waktu:\s*([^|\n]+)/i', $pengajuanPelamar, $matchWkt);
            $usulanPelamar = [
                'tanggal' => isset($matchTgl[1]) ? trim($matchTgl[1]) : null,
                'waktu'   => isset($matchWkt[1]) ? trim($matchWkt[1]) : null,
            ];
        }

        return Inertia::render('HRD/Kandidat/JadwalUlang', [
            'lamaran'          => $lamaran,
            'jadwalTerakhir'   => $jadwalTerakhir,
            'pengajuanPelamar' => $pengajuanPelamar,
            'usulanPelamar'    => $usulanPelamar,
            'rescheduleCount'  => $rescheduleCount,
        ]);
    }

    /** POST: Simpan jadwal ulang (Setujui / Atur Jadwal Baru) */
    public function reschedule(Request $request, $id_lamaran)
    {
        $request->validate([
            'tanggal_wawancara' => ['required', 'date', 'regex:/\d{2}:\d{2}/'],
            'link_meeting'      => 'required|string|max:225',
            'format_wawancara'  => 'nullable|in:Online',
            'interviewer'       => 'required|string|max:100',
            'alasan_hrd'        => 'nullable|string|max:500',
        ], [
            'tanggal_wawancara.required' => 'Tanggal dan waktu wawancara wajib diisi.',
            'tanggal_wawancara.regex'    => 'Waktu wawancara wajib diisi lengkap (tanggal & jam).',
            'link_meeting.required'      => 'Link wawancara wajib diisi.',
            'interviewer.required'       => 'Nama pewawancara wajib diisi.',
        ]);

        $lamaran = $this->getLamaran($id_lamaran);

        // Tandai jadwal lama sebagai dibatalkan
        $lamaran->wawancara()->whereIn('status_wawancara', ['Terjadwal', 'Ditunda'])
            ->update(['status_wawancara' => 'Dibatalkan']);

        $catatan = 'Pengajuan jadwal ulang disetujui HRD.';
        if ($request->alasan_hrd) {
            $catatan .= ' Catatan: ' . $request->alasan_hrd;
        }

        $jadwalBaru = JadwalWawancara::create([
            'id_lamaran'        => $id_lamaran,
            'tanggal_wawancara' => $request->tanggal_wawancara,
            'lokasi'            => $request->lokasi ?? '-',
            'interviewer'       => trim((string) $request->interviewer),
            'status_wawancara'  => 'Terjadwal',
            'format_wawancara'  => $request->format_wawancara ?? 'Online',
            'link_meeting'      => trim((string) $request->link_meeting),
            'catatan'           => $catatan,
        ]);

        app(ApplicationNotificationService::class)->sendInterviewScheduled(
            $lamaran,
            $jadwalBaru,
            'jadwal_ulang',
            $request->alasan_hrd
        );

        return redirect()->route('hrd.manajemen-kandidat')
            ->with('success', 'Jadwal wawancara berhasil disetujui dan diperbarui.');
    }

    /** POST: Tolak pengajuan jadwal ulang dari pelamar */
    public function rejectReschedule(Request $request, $id_lamaran)
    {
        $request->validate([
            'alasan_penolakan' => 'required|string|max:500',
        ], [
            'alasan_penolakan.required' => 'Mohon cantumkan alasan penolakan jadwal ulang.',
        ]);

        $lamaran = $this->getLamaran($id_lamaran);
        $wawancara = $lamaran->wawancara->where('status_wawancara', 'Ditunda')->last()
            ?? $lamaran->wawancara->last();

        if ($wawancara) {
            $catatanLama = $wawancara->catatan ? trim($wawancara->catatan) . "\n" : '';
            $catatanBaru = $catatanLama . "[Pengajuan Jadwal Ulang Ditolak HRD]: Alasan: " . $request->alasan_penolakan;

            $wawancara->update([
                'status_wawancara' => 'Terjadwal',
                'catatan'          => $catatanBaru,
            ]);

            app(ApplicationNotificationService::class)->sendInterviewScheduled(
                $lamaran,
                $wawancara,
                'tolak_jadwal_ulang',
                $request->alasan_penolakan
            );
        }

        return redirect()->route('hrd.manajemen-kandidat')
            ->with('success', 'Pengajuan jadwal ulang pelamar berhasil ditolak.');
    }

    // ─── 4. Pengecekan Status Wawancara ──────────────────────────────────────

    public function statusWawancara(Request $request, $id_lamaran)
    {
        $lamaran = $this->getLamaran($id_lamaran);
        $jadwalTerakhir = $lamaran->wawancara->last();

        $pengajuanPelamar = null;
        if ($jadwalTerakhir && str_contains($jadwalTerakhir->catatan ?? '', '[Pengajuan Jadwal Ulang Pelamar')) {
            $pengajuanPelamar = $jadwalTerakhir->catatan;
        }

        $catatanWawancara = JadwalWawancara::extractHrdNote($jadwalTerakhir?->catatan);

        return Inertia::render('HRD/Kandidat/StatusWawancara', [
            'lamaran'          => $lamaran,
            'jadwalTerakhir'   => $jadwalTerakhir,
            'pengajuanPelamar' => $pengajuanPelamar,
            'catatanWawancara' => $catatanWawancara,
            'openNote'         => $request->boolean('open_note'),
        ]);
    }

    /** POST: Simpan atau perbarui catatan hasil wawancara dari halaman StatusWawancara */
    public function saveCatatanWawancara(Request $request, $id_lamaran)
    {
        $validated = $request->validate([
            'catatan' => ['required', 'string', 'max:2000'],
        ], [
            'catatan.required' => 'Catatan hasil wawancara wajib diisi sebelum menyimpan.',
            'catatan.max'      => 'Catatan hasil wawancara maksimal 2000 karakter.',
        ]);

        $note = trim($validated['catatan']);
        if ($note === '') {
            return back()->withErrors([
                'catatan' => 'Catatan hasil wawancara wajib diisi sebelum menyimpan.',
            ]);
        }

        $lamaran = $this->getLamaran($id_lamaran);
        $jadwal = $lamaran->wawancara->last();

        if (!$jadwal) {
            return back()->withErrors([
                'catatan' => 'Jadwal wawancara belum ditemukan.',
            ]);
        }

        $wasExisting = JadwalWawancara::extractHrdNote($jadwal->catatan) !== '';
        $jadwal->update([
            'catatan' => JadwalWawancara::mergeHrdNote($jadwal->catatan, $note),
        ]);

        return redirect()->route('hrd.kandidat.status_wawancara', $id_lamaran)
            ->with('success', $wasExisting
                ? 'Catatan wawancara berhasil diperbarui.'
                : 'Catatan wawancara berhasil disimpan.');
    }

    // ─── 5. Pengajuan Pelamar (review setelah interview) ────────────────────

    public function pengajuan($id_lamaran)
    {
        $lamaran = $this->getLamaran($id_lamaran);
        $jadwalTerakhir = $lamaran->wawancara->last();

        return Inertia::render('HRD/Kandidat/PengajuanPelamar', [
            'lamaran'        => $lamaran,
            'jadwalTerakhir' => $jadwalTerakhir,
        ]);
    }

    // ─── 5. Hasil Wawancara (redirect ke halaman tunggal StatusWawancara) ───

    public function hasilWawancara($id_lamaran)
    {
        return redirect()->route('hrd.kandidat.status_wawancara', [
            'id_lamaran' => $id_lamaran,
            'open_note'  => 1,
        ]);
    }

    // ─── 6. Penawaran ────────────────────────────────────────────────────────

    public function penawaran($id_lamaran)
    {
        $lamaran = $this->getLamaran($id_lamaran);

        return Inertia::render('HRD/Kandidat/Penawaran', [
            'lamaran' => $lamaran,
        ]);
    }

    public function lanjutPenawaran(Request $request, $id_lamaran)
    {
        $lamaran = $this->getLamaran($id_lamaran);
        $isInternship = (bool) $lamaran->lowongan?->isInternship();

        // Tandai wawancara terakhir sebagai Selesai dan simpan catatan wawancara jika ada (IR25 / TC41)
        $jadwal = $lamaran->wawancara->last();
        $cleanNote = null;
        if ($jadwal) {
            $updateData = ['status_wawancara' => 'Selesai'];
            if ($request->filled('catatan')) {
                $cleanNote = trim((string) $request->catatan);
                $updateData['catatan'] = JadwalWawancara::mergeHrdNote($jadwal->catatan, $cleanNote);
            } else {
                $extracted = JadwalWawancara::extractHrdNote($jadwal->catatan);
                $cleanNote = $extracted !== '' ? $extracted : null;
            }
            $jadwal->update($updateData);
        } elseif ($request->filled('catatan')) {
            $cleanNote = trim((string) $request->catatan);
        }

        // Untuk lowongan PKL/Magang tidak ada tahap Penawaran: langsung ke Status Kandidat (Pending)
        $lamaran->update(['status_lamaran' => $isInternship ? 'Pending' : 'Penawaran']);

        app(ApplicationNotificationService::class)->sendInterviewResult(
            $lamaran,
            true,
            $cleanNote
        );

        return redirect()->route('hrd.manajemen-kandidat')
            ->with('success', $isInternship
                ? 'Kandidat PKL/Magang dilanjutkan langsung ke Status Kandidat.'
                : 'Kandidat dilanjutkan ke tahap Penawaran.');
    }

    /**
     * Pindahkan kandidat dari Penawaran ke tahap Status Kandidat (Pending)
     */
    public function lanjutStatusKandidat($id_lamaran)
    {
        $lamaran = $this->getLamaran($id_lamaran);
        $latestOffer = $lamaran->penawaran->last();

        if ($latestOffer && strtolower(trim((string) $latestOffer->status_penawaran)) === 'menunggu') {
            $msg = 'Status kandidat belum dapat dilanjutkan karena penawaran masih berstatus Menunggu respon kandidat.';
            return back()
                ->withErrors(['status' => $msg])
                ->with('error', $msg);
        }

        $lamaran->update(['status_lamaran' => 'Pending']);

        return redirect()->route('hrd.kandidat.detail', $lamaran->id_lamaran)
            ->with('success', 'Kandidat dipindahkan ke Status Kandidat (menunggu keputusan akhir).');
    }

    // ─── Actions: Terima / Tolak ─────────────────────────────────────────────

    public function terima($id_lamaran)
    {
        $lamaran = $this->getLamaran($id_lamaran);
        $lamaran->update(['status_lamaran' => 'Diterima']);

        app(ApplicationNotificationService::class)->sendAcceptedWithSk($lamaran, false);

        return redirect()->route('hrd.manajemen-kandidat')
            ->with('success', 'Kandidat diterima (Hired).');
    }

    public function tolak(Request $request, $id_lamaran)
    {
        $lamaran = $this->getLamaran($id_lamaran);
        $previousStatus = strtolower(trim((string) $lamaran->status_lamaran));

        $jadwal = $lamaran->wawancara->last();
        $cleanNote = null;

        // Simpan catatan wawancara jika ada (preserves system tags)
        if ($request->filled('catatan')) {
            $cleanNote = trim((string) $request->catatan);
            if ($jadwal) {
                $jadwal->update([
                    'catatan' => JadwalWawancara::mergeHrdNote($jadwal->catatan, $cleanNote),
                ]);
            }
        } elseif ($jadwal) {
            $extracted = JadwalWawancara::extractHrdNote($jadwal->catatan);
            $cleanNote = $extracted !== '' ? $extracted : null;
        }

        $lamaran->update(['status_lamaran' => 'Ditolak']);

        $notifier = app(ApplicationNotificationService::class);
        if ($previousStatus === 'screening') {
            $notifier->sendScreeningResult($lamaran, false, false, $cleanNote);
        } else {
            $notifier->sendInterviewResult($lamaran, false, $cleanNote);
        }

        return redirect()->route('hrd.manajemen-kandidat')
            ->with('success', 'Kandidat ditolak.');
    }

    /**
     * Kembalikan / Revert status pelamar yang terlanjur diterima/ditolak (HRD 7)
     */
    public function revertStatus(Request $request, $id_lamaran)
    {
        $lamaran = $this->getLamaran($id_lamaran);

        $targetStatus = $request->input('target_status', 'Screening');
        if (!in_array($targetStatus, ['Screening', 'Wawancara', 'Penawaran', 'Pending'])) {
            $targetStatus = 'Screening';
        }
        if ($lamaran->lowongan?->isInternship() && $targetStatus === 'Penawaran') {
            $targetStatus = 'Pending';
        }

        $lamaran->update(['status_lamaran' => $targetStatus]);

        return redirect()->back()
            ->with('success', "Status kandidat berhasil dikembalikan ke {$targetStatus}.");
    }

    /**
     * Lihat berkas dokumen kandidat secara inline di tab browser (HRD 6 & HRD 21)
     */
    public function viewDokumen($id_dokumen)
    {
        $dok = \App\Models\DokumenPelamar::findOrFail($id_dokumen);

        $candidates = [
            Storage::disk('local')->path($dok->path_file),
            storage_path('app/public/' . $dok->path_file),
            storage_path('app/' . $dok->path_file),
            storage_path('app/private/' . $dok->path_file),
            public_path('storage/' . $dok->path_file),
        ];

        foreach ($candidates as $filePath) {
            if (file_exists($filePath) && is_file($filePath)) {
                $ext = strtolower(pathinfo($dok->file_dokumen ?: $filePath, PATHINFO_EXTENSION));
                $mimeMap = [
                    'pdf'  => 'application/pdf',
                    'jpg'  => 'image/jpeg',
                    'jpeg' => 'image/jpeg',
                    'png'  => 'image/png',
                ];
                $mime = $mimeMap[$ext] ?? (@mime_content_type($filePath) ?: 'application/octet-stream');

                return response()->file($filePath, [
                    'Content-Type' => $mime,
                    'Content-Disposition' => 'inline; filename="' . $dok->file_dokumen . '"',
                ]);
            }
        }

        // Placeholder PDF valid jika file belum diunggah secara fisik pada environment dev/seeder
        return response(
            "%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n2 0 obj<</Type/Pages/Count 1/Kids[3 0 R]>>endobj\n3 0 obj<</Type/Page/MediaBox[0 0 612 792]/Parent 2 0 R/Resources<<>>>>endobj\nxref\n0 4\n0000000000 65535 f \n0000000009 00000 n \n0000000052 00000 n \n0000000101 00000 n \ntrailer<</Size 4/Root 1 0 R>>\nstartxref\n178\n%%EOF",
            200,
            [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="' . $dok->file_dokumen . '"',
            ]
        );
    }

    /**
     * Upload Surat Sebelum SK (Surat Balasan / Pengantar / Keterangan) oleh HRD
     */
    public function uploadSuratSebelumSk(Request $request, $id_lamaran)
    {
        $request->validate([
            'file_surat' => 'required|file|mimes:pdf|max:5120',
        ], [
            'file_surat.required' => 'File surat sebelum SK wajib diunggah.',
            'file_surat.mimes'    => 'Format file surat sebelum SK harus berformat PDF.',
            'file_surat.max'      => 'Ukuran file surat sebelum SK maksimal 5MB.',
        ]);

        $lamaran = $this->getLamaran($id_lamaran);
        $file = $request->file('file_surat');
        $fileName = 'Surat_Sebelum_SK_' . $lamaran->id_lamaran . '_' . time() . '.pdf';
        $path = $file->storeAs('pelamar/dokumen', $fileName, 'local');

        $existing = \App\Models\DokumenPelamar::where('id_lamaran', $lamaran->id_lamaran)
            ->where('jenis_dokumen', 'Surat Sebelum SK')
            ->first();

        if ($existing) {
            $existing->update([
                'file_dokumen'   => $fileName,
                'path_file'      => $path,
                'tanggal_upload' => now(),
            ]);
        } else {
            \App\Models\DokumenPelamar::create([
                'id_lamaran'     => $lamaran->id_lamaran,
                'jenis_dokumen'  => 'Surat Sebelum SK',
                'file_dokumen'   => $fileName,
                'path_file'      => $path,
                'tanggal_upload' => now(),
            ]);
        }

        return redirect()->back()
            ->with('success', 'Surat sebelum SK berhasil diunggah. Pelamar kini dapat mengunduh dokumen tersebut di portal pelamar.');
    }

    /**
     * Upload Surat Keputusan (SK) Penerimaan oleh HRD (HRD 22)
     */
    public function uploadSuratKeputusan(Request $request, $id_lamaran)
    {
        $request->validate([
            'file_sk' => 'required|file|mimes:pdf|max:5120',
        ], [
            'file_sk.required' => 'File Surat Keputusan wajib diunggah.',
            'file_sk.mimes'    => 'Format file Surat Keputusan harus berformat PDF.',
            'file_sk.max'      => 'Ukuran file Surat Keputusan maksimal 5MB.',
        ]);

        $lamaran = $this->getLamaran($id_lamaran);

        if (strtolower(trim((string) $lamaran->status_lamaran)) !== 'diterima') {
            return redirect()->back()
                ->withErrors(['file_sk' => 'Surat Keputusan hanya dapat diunggah apabila status kandidat sudah Diterima.'])
                ->with('error', 'Surat Keputusan hanya dapat diunggah apabila status kandidat sudah Diterima.');
        }
        $file = $request->file('file_sk');
        $fileName = 'SK_' . $lamaran->id_lamaran . '_' . time() . '.pdf';
        $path = $file->storeAs('pelamar/dokumen', $fileName, 'local');

        // Cari apakah SK sudah pernah diunggah sebelumnya
        $existingSk = \App\Models\DokumenPelamar::where('id_lamaran', $lamaran->id_lamaran)
            ->where(function($q) {
                $q->where('jenis_dokumen', 'Surat Keputusan')
                  ->orWhere('jenis_dokumen', 'SK');
            })->first();

        if ($existingSk) {
            $existingSk->update([
                'file_dokumen'   => $fileName,
                'path_file'      => $path,
                'tanggal_upload' => now(),
            ]);
        } else {
            \App\Models\DokumenPelamar::create([
                'id_lamaran'     => $lamaran->id_lamaran,
                'jenis_dokumen'  => 'Surat Keputusan',
                'file_dokumen'   => $fileName,
                'path_file'      => $path,
                'tanggal_upload' => now(),
            ]);
        }

        $lamaran->load('dokumen');
        app(ApplicationNotificationService::class)->sendAcceptedWithSk($lamaran, true);

        return redirect()->back()
            ->with('success', 'Surat Keputusan berhasil diunggah. Pelamar kini dapat mengunduh dokumen SK ini di portal pelamar.');
    }

    /**
     * Unduh berkas CV kandidat (HRD 6)
     */
    public function downloadDokumen($id_dokumen)
    {
        $dok = \App\Models\DokumenPelamar::findOrFail($id_dokumen);
        
        $candidates = [
            Storage::disk('local')->path($dok->path_file),
            storage_path('app/public/' . $dok->path_file),
            storage_path('app/' . $dok->path_file),
            storage_path('app/private/' . $dok->path_file),
            public_path('storage/' . $dok->path_file),
        ];

        foreach ($candidates as $filePath) {
            if (file_exists($filePath) && is_file($filePath)) {
                return response()->download($filePath, $dok->file_dokumen);
            }
        }

        return response(
            "%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n2 0 obj<</Type/Pages/Count 1/Kids[3 0 R]>>endobj\n3 0 obj<</Type/Page/MediaBox[0 0 612 792]/Parent 2 0 R/Resources<<>>>>endobj\nxref\n0 4\n0000000000 65535 f \n0000000009 00000 n \n0000000052 00000 n \n0000000101 00000 n \ntrailer<</Size 4/Root 1 0 R>>\nstartxref\n178\n%%EOF",
            200,
            [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="' . $dok->file_dokumen . '"',
            ]
        );
    }
}
