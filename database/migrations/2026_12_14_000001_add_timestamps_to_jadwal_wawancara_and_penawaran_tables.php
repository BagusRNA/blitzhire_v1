<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jadwal_wawancara', function (Blueprint $table) {
            if (!Schema::hasColumn('jadwal_wawancara', 'created_at')) {
                $table->timestamps();
            }
        });

        Schema::table('penawaran', function (Blueprint $table) {
            if (!Schema::hasColumn('penawaran', 'created_at')) {
                $table->timestamps();
            }
        });
    }

    public function down(): void
    {
        Schema::table('jadwal_wawancara', function (Blueprint $table) {
            $cols = array_values(array_filter(['created_at', 'updated_at'], fn ($c) => Schema::hasColumn('jadwal_wawancara', $c)));
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('penawaran', function (Blueprint $table) {
            $cols = array_values(array_filter(['created_at', 'updated_at'], fn ($c) => Schema::hasColumn('penawaran', $c)));
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
