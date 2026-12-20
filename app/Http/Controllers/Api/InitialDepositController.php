<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PaymentSubmission;
use App\Models\Saving;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class InitialDepositController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'saving_id' => ['required', 'integer'],
            'method' => ['required', Rule::in(['bsi', 'qris'])],
            'amount' => ['required', 'integer', 'min:1'],
            'proof' => [
                'required',
                'file',
                'mimes:jpg,jpeg,png,webp,pdf',
                'max:4096',
            ],
        ]);

        $userId = $request->user()->id;

        // Simpan bukti di disk privat.
        $proofPath = $request->file('proof')->store(
            'payment-proofs',
            'local'
        );

        if (! $proofPath) {
            return response()->json([
                'success' => false,
                'message' => 'Bukti pembayaran gagal disimpan.',
            ], 500);
        }

        try {
            $result = DB::transaction(function () use (
                $userId,
                $validated,
                $proofPath
            ) {
                // Kunci baris user agar pengajuan bersamaan tidak lolos.
                $user = User::query()
                    ->whereKey($userId)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (! in_array(
                    $user->account_status,
                    ['unpaid', 'needs_clarification'],
                    true
                )) {
                    return [
                        'error' => 'Akun tidak dapat mengirim pembayaran awal pada status saat ini.',
                        'status' => 409,
                    ];
                }

                $saving = Saving::query()
                    ->whereKey($validated['saving_id'])
                    ->where('user_id', $user->id)
                    ->lockForUpdate()
                    ->first();

                if (! $saving) {
                    return [
                        'error' => 'Data tabungan tidak ditemukan.',
                        'status' => 404,
                    ];
                }

                if ($saving->status === 'cancelled') {
                    return [
                        'error' => 'Tabungan yang dibatalkan tidak dapat menerima pembayaran.',
                        'status' => 409,
                    ];
                }

                $alreadySubmitted = PaymentSubmission::query()
                    ->where('saving_id', $saving->id)
                    ->where('kind', 'initial')
                    ->whereIn('status', ['pending', 'verified'])
                    ->exists();

                if ($alreadySubmitted) {
                    return [
                        'error' => 'Pembayaran awal sudah dikirim atau sudah diverifikasi.',
                        'status' => 409,
                    ];
                }

                $submission = PaymentSubmission::create([
                    'user_id' => $user->id,
                    'saving_id' => $saving->id,
                    'code' => 'PAY-' . Str::upper((string) Str::uuid()),
                    'kind' => 'initial',
                    'method' => $validated['method'],
                    'amount' => $validated['amount'],
                    'proof_path' => $proofPath,
                    'submitted_at' => now(),
                ]);

                $user->forceFill([
                    'account_status' => 'pending_verification',
                ])->save();

                return [
                    'submission' => $submission,
                    'account_status' => 'pending_verification',
                    'participant_code' => $saving->code,
                ];
            }, 3);

            // Jika validasi bisnis gagal, hapus bukti yang sudah terunggah.
            if (isset($result['error'])) {
                Storage::disk('local')->delete($proofPath);

                return response()->json([
                    'success' => false,
                    'message' => $result['error'],
                ], $result['status']);
            }

        } catch (\Throwable $e) {
            Storage::disk('local')->delete($proofPath);
            throw $e;
        }

        $submission = $result['submission']->refresh();

        return response()->json([
            'success' => true,
            'message' => 'Bukti pembayaran awal berhasil dikirim dan menunggu verifikasi.',
            'data' => [
                'submission' => [
                    'id' => $submission->id,
                    'code' => $submission->code,
                    'kind' => $submission->kind,
                    'method' => $submission->method,
                    'amount' => $submission->amount,
                    'status' => $submission->status,
                    'note' => $submission->note,
                    'submitted_at' => $submission->submitted_at?->toISOString(),
                ],
                'account_status' => $result['account_status'],
                'participant_code' => $result['participant_code'],
            ],
        ], 201);
    }
}
