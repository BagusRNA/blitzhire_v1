<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('pelamar', 'foto_profil')) {
            Schema::table('pelamar', function (Blueprint $table) {
                $table->string('foto_profil')->nullable()->after('pendidikan_terakhir');
            });
        }

        if (!Schema::hasColumn('hrd', 'foto_profil')) {
            Schema::table('hrd', function (Blueprint $table) {
                $table->string('foto_profil')->nullable()->after('email');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('pelamar', 'foto_profil')) {
            Schema::table('pelamar', function (Blueprint $table) {
                $table->dropColumn('foto_profil');
            });
        }

        if (Schema::hasColumn('hrd', 'foto_profil')) {
            Schema::table('hrd', function (Blueprint $table) {
                $table->dropColumn('foto_profil');
            });
        }
    }
};
