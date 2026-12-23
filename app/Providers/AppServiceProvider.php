<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Kunci per email + IP, plus batas longgar per IP supaya request dari server
        // yang sama (mis. Vercel) tidak saling memblokir.
        RateLimiter::for('login', function (Request $request) {
            $email = Str::lower((string) $request->input('email'));

            return [
                Limit::perMinute(5)->by('login:' . $email . '|' . $request->ip()),
                Limit::perMinute(60)->by('login-ip:' . $request->ip()),
            ];
        });

        RateLimiter::for('register', function (Request $request) {
            $email = Str::lower((string) $request->input('email'));

            return [
                Limit::perMinute(3)->by('register:' . $email . '|' . $request->ip()),
                Limit::perMinute(30)->by('register-ip:' . $request->ip()),
            ];
        });

        RateLimiter::for('forgot-password', function (Request $request) {
            $email = Str::lower((string) $request->input('email'));

            return [
                Limit::perMinute(3)->by('forgot:' . $email . '|' . $request->ip()),
                Limit::perMinute(30)->by('forgot-ip:' . $request->ip()),
            ];
        });

        RateLimiter::for('payment-submission', function (Request $request) {
    return Limit::perMinute(5)->by(
        'payment:' . ($request->user()?->id ?? $request->ip())
    );
});

        // Tautan reset kata sandi mengarah ke halaman frontend
        $resetUrl = fn ($user, string $token) => rtrim((string) config('qurma.frontend_url'), '/')
            . '/reset-password?token=' . $token . '&email=' . urlencode($user->getEmailForPasswordReset());

        ResetPassword::createUrlUsing($resetUrl);

        ResetPassword::toMailUsing(function ($notifiable, string $token) use ($resetUrl) {
            $minutes = (int) config('auth.passwords.' . config('auth.defaults.passwords') . '.expire', 60);

            return (new MailMessage)
                ->subject('Atur ulang kata sandi akun QURMA')
                ->greeting('Assalamu’alaikum')
                ->line('Kami menerima permintaan untuk mengatur ulang kata sandi akun QURMA Anda.')
                ->action('Atur Ulang Kata Sandi', $resetUrl($notifiable, $token))
                ->line("Tautan ini berlaku selama {$minutes} menit.")
                ->line('Jika Anda tidak merasa meminta ini, abaikan email ini. Kata sandi Anda tidak berubah.')
                ->salutation('Jalan Langit Foundation');
        });
    }
}