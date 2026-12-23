<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PaymentSubmission extends Model
{
    protected $fillable = [
        'user_id',
        'saving_id',
        'code',
        'kind',
        'method',
        'amount',
        'proof_path',
        'submitted_at',
    ];

    protected $casts = [
        'amount' => 'integer',
        'submitted_at' => 'datetime',
        'reviewed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function qurbanSaving(): BelongsTo
{
    return $this->belongsTo(Saving::class, 'saving_id');
}

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function deposit(): HasOne
    {
        return $this->hasOne(Deposit::class, 'payment_submission_id');
    }
}
