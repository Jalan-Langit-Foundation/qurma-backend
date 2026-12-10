<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSavingRequest;
use App\Models\User;
use App\Services\SavingCalculator;
use App\Support\AdminNotifier;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SavingController extends Controller
{
    public function __construct(private SavingCalculator $calculator)
    {
    }

    public function store(StoreSavingRequest $request): JsonResponse
    {
        $data   = $request->validated();
        $userId = $request->user()->id;

        // Kunci baris user supaya dua permintaan bersamaan diproses berurutan
        $saving = DB::transaction(function () use ($userId, $data) {
            $user = User::whereKey($userId)->lockForUpdate()->first();

            if ($user->savings()->where('status', 'active')->exists()) {
                return null;
            }

            return $user->savings()->create([
                'package_code'  => $data['package_code'],
                'target_amount' => config("qurma.packages.{$data['package_code']}.price"),
                'tenor_months'  => $data['tenor_months'] ?? $this->calculator->defaultTenor($data['start_month']),
                'start_month'   => Carbon::createFromFormat('!Y-m', $data['start_month'])->toDateString(),
                'program_year'  => config('qurma.program_year'),
                'status'        => 'active',
            ]);
        });

        if ($saving === null) {
            return response()->json([
                'success' => false,
                'message' => 'Kamu masih memiliki tabungan yang aktif',
            ], 409);
        }

        AdminNotifier::newSaving($saving);

        return response()->json([
            'success' => true,
            'message' => 'Tabungan berhasil dibuat',
            'data'    => ['saving' => $this->calculator->summary($saving)],
        ], 201);
    }

    public function current(Request $request): JsonResponse
    {
        $user = $request->user();

        $saving = $user->savings()->where('status', 'active')->latest('id')->first()
            ?? $user->savings()->latest('id')->first();

        if (! $saving) {
            return response()->json([
                'success' => false,
                'message' => 'Belum ada tabungan',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Data tabungan',
            'data'    => ['saving' => $this->calculator->summary($saving)],
        ]);
    }
}