<?php

namespace App\Filament\Resources\TermsAcceptances;

use App\Filament\Resources\TermsAcceptances\Pages\ListTermsAcceptances;
use App\Filament\Resources\TermsAcceptances\Tables\TermsAcceptancesTable;
use App\Models\TermsAcceptance;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class TermsAcceptanceResource extends Resource
{
    protected static ?string $model = TermsAcceptance::class;

    protected static ?string $modelLabel = 'Persetujuan S&K';

    protected static ?string $pluralModelLabel = 'Persetujuan S&K';

    protected static ?string $navigationLabel = 'Persetujuan S&K';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    // Bukti persetujuan hanya bisa dilihat dan diekspor
    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return TermsAcceptancesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTermsAcceptances::route('/'),
        ];
    }
}