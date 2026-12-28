<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class University extends Model
{
    protected $fillable = [
        'nama',
        'singkatan',
    ];

    public function faculties(): HasMany
    {
        return $this->hasMany(Faculty::class);
    }

    public function prodis(): HasManyThrough
    {
        return $this->hasManyThrough(Prodi::class, Faculty::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function getLabelAttribute(): string
    {
        return filled($this->singkatan)
            ? "{$this->nama} ({$this->singkatan})"
            : $this->nama;
    }
}
