<?php

namespace App\Filament\Resources\PaymentSubmissions\Tables;

use App\Models\Deposit;
use App\Models\PaymentSubmission;
use App\Models\Saving;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class PaymentSubmissionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['user', 'qurbanSaving']))
            ->defaultSort('submitted_at', 'desc')
            ->columns([
                TextColumn::make('code')
                    ->label('Kode Transaksi')
                    ->searchable()
                    ->copyable(),

                TextColumn::make('user.name')
                    ->label('Peserta')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('qurbanSaving.code')
                    ->label('ID Peserta')
                    ->searchable(),

                TextColumn::make('kind')
                    ->label('Jenis')
                    ->badge()
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'initial' => 'Donasi Awal',
                        'topup' => 'Setoran Tambahan',
                        default => $state,
                    }),

                TextColumn::make('method')
                    ->label('Metode')
                    ->badge()
                    ->formatStateUsing(fn ($state) => strtoupper($state)),

                TextColumn::make('amount')
                    ->label('Nominal')
                    ->formatStateUsing(
                        fn ($state) => 'Rp' . number_format((int) $state, 0, ',', '.')
                    )
                    ->sortable(),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'pending' => 'Menunggu Verifikasi',
                        'needs_clarification' => 'Perlu Klarifikasi',
                        'verified' => 'Terverifikasi',
                        'rejected' => 'Ditolak',
                        default => $state,
                    })
                    ->color(fn ($state) => match ($state) {
                        'pending' => 'warning',
                        'needs_clarification' => 'info',
                        'verified' => 'success',
                        'rejected' => 'danger',
                        default => 'gray',
                    }),

                TextColumn::make('submitted_at')
                    ->label('Waktu Pengiriman')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'pending' => 'Menunggu Verifikasi',
                        'needs_clarification' => 'Perlu Klarifikasi',
                        'verified' => 'Terverifikasi',
                        'rejected' => 'Ditolak',
                    ]),

                SelectFilter::make('kind')
                    ->label('Jenis Pembayaran')
                    ->options([
                        'initial' => 'Donasi Awal',
                        'topup' => 'Setoran Tambahan',
                    ]),
            ])
            ->recordActions([
                Action::make('downloadProof')
                    ->label('Unduh Bukti')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('gray')
                    ->action(function (PaymentSubmission $record) {
                        abort_unless(
                            Storage::disk('local')->exists($record->proof_path),
                            404,
                            'Bukti pembayaran tidak ditemukan.'
                        );

                        return Storage::disk('local')->download(
                            $record->proof_path
                        );
                    }),

                Action::make('verify')
                    ->label('Verifikasi')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Verifikasi Pembayaran')
                    ->modalDescription(
                        'Pastikan nominal dan bukti pembayaran sudah sesuai. Deposit akan dibuat setelah pembayaran diverifikasi.'
                    )
                    ->modalSubmitActionLabel('Ya, Verifikasi')
                    ->visible(fn (PaymentSubmission $record) => $record->status === 'pending')
                    ->action(fn (PaymentSubmission $record) => self::verify($record)),

                Action::make('clarification')
                    ->label('Minta Klarifikasi')
                    ->icon('heroicon-o-chat-bubble-left-right')
                    ->color('warning')
                    ->schema([
                        Textarea::make('note')
                            ->label('Catatan untuk Peserta')
                            ->required()
                            ->maxLength(2000)
                            ->rows(3),
                    ])
                    ->modalHeading('Minta Klarifikasi Pembayaran')
                    ->modalSubmitActionLabel('Kirim Klarifikasi')
                    ->visible(fn (PaymentSubmission $record) => $record->status === 'pending')
                    ->action(function (PaymentSubmission $record, array $data) {
                        self::review(
                            $record,
                            'needs_clarification',
                            $data['note']
                        );
                    }),

                Action::make('reject')
                    ->label('Tolak')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->schema([
                        Textarea::make('note')
                            ->label('Alasan Penolakan')
                            ->required()
                            ->maxLength(2000)
                            ->rows(3),
                    ])
                    ->modalHeading('Tolak Pembayaran')
                    ->modalSubmitActionLabel('Tolak Pembayaran')
                    ->visible(fn (PaymentSubmission $record) => $record->status === 'pending')
                    ->action(function (PaymentSubmission $record, array $data) {
                        self::review(
                            $record,
                            'rejected',
                            $data['note']
                        );
                    }),
            ]);
    }

    private static function verify(PaymentSubmission $record): void
    {
        // Ambil identitas awal untuk menentukan urutan penguncian.
        $snapshot = PaymentSubmission::query()
            ->findOrFail($record->id);

        DB::transaction(function () use ($snapshot) {
            // Urutan lock: User -> Saving -> PaymentSubmission.
            $user = User::query()
                ->whereKey($snapshot->user_id)
                ->lockForUpdate()
                ->firstOrFail();

            $saving = Saving::query()
                ->whereKey($snapshot->saving_id)
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->firstOrFail();

            $submission = PaymentSubmission::query()
                ->whereKey($snapshot->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($submission->status !== 'pending') {
                throw ValidationException::withMessages([
                    'payment' => 'Pembayaran ini sudah diproses atau tidak lagi menunggu verifikasi.',
                ]);
            }

            if ($saving->status === 'cancelled') {
                throw ValidationException::withMessages([
                    'payment' => 'Tabungan sudah dibatalkan. Pembayaran tidak dapat diverifikasi.',
                ]);
            }

            $alreadyExists = Deposit::withTrashed()
                ->where('payment_submission_id', $submission->id)
                ->exists();

            if ($alreadyExists) {
                throw ValidationException::withMessages([
                    'payment' => 'Deposit untuk pembayaran ini sudah pernah dibuat.',
                ]);
            }

            Deposit::create([
                'saving_id' => $saving->id,
                'payment_submission_id' => $submission->id,
                'recorded_by' => auth()->id(),
                'amount' => $submission->amount,
                'paid_at' => $submission->submitted_at?->toDateString()
                    ?? today()->toDateString(),
                'note' => 'Pembayaran ' . $submission->kind
                    . ' melalui ' . strtoupper($submission->method),
            ]);

            $submission->status = 'verified';
            $submission->reviewed_by = auth()->id();
            $submission->reviewed_at = now();
            $submission->save();

            if ($submission->kind === 'initial') {
                $user->account_status = 'active';
                $user->save();
            }
        }, 3);
    }

    private static function review(
        PaymentSubmission $record,
        string $status,
        string $note
    ): void {
        $snapshot = PaymentSubmission::query()
            ->findOrFail($record->id);

        DB::transaction(function () use ($snapshot, $status, $note) {
            $user = User::query()
                ->whereKey($snapshot->user_id)
                ->lockForUpdate()
                ->firstOrFail();

            $submission = PaymentSubmission::query()
                ->whereKey($snapshot->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($submission->status !== 'pending') {
                throw ValidationException::withMessages([
                    'payment' => 'Pembayaran ini sudah diproses.',
                ]);
            }

            $submission->status = $status;
            $submission->note = $note;
            $submission->reviewed_by = auth()->id();
            $submission->reviewed_at = now();
            $submission->save();

            if ($submission->kind === 'initial') {
                // Status unpaid memungkinkan peserta mengirim ulang
                // setelah pembayaran awal ditolak.
                $user->account_status = $status === 'rejected'
                    ? 'unpaid'
                    : 'needs_clarification';

                $user->save();
            }
        }, 3);
    }
}
