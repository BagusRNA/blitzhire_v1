<?php

namespace Database\Seeders;

use App\Models\DokumenPelamar;
use App\Models\JadwalWawancara;
use App\Models\Lamaran;
use App\Models\Lowongan;
use App\Models\Pelamar;
use App\Models\Penawaran;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class LamaranSeeder extends Seeder
{
    /**
     * Seed alur lamaran lengkap lintas tahap pipeline (Screening, Wawancara,
     * Penawaran, Pending, Diterima, Ditolak) beserta dokumen, jadwal wawancara,
     * dan penawaran.
     */
    public function run(): void
    {
        $pelamarByEmail = Pelamar::all()->keyBy('email');
        $lowonganByPosisi = Lowongan::all()->keyBy('posisi');

        $applications = [
            [
                'email' => 'adit.pratama@gmail.com',
                'posisi' => 'Senior Full-Stack Engineer',
                'status_lamaran' => 'Screening',
                'days_ago' => 7,
                'skor_kecocokan' => 81.50,
                'cv_file' => 'adit_cv.pdf',
                'cv_text' => 'Adit Pratama S1 Teknik Informatika Laravel React PHP JavaScript SQL Full-Stack 3 tahun pengalaman Teamwork Problem Solving',
                'dokumen_tambahan' => [],
            ],
            [
                'email' => 'bunga.lestari@gmail.com',
                'posisi' => 'UI/UX Designer',
                'status_lamaran' => 'Screening',
                'days_ago' => 6,
                'skor_kecocokan' => 76.00,
                'cv_file' => 'bunga_cv.pdf',
                'cv_text' => 'Bunga Lestari D3 Desain Komunikasi Visual Figma UI/UX Design System Usability Testing Prototyping Portofolio',
                'dokumen_tambahan' => [
                    [
                        'jenis_dokumen' => 'Portofolio',
                        'file_dokumen' => 'bunga_portofolio.pdf',
                        'text' => 'Portofolio UI/UX Design Bunga Lestari Figma Design System Mobile App Web App',
                    ],
                ],
            ],
            [
                'email' => 'candra.wijaya@gmail.com',
                'posisi' => 'Data Analyst',
                'status_lamaran' => 'Wawancara',
                'days_ago' => 9,
                'skor_kecocokan' => 88.25,
                'cv_file' => 'candra_cv.pdf',
                'cv_text' => 'Candra Wijaya S1 Statistika SQL Excel Looker Metabase Data Analyst Storytelling Komunikasi Problem Solving',
                'dokumen_tambahan' => [],
                'wawancara' => [
                    'tanggal_wawancara' => Carbon::now()->addDays(2)->setTime(10, 0, 0),
                    'lokasi' => 'Google Meet',
                    'interviewer' => 'Head of Product',
                    'status_wawancara' => 'Terjadwal',
                    'format_wawancara' => 'Online',
                    'link_meeting' => 'https://meet.google.com/xyz-abcd-efg',
                    'catatan' => JadwalWawancara::HRD_NOTE_MARKER . "\nDiskusikan analisis bisnis dan prioritas KPI produk.",
                    'hasil_assigment' => null,
                ],
            ],
            [
                'email' => 'desi.rahma@gmail.com',
                'posisi' => 'QA Automation Engineer',
                'status_lamaran' => 'Wawancara',
                'days_ago' => 8,
                'skor_kecocokan' => 84.75,
                'cv_file' => 'desi_cv.pdf',
                'cv_text' => 'Desi Rahma S1 Teknik Elektro QA Automation Engineer Playwright Cypress CI/CD Test Plan Test Case',
                'dokumen_tambahan' => [],
                'wawancara' => [
                    'tanggal_wawancara' => Carbon::now()->subDays(2)->setTime(13, 30, 0),
                    'lokasi' => 'Google Meet',
                    'interviewer' => 'Engineering Manager',
                    'status_wawancara' => 'Selesai',
                    'format_wawancara' => 'Online',
                    'link_meeting' => 'https://meet.google.com/qa-session-demo',
                    'catatan' => JadwalWawancara::HRD_NOTE_MARKER . "\nPemahaman QA automation sudah bagus dan komunikasi tim cukup kuat.",
                    'hasil_assigment' => 'Lolos ke tahap selanjutnya untuk kandidat yang dinilai mampu mengelola test strategy.',
                ],
            ],
            [
                'email' => 'eko.setiawan@gmail.com',
                'posisi' => 'Senior Full-Stack Engineer',
                'status_lamaran' => 'Penawaran',
                'days_ago' => 12,
                'skor_kecocokan' => 90.40,
                'cv_file' => 'eko_cv.pdf',
                'cv_text' => 'Eko Setiawan S1 Teknik Komputer Laravel React PHP Tailwind SQL Full-Stack 4 tahun pengalaman Leadership',
                'dokumen_tambahan' => [],
                'penawaran' => [
                    'nominal_gaji' => 18500000,
                    'posisi_kerja' => 'Senior Full-Stack Engineer',
                    'lokasi_kerja' => 'Jakarta Selatan',
                    'status_penawaran' => 'Menunggu',
                    'tanggal_penawaran' => Carbon::now()->subDays(2)->toDateString(),
                ],
            ],
            [
                'email' => 'farah.nabilah@gmail.com',
                'posisi' => 'Product Manager',
                'status_lamaran' => 'Penawaran',
                'days_ago' => 11,
                'skor_kecocokan' => 93.10,
                'cv_file' => 'farah_cv.pdf',
                'cv_text' => 'Farah Nabilah S1 Manajemen Product Manager Roadmap Product Lifecycle Leadership Komunikasi 4 tahun pengalaman',
                'dokumen_tambahan' => [],
                'penawaran' => [
                    'nominal_gaji' => 22000000,
                    'posisi_kerja' => 'Product Manager',
                    'lokasi_kerja' => 'Jakarta Selatan',
                    'status_penawaran' => 'Menunggu',
                    'tanggal_penawaran' => Carbon::now()->subDays(4)->toDateString(),
                ],
            ],
            [
                'email' => 'gita.mariana@gmail.com',
                'posisi' => 'Data Analyst',
                'status_lamaran' => 'Diterima',
                'days_ago' => 14,
                'skor_kecocokan' => 95.20,
                'cv_file' => 'gita_cv.pdf',
                'cv_text' => 'Gita Mariana S1 Sistem Informasi SQL Excel Looker Metabase Data Analyst Dashboard Komunikasi Leadership',
                'dokumen_tambahan' => [
                    [
                        'jenis_dokumen' => 'KTP',
                        'file_dokumen' => 'gita_ktp.pdf',
                        'text' => 'Dokumen KTP Gita Mariana - Contoh Berkas Seed',
                    ],
                    [
                        'jenis_dokumen' => 'Ijazah',
                        'file_dokumen' => 'gita_ijazah.pdf',
                        'text' => 'Ijazah S1 Sistem Informasi Gita Mariana - Contoh Berkas Seed',
                    ],
                    [
                        'jenis_dokumen' => 'Surat Keputusan',
                        'file_dokumen' => 'SK_Gita_Mariana.pdf',
                        'text' => 'Surat Keputusan Penerimaan Karyawan BlitzHire - Gita Mariana - Posisi Data Analyst',
                    ],
                ],
                'penawaran' => [
                    'nominal_gaji' => 17500000,
                    'posisi_kerja' => 'Data Analyst',
                    'lokasi_kerja' => 'Jakarta Pusat',
                    'status_penawaran' => 'Diterima',
                    'tanggal_penawaran' => Carbon::now()->subDays(3)->toDateString(),
                ],
            ],
            [
                'email' => 'hendra.putra@gmail.com',
                'posisi' => 'Product Manager',
                'status_lamaran' => 'Ditolak',
                'days_ago' => 10,
                'skor_kecocokan' => 61.00,
                'cv_file' => 'hendra_cv.pdf',
                'cv_text' => 'Hendra Putra S1 Manajemen Bisnis Sales Operasional Komunikasi',
                'dokumen_tambahan' => [],
                'penawaran' => [
                    'nominal_gaji' => 18000000,
                    'posisi_kerja' => 'Product Manager',
                    'lokasi_kerja' => 'Jakarta Selatan',
                    'status_penawaran' => 'Ditolak',
                    'tanggal_penawaran' => Carbon::now()->subDays(1)->toDateString(),
                ],
            ],
            [
                'email' => 'pelamar@gmail.com',
                'posisi' => 'Senior Full-Stack Engineer',
                'status_lamaran' => 'Wawancara',
                'days_ago' => 5,
                'skor_kecocokan' => 89.50,
                'cv_file' => 'pelamar_cv.pdf',
                'cv_text' => 'Pelamar Demo S1 Teknik Informatika Laravel React PHP JavaScript Tailwind SQL Full-Stack 3 tahun pengalaman',
                'dokumen_tambahan' => [
                    [
                        'jenis_dokumen' => 'Portofolio',
                        'file_dokumen' => 'pelamar_portofolio.pdf',
                        'text' => 'Portofolio Aplikasi Web Laravel React - Pelamar Demo',
                    ],
                ],
                'wawancara' => [
                    'tanggal_wawancara' => Carbon::now()->addDays(2)->setTime(14, 0, 0),
                    'lokasi' => 'Google Meet',
                    'interviewer' => 'Head of Engineering',
                    'status_wawancara' => 'Terjadwal',
                    'format_wawancara' => 'Online',
                    'link_meeting' => 'https://meet.google.com/blitz-hire-demo',
                    'catatan' => JadwalWawancara::HRD_NOTE_MARKER . "\nWawancara teknis dan diskusi arsitektur sistem.",
                    'hasil_assigment' => null,
                ],
            ],
            [
                'email' => 'pelamar@gmail.com',
                'posisi' => 'Product Manager',
                'status_lamaran' => 'Pending',
                'days_ago' => 7,
                'skor_kecocokan' => 92.00,
                'cv_file' => 'pelamar_cv.pdf',
                'cv_text' => 'Pelamar Demo S1 Teknik Informatika Product Manager Roadmap Lifecycle SQL Komunikasi Leadership Teamwork',
                'dokumen_tambahan' => [
                    [
                        'jenis_dokumen' => 'KTP',
                        'file_dokumen' => 'pelamar_ktp.pdf',
                        'text' => 'Dokumen KTP Pelamar Demo - Contoh Berkas Seed',
                    ],
                    [
                        'jenis_dokumen' => 'SKCK',
                        'file_dokumen' => 'pelamar_skck.pdf',
                        'text' => 'Dokumen SKCK Pelamar Demo - Contoh Berkas Seed',
                    ],
                ],
                'penawaran' => [
                    'nominal_gaji' => 21000000,
                    'posisi_kerja' => 'Product Manager',
                    'lokasi_kerja' => 'Jakarta Selatan',
                    'status_penawaran' => 'Diterima',
                    'tanggal_penawaran' => Carbon::now()->subDays(1)->toDateString(),
                ],
            ],
        ];

        foreach ($applications as $app) {
            $pelamar = $pelamarByEmail->get($app['email']);
            $lowongan = $lowonganByPosisi->get($app['posisi']);

            if (!$pelamar || !$lowongan) {
                continue;
            }

            $lamaran = Lamaran::updateOrCreate(
                [
                    'id_pelamar' => $pelamar->id_pelamar,
                    'id_lowongan' => $lowongan->id_lowongan,
                ],
                [
                    'tanggal_lamaran' => Carbon::now()->subDays($app['days_ago'])->toDateString(),
                    'status_lamaran' => $app['status_lamaran'],
                    'skor_kecocokan' => $app['skor_kecocokan'],
                ]
            );

            // Seed CV / Resume dengan file PDF minimal yang valid agar bisa dilihat/diunduh
            $cvPath = 'pelamar/dokumen/seed_' . $app['cv_file'];
            $this->ensureMinimalPdf($cvPath, $app['cv_text']);

            DokumenPelamar::updateOrCreate(
                [
                    'id_lamaran' => $lamaran->id_lamaran,
                    'jenis_dokumen' => 'CV / Resume',
                ],
                [
                    'file_dokumen' => $app['cv_file'],
                    'path_file' => $cvPath,
                    'tanggal_upload' => Carbon::now()->subDays(max(1, $app['days_ago'] - 1)),
                ]
            );

            foreach ($app['dokumen_tambahan'] as $doc) {
                $docPath = 'pelamar/dokumen/seed_' . $doc['file_dokumen'];
                $this->ensureMinimalPdf($docPath, $doc['text']);

                DokumenPelamar::updateOrCreate(
                    [
                        'id_lamaran' => $lamaran->id_lamaran,
                        'jenis_dokumen' => $doc['jenis_dokumen'],
                    ],
                    [
                        'file_dokumen' => $doc['file_dokumen'],
                        'path_file' => $docPath,
                        'tanggal_upload' => Carbon::now()->subDays(1),
                    ]
                );
            }

            if (!empty($app['wawancara'])) {
                $w = $app['wawancara'];
                JadwalWawancara::updateOrCreate(
                    [
                        'id_lamaran' => $lamaran->id_lamaran,
                        'interviewer' => $w['interviewer'],
                    ],
                    [
                        'tanggal_wawancara' => $w['tanggal_wawancara'],
                        'lokasi' => $w['lokasi'],
                        'status_wawancara' => $w['status_wawancara'],
                        'format_wawancara' => $w['format_wawancara'],
                        'link_meeting' => $w['link_meeting'],
                        'catatan' => $w['catatan'],
                        'hasil_assigment' => $w['hasil_assigment'],
                    ]
                );
            }

            if (!empty($app['penawaran'])) {
                $p = $app['penawaran'];
                Penawaran::updateOrCreate(
                    [
                        'id_lamaran' => $lamaran->id_lamaran,
                        'posisi_kerja' => $p['posisi_kerja'],
                    ],
                    [
                        'nominal_gaji' => $p['nominal_gaji'],
                        'lokasi_kerja' => $p['lokasi_kerja'],
                        'status_penawaran' => $p['status_penawaran'],
                        'tanggal_penawaran' => $p['tanggal_penawaran'],
                    ]
                );
            }
        }
    }

    /**
     * Membuat file PDF 1.4 minimal yang valid di disk local agar fitur preview/download
     * dan ScoringService dapat membaca berkas seed secara nyata.
     */
    private function ensureMinimalPdf(string $relativePath, string $text): void
    {
        if (Storage::disk('local')->exists($relativePath)) {
            return;
        }

        $safeText = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
        $stream = "BT /F1 11 Tf 40 750 Td ({$safeText}) Tj ET";
        $len = strlen($stream);

        $objects = [
            1 => "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n",
            2 => "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n",
            3 => "3 0 obj\n<< /Type /Page /Parent 2 0 R /Resources << /Font << /F1 4 0 R >> >> /MediaBox [0 0 612 792] /Contents 5 0 R >>\nendobj\n",
            4 => "4 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n",
            5 => "5 0 obj\n<< /Length {$len} >>\nstream\n{$stream}\nendstream\nendobj\n",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [0 => 0];
        foreach ($objects as $num => $obj) {
            $offsets[$num] = strlen($pdf);
            $pdf .= $obj;
        }

        $xrefPos = strlen($pdf);
        $count = count($objects) + 1;
        $pdf .= "xref\n0 {$count}\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= "trailer\n<< /Size {$count} /Root 1 0 R >>\nstartxref\n{$xrefPos}\n%%EOF\n";

        Storage::disk('local')->put($relativePath, $pdf);
    }
}
