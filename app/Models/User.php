<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $table = 'pengguna';
    protected $primaryKey = 'id_pengguna';

    const CREATED_AT = 'tanggal_dibuat';
    const UPDATED_AT = 'tanggal_diperbarui';

    // Tabel pengguna tidak memiliki kolom remember_token
    protected $rememberTokenName = '';

    protected $fillable = [
        'nama_pengguna',
        'nama',
        'kata_sandi',
        'peran',
        'status_aktif',
        // Compatibility aliases:
        'username',
        'name',
        'password',
        'role',
        'is_active',
    ];

    protected $hidden = [
        'kata_sandi',
        'password',
    ];

    protected function casts(): array
    {
        return [
            'kata_sandi' => 'hashed',
            'status_aktif' => 'boolean',
        ];
    }

    public function getAuthPassword()
    {
        return $this->kata_sandi;
    }

    public function getAuthPasswordName()
    {
        return 'kata_sandi';
    }

    public function getAuthIdentifierName()
    {
        return 'id_pengguna';
    }

    // Compatibility accessors & mutators
    protected function username(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => $attributes['nama_pengguna'] ?? null,
            set: fn ($value) => ['nama_pengguna' => $value],
        );
    }

    protected function name(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => $attributes['nama'] ?? null,
            set: fn ($value) => ['nama' => $value],
        );
    }

    protected function password(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => $attributes['kata_sandi'] ?? null,
            set: fn ($value) => ['kata_sandi' => $value],
        );
    }

    protected function role(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => $attributes['peran'] ?? null,
            set: fn ($value) => ['peran' => $value],
        );
    }

    protected function isActive(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => (bool) ($attributes['status_aktif'] ?? 1),
            set: fn ($value) => ['status_aktif' => $value ? 1 : 0],
        );
    }

    public function getIdUserAttribute()
    {
        return $this->id_pengguna;
    }

    public function expenses()
    {
        return $this->hasMany(Expense::class, 'pengguna_id_pengguna', 'id_pengguna');
    }

    public function orders()
    {
        return $this->hasMany(Order::class, 'pengguna_id_pengguna', 'id_pengguna');
    }

    public function stockMovements()
    {
        return $this->hasMany(StockMovement::class, 'pengguna_id_pengguna', 'id_pengguna');
    }
}
