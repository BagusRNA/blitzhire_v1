<?php

namespace Database\Seeders;

use App\Models\KataKunci;
use App\Models\Kategori;
use App\Models\Konfigurasi;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class KonfigurasiPenilaianSeeder extends Seeder
{
    /**
     * Seed konfigurasi penilaian ATS global (id_lowongan = null),
     * kategori pembobotan, dan kata kunci sesuai default HRDController.
     */
    public function run(): void
    {
        $konfigurasi = Konfigurasi::whereNull('id_lowongan')->first();

        if ($konfigurasi) {
            $konfigurasi->update([
                'Skor_min' => 60,
                'Skor_gagal_otomatis' => 40,
                'Skor_lolos_otomatis' => 85,
            ]);

            $existingKategoriIds = Kategori::where('id_konfigurasi', $konfigurasi->id_konfigurasi)
                ->pluck('id_kategori');

            if ($existingKategoriIds->isNotEmpty()) {
                KataKunci::whereIn('id_kategori', $existingKategoriIds)->delete();
                Kategori::whereIn('id_kategori', $existingKategoriIds)->delete();
            }
        } else {
            $konfigurasi = Konfigurasi::create([
                'id_konfigurasi' => (string) Str::uuid(),
                'id_lowongan' => null,
                'Skor_min' => 60,
                'Skor_gagal_otomatis' => 40,
                'Skor_lolos_otomatis' => 85,
            ]);
        }

        $categories = [
            [
                'urutan' => '1',
                'nama_kategori' => 'Pendidikan',
                'bobot' => '20%',
                'kata_kunci' => ['S1', 'S2', 'Teknik', 'Informatika'],
            ],
            [
                'urutan' => '2',
                'nama_kategori' => 'Pengalaman Kerja',
                'bobot' => '35%',
                'kata_kunci' => ['3 tahun pengalaman', 'Internship', 'Full-Stack', 'UI/UX'],
            ],
            [
                'urutan' => '3',
                'nama_kategori' => 'Technical Skills',
                'bobot' => '30%',
                'kata_kunci' => ['Figma', 'React', 'Laravel', 'PHP', 'Tailwind', 'SQL'],
            ],
            [
                'urutan' => '4',
                'nama_kategori' => 'Soft Skills',
                'bobot' => '15%',
                'kata_kunci' => ['Komunikasi', 'Teamwork', 'Problem Solving', 'Leadership'],
            ],
        ];

        $now = now();

        foreach ($categories as $cat) {
            $kategori = Kategori::create([
                'id_kategori' => (string) Str::uuid(),
                'id_konfigurasi' => $konfigurasi->id_konfigurasi,
                'urutan' => $cat['urutan'],
                'nama_kategori' => $cat['nama_kategori'],
                'bobot' => $cat['bobot'],
                'kode_kategori' => $now,
            ]);

            foreach ($cat['kata_kunci'] as $keyword) {
                KataKunci::create([
                    'id_kategori' => $kategori->id_kategori,
                    'kata_kunci' => $keyword,
                ]);
            }
        }
    }
}
