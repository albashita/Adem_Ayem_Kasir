<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class StockMovement extends Model
{
    protected $table = 'pergerakan_stok';
    protected $primaryKey = 'id_pergerakan_stok';

    // Tabel hanya punya tanggal_dibuat, tidak ada tanggal_diperbarui
    const UPDATED_AT = null;
    const CREATED_AT = 'tanggal_dibuat';

    protected $fillable = [
        'jenis_pergerakan',
        'jumlah',
        'sumber',
        'deskripsi',
        'pengguna_id_pengguna',
        'stok_barang_id_stok_barang',
        'nama_barang_snapshot',
        // Compatibility aliases:
        'type',
        'quantity',
        'source_type',
        'description',
        'users_id_user',
        'stock_items_id_stock_item',
    ];

    protected $casts = [
        'jumlah' => 'integer',
    ];

    public function stockItem()
    {
        return $this->belongsTo(StockItem::class, 'stok_barang_id_stok_barang', 'id_stok_barang');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'pengguna_id_pengguna', 'id_pengguna');
    }

    // Compatibility accessors & mutators
    protected function type(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => match ($attributes['jenis_pergerakan'] ?? '') {
                'masuk' => 'in',
                'keluar' => 'out',
                default => $attributes['jenis_pergerakan'] ?? null,
            },
            set: fn ($value) => ['jenis_pergerakan' => match ($value) {
                'in' => 'masuk',
                'out' => 'keluar',
                default => $value,
            }],
        );
    }

    protected function quantity(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => (int) ($attributes['jumlah'] ?? 0),
            set: fn ($value) => ['jumlah' => $value],
        );
    }

    protected function sourceType(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => $attributes['sumber'] ?? null,
            set: fn ($value) => ['sumber' => $value],
        );
    }

    protected function description(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => $attributes['deskripsi'] ?? null,
            set: fn ($value) => ['deskripsi' => $value],
        );
    }

    protected function usersIdUser(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => $attributes['pengguna_id_pengguna'] ?? null,
            set: fn ($value) => ['pengguna_id_pengguna' => $value],
        );
    }

    protected function stockItemsIdStockItem(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => $attributes['stok_barang_id_stok_barang'] ?? null,
            set: fn ($value) => ['stok_barang_id_stok_barang' => $value],
        );
    }

    public function getIdStockMovementsAttribute()
    {
        return $this->id_pergerakan_stok;
    }
}
