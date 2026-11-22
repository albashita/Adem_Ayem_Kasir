<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class MenuIngredient extends Model
{
    protected $table = 'menu_bahan';

    protected $primaryKey = 'id_menu_bahan';

    public $timestamps = false;

    protected $fillable = [
        'menu_id_menu',
        'stok_barang_id_stok_barang',
        'jumlah_dibutuhkan',
        // Compatibility aliases:
        'menus_id_menu',
        'stock_items_id_stock_item',
        'quantity_required',
    ];

    protected $casts = [
        'jumlah_dibutuhkan' => 'float',
    ];

    public function menu()
    {
        return $this->belongsTo(Menu::class, 'menu_id_menu', 'id_menu');
    }

    public function stockItem()
    {
        return $this->belongsTo(StockItem::class, 'stok_barang_id_stok_barang', 'id_stok_barang');
    }

    // Compatibility accessors & mutators
    protected function quantityRequired(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => (float) ($attributes['jumlah_dibutuhkan'] ?? 0),
            set: fn ($value) => ['jumlah_dibutuhkan' => $value],
        );
    }

    protected function menusIdMenu(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => $attributes['menu_id_menu'] ?? null,
            set: fn ($value) => ['menu_id_menu' => $value],
        );
    }

    protected function stockItemsIdStockItem(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => $attributes['stok_barang_id_stok_barang'] ?? null,
            set: fn ($value) => ['stok_barang_id_stok_barang' => $value],
        );
    }

    /**
     * Hitung kebutuhan bahan baku berdasarkan jumlah porsi produksi.
     */
    public function calculateRequiredQuantity(float|int $portions): float|int
    {
        return (float) $this->jumlah_dibutuhkan * $portions;
    }
}
