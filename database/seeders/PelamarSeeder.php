<?php

namespace Database\Seeders;

use App\Models\Pelamar;
use App\Models\SosialMedia;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class PelamarSeeder extends Seeder
{
    /**
     * Seed data pelamar (kredensial login dipertahankan),
     * sinkronisasi ke tabel users (sesuai alur registrasi Pelamar-6),
     * dan data awal sosial_media.
     */
    public function run(): void
    {
        $candidates = [
            [
                'nama_lengkap' => 'Adit Pratama',
                'email' => 'adit.pratama@gmail.com',
                'kata_sandi' => 'password',
                'nomor_hp' => '081234560001',
                'alamat' => 'Jl. Cempaka No. 12, Jakarta',
                'pendidikan_terakhir' => 'S1 Teknik Informatika',
                'sosial_media' => [
                    ['platform' => 'LinkedIn', 'link_sosmed' => 'https://linkedin.com/in/adit-pratama'],
                    ['platform' => 'GitHub', 'link_sosmed' => 'https://github.com/aditpratama'],
                ],
            ],
            [
                'nama_lengkap' => 'Bunga Lestari',
                'email' => 'bunga.lestari@gmail.com',
                'kata_sandi' => 'password',
                'nomor_hp' => '081234560002',
                'alamat' => 'Jl. Mawar No. 8, Bandung',
                'pendidikan_terakhir' => 'D3 Desain Komunikasi Visual',
                'sosial_media' => [
                    ['platform' => 'LinkedIn', 'link_sosmed' => 'https://linkedin.com/in/bunga-lestari'],
                    ['platform' => 'Portfolio', 'link_sosmed' => 'https://behance.net/bungalestari'],
                ],
            ],
            [
                'nama_lengkap' => 'Candra Wijaya',
                'email' => 'candra.wijaya@gmail.com',
                'kata_sandi' => 'password',
                'nomor_hp' => '081234560003',
                'alamat' => 'Jl. Merdeka No. 5, Surabaya',
                'pendidikan_terakhir' => 'S1 Statistika',
                'sosial_media' => [
                    ['platform' => 'LinkedIn', 'link_sosmed' => 'https://linkedin.com/in/candra-wijaya'],
                ],
            ],
            [
                'nama_lengkap' => 'Desi Rahma',
                'email' => 'desi.rahma@gmail.com',
                'kata_sandi' => 'password',
                'nomor_hp' => '081234560004',
                'alamat' => 'Jl. Kenanga No. 21, Yogyakarta',
                'pendidikan_terakhir' => 'S1 Teknik Elektro',
                'sosial_media' => [
                    ['platform' => 'LinkedIn', 'link_sosmed' => 'https://linkedin.com/in/desi-rahma'],
                    ['platform' => 'GitHub', 'link_sosmed' => 'https://github.com/desirahma'],
                ],
            ],
            [
                'nama_lengkap' => 'Eko Setiawan',
                'email' => 'eko.setiawan@gmail.com',
                'kata_sandi' => 'password',
                'nomor_hp' => '081234560005',
                'alamat' => 'Jl. Diponegoro No. 17, Semarang',
                'pendidikan_terakhir' => 'S1 Teknik Komputer',
                'sosial_media' => [
                    ['platform' => 'LinkedIn', 'link_sosmed' => 'https://linkedin.com/in/eko-setiawan'],
                    ['platform' => 'GitHub', 'link_sosmed' => 'https://github.com/ekosetiawan'],
                ],
            ],
            [
                'nama_lengkap' => 'Farah Nabilah',
                'email' => 'farah.nabilah@gmail.com',
                'kata_sandi' => 'password',
                'nomor_hp' => '081234560006',
                'alamat' => 'Jl. Panjang No. 2, Bekasi',
                'pendidikan_terakhir' => 'S1 Manajemen',
                'sosial_media' => [
                    ['platform' => 'LinkedIn', 'link_sosmed' => 'https://linkedin.com/in/farah-nabilah'],
                ],
            ],
            [
                'nama_lengkap' => 'Gita Mariana',
                'email' => 'gita.mariana@gmail.com',
                'kata_sandi' => 'password',
                'nomor_hp' => '081234560007',
                'alamat' => 'Jl. Cikini No. 40, Jakarta',
                'pendidikan_terakhir' => 'S1 Sistem Informasi',
                'sosial_media' => [
                    ['platform' => 'LinkedIn', 'link_sosmed' => 'https://linkedin.com/in/gita-mariana'],
                    ['platform' => 'Portfolio', 'link_sosmed' => 'https://gitamariana.id'],
                ],
            ],
            [
                'nama_lengkap' => 'Hendra Putra',
                'email' => 'hendra.putra@gmail.com',
                'kata_sandi' => 'password',
                'nomor_hp' => '081234560008',
                'alamat' => 'Jl. Raya Bogor No. 11, Depok',
                'pendidikan_terakhir' => 'S1 Manajemen Bisnis',
                'sosial_media' => [
                    ['platform' => 'LinkedIn', 'link_sosmed' => 'https://linkedin.com/in/hendra-putra'],
                ],
            ],
            [
                'nama_lengkap' => 'Pelamar Demo',
                'email' => 'pelamar@gmail.com',
                'kata_sandi' => 'tes12345',
                'nomor_hp' => '081298765432',
                'alamat' => 'Jl. Jenderal Sudirman No. 45, Jakarta Pusat',
                'pendidikan_terakhir' => 'S1 Teknik Informatika',
                'sosial_media' => [
                    ['platform' => 'LinkedIn', 'link_sosmed' => 'https://linkedin.com/in/pelamar-demo'],
                    ['platform' => 'GitHub', 'link_sosmed' => 'https://github.com/pelamardemo'],
                ],
            ],
        ];

        foreach ($candidates as $candidate) {
            $hashedPassword = Hash::make($candidate['kata_sandi']);

            $pelamar = Pelamar::updateOrCreate(
                ['email' => $candidate['email']],
                [
                    'nama_lengkap' => $candidate['nama_lengkap'],
                    'kata_sandi' => $hashedPassword,
                    'nomor_hp' => $candidate['nomor_hp'],
                    'alamat' => $candidate['alamat'],
                    'pendidikan_terakhir' => $candidate['pendidikan_terakhir'],
                    'foto_profil' => null,
                ]
            );

            // Sinkronisasi ke tabel users agar konsisten dengan alur registrasi & lupa sandi
            User::updateOrCreate(
                ['email' => $candidate['email']],
                [
                    'name' => $candidate['nama_lengkap'],
                    'password' => $hashedPassword,
                ]
            );

            foreach ($candidate['sosial_media'] as $sm) {
                SosialMedia::updateOrCreate(
                    [
                        'id_pelamar' => $pelamar->id_pelamar,
                        'platform' => $sm['platform'],
                    ],
                    [
                        'link_sosmed' => $sm['link_sosmed'],
                    ]
                );
            }
        }
    }
}
