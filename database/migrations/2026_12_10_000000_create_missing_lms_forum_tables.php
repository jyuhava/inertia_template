<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menambal database lama yang sudah menjalankan migration
 * 2026_02_12_120000_create_lms_forum_tables sebelum tabel forum dibuat.
 * Pada instalasi baru, tabel sudah dibuat oleh migration tersebut, sehingga
 * migration ini tidak melakukan apa-apa.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('lms_forums')) {
            Schema::create('lms_forums', function (Blueprint $table) {
                $table->id();
                $table->foreignId('lms_chapter_id')->constrained('lms_chapters')->onDelete('cascade');
                $table->string('title');
                $table->longText('description')->nullable();
                $table->boolean('is_active')->default(true);
                $table->integer('order')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('lms_forum_threads')) {
            Schema::create('lms_forum_threads', function (Blueprint $table) {
                $table->id();
                $table->foreignId('lms_forum_id')->constrained('lms_forums')->onDelete('cascade');
                $table->foreignId('dosen_id')->nullable()->constrained('dosens')->nullOnDelete();
                $table->string('title');
                $table->longText('content');
                $table->boolean('is_pinned')->default(false);
                $table->boolean('is_locked')->default(false);
                $table->timestamp('last_activity_at')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Tidak menghapus apa pun: pada instalasi baru tabel ini milik migration
     * 2026_02_12_120000, sehingga rollback di sini tidak boleh menghapusnya.
     */
    public function down(): void
    {
        //
    }
};
