<?php

namespace Database\Seeders;

use App\Models\HRD;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class HrdSeeder extends Seeder
{
    /**
     * Seed data akun HRD (kredensial login dipertahankan).
     */
    public function run(): void
    {
        $accounts = [
            [
                'nama_pengguna' => 'Admin HRD BlitzHire',
                'email' => 'hrd@blitzhire.com',
                'kata_sandi' => 'password',
                'foto_profil' => null,
            ],
            [
                'nama_pengguna' => 'Admin HRD',
                'email' => 'adminhrd@gmail.com',
                'kata_sandi' => 'hrd12345',
                'foto_profil' => null,
            ],
        ];

        foreach ($accounts as $account) {
            HRD::updateOrCreate(
                ['email' => $account['email']],
                [
                    'nama_pengguna' => $account['nama_pengguna'],
                    'kata_sandi' => Hash::make($account['kata_sandi']),
                    'foto_profil' => $account['foto_profil'],
                ]
            );
        }
    }
}
