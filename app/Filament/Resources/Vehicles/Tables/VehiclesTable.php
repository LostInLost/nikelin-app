<?php

namespace App\Filament\Resources\Vehicles\Tables;

use App\Enums\VehicleStatus;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ColorColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class VehiclesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('vehicleType.name')
                    ->label('Vehicle Type')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('brand')
                    ->label('Brand')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('license_plate')
                    ->label('License Plate')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('office.name')
                    ->label('Office')
                    ->sortable()
                    ->searchable(),
                IconColumn::make('is_rented')
                    ->label('Is Rented?')
                    ->boolean()
                    ->trueIcon(Heroicon::OutlinedCheckBadge)
                    ->falseIcon(Heroicon::OutlinedXMark),
                ColorColumn::make('status')
                    ->label('Status'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (VehicleStatus $state) => $state->color()),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
