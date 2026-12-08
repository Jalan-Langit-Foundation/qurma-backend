<?php

namespace App\Support;

use App\Models\Saving;
use App\Models\TermsAcceptance;
use App\Services\SavingCalculator;

class SavingExport
{
    public static function download()
    {
        $calc = app(SavingCalculator::class);

        // Persetujuan S&K terakhir per akun
        $consents = TermsAcceptance::query()->orderBy('id')->get()->keyBy('user_id');

        $statusLabel = [
            'active'    => 'Aktif',
            'overdue'   => 'Telat',
            'completed' => 'Lunas',
            'cancelled' => 'Dibatalkan',
        ];

        $headings = [
            'ID Peserta', 'Nama Akun', 'Nama Shohibul Qurban', 'WhatsApp', 'Email', 'Paket',
            'Target (Rp)', 'Terkumpul (Rp)', 'Sisa (Rp)', 'Progress (%)', 'Status',
            'Bulan Mulai', 'Tenor (bulan)', 'Tanggal Batal', 'Tanggal Refund',
            'Versi S&K', 'Waktu Setuju S&K',
        ];

        $rows = (function () use ($calc, $consents, $statusLabel) {
            $query = Saving::query()->with('user')->withSum('deposits', 'amount');

            foreach ($query->lazyById(200) as $s) {
                $paid    = (int) $s->deposits_sum_amount;
                $target  = (int) $s->target_amount;
                $status  = $calc->statusFor($s, $paid);
                $consent = $consents->get($s->user_id);

                yield [
                    $s->code,
                    $s->user?->name,
                    $s->shohibul_name ?: $s->user?->name,
                    $s->user?->phone,
                    $s->user?->email,
                    config("qurma.packages.{$s->package_code}.name", $s->package_code),
                    $target,
                    $paid,
                    max(0, $target - $paid),
                    $target > 0 ? min(100, intdiv($paid * 100, $target)) : 0,
                    $statusLabel[$status] ?? $status,
                    $s->start_month?->format('Y-m'),
                    (int) $s->tenor_months,
                    $s->cancelled_at?->format('Y-m-d'),
                    $s->refunded_at?->format('Y-m-d'),
                    $consent?->terms_version,
                    $consent?->accepted_at?->format('Y-m-d H:i'),
                ];
            }
        })();

        return ExcelExport::download('data-mudhohi-qurma-' . now()->format('Ymd-His'), $headings, $rows);
    }
}