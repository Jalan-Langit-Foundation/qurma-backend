<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Deposit extends Model
{
    use SoftDeletes, Auditable;

    protected $fillable = [
    'saving_id',
    'payment_submission_id',
    'recorded_by',
    'amount',
    'paid_at',
    'note',
];

    protected $casts = [
        'paid_at' => 'date',
    ];

    protected static function booted(): void
    {
        static::creating(function (Deposit $deposit) {
            // Tabungan yang sudah dibatalkan tidak boleh menerima setoran lagi
            if (Saving::query()->whereKey($deposit->saving_id)->value('status') === 'cancelled') {
                return false;
            }

            $deposit->recorded_by ??= auth()->id();
        });

        // Setoran tidak boleh dipindah ke tabungan lain
        static::updating(function (Deposit $deposit) {
            if ($deposit->isDirty('saving_id')) {
                $deposit->saving_id = $deposit->getOriginal('saving_id');
            }
        });

        static::saved(fn (Deposit $d) => $d->parentSaving?->refreshStatus());
        static::deleted(fn (Deposit $d) => $d->parentSaving?->refreshStatus());
        static::restored(fn (Deposit $d) => $d->parentSaving?->refreshStatus());
    }

public function parentSaving(): BelongsTo
    {
        return $this->belongsTo(Saving::class, 'saving_id');
    }

public function paymentSubmission(): BelongsTo
    {
        return $this->belongsTo(PaymentSubmission::class);
    }

public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}