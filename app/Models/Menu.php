<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class Menu extends Model
{
    protected $table = 'menu';
    protected $primaryKey = 'id_menu';

    const CREATED_AT = 'tanggal_dibuat';
    const UPDATED_AT = 'tanggal_diperbarui';

    protected $fillable = [
        'kode_menu',
        'nama_menu',
        'deskripsi',
        'harga',
        'gambar',
        'status_aktif',
        'kategori_id_kategori',
        // Compatibility aliases:
        'name',
        'description',
        'price',
        'image',
        'is_active',
        'categories_id_categorie',
    ];

    protected $appends = ['code', 'name', 'price', 'is_active'];

    public function getCodeAttribute(): string
    {
        return (string) ($this->kode_menu ?: ('MENU-' . str_pad($this->id_menu, 3, '0', STR_PAD_LEFT)));
    }

    protected $casts = [
        'harga' => 'integer',
        'status_aktif' => 'boolean',
    ];

    public function category()
    {
        return $this->belongsTo(
            Category::class,
            'kategori_id_kategori',
            'id_kategori'
        );
    }

    public function ingredients()
    {
        return $this->hasMany(
            MenuIngredient::class,
            'menu_id_menu',
            'id_menu'
        );
    }

    public function orderItems()
    {
        return $this->hasMany(
            OrderItem::class,
            'menu_id_menu',
            'id_menu'
        );
    }

    public function stockItems()
    {
        return $this->belongsToMany(
            StockItem::class,
            'menu_bahan',
            'menu_id_menu',
            'stok_barang_id_stok_barang',
            'id_menu',
            'id_stok_barang'
        )->withPivot(['id_menu_bahan', 'jumlah_dibutuhkan']);
    }

    // Compatibility accessors & mutators
    protected function name(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => $attributes['nama_menu'] ?? null,
            set: fn ($value) => ['nama_menu' => $value],
        );
    }

    protected function description(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => $attributes['deskripsi'] ?? null,
            set: fn ($value) => ['deskripsi' => $value],
        );
    }

    protected function price(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => (int) ($attributes['harga'] ?? 0),
            set: fn ($value) => ['harga' => $value],
        );
    }

    protected function image(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => $attributes['gambar'] ?? null,
            set: fn ($value) => ['gambar' => $value],
        );
    }

    protected function isActive(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => (bool) ($attributes['status_aktif'] ?? 1),
            set: fn ($value) => ['status_aktif' => $value ? 1 : 0],
        );
    }

    protected function categoriesIdCategorie(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => $attributes['kategori_id_kategori'] ?? null,
            set: fn ($value) => ['kategori_id_kategori' => $value],
        );
    }

    /**
     * Menghitung total kebutuhan semua bahan baku untuk sejumlah porsi menu.
     */
    public function calculateIngredientsRequirement(float|int $portions): array
    {
        return $this->ingredients()->with('stockItem')->get()->map(function ($ingredient) use ($portions) {
            return [
                'stock_item_id' => $ingredient->stok_barang_id_stok_barang,
                'stock_item_name' => $ingredient->stockItem?->nama_barang,
                'unit' => $ingredient->stockItem?->satuan,
                'quantity_per_portion' => (float) $ingredient->jumlah_dibutuhkan,
                'total_required' => $ingredient->calculateRequiredQuantity($portions),
                'current_stock' => $ingredient->stockItem?->stok_saat_ini,
            ];
        })->toArray();
    }
}
