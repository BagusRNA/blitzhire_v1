<?php

namespace App\Http\Controllers;

use App\Models\Lamaran;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ReportController extends Controller
{
    /**
     * Apply shared type and status filters across report queries.
     */
    private function applyFilters($query, Request $request, bool $includeStatus = true): array
    {
        $type = $request->input('type', $request->input('tipe'));
        $status = $request->input('status');
        $bulan = $request->input('bulan', $request->input('month'));
        $tahun = $request->input('tahun', $request->input('year'));
        $idsInput = $request->input('ids');
        $selectedIds = [];

        if (!empty($idsInput)) {
            $rawIds = is_array($idsInput) ? $idsInput : explode(',', (string) $idsInput);
            $selectedIds = array_values(array_filter(
                array_map(fn ($id) => is_numeric(trim((string) $id)) ? (int) trim((string) $id) : null, $rawIds),
                fn ($id) => $id !== null && $id > 0
            ));
            if (!empty($selectedIds)) {
                $query->whereIn('id_lamaran', $selectedIds);
            }
        }

        if ($type && $type !== 'Semua') {
            if (in_array(strtolower($type), ['magang', 'pkl', 'magang / pkl', 'internship', 'internship/pkl', 'internship / pkl'])) {
                $query->whereHas('lowongan', function ($q) {
                    $q->whereIn('tipe_pekerjaan', ['Magang', 'PKL', 'Magang / PKL', 'Internship', 'Internship/PKL', 'Internship / PKL'])
                        ->orWhere('tipe_pekerjaan', 'like', '%Magang%')
                        ->orWhere('tipe_pekerjaan', 'like', '%Intern%')
                        ->orWhere('tipe_pekerjaan', 'like', '%PKL%');
                });
            } elseif (in_array(strtolower($type), ['full-time', 'full time', 'fulltime'])) {
                $query->whereHas('lowongan', function ($q) {
                    $q->whereIn('tipe_pekerjaan', ['Full-Time', 'FULL-TIME', 'Full Time', 'Fulltime']);
                });
            } else {
                $query->whereHas('lowongan', function ($q) use ($type) {
                    $q->where('tipe_pekerjaan', $type);
                });
            }
        }

        if ($includeStatus && $status && $status !== 'Semua') {
            if ($status === 'Penawaran') {
                $query->whereIn('status_lamaran', ['Penawaran', 'Offer']);
            } elseif ($status === 'Wawancara') {
                $query->whereIn('status_lamaran', ['Wawancara', 'Interview']);
            } else {
                $query->where('status_lamaran', $status);
            }
        }

        if ($bulan && $bulan !== 'Semua' && is_numeric($bulan)) {
            $query->whereMonth('tanggal_lamaran', (int) $bulan);
        }

        if ($tahun && $tahun !== 'Semua' && is_numeric($tahun)) {
            $query->whereYear('tanggal_lamaran', (int) $tahun);
        }

        return [
            'type' => $type ?? 'Semua',
            'status' => $status ?? 'Semua',
            'bulan' => $bulan ?? 'Semua',
            'tahun' => $tahun ?? 'Semua',
        ];
    }

    /**
     * Fetch all applicants with their application status (with filter support HRD 11).
     */
    public function laporanPelamar(Request $request)
    {
        $query = Lamaran::with(['pelamar', 'lowongan', 'dokumen'])
            ->orderBy('tanggal_lamaran', 'desc');

        $filters = $this->applyFilters($query, $request);
        $data = $query->get();

        return Inertia::render('HRD/Laporan/Pelamar', [
            'laporan' => $data,
            'filters' => $filters,
        ]);
    }

    /**
     * Fetch all scheduled/completed interviews with candidate details (with filter support HRD 11).
     */
    public function laporanWawancara(Request $request)
    {
        $query = Lamaran::with(['pelamar', 'lowongan', 'wawancara'])
            ->whereHas('wawancara');

        $filters = $this->applyFilters($query, $request);
        $data = $query->get();

        return Inertia::render('HRD/Laporan/Wawancara', [
            'laporan' => $data,
            'filters' => $filters,
        ]);
    }

    /**
     * Fetch only applicants whose status_lamaran is 'Diterima' or offer accepted (with filter support HRD 11).
     */
    public function laporanDiterima(Request $request)
    {
        $query = Lamaran::with(['pelamar', 'lowongan', 'penawaran'])
            ->where(function ($q) {
                $q->where('status_lamaran', 'Diterima')
                    ->orWhereHas('penawaran', function ($sub) {
                        $sub->where('status_penawaran', 'Diterima');
                    });
            });

        $filters = $this->applyFilters($query, $request, false);
        $data = $query->get();

        return Inertia::render('HRD/Laporan/Diterima', [
            'laporan' => $data,
            'filters' => [
                'type' => $filters['type'],
                'bulan' => $filters['bulan'],
                'tahun' => $filters['tahun'],
            ],
        ]);
    }
}
