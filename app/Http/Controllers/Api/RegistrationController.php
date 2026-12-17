<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PaymentSubmission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RegistrationController extends Controller
{
    public function status(Request $request): JsonResponse
    {
        $user = $request->user();

        $latestSubmission = PaymentSubmission::query()
            ->where('user_id', $user->id)
            ->where('kind', 'initial')
            ->latest('submitted_at')
            ->first();

        $participantCode = $user->savings()
            ->latest('id')
            ->value('code');

        return response()->json([
            'success' => true,
            'message' => 'Status pendaftaran peserta',
            'data' => [
                'account_status' => $user->account_status ?? 'active',
                'participant_code' => $participantCode,
                'status_note' => $latestSubmission?->note,
                'latest_submission' => $latestSubmission ? [
                    'id' => $latestSubmission->id,
                    'code' => $latestSubmission->code,
                    'kind' => $latestSubmission->kind,
                    'method' => $latestSubmission->method,
                    'amount' => $latestSubmission->amount,
                    'status' => $latestSubmission->status,
                    'note' => $latestSubmission->note,
                    'submitted_at' => $latestSubmission->submitted_at?->toISOString(),
                ] : null,
            ],
        ]);
    }
}
