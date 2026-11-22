<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: Izinkan penghapusan permanen bahan baku (stok_barang)
 *
 * Perubahan:
 * 1. Tambah kolom `nama_barang_snapshot` di `pergerakan_stok`
 *    → Menyimpan snapshot nama bahan saat bahan dihapus, agar riwayat
 *      mutasi tetap dapat dikenali meski bahan sudah tidak ada.
 *
 * 2. Buat FK `fk_pergerakan_stok_stok_barang1` nullable + SET NULL
 *    → Saat bahan dihapus, kolom FK di pergerakan_stok di-set NULL
 *      (histori baris tetap ada, referensi FK dilepas).
 *
 * 3. Buat FK `fk_menu_bahan_stok_barang1` nullable + SET NULL
 *    → Saat bahan dihapus, baris menu_bahan yang mereferensikan bahan
 *      tersebut akan dihapus sebelumnya oleh controller (karena
 *      resep yang kehilangan bahan tidak lagi valid), namun FK dibuat
 *      nullable sebagai pengaman.
 *
 * 4. Hapus UNIQUE index `name` pada kolom `nama_barang` di `stok_barang`
 *    → Validasi unique dipindah ke layer aplikasi (hanya untuk bahan
 *      yang masih exist di DB). Nama bahan yang sudah dihapus bisa
 *      digunakan kembali.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ----------------------------------------------------------------
        // 1. Isi snapshot nama bahan untuk semua baris pergerakan_stok yang ada
        //    (dilakukan SEBELUM mengubah skema agar data lama tidak kehilangan nama)
        // ----------------------------------------------------------------
        DB::statement("
            ALTER TABLE `pergerakan_stok`
            ADD COLUMN `nama_barang_snapshot` VARCHAR(100) NULL DEFAULT NULL
            AFTER `stok_barang_id_stok_barang`
        ");

        // Backfill snapshot dari join ke stok_barang yang masih ada
        DB::statement("
            UPDATE `pergerakan_stok` ps
            INNER JOIN `stok_barang` sb
                ON sb.`id_stok_barang` = ps.`stok_barang_id_stok_barang`
            SET ps.`nama_barang_snapshot` = sb.`nama_barang`
            WHERE ps.`nama_barang_snapshot` IS NULL
        ");

        // ----------------------------------------------------------------
        // 2. Ubah kolom FK di pergerakan_stok menjadi nullable
        // ----------------------------------------------------------------
        // Drop constraint FK lama
        DB::statement("
            ALTER TABLE `pergerakan_stok`
            DROP FOREIGN KEY `fk_pergerakan_stok_stok_barang1`
        ");

        // Ubah kolom menjadi nullable
        DB::statement("
            ALTER TABLE `pergerakan_stok`
            MODIFY COLUMN `stok_barang_id_stok_barang` INT(11) NULL DEFAULT NULL
        ");

        // Buat ulang FK dengan ON DELETE SET NULL
        DB::statement("
            ALTER TABLE `pergerakan_stok`
            ADD CONSTRAINT `fk_pergerakan_stok_stok_barang1`
            FOREIGN KEY (`stok_barang_id_stok_barang`)
            REFERENCES `stok_barang` (`id_stok_barang`)
            ON DELETE SET NULL
            ON UPDATE NO ACTION
        ");

        // ----------------------------------------------------------------
        // 3. Ubah kolom FK di menu_bahan menjadi nullable
        //    (Controller akan hapus baris menu_bahan sebelum hapus bahan,
        //     nullable FK ini sebagai lapisan pengaman.)
        // ----------------------------------------------------------------
        // Drop constraint FK lama
        DB::statement("
            ALTER TABLE `menu_bahan`
            DROP FOREIGN KEY `fk_menu_bahan_stok_barang1`
        ");

        // Ubah kolom menjadi nullable
        DB::statement("
            ALTER TABLE `menu_bahan`
            MODIFY COLUMN `stok_barang_id_stok_barang` INT(11) NULL DEFAULT NULL
        ");

        // Buat ulang FK dengan ON DELETE SET NULL
        DB::statement("
            ALTER TABLE `menu_bahan`
            ADD CONSTRAINT `fk_menu_bahan_stok_barang1`
            FOREIGN KEY (`stok_barang_id_stok_barang`)
            REFERENCES `stok_barang` (`id_stok_barang`)
            ON DELETE SET NULL
            ON UPDATE NO ACTION
        ");

        // ----------------------------------------------------------------
        // 4. Hapus UNIQUE index `name` pada stok_barang.nama_barang
        //    Validasi unique dipindah sepenuhnya ke controller.
        // ----------------------------------------------------------------
        DB::statement("ALTER TABLE `stok_barang` DROP INDEX `name`");
    }

    public function down(): void
    {
        // Kembalikan UNIQUE index pada nama_barang
        // (hanya berhasil jika tidak ada duplikat nama)
        DB::statement("ALTER TABLE `stok_barang` ADD UNIQUE KEY `name` (`nama_barang`)");

        // Kembalikan FK menu_bahan ke NO ACTION + NOT NULL
        DB::statement("ALTER TABLE `menu_bahan` DROP FOREIGN KEY `fk_menu_bahan_stok_barang1`");
        DB::statement("ALTER TABLE `menu_bahan` MODIFY COLUMN `stok_barang_id_stok_barang` INT(11) NOT NULL");
        DB::statement("
            ALTER TABLE `menu_bahan`
            ADD CONSTRAINT `fk_menu_bahan_stok_barang1`
            FOREIGN KEY (`stok_barang_id_stok_barang`)
            REFERENCES `stok_barang` (`id_stok_barang`)
            ON DELETE NO ACTION
            ON UPDATE NO ACTION
        ");

        // Kembalikan FK pergerakan_stok ke NO ACTION + NOT NULL
        DB::statement("ALTER TABLE `pergerakan_stok` DROP FOREIGN KEY `fk_pergerakan_stok_stok_barang1`");
        DB::statement("ALTER TABLE `pergerakan_stok` MODIFY COLUMN `stok_barang_id_stok_barang` INT(11) NOT NULL");
        DB::statement("
            ALTER TABLE `pergerakan_stok`
            ADD CONSTRAINT `fk_pergerakan_stok_stok_barang1`
            FOREIGN KEY (`stok_barang_id_stok_barang`)
            REFERENCES `stok_barang` (`id_stok_barang`)
            ON DELETE NO ACTION
            ON UPDATE NO ACTION
        ");

        // Hapus kolom snapshot
        DB::statement("ALTER TABLE `pergerakan_stok` DROP COLUMN `nama_barang_snapshot`");
    }
};
