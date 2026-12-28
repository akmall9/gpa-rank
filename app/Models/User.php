<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    public const ROLE_MAHASISWA = 'mahasiswa';

    public const ROLE_ADMIN = 'admin';

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'prodi_id',
        'university_id',
        'angkatan',
        'tampil_publik',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'angkatan' => 'integer',
            'tampil_publik' => 'boolean',
        ];
    }

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class);
    }

    public function university(): BelongsTo
    {
        return $this->belongsTo(University::class);
    }

    public function semesters(): HasMany
    {
        return $this->hasMany(Semester::class);
    }

    public function contributions(): HasMany
    {
        return $this->hasMany(Contribution::class);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN && $this->university_id === null;
    }

    public function isCampusAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN && $this->university_id !== null;
    }

    public function effectiveUniversityId(): ?int
    {
        if ($this->university_id !== null) {
            return (int) $this->university_id;
        }

        $faculty = $this->prodi?->faculty;

        return $faculty?->university_id !== null ? (int) $faculty->university_id : null;
    }

    public function canManageUniversity(?int $targetUniversityId): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return $this->isCampusAdmin()
            && $targetUniversityId !== null
            && (int) $this->university_id === (int) $targetUniversityId;
    }
}
