<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model master bahan gudang.
 *
 * Tidak memiliki relasi ke Stok Bahan maupun modul lain.
 * Relasi hanya ke RiwayatStokGudang.
 */
class StokGudang extends Model
{
    protected $table      = 'stok_gudang';
    protected $primaryKey = 'id_stok_gudang';

    const CREATED_AT = 'tanggal_dibuat';
    const UPDATED_AT = 'tanggal_diperbarui';

    /**
     * Gunakan id_stok_gudang sebagai route key agar model binding
     * pada PUT /stok-gudang/{stokGudang} dan DELETE /stok-gudang/{stokGudang} benar.
     */
    public function getRouteKeyName(): string
    {
        return 'id_stok_gudang';
    }

    protected $fillable = [
        'nama_barang',
        'satuan',
        'stok_saat_ini',
        'kategori',
    ];

    protected $casts = [
        'stok_saat_ini' => 'decimal:2',
    ];

    /**
     * Relasi ke riwayat perubahan stok bahan ini.
     */
    public function riwayat(): HasMany
    {
        return $this->hasMany(RiwayatStokGudang::class, 'stok_gudang_id', 'id_stok_gudang');
    }
}