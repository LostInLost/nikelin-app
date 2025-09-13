<?php

namespace App\Filament\Resources\Mines\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class MineForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('region_id')
                    ->relationship('region', 'name'),
                TextInput::make('name')
                    ->required(),
                Textarea::make('location'),
            ]);
    }
}
