<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Bukti persetujuan S&K. Pengganti Surat Perjanjian: tidak boleh diubah atau dihapus.
 */
class TermsAcceptance extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'terms_accepted'           => 'boolean',
        'sedekah_transfer_consent' => 'boolean',
        'accepted_at'              => 'datetime',
        'client_accepted_at'       => 'datetime',
    ];

    protected static function booted(): void
    {
        static::updating(fn () => false);
        static::deleting(fn () => false);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** True kalau user sudah mencentang S&K dan persetujuan pengalihan saldo. */
    public static function userHasConsented(int $userId): bool
    {
        return static::query()
            ->where('user_id', $userId)
            ->where('terms_accepted', true)
            ->where('sedekah_transfer_consent', true)
            ->exists();
    }
}
