<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('konfigurasi', function (Blueprint $table) {
            $table->dropForeign(['id_lowongan']);
            $table->unsignedBigInteger('id_lowongan')->nullable()->change();
            $table->foreign('id_lowongan')->references('id_lowongan')->on('lowongan')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('konfigurasi')) {
            $konfigIds = DB::table('konfigurasi')->whereNull('id_lowongan')->pluck('id_konfigurasi');
            if ($konfigIds->isNotEmpty()) {
                if (Schema::hasTable('kategori') && Schema::hasTable('kata_kunci')) {
                    $katIds = DB::table('kategori')->whereIn('id_konfigurasi', $konfigIds)->pluck('id_kategori');
                    if ($katIds->isNotEmpty()) {
                        DB::table('kata_kunci')->whereIn('id_kategori', $katIds)->delete();
                    }
                    DB::table('kategori')->whereIn('id_konfigurasi', $konfigIds)->delete();
                }
                DB::table('konfigurasi')->whereIn('id_konfigurasi', $konfigIds)->delete();
            }
        }

        Schema::table('konfigurasi', function (Blueprint $table) {
            $table->dropForeign(['id_lowongan']);
            $table->unsignedBigInteger('id_lowongan')->nullable(false)->change();
            $table->foreign('id_lowongan')->references('id_lowongan')->on('lowongan')->onDelete('cascade');
        });
    }
};
