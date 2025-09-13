<?php

namespace App\Filament\Resources\Vehicles\Schemas;

use App\Enums\VehicleStatus;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class VehicleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('vehicle_type_id')
                    ->label('Vehicle Type')
                    ->relationship('vehicleType', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('office_id')
                    ->label('Office')
                    ->relationship('office', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                TextInput::make('license_plate')
                    ->label('License Plate')
                    ->required()
                    ->placeholder('AA-1234-AA'),
                TextInput::make('brand')
                    ->label('Brand')
                    ->required(),
                TextInput::make('model')
                    ->label('Model')
                    ->required(),
                Select::make('status')
                    ->options(VehicleStatus::values())
                    ->required(),
                Checkbox::make('is_rented')
                    ->label('Is Rented?')
                    ->default(false)
                    ->live(),
                Section::make('Rental Information')
                    ->columnSpanFull()
                    ->visible(fn (Get $get) => $get('is_rented'))
                    ->components([
                        TextInput::make('rental_company')
                            ->label('Rental Company')
                            ->required(),
                    ]),
            ]);
    }
}
