<?php

namespace App\Filament\Resources\Savings\RelationManagers;

use App\Models\Deposit;
use Closure;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class DepositsRelationManager extends RelationManager
{
    protected static string $relationship = 'deposits';

    protected static ?string $title = 'Setoran';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('amount')
                    ->label('Nominal (Rp)')
                    ->numeric()
                    ->minValue(1)
                    ->prefix('Rp')
                    ->required()
                    ->rules([
                        function (?Deposit $record): Closure {
                            $saving = $this->getOwnerRecord();

                            return function (string $attribute, mixed $value, Closure $fail) use ($saving, $record): void {
                                if ($saving->status === 'cancelled') {
                                    $fail('Tabungan ini sudah dibatalkan, tidak bisa menerima setoran.');
                                    return;
                                }

                                $query = $saving->deposits();

                                if ($record) {
                                    $query->where('id', '!=', $record->getKey());
                                }

                                $paid      = (int) $query->sum('amount');
                                $remaining = (int) $saving->target_amount - $paid;
                                $amount    = (int) $value;
                                $min       = (int) config('qurma.min_deposit', 100000);

                                if ($remaining <= 0) {
                                    $fail('Tabungan sudah lunas. Tidak bisa menambahkan setoran lagi.');
                                    return;
                                }

                                if ($amount > $remaining) {
                                    $fail('Nominal setoran melebihi sisa tabungan Rp' . number_format($remaining, 0, ',', '.'));
                                    return;
                                }

                                // Minimal setoran, kecuali tepat untuk menutup sisa
                                if ($amount < $min && $amount !== $remaining) {
                                    $fail('Minimal setoran adalah Rp' . number_format($min, 0, ',', '.')
                                        . '. Nominal di bawah itu hanya boleh untuk pelunasan terakhir.');
                                }
                            };
                        },
                    ]),

                DatePicker::make('paid_at')
                    ->label('Tanggal setor')
                    ->native(false)
                    ->default(now())
                    ->maxDate(now())
                    ->required(),

                TextInput::make('note')
                    ->label('Catatan')
                    ->maxLength(255),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('amount')
            ->defaultSort('paid_at', 'desc')
            ->columns([
                TextColumn::make('paid_at')->label('Tanggal')->date('d M Y')->sortable(),

                TextColumn::make('amount')
                    ->label('Nominal')
                    ->formatStateUsing(fn ($state) => 'Rp' . number_format($state, 0, ',', '.')),

                TextColumn::make('note')->label('Catatan'),

                TextColumn::make('recorder.name')->label('Dicatat oleh'),
            ])
            ->headerActions([
                // Tabungan yang dibatalkan tidak bisa menerima setoran baru
                CreateAction::make()
                    ->label('Catat setoran')
                    ->modalHeading(fn () => 'Catat setoran ' . $this->getOwnerRecord()->code)
                    ->visible(fn () => $this->getOwnerRecord()->status !== 'cancelled'),
            ])
            ->recordActions([
                // Setoran tabungan batal dibekukan supaya angka refund tidak berubah
                EditAction::make()
                    ->hidden(fn () => $this->getOwnerRecord()->status === 'cancelled'),

                DeleteAction::make()
                    ->requiresConfirmation()
                    ->modalDescription('Setoran akan dikeluarkan dari perhitungan dan tercatat di log audit.')
                    ->hidden(fn () => $this->getOwnerRecord()->status === 'cancelled'),
            ]);
    }
}