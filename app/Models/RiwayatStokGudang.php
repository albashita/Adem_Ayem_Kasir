<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model riwayat perubahan stok gudang.
 *
 * stok_gudang_id nullable — riwayat tetap ada meskipun master bahan dihapus.
 * nama_barang_snapshot menyimpan nama bahan saat pencatatan dibuat (tidak berubah).
 */
class RiwayatStokGudang extends Model
{
    protected $table      = 'riwayat_stok_gudang';
    protected $primaryKey = 'id_riwayat';

    const CREATED_AT = 'tanggal_dibuat';
    const UPDATED_AT = 'tanggal_diperbarui';

    protected $fillable = [
        'stok_gudang_id',
        'nama_barang_snapshot',
        'tanggal',
        'masuk',
        'keluar',
        'sisa_sebelumnya',
        'sisa',
        'satuan',
    ];

    protected $casts = [
        'tanggal'         => 'date:Y-m-d',
        'masuk'           => 'decimal:2',
        'keluar'          => 'decimal:2',
        'sisa_sebelumnya' => 'decimal:2',
        'sisa'            => 'decimal:2',
    ];

    /**
     * Relasi ke master bahan (nullable).
     */
    public function stokGudang(): BelongsTo
    {
        return $this->belongsTo(StokGudang::class, 'stok_gudang_id', 'id_stok_gudang');
    }
}
