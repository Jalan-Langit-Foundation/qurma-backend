<?php

namespace App\Services;

use App\Models\ProgramSetting;
use App\Models\Saving;
use Carbon\Carbon;

class SavingCalculator
{
    private ?ProgramSetting $settings = null;

    public function settings(): ProgramSetting
    {
        return $this->settings ??= ProgramSetting::current();
    }

    // ---------- Pengaturan program ----------

    /** Tanggal Idul Adha: resmi dari admin, atau perkiraan dari config kalau belum diisi. */
    public function idulAdhaDate(): Carbon
    {
        return Carbon::parse($this->settings()->idul_adha_date ?? config('qurma.idul_adha_estimate'))->startOfDay();
    }

    /** Batas pelunasan = H-(payoff_lead_days) sebelum Idul Adha. */
    public function payoffDeadline(): Carbon
    {
        return $this->idulAdhaDate()->copy()->subDays((int) $this->settings()->payoff_lead_days);
    }

    public function registrationDeadline(): Carbon
    {
        return Carbon::parse($this->settings()->registration_deadline)->endOfDay();
    }

    public function registrationOpen(): bool
{
    return (bool) config('qurma.registration_enabled', true)
        && (bool) ($this->settings()->registration_enabled ?? true)
        && now()->lte($this->registrationDeadline());
}

    /** Bulan (YYYY-MM) terakhir yang boleh dipakai cicilan. */
    public function lastInstallmentMonth(): string
    {
        $deadline = $this->payoffDeadline();

        return $this->settings()->last_month_in_deadline
            ? $deadline->format('Y-m')
            : $deadline->copy()->startOfMonth()->subMonthNoOverflow()->format('Y-m');
    }

    private function dateLabel(Carbon $date): string
    {
        $names = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
            7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        return $date->day . ' ' . $names[$date->month] . ' ' . $date->year;
    }

    /** Batas pelunasan dalam teks, misalnya "7 Mei 2027". */
    public function deadlineLabel(): string
    {
        return $this->dateLabel($this->payoffDeadline());
    }

    public function registrationDeadlineLabel(): string
    {
        return $this->dateLabel($this->registrationDeadline());
    }

    /** Tenor maksimal agar cicilan terakhir tidak melewati batas pelunasan. 0 = bulan mulai sudah lewat batas. */
    public function maxTenor(string $startMonth): int
    {
        $start = Carbon::createFromFormat('!Y-m', $startMonth);
        $last  = Carbon::createFromFormat('!Y-m', $this->lastInstallmentMonth());

        $months = ($last->year - $start->year) * 12 + ($last->month - $start->month) + 1;

        return max(0, min(12, $months));
    }

    /** Tenor default: 7 bulan, atau lebih pendek kalau sisa waktu sampai batas pelunasan kurang dari itu. */
    public function defaultTenor(string $startMonth): int
    {
        return min((int) config('qurma.default_tenor', 7), $this->maxTenor($startMonth));
    }

    public function startMonthError(string $startMonth): ?string
    {
        return $this->maxTenor($startMonth) < 1
            ? 'Bulan mulai tidak boleh setelah batas pelunasan program (' . $this->deadlineLabel() . ')'
            : null;
    }

    public function tenorError(string $startMonth, int $tenor): ?string
    {
        $max = $this->maxTenor($startMonth);

        return ($max >= 1 && $tenor > $max)
            ? "Lama menabung maksimal {$max} bulan agar lunas paling lambat " . $this->deadlineLabel()
            : null;
    }

    // ---------- Hitungan setoran ----------

    public function monthlyAmount(int $target, int $tenor): int
    {
        $rounding = (int) config('qurma.rounding', 5000);

        return (int) (ceil($target / $tenor / $rounding) * $rounding);
    }

    public function lastInstallment(int $target, int $tenor): int
    {
        return max(0, $target - $this->monthlyAmount($target, $tenor) * ($tenor - 1));
    }

    /** Jadwal setoran per bulan, total setoran dialokasikan berurutan dari cicilan pertama. */
    public function schedule(Saving $saving, int $totalPaid): array
    {
        $target  = (int) $saving->target_amount;
        $tenor   = (int) $saving->tenor_months;
        $monthly = $this->monthlyAmount($target, $tenor);
        $last    = $this->lastInstallment($target, $tenor);
        $start   = Carbon::parse($saving->start_month)->startOfMonth();
        $current = now()->format('Y-m');

        $rows = [];
        $left = $totalPaid;
        $nextAssigned = false;

        for ($i = 1; $i <= $tenor; $i++) {
            $amount    = $i === $tenor ? $last : $monthly;
            $paid      = min($amount, $left);
            $left     -= $paid;
            $remaining = $amount - $paid;
            $month     = $start->copy()->addMonthsNoOverflow($i - 1)->format('Y-m');

            if ($remaining === 0) {
                $status = 'paid';
            } elseif ($month < $current) {
                $status = 'overdue';
            } elseif (! $nextAssigned) {
                $status = 'next';
                $nextAssigned = true;
            } else {
                $status = 'scheduled';
            }

            $rows[] = [
                'installment_no'   => $i,
                'month'            => $month,
                'amount'           => $amount,
                'paid_amount'      => $paid,
                'remaining_amount' => $remaining,
                'status'           => $status,
                'is_final'         => $i === $tenor,
            ];
        }

        return $rows;
    }

    /** Data tabungan untuk response API (dashboard). */
    public function summary(Saving $saving): array
    {
        $saving->loadMissing(['fulfillment', 'report']);

        $target    = (int) $saving->target_amount;
        $tenor     = (int) $saving->tenor_months;
        $totalPaid = (int) $saving->deposits()->sum('amount');
        $schedule  = collect($this->schedule($saving, $totalPaid));
        $nextRow   = $schedule->first(fn ($row) => $row['remaining_amount'] > 0);
        $progress  = $target > 0 ? min(100, intdiv($totalPaid * 100, $target)) : 0;

        // Total setoran yang diterima bulan ini (berdasarkan tanggal setor, bukan tanggal input)
        $paidThisMonth = (int) $saving->deposits()
            ->whereBetween('paid_at', [
                now()->startOfMonth()->toDateString(),
                now()->endOfMonth()->toDateString(),
            ])
            ->sum('amount');

        $status = match (true) {
            $saving->status === 'cancelled'          => 'cancelled',
            $totalPaid >= $target                    => 'completed',
            $schedule->contains('status', 'overdue') => 'overdue',
            default                                  => 'active',
        };

        $fulfillment = $saving->fulfillment?->status;

        return [
    'id'           => $saving->id,
    'code'         => $saving->code,
    'qurban_for'   => $saving->qurban_for,
    'mudhohi_name' => $saving->shohibul_name,
    'package' => [
                'code' => $saving->package_code,
                'name' => config("qurma.packages.{$saving->package_code}.name", $saving->package_code),
            ],
            'program_year'            => $saving->program_year,
            'status'                  => $status,
            'target_amount'           => $target,
            'total_paid'              => $totalPaid,
            'paid_this_month'         => $paidThisMonth,
            'remaining_amount'        => max(0, $target - $totalPaid),
            'progress_percent'        => $progress,
            'tenor_months'            => $tenor,
            'start_month'             => Carbon::parse($saving->start_month)->format('Y-m'),
            'end_month'               => $schedule->last()['month'],
            'monthly_amount'          => $this->monthlyAmount($target, $tenor),
            'last_installment_amount' => $this->lastInstallment($target, $tenor),
            'next_installment'        => $nextRow
                ? ['month' => $nextRow['month'], 'amount' => $nextRow['remaining_amount']]
                : null,
            'journey' => [
                'target_selected' => true,
                'saving_started'  => true,
                'half_reached'    => $progress >= 50,
                'target_reached'  => $totalPaid >= $target,
                'animal_prepared' => in_array($fulfillment, ['verifying', 'waiting_execution', 'executed'], true),
                'qurban_done'     => $fulfillment === 'executed',
                'report_received' => $saving->report?->isPublished() ?? false,
            ],
        ];
    }

    /** Status tanpa query tambahan, pakai total setoran yang sudah dihitung. */
    public function statusFor(Saving $saving, int $totalPaid): string
    {
        if ($saving->status === 'cancelled') {
            return 'cancelled';
        }

        if ($totalPaid >= (int) $saving->target_amount) {
            return 'completed';
        }

        return collect($this->schedule($saving, $totalPaid))->contains('status', 'overdue')
            ? 'overdue'
            : 'active';
    }
}