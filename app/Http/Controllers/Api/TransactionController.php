<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Deposit;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'saving_id' => ['nullable', 'integer'],
            'month'     => ['nullable', 'date_format:Y-m'],
            'from'      => ['nullable', 'date_format:Y-m-d'],
            'to'        => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'sort' => ['nullable', 'in:paid_at,-paid_at,amount,-amount'],
            'per_page'  => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Deposit::query()
            ->whereHas('parentSaving', fn ($q) => $q->where('user_id', $request->user()->id))
            ->with(['parentSaving']);

        if (! empty($validated['saving_id'])) {
            $query->where('saving_id', $validated['saving_id']);
        }

        if (! empty($validated['month'])) {
    $start = Carbon::createFromFormat('!Y-m', $validated['month']);
    $query->where('paid_at', '>=', $start->toDateString())
          ->where('paid_at', '<', $start->copy()->addMonth()->toDateString());
}


        if (! empty($validated['from'])) {
            $query->whereDate('paid_at', '>=', $validated['from']);
        }

        if (! empty($validated['to'])) {
            $query->whereDate('paid_at', '<=', $validated['to']);
        }

        $totalAmount = (int) (clone $query)->sum('amount');

        $sort = $validated['sort'] ?? '-paid_at';
        match ($sort) {
            'paid_at'     => $query->orderBy('paid_at', 'asc')->orderBy('id', 'asc'),
            '-paid_at'    => $query->orderBy('paid_at', 'desc')->orderBy('id', 'desc'),
            'amount'      => $query->orderBy('amount', 'asc')->orderBy('id', 'asc'),
            '-amount'     => $query->orderBy('amount', 'desc')->orderBy('id', 'desc'),
            'created_at'  => $query->orderBy('created_at', 'asc')->orderBy('id', 'asc'),
            '-created_at' => $query->orderBy('created_at', 'desc')->orderBy('id', 'desc'),
        };

        $perPage = (int) ($validated['per_page'] ?? 15);
        $paginator = $query->paginate($perPage);

        $transactions = $paginator->getCollection()->map(function ($deposit) {
            $saving = $deposit->parentSaving;
            $pkg = $saving && method_exists($saving, 'package')
    ? $saving->package
    : null;
            $pkgCode = $pkg?->code ?? $saving?->package_code;
            $pkgName = $pkg?->name ?? ($pkgCode ? config("qurma.packages.{$pkgCode}.name", $pkgCode) : null);

            $paidAt = $deposit->paid_at
                ? ($deposit->paid_at instanceof Carbon ? $deposit->paid_at : Carbon::parse($deposit->paid_at))->format('Y-m-d')
                : null;

            return [
                'id'        => $deposit->id,
                'saving_id' => $deposit->saving_id,
                'package'   => $pkgCode ? [
                    'code' => $pkgCode,
                    'name' => $pkgName,
                ] : null,
                'amount'    => (int) $deposit->amount,
                'paid_at'   => $paidAt,
                'note'      => $deposit->note,
            ];
        })->values();

        return response()->json([
            'success' => true,
            'message' => 'Daftar transaksi',
            'data'    => [
                'total_amount' => $totalAmount,
                'transactions' => $transactions,
            ],
            'meta'    => [
                'current_page' => $paginator->currentPage(),
                'per_page'     => $paginator->perPage(),
                'total'        => $paginator->total(),
                'last_page'    => $paginator->lastPage(),
            ],
        ]);
    }
}