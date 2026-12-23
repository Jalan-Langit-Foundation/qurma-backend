<?php

namespace App\Filament\Resources\Savings\Schemas;

use App\Models\Saving;
use App\Models\TermsAcceptance;
use Carbon\Carbon;
use Closure;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class SavingForm
{
    public static function configure(Schema $schema): Schema
    {
        $packages = collect(config('qurma.packages'))
            ->mapWithKeys(fn ($p, $code) => [
                $code => $p['name']
                    . ' (Grade ' . $p['grade'] . ')'
                    . ' - Rp' . number_format($p['price'], 0, ',', '.')
                    . ' (' . $p['weight_min'] . '–' . $p['weight_max'] . ' kg)',
            ])
            ->all();

        $year = (int) config('qurma.program_year');

        return $schema
            ->components([
                TextInput::make('code')
                    ->label('ID Peserta')
                    ->disabled()
                    ->dehydrated(false)
                    ->visibleOn('edit'),

                Select::make('user_id')
                    ->label('Penabung')
                    ->relationship(
                        'user',
                        'name',
                        modifyQueryUsing: function (Builder $query, ?Saving $record) {
                            $query->where('role', 'user');

                            // Tabungan baru hanya untuk akun yang sudah menyetujui S&K
                            if (! $record) {
                                $query->whereIn('id', TermsAcceptance::query()
                                    ->where('terms_accepted', true)
                                    ->where('sedekah_transfer_consent', true)
                                    ->select('user_id'));
                            }

                            return $query;
                        },
                    )
                    ->searchable()
                    ->preload()
                    ->disabledOn('edit')
                    ->dehydrated(fn (string $operation) => $operation === 'create')
                    ->helperText(fn (?Saving $record) => $record
                        ? null
                        : 'Hanya akun yang sudah menyetujui S&K yang muncul. Minta calon penabung mendaftar lewat website.')
                    ->rules([
                        fn (?Saving $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($record) {
                            if (! $record && ! TermsAcceptance::userHasConsented((int) $value)) {
                                $fail('Akun ini belum menyetujui Syarat & Ketentuan, jadi belum bisa dibuatkan tabungan.');
                            }
                        },
                    ])
                    ->required(),

                TextInput::make('shohibul_name')
                    ->label('Nama Shohibul Qurban')
                    ->maxLength(100)
                    ->helperText('Kosongkan = otomatis memakai nama akun penabung. Isi bila qurban atas nama orang tua atau keluarga yang sudah meninggal.'),

                Select::make('package_code')
                    ->label('Paket')
                    ->options(function (?Saving $record) use ($packages) {
                        if (! $record) {
                            return $packages;
                        }

                        // Ganti paket hanya boleh naik, tidak boleh turun
                        $current = (int) config("qurma.packages.{$record->package_code}.price");

                        return collect($packages)
                            ->filter(fn ($label, $code) => (int) config("qurma.packages.$code.price") >= $current)
                            ->all();
                    })
                    ->helperText(fn (?Saving $record) => $record
                        ? 'Hanya bisa pindah ke paket yang lebih tinggi (upgrade), tidak bisa turun.'
                        : null)
                    ->live()
                    ->afterStateUpdated(fn ($state, $set) => $set(
                        'target_amount',
                        config("qurma.packages.$state.price")
                    ))
                    ->required(),

                TextInput::make('target_amount')
                    ->label('Target (Rp)')
                    ->numeric()
                    ->readOnly()
                    ->dehydrated(false)
                    ->helperText('Terisi otomatis dari paket, tidak bisa diketik.'),

                DatePicker::make('start_month')
                    ->label('Bulan mulai')
                    ->native(false)
                    ->displayFormat('F Y')
                    ->default(now()->startOfMonth())
                    ->dehydrateStateUsing(
                        fn ($state) => $state ? Carbon::parse($state)->startOfMonth()->toDateString() : null
                    )
                    ->required(),

                TextInput::make('tenor_months')
                    ->label('Tenor (bulan)')
                    ->numeric()
                    ->minValue(1)
                    ->maxValue(12)
                    ->default(config('qurma.default_tenor'))
                    ->helperText('Cicilan terakhir tidak boleh melewati batas pelunasan program.')
                    ->required(),

                Select::make('program_year')
                    ->label('Tahun program')
                    ->options([$year => (string) $year])
                    ->default($year)
                    ->required(),

                Select::make('status')
                    ->label('Status')
                    ->options([
                        'active'    => 'Aktif',
                        'completed' => 'Lunas',
                        'cancelled' => 'Dibatalkan',
                    ])
                    ->default('active')
                    ->live()
                    ->helperText('Status Lunas diatur otomatis dari total setoran. Pakai Dibatalkan untuk membatalkan tabungan.')
                    ->required(),

                DateTimePicker::make('cancelled_at')
                    ->label('Tanggal pembatalan')
                    ->native(false)
                    ->disabled()
                    ->dehydrated(false)
                    ->visible(fn ($get) => $get('status') === 'cancelled'),

                DateTimePicker::make('refunded_at')
                    ->label('Tanggal refund (100% saldo terverifikasi)')
                    ->native(false)
                    ->seconds(false)
                    ->maxDate(now())
                    ->helperText('Isi setelah refund dikirim. Estimasi maksimal 7 hari kerja sejak pembatalan.')
                    ->visible(fn ($get) => $get('status') === 'cancelled'),
            ]);
    }
}