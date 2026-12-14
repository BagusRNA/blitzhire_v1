<?php

namespace App\Http\Controllers;

use App\Models\Lamaran;
use App\Models\Lowongan;
use App\Models\JadwalWawancara;
use App\Models\Konfigurasi;
use App\Models\Kategori;
use App\Models\KataKunci;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Carbon\Carbon;

class HRDController extends Controller
{
    public function dashboard()
    {
        // Lowongan stats
        $lowonganQuery = Lowongan::where('status_lowongan', 'Aktif');
        $lowongan_aktif      = (clone $lowonganQuery)->count();
        $lowongan_fulltime   = (clone $lowonganQuery)->whereIn('tipe_pekerjaan', ['Full-Time', 'FULL-TIME', 'Full Time', 'Fulltime'])->count();
        $lowongan_magang     = (clone $lowonganQuery)->where(function ($q) {
            $q->whereIn('tipe_pekerjaan', ['Magang', 'PKL', 'Magang / PKL', 'Internship', 'Internship/PKL', 'Internship / PKL'])
                ->orWhere('tipe_pekerjaan', 'like', '%Intern%')
                ->orWhere('tipe_pekerjaan', 'like', '%Magang%')
                ->orWhere('tipe_pekerjaan', 'like', '%PKL%');
        })->count();

        // Pelamar stats
        $baseQuery = Lamaran::query();
        $total_pelamar = (clone $baseQuery)->count();
        $pelamar_baru_bulan_ini = (clone $baseQuery)
            ->whereMonth('tanggal_lamaran', now()->month)
            ->whereYear('tanggal_lamaran', now()->year)
            ->count();

        // Wawancara hari ini
        $today = Carbon::today();
        $wawancara_hari_ini = JadwalWawancara::whereDate('tanggal_wawancara', $today)
            ->count();

        $jadwal_terdekat = JadwalWawancara::whereDate('tanggal_wawancara', $today)
            ->orderBy('tanggal_wawancara')
            ->first();

        $wawancara_terdekat = $jadwal_terdekat
            ? Carbon::parse($jadwal_terdekat->tanggal_wawancara)->format('H:i')
            : null;

        // Recent applications
        $recentApplications = Lamaran::with(['pelamar', 'lowongan'])
            ->orderBy('tanggal_lamaran', 'desc')
            ->take(10)
            ->get();

        return Inertia::render('HRD/Dashboard', [
            'stats' => compact(
                'lowongan_aktif',
                'lowongan_fulltime',
                'lowongan_magang',
                'total_pelamar',
                'pelamar_baru_bulan_ini',
                'wawancara_hari_ini',
                'wawancara_terdekat'
            ),
            'recentApplications' => $recentApplications,
        ]);
    }

    public function manajemenKandidat()
    {
        $lamaran = Lamaran::with([
            'pelamar',
            'lowongan',
            'dokumen',
            'wawancara' => fn ($q) => $q->orderBy('id_wawancara'),
            'penawaran' => fn ($q) => $q->orderBy('id_penawaran'),
        ])
            ->orderBy('tanggal_lamaran', 'desc')
            ->orderBy('id_lamaran', 'desc')
            ->get();

        // Cari lamaran yang pelamarnya telah mengonfirmasi/menerima jadwal wawancara aktif (HRD 9)
        $confirmedInterviews = $lamaran->filter(function ($item) {
            if (!$item->pelamar || !in_array($item->status_lamaran, ['Wawancara', 'Interview'])) {
                return false;
            }
            $latest = $item->wawancara
                ->where('status_wawancara', '!=', 'Dibatalkan')
                ->sortByDesc('id_wawancara')
                ->first();
            return $latest
                && !in_array($latest->status_wawancara, ['Selesai', 'Dibatalkan', 'Ditunda'])
                && (
                    $latest->status_wawancara === 'Terkonfirmasi' ||
                    str_contains($latest->catatan ?? '', '[Pelamar]: Telah mengonfirmasi')
                );
        })->sortByDesc(function ($item) {
            $latest = $item->wawancara
                ->where('status_wawancara', '!=', 'Dibatalkan')
                ->sortByDesc('id_wawancara')
                ->first();
            $ts = $latest?->updated_at?->getTimestampMs()
                ?? $latest?->created_at?->getTimestampMs()
                ?? $item->updated_at?->getTimestampMs()
                ?? 0;
            return sprintf('%015d_%010d', $ts, (int) ($latest?->id_wawancara ?? 0));
        })->values();

        return Inertia::render('HRD/ManajemenKandidat', [
            'lamaran' => $lamaran,
            'confirmedInterviews' => $confirmedInterviews,
        ]);
    }

    public function manajemenData()
    {
        $pelamar = Lamaran::with(['pelamar', 'dokumen', 'lowongan'])
            ->orderBy('tanggal_lamaran', 'desc')
            ->get();

        return Inertia::render('HRD/ManajemenData', [
            'pelamar' => $pelamar,
        ]);
    }

    public function destroyLamaran($id_lamaran)
    {
        $lamaran = Lamaran::with('dokumen')->findOrFail($id_lamaran);

        // Hapus file fisik dokumen jika ada
        foreach ($lamaran->dokumen as $dok) {
            if ($dok->path_file && \Illuminate\Support\Facades\Storage::disk('local')->exists($dok->path_file)) {
                \Illuminate\Support\Facades\Storage::disk('local')->delete($dok->path_file);
            }
        }

        $lamaran->delete();

        return back()->with('success', 'Data pelamar berhasil dihapus.');
    }

    public static function getSavedKonfigurasiData(): array
    {
        $thresholds = [
            ['label' => 'Skor Minimum Lanjut Screening', 'key' => 'min_screening', 'value' => '60%'],
            ['label' => 'Skor Auto-Reject', 'key' => 'auto_reject', 'value' => '40%'],
            ['label' => 'Skor Minimum tanpa Screening', 'key' => 'auto_pass', 'value' => '85%'],
        ];

        $categories = [
            ['name' => 'Pendidikan', 'weight' => '20%', 'chips' => ['S1', 'S2', 'Teknik', 'Informatika']],
            ['name' => 'Pengalaman Kerja', 'weight' => '35%', 'chips' => ['3 tahun pengalaman', 'Internship', 'Full-Stack', 'UI/UX']],
            ['name' => 'Technical Skills', 'weight' => '30%', 'chips' => ['Figma', 'React', 'Laravel', 'PHP', 'Tailwind', 'SQL']],
            ['name' => 'Soft Skills', 'weight' => '15%', 'chips' => ['Komunikasi', 'Teamwork', 'Problem Solving', 'Leadership']],
        ];

        $loadedFromDb = false;

        if (Schema::hasTable('konfigurasi') && Schema::hasTable('kategori') && Schema::hasTable('kata_kunci')) {
            $konfigurasi = Konfigurasi::whereNull('id_lowongan')
                ->whereHas('kategori')
                ->with(['kategori.kataKunci'])
                ->first()
                ?? Konfigurasi::whereHas('kategori')
                    ->with(['kategori.kataKunci'])
                    ->first();

            if ($konfigurasi && $konfigurasi->kategori->isNotEmpty()) {
                $thresholds = [
                    ['label' => 'Skor Minimum Lanjut Screening', 'key' => 'min_screening', 'value' => $konfigurasi->Skor_min . '%'],
                    ['label' => 'Skor Auto-Reject', 'key' => 'auto_reject', 'value' => $konfigurasi->Skor_gagal_otomatis . '%'],
                    ['label' => 'Skor Minimum tanpa Screening', 'key' => 'auto_pass', 'value' => $konfigurasi->Skor_lolos_otomatis . '%'],
                ];

                $categories = $konfigurasi->kategori
                    ->sortBy(fn ($kat) => (int) $kat->urutan)
                    ->values()
                    ->map(function ($kat) {
                        $bobot = trim((string) $kat->bobot);
                        if ($bobot !== '' && !str_ends_with($bobot, '%')) {
                            $bobot .= '%';
                        }

                        return [
                            'name' => $kat->nama_kategori,
                            'weight' => $bobot,
                            'chips' => $kat->kataKunci
                                ->sortBy('id_kata_kunci')
                                ->pluck('kata_kunci')
                                ->values()
                                ->all(),
                        ];
                    })
                    ->all();

                $loadedFromDb = true;
            }
        }

        if (!$loadedFromDb && Storage::disk('local')->exists('konfigurasi_penilaian.json')) {
            $saved = json_decode(Storage::disk('local')->get('konfigurasi_penilaian.json'), true);
            if (is_array($saved)) {
                $thresholds = $saved['thresholds'] ?? $thresholds;
                $categories = $saved['categories'] ?? $categories;
            }
        }

        $activeKeywordsCount = 0;
        foreach ($categories as $cat) {
            if (!empty($cat['chips']) && is_array($cat['chips'])) {
                $activeKeywordsCount += count(array_filter($cat['chips'], fn ($c) => trim((string) $c) !== ''));
            }
        }

        $thresholdMap = [];
        foreach ($thresholds as $t) {
            if (!empty($t['key'])) {
                $val = trim((string) ($t['value'] ?? ''));
                if ($val !== '' && !str_ends_with($val, '%')) {
                    $val .= '%';
                }
                $thresholdMap[$t['key']] = $val;
            }
        }

        return [
            'thresholds' => $thresholds,
            'categories' => $categories,
            'atsSummary' => [
                'min_screening' => $thresholdMap['min_screening'] ?? '60%',
                'auto_reject' => $thresholdMap['auto_reject'] ?? '40%',
                'auto_pass' => $thresholdMap['auto_pass'] ?? '85%',
                'active_keywords_count' => $activeKeywordsCount,
            ],
        ];
    }

    public function konfigurasiPenilaian()
    {
        $config = self::getSavedKonfigurasiData();

        return Inertia::render('HRD/KonfigurasiPenilaian', [
            'thresholds' => $config['thresholds'],
            'categories' => $config['categories'],
        ]);
    }

    public function saveKonfigurasiPenilaian(\Illuminate\Http\Request $request)
    {
        // 1. Validasi Batas Skor Otomatis
        $thresholds = $request->input('thresholds', []);
        foreach ($thresholds as $t) {
            $val = trim(str_replace('%', '', $t['value'] ?? ''));
            if ($val === '') {
                return back()->withErrors(['thresholds' => 'Tidak boleh kosong!']);
            }
            if (!is_numeric($val) || $val < 0 || $val > 100) {
                return back()->withErrors(['thresholds' => 'Nilai tidak valid!']);
            }
        }

        // 2. Validasi Kategori & Bobot
        $categories = $request->input('categories', []);
        $totalBobot = 0;
        foreach ($categories as $cat) {
            $w = trim(str_replace('%', '', $cat['weight'] ?? ''));
            if ($w === '') {
                return back()->withErrors(['categories' => 'Tidak boleh kosong!']);
            }
            if (!is_numeric($w) || $w < 0 || $w > 100) {
                return back()->withErrors(['categories' => 'Konfigurasi tidak valid!']);
            }
            $totalBobot += (float) $w;

            // Validasi kata kunci duplikat
            $chips = $cat['chips'] ?? [];
            $lowerChips = array_map('strtolower', $chips);
            if (count($lowerChips) !== count(array_unique($lowerChips))) {
                return back()->withErrors(['categories' => 'Kategori sudah ada!']);
            }
        }

        if (round($totalBobot) !== 100.0) {
            return back()->withErrors(['categories' => 'Konfigurasi tidak valid!']);
        }

        $thresholdValues = [
            'min_screening' => 60,
            'auto_reject' => 40,
            'auto_pass' => 85,
        ];
        foreach ($thresholds as $t) {
            if (!empty($t['key'])) {
                $thresholdValues[$t['key']] = (int) round((float) trim(str_replace('%', '', (string) ($t['value'] ?? '0'))));
            }
        }

        if (Schema::hasTable('konfigurasi') && Schema::hasTable('kategori') && Schema::hasTable('kata_kunci')) {
            $idLowonganNullable = false;
            foreach (Schema::getColumns('konfigurasi') as $column) {
                if (($column['name'] ?? null) === 'id_lowongan') {
                    $idLowonganNullable = (bool) ($column['nullable'] ?? false);
                    break;
                }
            }

            $fallbackLowonganId = $idLowonganNullable ? null : Lowongan::query()->value('id_lowongan');

            if ($idLowonganNullable || $fallbackLowonganId !== null) {
                DB::transaction(function () use ($thresholdValues, $categories, $idLowonganNullable, $fallbackLowonganId) {
                    $konfigurasi = $idLowonganNullable
                        ? Konfigurasi::whereNull('id_lowongan')->first()
                        : Konfigurasi::whereHas('kategori')->first();

                    if ($konfigurasi) {
                        $konfigurasi->update([
                            'Skor_lolos_otomatis' => $thresholdValues['auto_pass'],
                            'Skor_min' => $thresholdValues['min_screening'],
                            'Skor_gagal_otomatis' => $thresholdValues['auto_reject'],
                        ]);

                        $kategoriIds = Kategori::where('id_konfigurasi', $konfigurasi->id_konfigurasi)
                            ->pluck('id_kategori');
                        if ($kategoriIds->isNotEmpty()) {
                            KataKunci::whereIn('id_kategori', $kategoriIds)->delete();
                            Kategori::whereIn('id_kategori', $kategoriIds)->delete();
                        }
                    } else {
                        $konfigurasi = Konfigurasi::create([
                            'id_konfigurasi' => (string) Str::uuid(),
                            'id_lowongan' => $fallbackLowonganId,
                            'Skor_lolos_otomatis' => $thresholdValues['auto_pass'],
                            'Skor_min' => $thresholdValues['min_screening'],
                            'Skor_gagal_otomatis' => $thresholdValues['auto_reject'],
                        ]);
                    }

                    $now = now()->format('Y-m-d H:i:s');
                    foreach (array_values($categories) as $index => $cat) {
                        $bobot = trim((string) ($cat['weight'] ?? '0%'));
                        if ($bobot !== '' && !str_ends_with($bobot, '%')) {
                            $bobot .= '%';
                        }

                        $kategori = Kategori::create([
                            'id_kategori' => (string) Str::uuid(),
                            'id_konfigurasi' => $konfigurasi->id_konfigurasi,
                            'urutan' => (string) ($index + 1),
                            'nama_kategori' => trim((string) ($cat['name'] ?? 'Kategori ' . ($index + 1))),
                            'bobot' => $bobot,
                            'kode_kategori' => $now,
                        ]);

                        foreach ($cat['chips'] ?? [] as $chip) {
                            $keyword = trim((string) $chip);
                            if ($keyword === '') {
                                continue;
                            }
                            KataKunci::create([
                                'id_kategori' => $kategori->id_kategori,
                                'kata_kunci' => mb_substr($keyword, 0, 100),
                            ]);
                        }
                    }
                });
            }
        }

        Storage::disk('local')->put('konfigurasi_penilaian.json', json_encode([
            'thresholds' => $thresholds,
            'categories' => $categories,
        ], JSON_PRETTY_PRINT));

        return back()->with('success', 'Konfigurasi penilaian berhasil disimpan.');
    }

    /**
     * Tampilkan halaman Profile Admin / HRD (HRD 13)
     */
    public function profile()
    {
        $hrd = auth('hrd')->user();

        return Inertia::render('HRD/Profile', [
            'hrd' => $hrd,
        ]);
    }

    /**
     * Update data Profile Admin / HRD
     */
    public function updateProfile(Request $request)
    {
        $hrd = auth('hrd')->user();

        $request->validate([
            'nama_pengguna' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:hrd,email,' . $hrd->id_hrd . ',id_hrd',
            'foto_profil' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ], [
            'nama_pengguna.required' => 'Nama pengguna harus diisi.',
            'email.required' => 'Email harus diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah digunakan oleh akun lain.',
            'foto_profil.image' => 'File foto profil harus berupa gambar.',
            'foto_profil.mimes' => 'Format foto profil harus JPG, JPEG, PNG, atau WEBP.',
            'foto_profil.max' => 'Ukuran foto profil maksimal 2MB.',
        ]);

        $data = [
            'nama_pengguna' => $request->nama_pengguna,
            'email' => $request->email,
        ];

        if ($request->boolean('hapus_foto')) {
            if ($hrd->foto_profil && Storage::disk('public')->exists($hrd->foto_profil)) {
                Storage::disk('public')->delete($hrd->foto_profil);
            }
            $data['foto_profil'] = null;
        }

        if ($request->hasFile('foto_profil')) {
            if ($hrd->foto_profil && Storage::disk('public')->exists($hrd->foto_profil)) {
                Storage::disk('public')->delete($hrd->foto_profil);
            }
            $data['foto_profil'] = $request->file('foto_profil')->store('profile-photos/hrd', 'public');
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

        $hrd->update($data);

        return back()->with('success', 'Profil Admin/HRD berhasil diperbarui.');
    }
}

