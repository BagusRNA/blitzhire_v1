<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            HrdSeeder::class,
            PelamarSeeder::class,
            LowonganSeeder::class,
            KonfigurasiPenilaianSeeder::class,
            LamaranSeeder::class,
        ]);
    }
}
