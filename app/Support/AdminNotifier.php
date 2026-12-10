<?php

namespace App\Support;

use App\Models\Saving;
use App\Models\User;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Mail;

class AdminNotifier
{
    /** Kabari admin: ikon lonceng di panel, dan email kalau QURMA_ADMIN_NOTIFY_EMAILS diisi. */
    public static function newSaving(Saving $saving): void
    {
        $saving->loadMissing('user');

        $title = 'Tabungan baru ' . $saving->code;
        $body  = sprintf(
            '%s (WA %s) memilih %s, tenor %d bulan.',
            $saving->user?->name,
            $saving->user?->phone,
            config("qurma.packages.{$saving->package_code}.name", $saving->package_code),
            (int) $saving->tenor_months
        );

        try {
            User::query()->where('role', 'admin')->get()->each(function (User $admin) use ($title, $body) {
                // Jangan kirim dua kali: lewati kalau admin ini sudah punya notifikasi yang sama
                if ($admin->notifications()->where('data->title', $title)->exists()) {
                    return;
                }

                // notifyNow = disimpan langsung, tidak lewat antrean (hosting cPanel biasanya
                // tidak punya proses "queue:work"). Objek notifikasi dibuat baru untuk tiap admin.
                $admin->notifyNow(
                    Notification::make()
                        ->title($title)
                        ->body($body)
                        ->icon('heroicon-o-user-plus')
                        ->success()
                        ->toDatabase()
                );
            });
        } catch (\Throwable $e) {
            report($e); // jangan sampai pendaftaran gagal gara-gara notifikasi
        }

        $emails = (array) config('qurma.admin_notify_emails', []);

        if ($emails !== []) {
            // Dikirim setelah respons ke pengunjung, supaya pendaftaran tidak terasa lambat
            dispatch(function () use ($emails, $title, $body) {
                try {
                    Mail::raw(
                        $title . "\n\n" . $body . "\n\nBuka panel: " . url('/admin/savings'),
                        fn ($m) => $m->to($emails)->subject('[QURMA] ' . $title)
                    );
                } catch (\Throwable $e) {
                    report($e);
                }
            })->afterResponse();
        }
    }
}