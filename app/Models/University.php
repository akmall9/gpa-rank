<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

class University extends Model
{
    protected $fillable = [
        'nama',
        'singkatan',
        'logo_path',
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

    public function getMonogramAttribute(): string
    {
        if (filled($this->singkatan)) {
            return Str::upper(Str::substr(preg_replace('/[^A-Za-z0-9]/', '', $this->singkatan) ?: $this->singkatan, 0, 5));
        }

        $words = preg_split('/\s+/', trim($this->nama)) ?: [];
        $initials = collect($words)
            ->filter(fn (string $w) => $w !== '')
            ->map(fn (string $w) => Str::upper(Str::substr($w, 0, 1)))
            ->implode('');

        return Str::substr($initials !== '' ? $initials : 'UNI', 0, 4);
    }

    public function builtInLogoRelativePath(): ?string
    {
        $slug = Str::lower(preg_replace('/[^A-Za-z0-9]/', '', (string) $this->singkatan) ?? '');
        if ($slug === '') {
            return null;
        }

        $relative = "images/universities/{$slug}.svg";

        return file_exists(public_path($relative)) ? $relative : null;
    }

    public function getLogoUrlAttribute(): string
    {
        if (Route::has('universities.logo')) {
            return route('universities.logo', [
                'university' => $this,
                'v' => $this->updated_at?->timestamp ?? 1,
            ]);
        }

        $builtIn = $this->builtInLogoRelativePath();
        if ($builtIn !== null) {
            return asset($builtIn);
        }

        return 'data:image/svg+xml;base64,'.base64_encode($this->generateFallbackSvg());
    }

    public function generateFallbackSvg(): string
    {
        $text = htmlspecialchars($this->monogram, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $fontSize = mb_strlen($this->monogram) <= 3 ? 34 : 26;

        return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 128 128" fill="none">
    <defs>
        <linearGradient id="bg" x1="12" y1="12" x2="116" y2="116" gradientUnits="userSpaceOnUse">
            <stop offset="0%" stop-color="#1E3A8A"/>
            <stop offset="100%" stop-color="#0F172A"/>
        </linearGradient>
    </defs>
    <circle cx="64" cy="64" r="60" fill="url(#bg)" stroke="#9EFF4D" stroke-width="5"/>
    <circle cx="64" cy="64" r="51" stroke="#9EFF4D" stroke-opacity="0.35" stroke-width="2" stroke-dasharray="4 4"/>
    <path d="M64 20L70 32H58L64 20Z" fill="#9EFF4D"/>
    <text x="64" y="76" text-anchor="middle" fill="#FFFFFF" font-family="system-ui, -apple-system, sans-serif" font-size="{$fontSize}" font-weight="800" letter-spacing="1">{$text}</text>
    <path d="M36 92H92" stroke="#9EFF4D" stroke-width="3" stroke-linecap="round"/>
</svg>
SVG;
    }
}
