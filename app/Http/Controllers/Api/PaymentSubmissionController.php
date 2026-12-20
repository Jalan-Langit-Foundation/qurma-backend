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

class PaymentSubmissionController extends Controller
{
    /**
     * Menampilkan riwayat pengajuan pembayaran peserta.
     */
    public function index(Request $request, int $id): JsonResponse
    {
        $saving = Saving::query()
            ->where('user_id', $request->user()->id)
            ->findOrFail($id);

        $submissions = PaymentSubmission::query()
            ->where('saving_id', $saving->id)
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (PaymentSubmission $submission) => [
                'id' => $submission->id,
                'code' => $submission->code,
                'kind' => $submission->kind,
                'method' => $submission->method,
                'amount' => $submission->amount,
                'status' => $submission->status,
                'note' => $submission->note,
                'submitted_at' => $submission->submitted_at?->toISOString(),
            ]);

        return response()->json([
            'success' => true,
            'message' => 'Riwayat pengajuan pembayaran',
            'data' => [
                'submissions' => $submissions,
            ],
        ]);
    }

    /**
     * Mengirim pengajuan pembayaran top-up.
     */
    public function store(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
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

        // Simpan bukti pembayaran di disk privat.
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
                $id,
                $validated,
                $proofPath
            ) {
                // Kunci user agar tidak ada pengajuan bersamaan.
                $user = User::query()
                    ->whereKey($userId)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($user->account_status !== 'active') {
                    return [
                        'error' => 'Akun harus aktif untuk mengajukan top-up.',
                        'status' => 409,
                    ];
                }

                // Pastikan tabungan milik peserta yang login.
                $saving = Saving::query()
                    ->where('user_id', $user->id)
                    ->whereKey($id)
                    ->lockForUpdate()
                    ->first();

                if (! $saving) {
                    return [
                        'error' => 'Data tabungan tidak ditemukan.',
                        'status' => 404,
                    ];
                }

                if ($saving->status !== 'active') {
                    return [
                        'error' => 'Top-up hanya dapat dilakukan pada tabungan yang masih aktif.',
                        'status' => 409,
                    ];
                }

                // Cegah pengajuan top-up ganda yang masih pending.
                $hasPending = PaymentSubmission::query()
                    ->where('saving_id', $saving->id)
                    ->where('kind', 'topup')
                    ->where('status', 'pending')
                    ->exists();

                if ($hasPending) {
                    return [
                        'error' => 'Masih ada pengajuan top-up yang menunggu verifikasi.',
                        'status' => 409,
                    ];
                }

                // Hitung sisa target dari deposit yang sudah diverifikasi.
                $totalPaid = (int) $saving->deposits()->sum('amount');
                $remaining = max(
                    0,
                    (int) $saving->target_amount - $totalPaid
                );

                if ($remaining <= 0) {
                    return [
                        'error' => 'Target tabungan sudah terpenuhi.',
                        'status' => 409,
                    ];
                }

                if ((int) $validated['amount'] > $remaining) {
                    return [
                        'error' => 'Nominal top-up melebihi sisa target tabungan.',
                        'status' => 422,
                    ];
                }

                $submission = PaymentSubmission::create([
                    'user_id' => $user->id,
                    'saving_id' => $saving->id,
                    'code' => 'PAY-' . Str::upper((string) Str::uuid()),
                    'kind' => 'topup',
                    'method' => $validated['method'],
                    'amount' => $validated['amount'],
                    'proof_path' => $proofPath,
                    'submitted_at' => now(),
                ]);

                return [
                    'submission' => $submission,
                    'participant_code' => $saving->code,
                    'remaining' => $remaining,
                ];
            }, 3);

            // Hapus file jika pengajuan gagal karena aturan bisnis.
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
            'message' => 'Bukti pembayaran top-up berhasil dikirim dan menunggu verifikasi.',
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
                'participant_code' => $result['participant_code'],
                'remaining_before_submission' => $result['remaining'],
            ],
        ], 201);
    }
}
