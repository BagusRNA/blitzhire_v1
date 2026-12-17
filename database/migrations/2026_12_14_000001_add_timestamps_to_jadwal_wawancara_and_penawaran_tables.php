<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLES = ['jadwal_wawancara', 'penawaran'];
    private const COLUMNS = ['created_at', 'updated_at'];

    public function up(): void
    {
        foreach (self::TABLES as $tableName) {
            $missing = array_values(array_filter(
                self::COLUMNS,
                fn (string $column) => !Schema::hasColumn($tableName, $column)
            ));

            if ($missing === []) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($missing) {
                foreach ($missing as $column) {
                    $table->timestamp($column)->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $tableName) {
            $existing = array_values(array_filter(
                self::COLUMNS,
                fn (string $column) => Schema::hasColumn($tableName, $column)
            ));

            if ($existing === []) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($existing) {
                $table->dropColumn($existing);
            });
        }
    }
};
