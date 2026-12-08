<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Mengubah kolom tanggal_ambil dari TIMESTAMP menjadi DATETIME.
 *
 * TIMESTAMP dikonversi MySQL mengikuti zona waktu sesi/sistem operasi, sehingga jam
 * bisa bergeser jika setelan server berubah. DATETIME menyimpan jam WIB apa adanya.
 * Default CURRENT_TIMESTAMP menjamin waktu tetap terisi jika aplikasi tidak mengirimnya,
 * dan index mempercepat pengurutan riwayat berdasarkan waktu ambil.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('riwayat_pengurangan', function (Blueprint $table) {
            $table->dateTime('tanggal_ambil')->useCurrent()->change();
            $table->index('tanggal_ambil');
        });
    }

    public function down(): void
    {
        Schema::table('riwayat_pengurangan', function (Blueprint $table) {
            $table->dropIndex(['tanggal_ambil']);
            $table->timestamp('tanggal_ambil')->change();
        });
    }
};
