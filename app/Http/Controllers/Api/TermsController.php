<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TermsAcceptance;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TermsController extends Controller
{
    /** Status persetujuan S&K milik user yang login. */
    public function status(Request $request): JsonResponse
    {
        $current = config('qurma.terms_version');

        $latest = TermsAcceptance::query()
            ->where('user_id', $request->user()->id)
            ->latest('id')
            ->first();

        $termsAccepted = (bool) $latest?->terms_accepted;
        $sedekahConsent = (bool) $latest?->sedekah_transfer_consent;

        return response()->json([
            'success' => true,
            'message' => 'Status persetujuan S&K',
            'data' => [
                'terms' => [
                    'accepted'                 => $termsAccepted && $sedekahConsent,
                    'terms_accepted'           => $termsAccepted,
                    'sedekah_transfer_consent' => $sedekahConsent,
                    'accepted_version'         => $latest?->terms_version,
                    'accepted_at'              => $latest?->accepted_at?->toIso8601String(),
                    'current_version'          => $current,
                    'is_current_version'       => $latest
                        ? ($current === null || $latest->terms_version === $current)
                        : false,
                ],
            ],
        ]);
    }
}