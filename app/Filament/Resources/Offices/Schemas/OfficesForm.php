<?php

namespace App\Filament\Resources\Offices\Schemas;

use App\Enums\OfficeType;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class OfficesForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('region_id')
                    ->required()
                    ->relationship('region', 'name'),
                Select::make('type')
                    ->options(OfficeType::getOptions())
                    ->required()
                    ->label('Type')
                    ->enum(OfficeType::class),
                TextInput::make('name')
                    ->required()
                    ->maxLength(255),
                Textarea::make('address')
                    ->required()
                    ->maxLength(255),
            ]);
    }
}
