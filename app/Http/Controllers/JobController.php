<?php

namespace App\Http\Controllers;

use App\Models\Lamaran;
use App\Models\Lowongan;
use App\Models\Penawaran;
use Illuminate\Http\Request;
use Inertia\Inertia;

class JobController extends Controller
{
    private function computeLandingStats(): array
    {
        $totalOffers = Penawaran::count();
        $acceptedOffers = Penawaran::where('status_penawaran', 'Diterima')->count();
        $offerAcceptanceRate = $totalOffers > 0 ? (int) round(($acceptedOffers / $totalOffers) * 100) : 0;

        $activeJobsQuery = Lowongan::where('status_lowongan', 'Aktif');

        return [
            'jobs' => (clone $activeJobsQuery)->count(),
            'hired' => Lamaran::where('status_lamaran', 'Diterima')->count(),
            'offer_acceptance_rate' => $offerAcceptanceRate,
            'fulltime' => (clone $activeJobsQuery)->where(function ($q) {
                $q->whereIn('tipe_pekerjaan', ['Full-Time', 'FULL-TIME', 'Full Time', 'Fulltime'])
                    ->orWhereRaw('LOWER(tipe_pekerjaan) LIKE ?', ['%full%']);
            })->count(),
            'internship' => (clone $activeJobsQuery)->where(function ($q) {
                $q->whereIn('tipe_pekerjaan', ['Magang', 'PKL', 'Magang / PKL', 'Internship', 'Internship/PKL', 'Internship / PKL'])
                    ->orWhere('tipe_pekerjaan', 'like', '%Intern%')
                    ->orWhere('tipe_pekerjaan', 'like', '%Magang%')
                    ->orWhere('tipe_pekerjaan', 'like', '%PKL%');
            })->count(),
        ];
    }

    public function landing()
    {
        $stats = $this->computeLandingStats();
        $recentJobs = Lowongan::where('status_lowongan', 'Aktif')->latest()->take(3)->get();

        return Inertia::render('Public/LandingPage', [
            'stats' => $stats,
            'recentJobs' => $recentJobs,
        ])->toResponse(request())->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    public function landingStats()
    {
        return response()
            ->json($this->computeLandingStats())
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    public function index(Request $request)
    {
        $search = trim((string) $request->input('search', ''));
        $type = trim((string) $request->input('type', ''));

        $query = Lowongan::query()
            ->where('status_lowongan', 'Aktif');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $term = "%{$search}%";

                $q->where('posisi', 'like', $term)
                    ->orWhere('departemen', 'like', $term)
                    ->orWhere('lokasi', 'like', $term)
                    ->orWhere('deskripsi', 'like', $term)
                    ->orWhere('kualifikasi', 'like', $term);
            });
        }

        if ($type !== '' && $type !== 'Semua') {
            if (in_array(strtolower($type), ['internship/pkl', 'magang / pkl', 'magang', 'pkl', 'internship', 'internship / pkl'])) {
                $query->where(function ($q) {
                    $q->whereIn('tipe_pekerjaan', ['Internship/PKL', 'Magang / PKL', 'Magang', 'PKL', 'Internship'])
                      ->orWhere('tipe_pekerjaan', 'like', '%Magang%')
                      ->orWhere('tipe_pekerjaan', 'like', '%PKL%')
                      ->orWhere('tipe_pekerjaan', 'like', '%Intern%');
                });
            } else {
                $query->where('tipe_pekerjaan', $type);
            }
        }

        $jobs = $query->orderBy('created_at', 'desc')->get();

        $filterOptions = ['Full-Time', 'Internship/PKL'];

        return Inertia::render('Jobs/Index', [
            'jobs' => $jobs,
            'filterOptions' => $filterOptions,
            'filters' => [
                'search' => $search,
                'type' => $type !== '' ? $type : 'Semua',
            ],
        ]);
    }

    public function show($id_lowongan)
    {
        $job = Lowongan::findOrFail($id_lowongan);

        $pelamarId = auth('pelamar')->id();
        $hasActiveApplication = false;
        $applicationStatus = null;
        $wasRejectedBefore = false;
        $pelamarSosialMedia = [];
        if ($pelamarId) {
            $latestApplication = \App\Models\Lamaran::where('id_pelamar', $pelamarId)
                ->where('id_lowongan', $id_lowongan)
                ->latest('id_lamaran')
                ->first();

            $applicationStatus = $latestApplication?->status_lamaran;
            $hasActiveApplication = $latestApplication !== null && $latestApplication->status_lamaran !== 'Ditolak';
            $wasRejectedBefore = \App\Models\Lamaran::where('id_pelamar', $pelamarId)
                ->where('id_lowongan', $id_lowongan)
                ->where('status_lamaran', 'Ditolak')
                ->exists();

            if (\Illuminate\Support\Facades\Schema::hasTable('sosial_media')) {
                $pelamarSosialMedia = \App\Models\SosialMedia::where('id_pelamar', $pelamarId)
                    ->get(['id_sosmed', 'platform', 'link_sosmed'])
                    ->toArray();
            }
        }

        return Inertia::render('Jobs/Show', [
            'job' => $job,
            'hasActiveApplication' => $hasActiveApplication,
            'applicationStatus' => $applicationStatus,
            'wasRejectedBefore' => $wasRejectedBefore,
            'pelamarSosialMedia' => $pelamarSosialMedia,
        ]);
    }

    public function kelolaJob(Request $request)
    {
        $search = trim((string) $request->input('keyword', $request->input('search', '')));
        $status = trim((string) $request->input('status', 'Semua'));
        $type = trim((string) $request->input('type', 'Semua'));

        $query = Lowongan::query();

        if ($search !== '') {
            $term = "%{$search}%";
            $query->where(function ($q) use ($term) {
                $q->where('posisi', 'like', $term)
                  ->orWhere('departemen', 'like', $term)
                  ->orWhere('lokasi', 'like', $term);
            });
        }

        if ($status !== '' && $status !== 'Semua') {
            $query->where('status_lowongan', $status);
        }

        if ($type !== '' && $type !== 'Semua') {
            if (in_array(strtolower($type), ['internship', 'internship/pkl', 'internship / pkl', 'magang', 'magang / pkl', 'pkl'])) {
                $query->where(function ($q) {
                    $q->whereIn('tipe_pekerjaan', ['Internship/PKL', 'Internship / PKL', 'Magang / PKL', 'Magang', 'PKL', 'Internship'])
                      ->orWhere('tipe_pekerjaan', 'like', '%Intern%')
                      ->orWhere('tipe_pekerjaan', 'like', '%Magang%')
                      ->orWhere('tipe_pekerjaan', 'like', '%PKL%');
                });
            } else {
                $query->where('tipe_pekerjaan', $type);
            }
        }

        $jobs = $query->orderBy('created_at', 'desc')->get();

        return Inertia::render('HRD/KelolaJob', [
            'jobs' => $jobs,
            'filters' => [
                'keyword' => $search,
                'status' => $status,
                'type' => $type,
            ]
        ]);
    }

    public function create()
    {
        $config = HRDController::getSavedKonfigurasiData();

        return Inertia::render('HRD/EditLowongan', [
            'lowongan' => null,
            'isEdit' => false,
            'atsConfig' => $config['atsSummary'],
        ]);
    }

    public function store(Request $request)
    {
        $hrdId = auth('hrd')->id() ?? \App\Models\HRD::first()?->id_hrd ?? 1;

        $isDraft = ($request->input('status_lowongan') === 'Draft');

        $rules = [
            'posisi' => 'required|string|max:100',
            'departemen' => $isDraft ? 'nullable|string|max:100' : 'required|string|max:100',
            'lokasi' => $isDraft ? 'nullable|string|max:100' : 'required|string|max:100',
            'tipe_pekerjaan' => 'nullable|string|max:50',
            'status_lowongan' => 'required|string|in:Aktif,Draft,Tutup',
            'gaji_min' => 'nullable|numeric|min:0',
            'gaji_max' => 'nullable|numeric|min:0',
            'tanggal_buka' => 'nullable|date',
            'tanggal_tutup' => 'nullable|date',
            'deskripsi' => $isDraft ? 'nullable|string' : 'required|string',
            'kualifikasi' => 'nullable|string',
        ];

        $validated = $request->validate($rules, [
            'posisi.required' => 'Posisi pekerjaan wajib diisi.',
            'departemen.required' => 'Masih ada kolom kosong!',
            'lokasi.required' => 'Masih ada kolom kosong!',
            'deskripsi.required' => 'Masih ada kolom kosong!',
        ]);

        $validated['id_hrd'] = $hrdId;
        $validated['departemen'] = $validated['departemen'] ?? 'Product & Design';
        $validated['lokasi'] = $validated['lokasi'] ?? '-';
        $validated['tipe_pekerjaan'] = $validated['tipe_pekerjaan'] ?? 'Full-Time';
        $validated['deskripsi'] = $validated['deskripsi'] ?? '-';
        if (Lowongan::isInternshipType($validated['tipe_pekerjaan'])) {
            $validated['gaji_min'] = 0;
            $validated['gaji_max'] = 0;
        } else {
            $validated['gaji_min'] = $validated['gaji_min'] ?? 0;
            $validated['gaji_max'] = $validated['gaji_max'] ?? 0;
        }
        $validated['kualifikasi'] = $validated['kualifikasi'] ?? '-';
        $validated['tanggal_buka'] = $validated['tanggal_buka'] ?? now()->toDateString();
        $validated['tanggal_tutup'] = $validated['tanggal_tutup'] ?? now()->addDays(30)->toDateString();

        $job = Lowongan::create($validated);

        // Optional default ATS configuration
        try {
            $atsSummary = HRDController::getSavedKonfigurasiData()['atsSummary'];
            \App\Models\Konfigurasi::firstOrCreate(
                ['id_lowongan' => $job->id_lowongan],
                [
                    'id_konfigurasi' => (string) \Illuminate\Support\Str::uuid(),
                    'Skor_lolos_otomatis' => (int) str_replace('%', '', $atsSummary['auto_pass'] ?? '85'),
                    'Skor_min' => (int) str_replace('%', '', $atsSummary['min_screening'] ?? '60'),
                    'Skor_gagal_otomatis' => (int) str_replace('%', '', $atsSummary['auto_reject'] ?? '40'),
                ]
            );
        } catch (\Throwable $e) {
            // Ignore if already exists or table structure variation
        }

        $msg = $isDraft ? 'Berhasil tersimpan sebagai draft!' : 'Lowongan berhasil di posting!';
        return redirect()->route('hrd.kelola-job')->with('success', $msg);
    }

    public function edit($id_lowongan)
    {
        $lowongan = Lowongan::where('id_lowongan', $id_lowongan)->firstOrFail();
        $config = HRDController::getSavedKonfigurasiData();

        return Inertia::render('HRD/EditLowongan', [
            'lowongan' => $lowongan,
            'isEdit' => true,
            'atsConfig' => $config['atsSummary'],
        ]);
    }

    public function update(Request $request, $id_lowongan)
    {
        $lowongan = Lowongan::where('id_lowongan', $id_lowongan)->firstOrFail();

        $isDraft = ($request->input('status_lowongan') === 'Draft');

        $rules = [
            'posisi' => 'required|string|max:100',
            'departemen' => $isDraft ? 'nullable|string|max:100' : 'required|string|max:100',
            'lokasi' => $isDraft ? 'nullable|string|max:100' : 'required|string|max:100',
            'tipe_pekerjaan' => 'nullable|string|max:50',
            'status_lowongan' => 'required|string|in:Aktif,Draft,Tutup',
            'gaji_min' => 'nullable|numeric|min:0',
            'gaji_max' => 'nullable|numeric|min:0',
            'tanggal_buka' => 'nullable|date',
            'tanggal_tutup' => 'nullable|date',
            'deskripsi' => $isDraft ? 'nullable|string' : 'required|string',
            'kualifikasi' => 'nullable|string',
        ];

        $validated = $request->validate($rules, [
            'posisi.required' => 'Posisi pekerjaan wajib diisi.',
            'departemen.required' => 'Masih ada kolom kosong!',
            'lokasi.required' => 'Masih ada kolom kosong!',
            'deskripsi.required' => 'Masih ada kolom kosong!',
        ]);

        $validated['departemen'] = $validated['departemen'] ?? $lowongan->departemen ?? 'Product & Design';
        $validated['lokasi'] = $validated['lokasi'] ?? $lowongan->lokasi ?? '-';
        $validated['tipe_pekerjaan'] = $validated['tipe_pekerjaan'] ?? $lowongan->tipe_pekerjaan ?? 'Full-Time';
        $validated['deskripsi'] = $validated['deskripsi'] ?? $lowongan->deskripsi ?? '-';
        if (Lowongan::isInternshipType($validated['tipe_pekerjaan'])) {
            $validated['gaji_min'] = 0;
            $validated['gaji_max'] = 0;
        } else {
            $validated['gaji_min'] = $validated['gaji_min'] ?? 0;
            $validated['gaji_max'] = $validated['gaji_max'] ?? 0;
        }
        $validated['kualifikasi'] = $validated['kualifikasi'] ?? $lowongan->kualifikasi ?? '-';

        $lowongan->update($validated);

        $msg = $isDraft ? 'Berhasil tersimpan sebagai draft!' : 'Perubahan berhasil disimpan!';
        return redirect()->route('hrd.kelola-job')->with('success', $msg);
    }

    public function destroy($id_lowongan)
    {
        $lowongan = Lowongan::where('id_lowongan', $id_lowongan)->firstOrFail();
        $lowongan->delete();

        return redirect()->route('hrd.kelola-job')->with('success', 'Berhasil dihapus!');
    }
}
