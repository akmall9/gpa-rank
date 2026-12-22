<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Contribution extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    public const KATEGORI_LOMBA = 'lomba';
    public const KATEGORI_PUBLIKASI = 'publikasi';
    public const KATEGORI_SERTIFIKASI = 'sertifikasi';
    public const KATEGORI_ORGANISASI = 'organisasi';

    public const TINGKAT_KAMPUS = 'kampus';
    public const TINGKAT_NASIONAL = 'nasional';
    public const TINGKAT_INTERNASIONAL = 'internasional';

    protected $fillable = [
        'user_id',
        'judul',
        'kategori',
        'tingkat',
        'bukti_path',
        'status',
        'catatan_verifikator',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
