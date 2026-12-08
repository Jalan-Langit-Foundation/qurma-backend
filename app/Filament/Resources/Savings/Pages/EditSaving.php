<?php

namespace App\Filament\Resources\Savings\Pages;

use App\Filament\Resources\Savings\SavingResource;
use App\Services\SavingCalculator;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Contracts\Support\Htmlable;

class EditSaving extends EditRecord
{
    protected static string $resource = SavingResource::class;

    public function getTitle(): string|Htmlable
    {
        return 'Tabungan ' . ($this->record->code ?? '');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('cancel')
                ->label('Batalkan tabungan')
                ->color('danger')
                ->requiresConfirmation()
                ->modalDescription('Setoran yang sudah tercatat tidak hilang. Refund 100% dari saldo terverifikasi, estimasi maksimal 7 hari kerja.')
                ->visible(fn () => $this->record->status !== 'cancelled')
                ->action(function () {
                    $this->record->update(['status' => 'cancelled']);
                    $this->refreshFormData(['status', 'cancelled_at']);

                    Notification::make()->title('Tabungan dibatalkan')->success()->send();
                }),

            Action::make('markRefunded')
                ->label('Tandai sudah direfund')
                ->color('success')
                ->requiresConfirmation()
                ->visible(fn () => $this->record->status === 'cancelled' && ! $this->record->refunded_at)
                ->action(function () {
                    $this->record->update(['refunded_at' => now()]);
                    $this->refreshFormData(['refunded_at']);

                    Notification::make()->title('Refund ditandai selesai')->success()->send();
                }),
        ];
    }

    protected function beforeSave(): void
    {
        // Ganti paket hanya boleh naik
        $oldPrice = (int) config("qurma.packages.{$this->record->package_code}.price");
        $newPrice = (int) config("qurma.packages.{$this->data['package_code']}.price");

        if ($newPrice < $oldPrice) {
            Notification::make()->title('Paket tidak bisa diturunkan, hanya boleh naik (upgrade)')->danger()->send();

            $this->halt();
        }

        // Batas pelunasan hanya dicek kalau bulan mulai atau tenor diubah
        $calc  = app(SavingCalculator::class);
        $start = Carbon::parse($this->data['start_month'])->format('Y-m');
        $tenor = (int) $this->data['tenor_months'];

        if ($start === $this->record->start_month->format('Y-m') && $tenor === (int) $this->record->tenor_months) {
            return;
        }

        $error = $calc->startMonthError($start) ?? $calc->tenorError($start, $tenor);

        if ($error) {
            Notification::make()->title($error)->danger()->send();

            $this->halt();
        }
    }

    // Status aktif/lunas dihitung ulang karena target bisa berubah
    protected function afterSave(): void
    {
        $this->record->refreshStatus();
    }
}