<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class StockItem extends Model
{
    protected $table = 'stok_barang';
    protected $primaryKey = 'id_stok_barang';

    const CREATED_AT = 'tanggal_dibuat';
    const UPDATED_AT = 'tanggal_diperbarui';

    public const ALLOWED_UNITS = ['gram', 'liter', 'pcs'];

    protected $appends = [
        'name',
        'unit',
        'current_stock',
        'minimum_stock',
        'is_active',
        'id_stock_item',
    ];

    protected $fillable = [
        'nama_barang',
        'satuan',
        'stok_saat_ini',
        'stok_minimum',
        'description',
        'status_aktif',
        // Compatibility aliases:
        'name',
        'unit',
        'current_stock',
        'minimum_stock',
        'is_active',
    ];

    protected $casts = [
        'status_aktif'  => 'boolean',
        'stok_saat_ini' => 'integer',
        'stok_minimum'  => 'integer',
    ];

    public function movements()
    {
        return $this->hasMany(StockMovement::class, 'stok_barang_id_stok_barang', 'id_stok_barang');
    }

    public function menuIngredients()
    {
        return $this->hasMany(MenuIngredient::class, 'stok_barang_id_stok_barang', 'id_stok_barang');
    }

    public function menus()
    {
        return $this->belongsToMany(
            Menu::class,
            'menu_bahan',
            'stok_barang_id_stok_barang',
            'menu_id_menu',
            'id_stok_barang',
            'id_menu'
        )->withPivot(['id_menu_bahan', 'jumlah_dibutuhkan']);
    }

    // Compatibility accessors & mutators
    protected function name(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => $attributes['nama_barang'] ?? null,
            set: fn ($value) => ['nama_barang' => $value],
        );
    }

    protected function unit(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => $attributes['satuan'] ?? null,
            set: fn ($value) => ['satuan' => $value],
        );
    }

    protected function currentStock(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => $attributes['stok_saat_ini'] ?? 0,
            set: fn ($value) => ['stok_saat_ini' => $value],
        );
    }

    protected function minimumStock(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => $attributes['stok_minimum'] ?? 0,
            set: fn ($value) => ['stok_minimum' => $value],
        );
    }

    protected function isActive(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => (bool) ($attributes['status_aktif'] ?? 1),
            set: fn ($value) => ['status_aktif' => $value ? 1 : 0],
        );
    }

    public function getIdStockItemAttribute()
    {
        return $this->id_stok_barang;
    }
}
