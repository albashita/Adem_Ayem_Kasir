<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $table = 'pembayaran';
    protected $primaryKey = 'id_pembayaran';

    public $timestamps = false;

    protected $fillable = [
        'metode_pembayaran',
        'nominal',
        'tanggal_pembayaran',
        'nomor_referensi',
        'catatan',
        'pesanan_id_pesanan',
        // Compatibility aliases:
        'payment_method',
        'amount',
        'paid_at',
        'reference_number',
        'notes',
        'orders_id_order',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class, 'pesanan_id_pesanan', 'id_pesanan');
    }

    // Compatibility accessors & mutators
    protected function paymentMethod(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => $attributes['metode_pembayaran'] ?? null,
            set: fn ($value) => ['metode_pembayaran' => $value],
        );
    }

    protected function amount(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => (int) ($attributes['nominal'] ?? 0),
            set: fn ($value) => ['nominal' => $value],
        );
    }

    protected function paidAt(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => $attributes['tanggal_pembayaran'] ?? null,
            set: fn ($value) => ['tanggal_pembayaran' => $value],
        );
    }

    protected function referenceNumber(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => $attributes['nomor_referensi'] ?? null,
            set: fn ($value) => ['nomor_referensi' => $value],
        );
    }

    protected function notes(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => $attributes['catatan'] ?? null,
            set: fn ($value) => ['catatan' => $value],
        );
    }

    protected function ordersIdOrder(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => $attributes['pesanan_id_pesanan'] ?? null,
            set: fn ($value) => ['pesanan_id_pesanan' => $value],
        );
    }

    public function getIdPaymentAttribute()
    {
        return $this->id_pembayaran;
    }
}
