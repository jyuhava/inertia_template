<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Halaman daftar mahasiswa admin memfilter dan mengurutkan berdasarkan
 * kolom-kolom ini tanpa index, sehingga tiap klik "Next" memicu full scan
 * berulang. Index komposit selalu menaruh deleted_at (soft delete) lebih
 * dulu agar tetap terpakai oleh query default.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mahasiswas', function (Blueprint $table) {
            $table->index(['deleted_at', 'created_at'], 'mahasiswas_deleted_created_index');
            $table->index(['angkatan', 'deleted_at'], 'mahasiswas_angkatan_deleted_index');
            $table->index(['status', 'deleted_at'], 'mahasiswas_status_deleted_index');
            $table->index(['prodi_id', 'status', 'deleted_at'], 'mahasiswas_prodi_status_deleted_index');
        });
    }

    public function down(): void
    {
        Schema::table('mahasiswas', function (Blueprint $table) {
            $table->dropIndex('mahasiswas_deleted_created_index');
            $table->dropIndex('mahasiswas_angkatan_deleted_index');
            $table->dropIndex('mahasiswas_status_deleted_index');
            $table->dropIndex('mahasiswas_prodi_status_deleted_index');
        });
    }
};
