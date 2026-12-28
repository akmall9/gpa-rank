<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Prodi extends Model
{
    protected $fillable = [
        'faculty_id',
        'nama',
    ];

    public function faculty(): BelongsTo
    {
        return $this->belongsTo(Faculty::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function getFullLabelAttribute(): string
    {
        $faculty = $this->faculty;
        $university = $faculty?->university;

        if ($faculty && $university) {
            $uniTag = filled($university->singkatan) ? $university->singkatan : $university->nama;

            return "{$this->nama} — {$faculty->nama} ({$uniTag})";
        }

        if ($faculty) {
            return "{$this->nama} — {$faculty->nama}";
        }

        return $this->nama;
    }
}
