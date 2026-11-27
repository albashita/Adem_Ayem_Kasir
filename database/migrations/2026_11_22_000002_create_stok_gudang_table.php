<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Migration: Buat tabel stok_gudang
 *
 * Tabel ini digunakan untuk pencatatan persediaan gudang secara manual.
 * Tidak memiliki relasi (foreign key) ke tabel manapun.
 */
return new class extends Migration
{
    /**
     * Nama kolom timestamp kustom (Laravel default: created_at / updated_at)
     */
    public function up(): void
    {
        DB::statement("
            CREATE TABLE `stok_gudang` (
                `id_stok_gudang`     BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `nama_barang`        VARCHAR(100)    NOT NULL,
                `tanggal`            DATE            NOT NULL,
                `masuk`              DECIMAL(10,2)   NOT NULL DEFAULT 0.00,
                `keluar`             DECIMAL(10,2)   NOT NULL DEFAULT 0.00,
                `sisa`               DECIMAL(10,2)   NOT NULL DEFAULT 0.00,
                `satuan`             VARCHAR(30)     NOT NULL,
                `tanggal_dibuat`     TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `tanggal_diperbarui` TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id_stok_gudang`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    }

    public function down(): void
    {
        DB::statement("DROP TABLE IF EXISTS `stok_gudang`");
    }
};
