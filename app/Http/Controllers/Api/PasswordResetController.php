<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

class PasswordResetController extends Controller
{
    /** Kirim tautan reset ke email. Respons selalu sama supaya email terdaftar tidak bisa ditebak. */
    public function sendLink(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
        ], [
            'email.required' => 'Email wajib diisi',
            'email.email'    => 'Format email tidak valid',
        ]);

        try {
            Password::sendResetLink(['email' => $data['email']]);
        } catch (\Throwable $e) {
            // Kalau email gagal terkirim (mis. SMTP salah), cek storage/logs/laravel.log
            report($e);
        }

        return response()->json([
            'success' => true,
            'message' => 'Jika email terdaftar, tautan untuk mengatur ulang kata sandi telah dikirim.',
        ]);
    }

    public function reset(Request $request): JsonResponse
    {
        $request->validate([
            'email'    => ['required', 'email'],
            'token'    => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'email.required'     => 'Email wajib diisi',
            'email.email'        => 'Format email tidak valid',
            'token.required'     => 'Token wajib diisi',
            'password.required'  => 'Password wajib diisi',
            'password.min'       => 'Password minimal 8 karakter',
            'password.confirmed' => 'Konfirmasi password tidak sama',
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill(['password' => $password])->save(); // di-hash oleh cast 'hashed'
                $user->tokens()->delete();                           // semua sesi login keluar

                event(new PasswordReset($user));
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages([
                'token' => ['Tautan atur ulang tidak valid atau sudah kedaluwarsa. Silakan minta tautan baru.'],
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Kata sandi berhasil diubah. Silakan login dengan kata sandi baru.',
        ]);
    }
}