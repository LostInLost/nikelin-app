<?php

namespace App\Filament\Resources\Mines;

use App\Enums\UserRole;
use App\Filament\Resources\Mines\Pages\CreateMine;
use App\Filament\Resources\Mines\Pages\EditMine;
use App\Filament\Resources\Mines\Pages\ListMines;
use App\Filament\Resources\Mines\Schemas\MineForm;
use App\Filament\Resources\Mines\Tables\MinesTable;
use App\Models\Mine;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class MineResource extends Resource
{
    protected static ?string $model = Mine::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    protected static ?string $recordTitleAttribute = 'Mine';

    public static function form(Schema $schema): Schema
    {
        return MineForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MinesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMines::route('/'),
            'create' => CreateMine::route('/create'),
            'edit' => EditMine::route('/{record}/edit'),
        ];
    }

    public static function canViewAny(): bool
    {
        return Auth::user()->role === UserRole::ADMIN;
    }
}
