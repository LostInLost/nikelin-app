<?php

namespace App\Filament\Resources\Bookings\Tables;

use App\Enums\UserRole;
use App\Models\Booking;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class BookingsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('vehicle.license_plate')
                    ->label('Kendaraan')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('applicant.name')
                    ->label('Pemohon')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('driver.name')
                    ->label('Driver')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('start_date')
                    ->label('Tanggal Mulai')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),

                TextColumn::make('end_date')
                    ->label('Tanggal Selesai')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),

                TextColumn::make('purpose')
                    ->label('Tujuan')
                    ->limit(50)
                    ->tooltip(function (TextColumn $column): ?string {
                        $state = $column->getState();
                        if (strlen($state) <= 50) {
                            return null;
                        }

                        return $state;
                    }),

                BadgeColumn::make('status.name')
                    ->label('Status')
                    ->colors([
                        'warning' => 'Menunggu Persetujuan',
                        'info' => 'Disetujui Level 1',
                        'success' => 'Disetujui Final',
                        'danger' => 'Ditolak',
                    ]),

                TextColumn::make('current_approval_level')
                    ->label('Level Saat Ini')
                    ->badge()
                    ->color('primary'),

                TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status_id')
                    ->label('Status')
                    ->relationship('status', 'name'),

                SelectFilter::make('vehicle_id')
                    ->label('Kendaraan')
                    ->relationship('vehicle', 'license_plate'),

                SelectFilter::make('current_approval_level')
                    ->label('Level Persetujuan')
                    ->options([
                        1 => 'Level 1',
                        2 => 'Level 2',
                    ]),
            ])
            ->actions([
                ViewAction::make(),
                EditAction::make()
                    ->visible(
                        fn (Booking $record): bool => Auth::user()->role === UserRole::ADMIN ||
                            $record->applicant_id === Auth::id()
                    ),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->visible(fn (): bool => Auth::user()->role === UserRole::ADMIN),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
