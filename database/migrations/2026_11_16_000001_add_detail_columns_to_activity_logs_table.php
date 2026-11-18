<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Detail log ala halaman Change Log dev.jwi.id:
 * aksi (create/update/delete/login/...), halaman (tabel), ID baris, data lama & data baru.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('activity_logs', function (Blueprint $table) {
            if (! Schema::hasColumn('activity_logs', 'aksi')) {
                $table->string('aksi', 20)->nullable()->after('aktivitas');
            }
            if (! Schema::hasColumn('activity_logs', 'halaman')) {
                $table->string('halaman', 50)->nullable()->after('aksi');
            }
            if (! Schema::hasColumn('activity_logs', 'record_id')) {
                $table->string('record_id', 50)->nullable()->after('halaman');
            }
            if (! Schema::hasColumn('activity_logs', 'old_data')) {
                $table->longText('old_data')->nullable()->after('deskripsi');
            }
            if (! Schema::hasColumn('activity_logs', 'new_data')) {
                $table->longText('new_data')->nullable()->after('old_data');
            }
        });
    }

    public function down(): void
    {
        Schema::table('activity_logs', function (Blueprint $table) {
            $table->dropColumn(['aksi', 'halaman', 'record_id', 'old_data', 'new_data']);
        });
    }
};
