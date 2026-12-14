<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Request (menu Informasi > Request, di bawah Hak Akses), mengikuti database/d_request.sql dev.jwi.id:
 * Administrator membuat form seperti Google Form, memilih akun yang boleh mengisi
 * dan (opsional) halaman sidebar tempat request itu diingatkan.
 *
 * - request_form     : judul, deskripsi, halaman, batas waktu, status, susunan isian (JSON)
 * - request_target   : akun yang boleh / wajib mengisi
 * - request_jawaban  : jawaban tiap akun (JSON) + status approval
 * - request_pj       : penanggung jawab (akun role Administrator) yang Approve / Resolved / Batalkan
 *
 * Status jawaban: terkirim (Menunggu approval) -> diproses (Approve) / dibatalkan -> selesai (Resolved).
 * disetujui / revisi = review oleh pembuat (sama seperti dev.jwi.id).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('request_form')) {
            Schema::create('request_form', function (Blueprint $table) {
                $table->id();
                $table->string('judul', 200);
                $table->text('deskripsi')->nullable();
                $table->string('halaman', 100)->nullable()->index(); // kunci halaman config/hak_akses.php, NULL = umum
                $table->dateTime('batas_waktu')->nullable();
                $table->string('status', 20)->default('aktif')->index(); // aktif / ditutup
                $table->boolean('boleh_ubah')->default(false); // pengisi boleh mengubah jawaban setelah dikirim
                $table->longText('fields')->nullable(); // JSON susunan isian
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('request_target')) {
            Schema::create('request_target', function (Blueprint $table) {
                $table->id();
                $table->foreignId('request_id')->constrained('request_form')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->unique(['request_id', 'user_id']);
            });
        }

        if (! Schema::hasTable('request_jawaban')) {
            Schema::create('request_jawaban', function (Blueprint $table) {
                $table->id();
                $table->foreignId('request_id')->constrained('request_form')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->longText('jawaban')->nullable(); // JSON {id isian: nilai}
                $table->string('status', 20)->default('terkirim');
                $table->text('catatan_admin')->nullable();
                $table->dateTime('dikirim_at')->nullable();
                $table->dateTime('diubah_at')->nullable();
                $table->dateTime('direview_at')->nullable();
                $table->foreignId('direview_oleh')->nullable()->constrained('users')->nullOnDelete();
                $table->dateTime('approve_at')->nullable();
                $table->foreignId('approve_oleh')->nullable()->constrained('users')->nullOnDelete();
                $table->dateTime('selesai_at')->nullable();
                $table->foreignId('selesai_oleh')->nullable()->constrained('users')->nullOnDelete();
                $table->unique(['request_id', 'user_id']);
            });
        }

        if (! Schema::hasTable('request_pj')) {
            Schema::create('request_pj', function (Blueprint $table) {
                $table->id();
                $table->foreignId('request_id')->constrained('request_form')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->unique(['request_id', 'user_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('request_pj');
        Schema::dropIfExists('request_jawaban');
        Schema::dropIfExists('request_target');
        Schema::dropIfExists('request_form');
    }
};
