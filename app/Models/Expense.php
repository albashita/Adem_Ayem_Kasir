<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    protected $table = 'pengeluaran';
    protected $primaryKey = 'id_pengeluaran';

    const CREATED_AT = 'tanggal_dibuat';
    // Kolom updated_at pada tabel ini bernama tanggal_doperbarui (typo di schema)
    const UPDATED_AT = 'tanggal_doperbarui';

    public const CATEGORIES = [
        'Bahan Baku',
        'Operasional',
        'Gaji',
        'Transportasi',
        'Perawatan',
        'Lain-lain',
    ];

    protected $fillable = [
        'tanggal_pengeluaran',
        'kategori',
        'deskripsi',
        'nominal',
        'pengguna_id_pengguna',
        // Compatibility aliases:
        'expense_date',
        'category',
        'description',
        'amount',
        'users_id_user',
    ];

    protected $casts = [
        'tanggal_pengeluaran' => 'date:Y-m-d',
        'nominal'             => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'pengguna_id_pengguna', 'id_pengguna');
    }

    // Compatibility accessors & mutators
    protected function expenseDate(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => $attributes['tanggal_pengeluaran'] ?? null,
            set: fn ($value) => ['tanggal_pengeluaran' => $value],
        );
    }

    protected function category(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => $attributes['kategori'] ?? null,
            set: fn ($value) => ['kategori' => $value],
        );
    }

    protected function description(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => $attributes['deskripsi'] ?? null,
            set: fn ($value) => ['deskripsi' => $value],
        );
    }

    protected function amount(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => (float) ($attributes['nominal'] ?? 0),
            set: fn ($value) => ['nominal' => (int) $value],
        );
    }

    public function getIdExpenseAttribute()
    {
        return $this->id_pengeluaran;
    }
}
