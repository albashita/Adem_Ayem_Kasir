<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    protected $table = 'kategori';
    protected $primaryKey = 'id_kategori';

    const CREATED_AT = 'tanggal_dibuat';
    const UPDATED_AT = 'tanggal_diperbarui';

    protected $fillable = [
        'nama',
        'deskripsi',
        'status_aktif',
        // Compatibility aliases:
        'name',
        'description',
        'is_active',
    ];

    protected $casts = [
        'status_aktif' => 'boolean',
    ];

    public function menus()
    {
        return $this->hasMany(Menu::class, 'kategori_id_kategori', 'id_kategori');
    }

    // Compatibility accessors & mutators
    protected function name(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => $attributes['nama'] ?? null,
            set: fn ($value) => ['nama' => $value],
        );
    }

    protected function description(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => $attributes['deskripsi'] ?? null,
            set: fn ($value) => ['deskripsi' => $value],
        );
    }

    protected function isActive(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => (bool) ($attributes['status_aktif'] ?? 1),
            set: fn ($value) => ['status_aktif' => $value ? 1 : 0],
        );
    }

    public function getIdCategorieAttribute()
    {
        return $this->id_kategori;
    }
}
