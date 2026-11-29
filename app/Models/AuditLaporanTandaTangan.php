<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class AuditLaporanTandaTangan extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'audit_laporan_tanda_tangans';

    protected $fillable = [
        'audit_laporan_id',
        'user_id',
        'jabatan',
        'nama_penandatangan',
        'tanda_tangan_path',
        'content_hash_sha256',
        'ip_address',
        'user_agent',
        'signed_at',
        'revoked_at',
    ];

    protected $casts = [
        'signed_at'  => 'datetime',
        'revoked_at' => 'datetime',
    ];

    protected function casts(): array
    {
        return $this->casts;
    }

    public function laporan(): BelongsTo
    {
        return $this->belongsTo(AuditLaporan::class, 'audit_laporan_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->whereNull('revoked_at');
    }
}
