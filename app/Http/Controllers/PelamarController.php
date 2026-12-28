<?php

namespace App\Http\Controllers;

use App\Models\Lamaran;
use App\Models\Penawaran;
use App\Models\JadwalWawancara;
use App\Models\DokumenPelamar;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class PelamarController extends Controller
{
    /**
     * Display the applicant dashboard with timeline, interviews, and offers.
     */
    public function dashboard()
    {
        $pelamarId = auth('pelamar')->id();
        
        // Fetch applicant's applications with related jobs, interviews, offers, and documents
        $lamarans = Lamaran::with(['pelamar', 'lowongan', 'wawancara', 'penawaran', 'dokumen'])
            ->where('id_pelamar', $pelamarId)
            ->orderBy('tanggal_lamaran', 'desc')
            ->get();

        return Inertia::render('Pelamar/Dashboard', [
            'lamarans' => $lamarans,
            'lamaran' => $lamarans,
        ]);
    }

    /**
     * Accept Job Offer
     */
    public function acceptOffer(Request $request, $id_penawaran)
    {
        $penawaran = Penawaran::with('lamaran')->findOrFail($id_penawaran);
        
        // Pelamar 10: Update status penawaran saja, tidak mengubah status pelamar otomatis ke Diterima
        $penawaran->update(['status_penawaran' => 'Diterima']);
        $penawaran->lamaran?->touch();

        return back()->with('success', 'Penawaran diterima! Menunggu keputusan akhir dan penerbitan Surat Keputusan oleh HRD.');
    }

    /**
     * Reject Job Offer (IR24 / TC35)
     */
    public function rejectOffer(Request $request, $id_penawaran)
    {
        $penawaran = Penawaran::with('lamaran')->findOrFail($id_penawaran);
        
        // Update Offer Status (Pelamar menolak tawaran / mengajukan negosiasi)
        $penawaran->update(['status_penawaran' => 'Ditolak']);
        $penawaran->lamaran?->touch();

        // IR24: Status lamaran tidak otomatis di-reject/ditolak oleh sistem,
        // melainkan tetap dipertimbangkan oleh HRD di tahap Penawaran.

        return back()->with('success', 'Negoisasi telah terkirim!');
    }

    /**
     * Confirm Attendance for Interview
     */
    public function acceptInterview(Request $request, $id_wawancara)
    {
        $wawancara = JadwalWawancara::with('lamaran')->whereHas('lamaran', function($q) {
            $q->where('id_pelamar', auth('pelamar')->id());
        })->findOrFail($id_wawancara);

        $catatanExisting = $wawancara->catatan ? $wawancara->catatan . "\n" : '';
        $wawancara->update([
            'catatan' => $catatanExisting . '[Pelamar]: Telah mengonfirmasi kehadiran wawancara.'
        ]);
        $wawancara->lamaran?->touch();

        return back()->with('success', 'Jadwal wawancara berhasil dikonfirmasi.');
    }

    /**
     * Request Interview Reschedule
     */
    public function requestReschedule(Request $request, $id_wawancara)
    {
        $request->validate([
            'tanggal_baru' => 'required',
            'waktu_baru'   => 'required|string|max:100',
            'alasan'       => 'nullable|string|max:500'
        ]);

        $wawancara = JadwalWawancara::whereHas('lamaran', function($q) {
            $q->where('id_pelamar', auth('pelamar')->id());
        })->findOrFail($id_wawancara);

        // IR22: Kunci agar pelamar tidak bisa mengajukan berulang kali sebelum HRD merespon
        if ($wawancara->status_wawancara === 'Ditunda') {
            return back()->withErrors(['reschedule' => 'Pengajuan jadwal ulang Anda sedang diproses oleh HRD. Anda tidak dapat mengajukan lagi sampai HRD memberikan respon jadwal baru.']);
        }

        // Batasi pengajuan jadwal ulang maksimal 3 kali per lamaran
        $rescheduleCount = 0;
        $allWawancara = JadwalWawancara::where('id_lamaran', $wawancara->id_lamaran)->get();
        foreach ($allWawancara as $w) {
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

        if ($rescheduleCount >= 3) {
            return back()->withErrors(['reschedule' => 'Batas maksimal pengajuan jadwal ulang telah tercapai (maksimal 3 kali). Anda tidak dapat mengajukan perubahan jadwal lagi.']);
        }

        $nextCount = $rescheduleCount + 1;
        $alasanText = $request->alasan ? " | Alasan: " . $request->alasan : "";
        $catatanReschedule = "[Pengajuan Jadwal Ulang Pelamar #{$nextCount}]: Tanggal Baru: " . $request->tanggal_baru . " | Waktu: " . $request->waktu_baru . $alasanText;

        // Clean previous pending markers if any
        $cleanedCatatan = preg_replace('/\[Pengajuan Jadwal Ulang Pelamar(?:\s*#\d+)?\]:.*$/s', '', $wawancara->catatan ?? '');
        $cleanedCatatan = trim($cleanedCatatan);
        $newCatatan = $cleanedCatatan ? $cleanedCatatan . "\n" . $catatanReschedule : $catatanReschedule;

        $wawancara->update([
            'status_wawancara' => 'Ditunda',
            'catatan'          => $newCatatan
        ]);
        $wawancara->lamaran?->touch();

        return back()->with('success', 'Pengajuan berhasil diajukan!');
    }

    /**
     * Upload Additional Document
     */
    public function uploadDocument(Request $request, $id_lamaran)
    {
        $request->validate([
            'file_dokumen' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'jenis_dokumen' => 'required|string|max:100'
        ], [
            'file_dokumen.mimes' => 'Dokumen gagal diunggah! Format file tidak didukung.',
            'file_dokumen.required' => 'Dokumen gagal diunggah!',
            'file_dokumen.max' => 'Dokumen gagal diunggah! Ukuran melebihi 5MB.',
        ]);

        $lamaran = Lamaran::where('id_pelamar', auth('pelamar')->id())->findOrFail($id_lamaran);

        $alreadyUploaded = DokumenPelamar::where('id_lamaran', $lamaran->id_lamaran)
            ->where('jenis_dokumen', $request->jenis_dokumen)
            ->exists();

        if ($alreadyUploaded) {
            return back()->withErrors([
                'jenis_dokumen' => "Dokumen kategori {$request->jenis_dokumen} sudah diunggah dan tidak dapat diunggah ganda. Hapus dokumen lama terlebih dahulu jika ingin mengganti.",
            ])->with('error', "Dokumen kategori {$request->jenis_dokumen} sudah diunggah.");
        }

        $file = $request->file('file_dokumen');
        $fileName = time() . '_' . $file->getClientOriginalName();
        $path = $file->storeAs('pelamar/dokumen', $fileName, 'local');

        DokumenPelamar::create([
            'id_lamaran' => $lamaran->id_lamaran,
            'jenis_dokumen' => $request->jenis_dokumen,
            'file_dokumen' => $fileName,
            'path_file' => $path,
            'tanggal_upload' => now()
        ]);

        return back()->with('success', 'Dokumen tambahan berhasil diunggah.');
    }

    /**
     * Delete Additional Document
     */
    public function deleteDocument($id_lamaran, $id_dokumen)
    {
        $lamaran = Lamaran::where('id_pelamar', auth('pelamar')->id())->findOrFail($id_lamaran);

        $dokumen = DokumenPelamar::where('id_lamaran', $lamaran->id_lamaran)
            ->where('id_dokumen', $id_dokumen)
            ->firstOrFail();

        $jenis = strtolower(trim($dokumen->jenis_dokumen ?? ''));
        if (
            str_contains($jenis, 'cv')
            || str_contains($jenis, 'resume')
            || str_contains($jenis, 'surat sebelum sk')
            || $jenis === 'sk'
            || str_contains($jenis, 'surat keputusan')
            || preg_match('/\bsk\b/i', $jenis)
        ) {
            return back()->with('error', 'Dokumen utama (CV / Surat dari HRD / Surat Keputusan) tidak dapat dihapus.');
        }

        if ($dokumen->path_file && Storage::disk('local')->exists($dokumen->path_file)) {
            Storage::disk('local')->delete($dokumen->path_file);
        }

        $dokumen->delete();

        return back()->with('success', 'Dokumen tambahan berhasil dihapus.');
    }

    /**
     * Download Surat Sebelum SK (diunggah HRD) untuk pelamar
     */
    public function downloadSuratSebelumSk($id_lamaran)
    {
        $pelamarId = auth('pelamar')->id();
        $lamaran = Lamaran::with('dokumen')
            ->where('id_pelamar', $pelamarId)
            ->findOrFail($id_lamaran);

        $doc = $lamaran->dokumen->first(function ($d) {
            return strtolower(trim($d->jenis_dokumen ?? '')) === 'surat sebelum sk';
        });

        if (!$doc) {
            abort(404, 'Surat sebelum SK belum tersedia.');
        }

        $candidates = [
            Storage::disk('local')->path($doc->path_file),
            storage_path('app/' . $doc->path_file),
            storage_path('app/public/' . $doc->path_file),
            storage_path('app/private/' . $doc->path_file),
            public_path('storage/' . $doc->path_file),
        ];

        foreach ($candidates as $filePath) {
            if (file_exists($filePath) && is_file($filePath)) {
                return response()->download($filePath, $doc->file_dokumen ?: 'Surat_Sebelum_SK.pdf', [
                    'Content-Type' => 'application/pdf',
                ]);
            }
        }

        abort(404, 'Berkas surat sebelum SK tidak ditemukan.');
    }

    /**
     * Resolve official Surat Keputusan (SK) application and file path if present.
     */
    private function resolveSuratKeputusan($id_lamaran): array
    {
        $pelamarId = auth('pelamar')->id();
        $lamaran = Lamaran::with(['pelamar', 'lowongan', 'penawaran', 'dokumen'])
            ->where('id_pelamar', $pelamarId)
            ->findOrFail($id_lamaran);

        $skDoc = $lamaran->dokumen->first(function ($doc) {
            $jenis = strtolower(trim($doc->jenis_dokumen ?? ''));
            return $jenis === 'sk'
                || str_contains($jenis, 'surat keputusan')
                || (bool) preg_match('/\bsk\b/i', $jenis);
        });

        $resolvedPath = null;
        if ($skDoc) {
            $candidates = [
                Storage::disk('local')->path($skDoc->path_file),
                storage_path('app/' . $skDoc->path_file),
                storage_path('app/public/' . $skDoc->path_file),
                storage_path('app/private/' . $skDoc->path_file),
                public_path('storage/' . $skDoc->path_file),
            ];

            foreach ($candidates as $filePath) {
                if (file_exists($filePath) && is_file($filePath)) {
                    $resolvedPath = $filePath;
                    break;
                }
            }
        }

        return [$lamaran, $skDoc, $resolvedPath];
    }

    /**
     * Download official Surat Keputusan (SK) Penerimaan as attachment
     */
    public function downloadSuratKeputusan($id_lamaran)
    {
        [$lamaran, $skDoc, $filePath] = $this->resolveSuratKeputusan($id_lamaran);

        if ($skDoc && $filePath) {
            return response()->download($filePath, $skDoc->file_dokumen ?: 'Surat_Keputusan_Penerimaan.pdf', [
                'Content-Type' => 'application/pdf',
            ]);
        }

        $pdfContent = app(\App\Services\SuratKeputusanPdfGenerator::class)->generate($lamaran);
        $fileName = 'Surat_Keputusan_Penerimaan_' . str_pad((string) $lamaran->id_lamaran, 4, '0', STR_PAD_LEFT) . '.pdf';

        return response($pdfContent, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
            'Content-Length' => strlen($pdfContent),
        ]);
    }

    /**
     * View / print official Surat Keputusan (SK) Penerimaan inline in browser
     */
    public function viewSuratKeputusan($id_lamaran)
    {
        [$lamaran, $skDoc, $filePath] = $this->resolveSuratKeputusan($id_lamaran);

        if ($skDoc && $filePath) {
            $fileName = $skDoc->file_dokumen ?: 'Surat_Keputusan_Penerimaan.pdf';

            return response()->file($filePath, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="' . $fileName . '"',
            ]);
        }

        return view('documents.surat_keputusan', compact('lamaran'));
    }

    /**
     * Tampilkan halaman Profile Pelamar (Pelamar 2)
     */
    public function profile()
    {
        $pelamar = auth('pelamar')->user();

        return Inertia::render('Pelamar/Profile', [
            'pelamar' => $pelamar,
        ]);
    }

    /**
     * Update data Profile Pelamar
     */
    public function updateProfile(Request $request)
    {
        $pelamar = auth('pelamar')->user();

        $request->validate([
            'nama_lengkap' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:pelamar,email,' . $pelamar->id_pelamar . ',id_pelamar',
            'nomor_hp' => 'required|string|max:20',
            'pendidikan_terakhir' => 'required|string|max:100',
            'alamat' => 'required|string',
            'foto_profil' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ], [
            'nama_lengkap.required' => 'Nama lengkap harus diisi.',
            'email.required' => 'Email harus diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah terdaftar pada akun lain.',
            'nomor_hp.required' => 'Nomor HP harus diisi.',
            'pendidikan_terakhir.required' => 'Pendidikan terakhir harus diisi.',
            'alamat.required' => 'Alamat harus diisi.',
            'foto_profil.image' => 'File foto profil harus berupa gambar.',
            'foto_profil.mimes' => 'Format foto profil harus JPG, JPEG, PNG, atau WEBP.',
            'foto_profil.max' => 'Ukuran foto profil maksimal 2MB.',
        ]);

        $data = [
            'nama_lengkap' => $request->nama_lengkap,
            'email' => $request->email,
            'nomor_hp' => $request->nomor_hp,
            'pendidikan_terakhir' => $request->pendidikan_terakhir,
            'alamat' => $request->alamat,
        ];

        if ($request->boolean('hapus_foto')) {
            if ($pelamar->foto_profil && Storage::disk('public')->exists($pelamar->foto_profil)) {
                Storage::disk('public')->delete($pelamar->foto_profil);
            }
            $data['foto_profil'] = null;
        }

        if ($request->hasFile('foto_profil')) {
            if ($pelamar->foto_profil && Storage::disk('public')->exists($pelamar->foto_profil)) {
                Storage::disk('public')->delete($pelamar->foto_profil);
            }
            $data['foto_profil'] = $request->file('foto_profil')->store('profile-photos/pelamar', 'public');
        }

        if ($request->filled('kata_sandi')) {
            $request->validate([
                'kata_sandi' => 'min:6|confirmed',
            ], [
                'kata_sandi.min' => 'Password minimal 6 karakter.',
                'kata_sandi.confirmed' => 'Konfirmasi password tidak cocok.',
            ]);
            $data['kata_sandi'] = Hash::make($request->kata_sandi);
        }

        $oldEmail = $pelamar->email;
        $pelamar->update($data);

        // Sinkronkan perubahan ke tabel users jika akun terdaftar di users
        $user = User::where('email', $oldEmail)->first();
        if ($user) {
            $userData = [
                'name'  => $data['nama_lengkap'],
                'email' => $data['email'],
            ];
            if (isset($data['kata_sandi'])) {
                $userData['password'] = $data['kata_sandi'];
            }
            $user->update($userData);
        }

        return back()->with('success', 'Profil pelamar berhasil diperbarui.');
    }
}
