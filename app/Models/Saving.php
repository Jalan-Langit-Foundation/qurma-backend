<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Support\AdminNotifier;
use Illuminate\Support\Facades\DB;

class Saving extends Model
{
    use SoftDeletes, Auditable;

    protected $fillable = [
    'user_id',
    'package_code',
    'target_amount',
    'tenor_months',
    'start_month',
    'program_year',
    'status',
    'shohibul_name',
    'qurban_for',
    'cancelled_at',
    'refunded_at',
];

    protected $casts = [
        'start_month'  => 'date',
        'cancelled_at' => 'datetime',
        'refunded_at'  => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (Saving $saving) {
            // Target selalu dari harga paket di config
            $price = config("qurma.packages.{$saving->package_code}.price");

            if ($price !== null) {
                $saving->target_amount = $price;
            }

            // Nama shohibul default = nama akun (admin boleh mengubahnya)
            $saving->shohibul_name = $saving->shohibul_name ?: $saving->user?->name;

            // ID peserta, contoh QURMA27-0001
            $saving->code = static::nextCode((int) ($saving->program_year ?: config('qurma.program_year')));
        });

        static::updating(function (Saving $saving) {
            // Pemilik tabungan dan ID peserta tidak boleh berubah
            foreach (['user_id', 'code'] as $locked) {
                if ($saving->isDirty($locked)) {
                    $saving->setAttribute($locked, $saving->getOriginal($locked));
                }
            }

            // Ganti paket hanya boleh naik (upgrade), tidak boleh turun
            if ($saving->isDirty('package_code')) {
                $old = (int) config("qurma.packages.{$saving->getOriginal('package_code')}.price");
                $new = config("qurma.packages.{$saving->package_code}.price");

                if ($new === null || (int) $new < $old) {
                    $saving->package_code = $saving->getOriginal('package_code');
                } else {
                    $saving->target_amount = $new;
                }
            }

            // Pencatatan pembatalan
            if ($saving->isDirty('status')) {
                if ($saving->status === 'cancelled') {
                    if (! $saving->cancelled_at) {
                        $saving->cancelled_at = now();
                    }
                } elseif ($saving->getOriginal('status') === 'cancelled') {
                    if ($saving->getOriginal('refunded_at')) {
                        // Sudah direfund: status batal tidak boleh dibuka lagi
                        $saving->status = 'cancelled';
                    } else {
                        $saving->cancelled_at = null;
                    }
                }
            }

            // Tanggal refund hanya berlaku untuk tabungan yang dibatalkan
            if ($saving->isDirty('refunded_at') && $saving->status !== 'cancelled') {
                $saving->refunded_at = $saving->getOriginal('refunded_at');
            }
        });

        // Target berubah (upgrade) -> hitung ulang status
        static::updated(function (Saving $saving) {
            if ($saving->wasChanged('target_amount')) {
                $saving->refreshStatus();
            }
        });

        // Tabungan yang pernah punya setoran tidak boleh dihapus, pakai status "cancelled"
        static::deleting(function (Saving $saving) {
            if ($saving->deposits()->withTrashed()->exists()) {
                return false;
            }
        });

        // Kabari admin saat ada tabungan baru dari website (bukan yang dibuat admin sendiri)
static::created(function (Saving $saving) {
    if (auth()->user()?->role !== 'admin') {
        AdminNotifier::newSaving($saving);
    }
});
    }

    /** Nomor urut per tahun program. Baris penghitung terkunci sampai transaksi selesai. */
    protected static function nextCode(int $year): string
    {
        $seq = DB::transaction(function () use ($year) {
            DB::table('code_counters')->insertOrIgnore(['program_year' => $year, 'last_seq' => 0]);
            DB::table('code_counters')->where('program_year', $year)->increment('last_seq');

            return (int) DB::table('code_counters')->where('program_year', $year)->value('last_seq');
        });

        return sprintf('QURMA%02d-%04d', $year % 100, $seq);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function deposits(): HasMany
    {
        return $this->hasMany(Deposit::class);
    }


    public function paymentSubmissions(): HasMany
    {
        return $this->hasMany(PaymentSubmission::class);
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