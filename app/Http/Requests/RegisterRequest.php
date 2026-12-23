<?php

namespace App\Http\Requests;

use Closure;

class RegisterRequest extends ApiRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'name'  => is_string($this->name) ? trim($this->name) : $this->name,
            'email' => is_string($this->email) ? strtolower(trim($this->email)) : $this->email,
            'phone' => is_string($this->phone) ? trim($this->phone) : $this->phone,
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:100',
                'regex:/^[\pL\s.,\'-]+$/u',
            ],

            'email' => [
                'required',
                'email',
                'max:255',
                'unique:users,email',
            ],

            'phone' => [
                'required',
                'regex:/^(08|628)\d{8,11}$/',
            ],

            'password' => [
                'required',
                'string',
                'min:8',
                'confirmed',
            ],

            'terms_accepted' => [
                'required',
                'accepted',
            ],

            'sedekah_transfer_consent' => [
                'required',
                'accepted',
            ],

            'terms_version' => [
                'required',
                'string',
                'max:40',
                function (string $attribute, mixed $value, Closure $fail) {
                    $current = config('qurma.terms_version');

                    if ($current && $value !== $current) {
                        $fail('Versi Syarat & Ketentuan sudah diperbarui. Muat ulang halaman lalu baca ulang.');
                    }
                },
            ],

            'terms_accepted_at' => [
                'nullable',
                'date',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama wajib diisi',
            'name.max' => 'Nama maksimal 100 karakter',
            'name.regex' => 'Nama hanya boleh berisi huruf, spasi, titik, koma, apostrof, dan tanda hubung',

            'email.required' => 'Email wajib diisi',
            'email.email' => 'Format email tidak valid',
            'email.unique' => 'Email sudah terdaftar',

            'phone.required' => 'Nomor WhatsApp wajib diisi',
            'phone.regex' => 'Nomor WhatsApp tidak valid (gunakan awalan 08 atau 628)',

            'password.required' => 'Password wajib diisi',
            'password.min' => 'Password minimal 8 karakter',
            'password.confirmed' => 'Konfirmasi password tidak sama',

            'terms_accepted.required' => 'Syarat & Ketentuan wajib disetujui',
            'terms_accepted.accepted' => 'Syarat & Ketentuan wajib disetujui',

            'sedekah_transfer_consent.required' => 'Persetujuan pengalihan saldo ke Sedekah Daging Qurban wajib dicentang',
            'sedekah_transfer_consent.accepted' => 'Persetujuan pengalihan saldo ke Sedekah Daging Qurban wajib dicentang',

            'terms_version.required' => 'Versi Syarat & Ketentuan wajib dikirim',
            'terms_accepted_at.date' => 'Format waktu persetujuan tidak valid',
        ];
    }
}
