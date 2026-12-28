<?php

namespace Database\Seeders;

use App\Models\HRD;
use App\Models\Lowongan;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class LowonganSeeder extends Seeder
{
    /**
     * Seed data lowongan pekerjaan aktif.
     */
    public function run(): void
    {
        $hrd = HRD::where('email', 'adminhrd@gmail.com')->first()
            ?? HRD::where('email', 'hrd@blitzhire.com')->first();

        if (!$hrd) {
            return;
        }

        $positions = [
            [
                'posisi' => 'Senior Full-Stack Engineer',
                'lokasi' => 'Jakarta Selatan',
                'tipe_pekerjaan' => 'Full-Time',
                'departemen' => 'Engineering',
                'status_lowongan' => 'Aktif',
                'deskripsi' => 'Membangun aplikasi enterprise berbasis Laravel dan React untuk kebutuhan internal dan customer-facing.',
                'kualifikasi' => "- Minimal 3 tahun pengalaman backend/frontend\n- Menguasai PHP, Laravel, JavaScript, React\n- Mampu bekerja dalam tim cross-functional",
                'gaji_min' => 12000000,
                'gaji_max' => 22000000,
            ],
            [
                'posisi' => 'UI/UX Designer',
                'lokasi' => 'Bandung',
                'tipe_pekerjaan' => 'Full-Time',
                'departemen' => 'Design',
                'status_lowongan' => 'Aktif',
                'deskripsi' => 'Merancang pengalaman pengguna dan prototipe produk yang intuitif, responsif, dan menarik untuk platform BlitzHire.',
                'kualifikasi' => "- Memiliki portofolio desain digital\n- Mahir di Figma dan design system\n- Memahami user research dan usability testing",
                'gaji_min' => 9000000,
                'gaji_max' => 17000000,
            ],
            [
                'posisi' => 'Data Analyst',
                'lokasi' => 'Jakarta Pusat',
                'tipe_pekerjaan' => 'Hybrid',
                'departemen' => 'Product',
                'status_lowongan' => 'Aktif',
                'deskripsi' => 'Menganalisis performa produk, mengolah data, dan menyajikan insight untuk mendukung keputusan bisnis.',
                'kualifikasi' => "- Pengalaman BI tools seperti Looker atau Metabase\n- Menguasai SQL dan Excel\n- Memiliki kemampuan storytelling data",
                'gaji_min' => 10000000,
                'gaji_max' => 18000000,
            ],
            [
                'posisi' => 'QA Automation Engineer',
                'lokasi' => 'Yogyakarta',
                'tipe_pekerjaan' => 'Contract',
                'departemen' => 'Engineering',
                'status_lowongan' => 'Aktif',
                'deskripsi' => 'Menyusun dan menjalankan otomasi testing agar kualitas produk terjaga secara konsisten di setiap release.',
                'kualifikasi' => "- Memahami test plan dan test case\n- Pengalaman automation testing dengan Playwright atau Cypress\n- Familiar dengan CI/CD",
                'gaji_min' => 8000000,
                'gaji_max' => 15000000,
            ],
            [
                'posisi' => 'Product Manager',
                'lokasi' => 'Jakarta Selatan',
                'tipe_pekerjaan' => 'Full-Time',
                'departemen' => 'Product',
                'status_lowongan' => 'Aktif',
                'deskripsi' => 'Memimpin roadmap produk, menganalisis kebutuhan pasar, dan mengkoordinasikan prioritas fitur dari ide hingga launch.',
                'kualifikasi' => "- Minimal 4 tahun sebagai Product Manager\n- Memahami product lifecycle\n- Memiliki skill komunikasi dan analisis yang kuat",
                'gaji_min' => 15000000,
                'gaji_max' => 26000000,
            ],
        ];

        $tanggalBuka = Carbon::now()->subDays(10)->toDateString();
        $tanggalTutup = Carbon::now()->addDays(30)->toDateString();

        foreach ($positions as $job) {
            Lowongan::updateOrCreate(
                [
                    'id_hrd' => $hrd->id_hrd,
                    'posisi' => $job['posisi'],
                ],
                [
                    'lokasi' => $job['lokasi'],
                    'status_lowongan' => $job['status_lowongan'],
                    'tipe_pekerjaan' => $job['tipe_pekerjaan'],
                    'departemen' => $job['departemen'],
                    'deskripsi' => $job['deskripsi'],
                    'kualifikasi' => $job['kualifikasi'],
                    'tanggal_buka' => $tanggalBuka,
                    'tanggal_tutup' => $tanggalTutup,
                    'gaji_min' => $job['gaji_min'],
                    'gaji_max' => $job['gaji_max'],
                ]
            );
        }
    }
}
