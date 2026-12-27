<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Orang yang diwakilkan kini dipilih dari akun, dan kehadirannya tercatat di absensi akun tersebut (absensi_id).
 * Data lama dengan nama yang diketik manual tetap ada dengan absensi_id kosong.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('absensi_wakil', 'absensi_id')) {
            Schema::table('absensi_wakil', function (Blueprint $table) {
                $table->foreignId('absensi_id')->nullable()->unique()->after('jadwal_id')
                    ->constrained('absensi')->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::table('absensi_wakil', function (Blueprint $table) {
            $table->dropConstrainedForeignId('absensi_id');
        });
    }
};
