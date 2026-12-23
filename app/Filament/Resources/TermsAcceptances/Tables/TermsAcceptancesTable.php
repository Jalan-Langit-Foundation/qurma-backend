<?php

namespace App\Filament\Resources\TermsAcceptances\Tables;

use App\Models\TermsAcceptance;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class TermsAcceptancesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('user'))
            ->defaultSort('accepted_at', 'desc')
            ->columns([
                TextColumn::make('user.name')->label('Penabung')->searchable()->sortable(),

                TextColumn::make('user.email')->label('Email')->searchable(),

                TextColumn::make('terms_version')->label('Versi S&K')->badge()->sortable(),

                IconColumn::make('terms_accepted')->label('Setuju S&K')->boolean(),

                IconColumn::make('sedekah_transfer_consent')->label('Setuju pengalihan ke Sedekah Daging')->boolean(),

                TextColumn::make('accepted_at')
                    ->label('Waktu setuju (server)')
                    ->dateTime('d M Y H:i:s')
                    ->sortable(),

                TextColumn::make('client_accepted_at')
                    ->label('Waktu setuju (browser)')
                    ->dateTime('d M Y H:i:s')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('ip_address')->label('IP')->searchable(),

                TextColumn::make('user_agent')
                    ->label('Perangkat')
                    ->limit(40)
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('terms_version')
                    ->label('Versi S&K')
                    ->options(fn () => TermsAcceptance::query()->distinct()->orderBy('terms_version')
                        ->pluck('terms_version', 'terms_version')->all()),
            ])
            ->headerActions([
                Action::make('export')
                    ->label('Ekspor CSV')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->action(function () {
                        // Cegah rumus Excel dari isi sel (nama/perangkat yang diawali = + - @)
                        $safe = fn ($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'" . $v : $v;

                        return response()->streamDownload(function () use ($safe) {
                            $out = fopen('php://output', 'w');
                            fwrite($out, "\xEF\xBB\xBF");

                            fputcsv($out, [
                                'ID Akun', 'Nama', 'Email', 'WhatsApp', 'Versi S&K', 'Setuju S&K',
                                'Setuju Pengalihan ke Sedekah Daging', 'Waktu Setuju (server)',
                                'Waktu Setuju (browser)', 'IP', 'Perangkat',
                            ]);

                            TermsAcceptance::query()->with('user')->orderBy('accepted_at')
                                ->chunk(500, function ($rows) use ($out, $safe) {
                                    foreach ($rows as $r) {
                                        fputcsv($out, [
                                            $r->user_id,
                                            $safe($r->user?->name),
                                            $safe($r->user?->email),
                                            $safe($r->user?->phone),
                                            $safe($r->terms_version),
                                            $r->terms_accepted ? 'Ya' : 'Tidak',
                                            $r->sedekah_transfer_consent ? 'Ya' : 'Tidak',
                                            $r->accepted_at?->format('Y-m-d H:i:s'),
                                            $r->client_accepted_at?->format('Y-m-d H:i:s'),
                                            $r->ip_address,
                                            $safe($r->user_agent),
                                        ]);
                                    }
                                });

                            fclose($out);
                        }, 'persetujuan-sk-' . now()->format('Ymd-His') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
                    }),
            ]);
    }
}