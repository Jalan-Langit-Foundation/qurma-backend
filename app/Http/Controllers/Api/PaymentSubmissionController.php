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
     * Menampilkan riwayat pengajuan pembayaran.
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
     * Mengirim bukti pembayaran top-up.
     */
    public function store(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'method' => ['required', Rule::in(['bsi', 'qris'])],
            'amount' => [
                'required',
                'integer',
                'min:' . config('qurma.min_deposit', 100000),
            ],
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
                $user = User::query()
                    ->whereKey($userId)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($user->account_status !== 'active') {
                    return [
                        'error' => 'Akun harus berstatus aktif untuk melakukan top-up.',
                        'status' => 403,
                    ];
                }

                $saving = Saving::query()
                    ->whereKey($id)
                    ->where('user_id', $user->id)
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

                $pendingSubmission = PaymentSubmission::query()
                    ->where('saving_id', $saving->id)
                    ->where('kind', 'topup')
                    ->where('status', 'pending')
                    ->exists();

                if ($pendingSubmission) {
                    return [
                        'error' => 'Masih ada pengajuan top-up yang menunggu verifikasi.',
                        'status' => 409,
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

                // Ambil ulang data agar status default dari database terbaca.
                $submission->refresh();

                return [
                    'submission' => $submission,
                ];
            }, 3);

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

        $submission = $result['submission'];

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
            ],
        ], 201);
    }
}
