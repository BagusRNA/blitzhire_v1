<?php

namespace App\Http\Controllers;

use App\Models\Lamaran;
use App\Models\Lowongan;
use App\Models\DokumenPelamar;
use App\Models\SosialMedia;
use App\Services\ScoringService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;

class ApplicationController extends Controller
{
    /**
     * Store candidate's application and handle document upload.
     */
    public function store(Request $request, $id_lowongan)
    {
        $lowongan = Lowongan::findOrFail($id_lowongan);
        if ($lowongan->status_lowongan !== 'Aktif') {
            return back()->withErrors([
                'closed' => 'Lowongan ini sudah ditutup dan tidak dapat dilamar.',
            ])->with('error', 'Lowongan ini sudah ditutup dan tidak dapat dilamar.');
        }

        $validator = Validator::make($request->all(), [
            'nama' => 'sometimes|required|string|max:255',
            'email' => 'sometimes|required|email|max:255',
            'nomor_telepon' => 'sometimes|required|string|max:30',
            'alamat' => 'sometimes|required|string',
            'sosial_media' => 'nullable|array|max:10',
            'sosial_media.*.platform' => 'nullable|string|max:50',
            'sosial_media.*.link_sosmed' => 'nullable|string|max:255',
            'platform' => 'nullable|string|max:50',
            'link_sosmed' => 'nullable|string|max:255',
            'file_dokumen' => 'required|file|mimes:pdf|max:5120', // max 5MB
            'jenis_dokumen' => 'required|string|max:100'
        ], [
            'nama.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'nomor_telepon.required' => 'Nomor HP wajib diisi.',
            'alamat.required' => 'Alamat wajib diisi.',
            'file_dokumen.mimes' => 'Format file tidak tepat! Harap unggah berkas berformat PDF.',
            'file_dokumen.required' => 'CV wajib diunggah.',
        ]);

        // Validasi dan normalisasi input link social media wajib diisi minimal satu (Pelamar 12)
        $socialEntries = [];
        $rawSocials = $request->input('sosial_media', []);
        if (empty($rawSocials) && $request->filled('link_sosmed')) {
            $rawSocials = [[
                'platform' => $request->input('platform', 'LinkedIn'),
                'link_sosmed' => $request->input('link_sosmed'),
            ]];
        }

        $validator->after(function ($validator) use ($rawSocials, &$socialEntries) {
            if (is_array($rawSocials)) {
                foreach ($rawSocials as $idx => $item) {
                    $link = trim((string) ($item['link_sosmed'] ?? ''));
                    if ($link === '') {
                        continue;
                    }
                    if (!preg_match('#^https?://#i', $link)) {
                        $link = 'https://' . ltrim($link, '/');
                    }
                    if (!filter_var($link, FILTER_VALIDATE_URL)) {
                        $validator->errors()->add("sosial_media.{$idx}.link_sosmed", 'Format link social media tidak valid.');
                        continue;
                    }
                    $platform = trim((string) ($item['platform'] ?? 'LinkedIn')) ?: 'LinkedIn';
                    $socialEntries[] = [
                        'platform' => $platform,
                        'link_sosmed' => $link,
                    ];
                }
            }

            if (empty($socialEntries)) {
                $validator->errors()->add('sosial_media', 'Link social media wajib diisi minimal satu.');
                if (is_array($rawSocials) && isset($rawSocials[0]) && trim((string) ($rawSocials[0]['link_sosmed'] ?? '')) === '') {
                    $validator->errors()->add('sosial_media.0.link_sosmed', 'Link social media wajib diisi.');
                }
            }
        });

        $validator->validate();

        $pelamarId = auth('pelamar')->id();

        // Cek jika pelamar sudah pernah melamar lowongan ini dan lamarannya masih aktif / sedang diproses oleh HRD (HRD 10)
        $existingLamaran = Lamaran::where('id_pelamar', $pelamarId)
            ->where('id_lowongan', $id_lowongan)
            ->whereNotIn('status_lamaran', ['Ditolak'])
            ->first();

        if ($existingLamaran) {
            return back()->withErrors([
                'duplicate' => 'Anda sudah melamar ke lowongan ini dan lamaran sedang diproses oleh HRD.'
            ])->with('error', 'Anda sudah melamar ke lowongan ini dan lamaran sedang diproses oleh HRD.');
        }

        // Simpan dan sinkronkan link social media pelamar (Pelamar 12)
        // Hapus link lama yang tidak lagi disertakan pada pengajuan terbaru
        if ($pelamarId && !empty($socialEntries) && Schema::hasTable('sosial_media')) {
            $uniqueEntries = [];
            foreach ($socialEntries as $entry) {
                $key = strtolower($entry['platform']) . '|' . $entry['link_sosmed'];
                $uniqueEntries[$key] = $entry;
            }

            SosialMedia::where('id_pelamar', $pelamarId)->delete();
            foreach ($uniqueEntries as $entry) {
                SosialMedia::create([
                    'id_pelamar' => $pelamarId,
                    'platform' => $entry['platform'],
                    'link_sosmed' => $entry['link_sosmed'],
                ]);
            }
        }

        // 1. Create Application (Lamaran)
        $lamaran = Lamaran::create([
            'id_pelamar' => $pelamarId,
            'id_lowongan' => $id_lowongan,
            'tanggal_lamaran' => now()->toDateString(),
            'status_lamaran' => 'Screening',
            'skor_kecocokan' => 0.0,
        ]);

        // 2. Handle Document Upload & Scoring (HRD 18 & Pelamar 9)
        if ($request->hasFile('file_dokumen')) {
            $file = $request->file('file_dokumen');
            $fileName = time() . '_' . $file->getClientOriginalName();
            
            // Store file securely
            $path = $file->storeAs('pelamar/dokumen', $fileName, 'local');

            DokumenPelamar::create([
                'id_lamaran' => $lamaran->id_lamaran,
                'jenis_dokumen' => $request->jenis_dokumen,
                'file_dokumen' => $fileName,
                'path_file' => $path,
                'tanggal_upload' => now()
            ]);

            // Hitung skor kecocokan CV terhadap lowongan (ScoringService)
            $scoringService = new ScoringService();
            $fullFilePath = Storage::disk('local')->path($path);
            if (!file_exists($fullFilePath)) {
                $fullFilePath = storage_path('app/' . $path);
            }
            if (!file_exists($fullFilePath)) {
                $fullFilePath = $file->getRealPath();
            }
            $extractedText = $scoringService->extractTextFromPdf($fullFilePath);
            $scoringService->calculateScore($lamaran, $extractedText);
        }

        return redirect()->route('pelamar.dashboard')->with('success', 'Application submitted successfully.');
    }
}
