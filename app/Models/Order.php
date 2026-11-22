<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $table = 'pesanan';
    protected $primaryKey = 'id_pesanan';

    const CREATED_AT = 'tanggal_dibuat';
    const UPDATED_AT = 'tanggal_diperbarui';

    protected $fillable = [
        'nomor_invoice',
        'tanggal_pesanan',
        'subtotal',
        'diskon',
        'tax',
        'total',
        'status',
        'nama_pelanggan',
        'jenis_pesanan',
        'jenis_layanan',
        'token_struk',
        'pengguna_id_pengguna',
        // Compatibility aliases:
        'invoice_number',
        'order_date',
        'discount',
        'customer_name',
        'order_type',
        'service_type',
        'receipt_token',
        'users_id_user',
    ];

    protected static function booted(): void
    {
        static::creating(function ($order) {
            if (empty($order->token_struk)) {
                $order->token_struk = \Illuminate\Support\Str::random(16);
            }
        });
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class, 'pesanan_id_pesanan', 'id_pesanan');
    }

    public function payment()
    {
        return $this->hasOne(Payment::class, 'pesanan_id_pesanan', 'id_pesanan');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'pengguna_id_pengguna', 'id_pengguna');
    }

    // Compatibility accessors & mutators
    protected function invoiceNumber(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => $attributes['nomor_invoice'] ?? null,
            set: fn ($value) => ['nomor_invoice' => $value],
        );
    }

    protected function orderDate(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => $attributes['tanggal_pesanan'] ?? null,
            set: fn ($value) => ['tanggal_pesanan' => $value],
        );
    }

    protected function discount(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => (int) ($attributes['diskon'] ?? 0),
            set: fn ($value) => ['diskon' => $value],
        );
    }

    protected function customerName(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => $attributes['nama_pelanggan'] ?? null,
            set: fn ($value) => ['nama_pelanggan' => $value],
        );
    }

    protected function orderType(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => $attributes['jenis_pesanan'] ?? null,
            set: fn ($value) => ['jenis_pesanan' => $value],
        );
    }

    protected function serviceType(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => $attributes['jenis_layanan'] ?? null,
            set: fn ($value) => ['jenis_layanan' => $value],
        );
    }

    protected function receiptToken(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => $attributes['token_struk'] ?? null,
            set: fn ($value) => ['token_struk' => $value],
        );
    }

    protected function usersIdUser(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => $attributes['pengguna_id_pengguna'] ?? null,
            set: fn ($value) => ['pengguna_id_pengguna' => $value],
        );
    }

    public function getIdOrderAttribute()
    {
        return $this->id_pesanan;
    }
}
