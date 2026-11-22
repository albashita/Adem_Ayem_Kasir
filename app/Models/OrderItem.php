<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    protected $table = 'barang_pesanan';
    protected $primaryKey = 'id_barang_pesanan';

    // Tabel barang_pesanan hanya punya tanggal_dibuat, tidak ada tanggal_diperbarui
    public $timestamps = false;
    const CREATED_AT = 'tanggal_dibuat';

    protected $fillable = [
        'jumlah',
        'harga',
        'subtotal',
        'menu_id_menu',
        'pesanan_id_pesanan',
        // Compatibility aliases:
        'quantity',
        'price',
        'menus_id_menu',
        'orders_id_order',
    ];

    public function menu()
    {
        return $this->belongsTo(Menu::class, 'menu_id_menu', 'id_menu');
    }

    // Compatibility accessors & mutators
    protected function quantity(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => (int) ($attributes['jumlah'] ?? 0),
            set: fn ($value) => ['jumlah' => $value],
        );
    }

    protected function price(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => (int) ($attributes['harga'] ?? 0),
            set: fn ($value) => ['harga' => $value],
        );
    }

    protected function menusIdMenu(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => $attributes['menu_id_menu'] ?? null,
            set: fn ($value) => ['menu_id_menu' => $value],
        );
    }

    protected function ordersIdOrder(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => $attributes['pesanan_id_pesanan'] ?? null,
            set: fn ($value) => ['pesanan_id_pesanan' => $value],
        );
    }

    public function getIdOrderItemAttribute()
    {
        return $this->id_barang_pesanan;
    }
}
