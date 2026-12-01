<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Saving extends Model
{
    use SoftDeletes, Auditable;

    protected $fillable = [
        'user_id', 'package_code', 'target_amount',
        'tenor_months', 'start_month', 'program_year', 'status',
    ];

    protected $casts = [
        'start_month' => 'date',
    ];

    protected static function booted(): void
    {
        // Target selalu diambil dari config paket saat tabungan dibuat.
        static::creating(function (Saving $saving) {
            $price = config("qurma.packages.{$saving->package_code}.price");

            if ($price !== null) {
                $saving->target_amount = $price;
            }
        });

        static::updating(function (Saving $saving) {
            // #10: pemilik tabungan tidak boleh dipindah
            if ($saving->isDirty('user_id')) {
                $saving->user_id = $saving->getOriginal('user_id');
            }

            // Upgrade paket oleh admin: target ikut harga paket baru
            if ($saving->isDirty('package_code')) {
                $price = config("qurma.packages.{$saving->package_code}.price");

                if ($price !== null) {
                    $saving->target_amount = $price;
                }
            }
        });

        // Target berubah (upgrade) -> hitung ulang status
        static::updated(function (Saving $saving) {
            if ($saving->wasChanged('target_amount')) {
                $saving->refreshStatus();
            }
        });

        // #3: tabungan yang pernah punya setoran tidak boleh dihapus.
        // Pakai status "cancelled". Return false = penghapusan dibatalkan.
        static::deleting(function (Saving $saving) {
            if ($saving->deposits()->withTrashed()->exists()) {
                return false;
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function deposits(): HasMany
    {
        return $this->hasMany(Deposit::class);
    }

    public function fulfillment(): HasOne
    {
        return $this->hasOne(Fulfillment::class);
    }

    public function report(): HasOne
    {
        return $this->hasOne(Report::class);
    }

    public function refreshStatus(): void
    {
        if ($this->status === 'cancelled') {
            return;
        }

        $paid   = (int) $this->deposits()->sum('amount');
        $status = $paid >= $this->target_amount ? 'completed' : 'active';

        if ($status !== $this->status) {
            $this->update(['status' => $status]);
        }

        if ($status === 'completed') {
            $this->fulfillment()->firstOrCreate([], ['status' => 'animal_preparing']);
        }
    }
}