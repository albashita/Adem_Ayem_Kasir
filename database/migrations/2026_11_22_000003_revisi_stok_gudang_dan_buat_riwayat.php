<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: Revisi tabel stok_gudang (master bahan) dan buat tabel riwayat_stok_gudang.
 *
 * Strategi:
 * 1. Migrasi data lama dari stok_gudang (konsep lama: per-entry harian) ke format master bahan.
 *    - Ambil nama_barang unik beserta sisa dan satuan terbaru dari data lama.
 *    - Sisipkan sebagai baris master baru dengan stok_saat_ini = sisa terakhir.
 * 2. Pindahkan data lama ke riwayat_stok_gudang.
 * 3. Ubah struktur tabel stok_gudang menjadi tabel master bahan.
 * 4. Buat tabel riwayat_stok_gudang.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ── Langkah 1: Ambil data lama sebelum tabel diubah ──────────────────────
        $dataLama = DB::select("SELECT * FROM `stok_gudang` ORDER BY `tanggal` ASC, `tanggal_dibuat` ASC");

        // ── Langkah 2: Hitung master bahan unik dari data lama ───────────────────
        // Ambil nama unik beserta data terbaru (berdasarkan tanggal + tanggal_dibuat)
        $masterMap = []; // key: nama_barang_lowercase => data
        foreach ($dataLama as $row) {
            $key = mb_strtolower(trim($row->nama_barang));
            $masterMap[$key] = [
                'nama_barang'  => $row->nama_barang,
                'satuan'       => $row->satuan,
                'stok_saat_ini' => $row->sisa,
            ];
        }

        // ── Langkah 3: Ubah struktur tabel stok_gudang ───────────────────────────
        // Hapus kolom lama yang tidak dibutuhkan dan tambah kolom baru
        // Karena kita tidak bisa drop FK yang belum ada, kita gunakan raw SQL

        // Tambah kolom stok_saat_ini terlebih dahulu (nullable sementara agar bisa diisi dulu)
        if (!Schema::hasColumn('stok_gudang', 'stok_saat_ini')) {
            DB::statement("ALTER TABLE `stok_gudang` ADD COLUMN `stok_saat_ini` DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER `satuan`");
        }

        // ── Langkah 4: Kosongkan tabel dan isi ulang dengan data master ───────────
        DB::statement("DELETE FROM `stok_gudang`");

        // Reset auto increment
        DB::statement("ALTER TABLE `stok_gudang` AUTO_INCREMENT = 1");

        // Drop kolom lama yang tidak dibutuhkan pada master
        // Kolom yang akan dihapus: tanggal, masuk, keluar, sisa
        $existingCols = DB::select("SHOW COLUMNS FROM `stok_gudang`");
        $colNames = array_map(fn($c) => $c->Field, $existingCols);

        if (in_array('tanggal', $colNames)) {
            DB::statement("ALTER TABLE `stok_gudang` DROP COLUMN `tanggal`");
        }
        if (in_array('masuk', $colNames)) {
            DB::statement("ALTER TABLE `stok_gudang` DROP COLUMN `masuk`");
        }
        if (in_array('keluar', $colNames)) {
            DB::statement("ALTER TABLE `stok_gudang` DROP COLUMN `keluar`");
        }
        if (in_array('sisa', $colNames)) {
            DB::statement("ALTER TABLE `stok_gudang` DROP COLUMN `sisa`");
        }

        // ── Langkah 5: Sisipkan data master bahan ────────────────────────────────
        $now = now();
        foreach ($masterMap as $item) {
            DB::statement(
                "INSERT INTO `stok_gudang` (`nama_barang`, `satuan`, `stok_saat_ini`, `tanggal_dibuat`, `tanggal_diperbarui`) VALUES (?, ?, ?, ?, ?)",
                [$item['nama_barang'], $item['satuan'], $item['stok_saat_ini'], $now, $now]
            );
        }

        // ── Langkah 6: Buat tabel riwayat_stok_gudang ────────────────────────────
        DB::statement("
            CREATE TABLE IF NOT EXISTS `riwayat_stok_gudang` (
                `id_riwayat`           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `stok_gudang_id`       BIGINT UNSIGNED NULL,
                `nama_barang_snapshot` VARCHAR(100)    NOT NULL,
                `tanggal`              DATE            NOT NULL,
                `masuk`                DECIMAL(10,2)   NOT NULL DEFAULT 0.00,
                `keluar`               DECIMAL(10,2)   NOT NULL DEFAULT 0.00,
                `sisa_sebelumnya`      DECIMAL(10,2)   NOT NULL DEFAULT 0.00,
                `sisa`                 DECIMAL(10,2)   NOT NULL DEFAULT 0.00,
                `satuan`               VARCHAR(30)     NOT NULL,
                `tanggal_dibuat`       TIMESTAMP       NULL DEFAULT CURRENT_TIMESTAMP,
                `tanggal_diperbarui`   TIMESTAMP       NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id_riwayat`),
                CONSTRAINT `fk_riwayat_stok_gudang`
                    FOREIGN KEY (`stok_gudang_id`) REFERENCES `stok_gudang` (`id_stok_gudang`)
                    ON DELETE SET NULL ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // ── Langkah 7: Migrasi data lama ke riwayat ──────────────────────────────
        // Cocokkan nama_barang lama ke id master yang baru dibuat
        $masterBaru = DB::select("SELECT `id_stok_gudang`, `nama_barang` FROM `stok_gudang`");
        $masterIdMap = []; // key: nama_barang_lowercase => id
        foreach ($masterBaru as $m) {
            $masterIdMap[mb_strtolower(trim($m->nama_barang))] = $m->id_stok_gudang;
        }

        // Hitung sisa_sebelumnya per bahan: urut per tanggal, sisa_sebelumnya = sisa baris sebelumnya (atau 0)
        $bahanRows = []; // key: nama_lower => array of rows
        foreach ($dataLama as $row) {
            $key = mb_strtolower(trim($row->nama_barang));
            $bahanRows[$key][] = $row;
        }

        foreach ($bahanRows as $key => $rows) {
            $sisaSebelumnya = 0;
            $masterId = $masterIdMap[$key] ?? null;
            foreach ($rows as $row) {
                DB::statement(
                    "INSERT INTO `riwayat_stok_gudang`
                        (`stok_gudang_id`, `nama_barang_snapshot`, `tanggal`, `masuk`, `keluar`, `sisa_sebelumnya`, `sisa`, `satuan`, `tanggal_dibuat`, `tanggal_diperbarui`)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                    [
                        $masterId,
                        $row->nama_barang,
                        $row->tanggal,
                        $row->masuk,
                        $row->keluar,
                        $sisaSebelumnya,
                        $row->sisa,
                        $row->satuan,
                        $row->tanggal_dibuat,
                        $row->tanggal_diperbarui,
                    ]
                );
                $sisaSebelumnya = $row->sisa;
            }
        }
    }

    public function down(): void
    {
        // Hapus tabel riwayat terlebih dahulu (ada FK)
        DB::statement("DROP TABLE IF EXISTS `riwayat_stok_gudang`");

        // Kembalikan kolom stok_gudang ke struktur lama (approximasi)
        // Tambahkan kembali kolom yang dihapus
        $cols = DB::select("SHOW COLUMNS FROM `stok_gudang`");
        $colNames = array_map(fn($c) => $c->Field, $cols);

        if (!in_array('tanggal', $colNames)) {
            DB::statement("ALTER TABLE `stok_gudang` ADD COLUMN `tanggal` DATE NOT NULL DEFAULT '2000-01-01' AFTER `nama_barang`");
        }
        if (!in_array('masuk', $colNames)) {
            DB::statement("ALTER TABLE `stok_gudang` ADD COLUMN `masuk` DECIMAL(10,2) NOT NULL DEFAULT 0.00");
        }
        if (!in_array('keluar', $colNames)) {
            DB::statement("ALTER TABLE `stok_gudang` ADD COLUMN `keluar` DECIMAL(10,2) NOT NULL DEFAULT 0.00");
        }
        if (!in_array('sisa', $colNames)) {
            DB::statement("ALTER TABLE `stok_gudang` ADD COLUMN `sisa` DECIMAL(10,2) NOT NULL DEFAULT 0.00");
        }
        if (in_array('stok_saat_ini', $colNames)) {
            DB::statement("ALTER TABLE `stok_gudang` DROP COLUMN `stok_saat_ini`");
        }
    }
};
