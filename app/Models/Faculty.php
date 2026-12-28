<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Faculty extends Model
{
    protected $fillable = [
        'university_id',
        'nama',
    ];

    public function university(): BelongsTo
    {
        return $this->belongsTo(University::class);
    }

    public function prodis(): HasMany
    {
        return $this->hasMany(Prodi::class);
    }
}
