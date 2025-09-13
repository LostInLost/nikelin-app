<?php

namespace App\Filament\Resources\Users\Tables;

use App\Enums\UserRole;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->sortable(),
                BadgeColumn::make('role')
                    ->label('Role')
                    ->colors([
                        'primary' => UserRole::ADMIN->value,
                        'success' => UserRole::APPROVER->value,
                        'secondary' => UserRole::USER->value,
                    ])
                    ->searchable(),
                TextColumn::make('position')
                    ->label('Jabatan')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('office.name')
                    ->label('Kantor')
                    ->searchable()
                    ->sortable()
                    ->toggleable(),
                IconColumn::make('can_approve')
                    ->label('Dapat Menyetujui')
                    ->boolean()
                    ->toggleable(),
                TextColumn::make('approval_level')
                    ->label('Level Persetujuan')
                    ->sortable()
                    ->toggleable()
                    ->visible(fn () => Auth::user()->role === UserRole::ADMIN),
                TextColumn::make('supervisor.name')
                    ->label('Supervisor')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('role')
                    ->label('Role')
                    ->options([
                        UserRole::ADMIN->value => 'Admin',
                        UserRole::APPROVER->value => 'Approver',
                        UserRole::USER->value => 'User',
                    ]),
                TernaryFilter::make('can_approve')
                    ->label('Dapat Menyetujui')
                    ->boolean()
                    ->trueLabel('Ya')
                    ->falseLabel('Tidak')
                    ->placeholder('Semua'),
                SelectFilter::make('office')
                    ->label('Kantor')
                    ->relationship('office', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('approval_level')
                    ->label('Level Persetujuan')
                    ->options([
                        '0' => 'Level 0 (Tidak Ada)',
                        '1' => 'Level 1',
                        '2' => 'Level 2',
                    ])
                    ->visible(fn () => Auth::user()->role === UserRole::ADMIN),
            ])
            ->recordActions([
                ViewAction::make()
                    ->visible(fn () => Auth::user()->role === UserRole::ADMIN),
                EditAction::make()
                    ->visible(fn () => Auth::user()->role === UserRole::ADMIN),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->visible(fn () => Auth::user()->role === UserRole::ADMIN),
                ])
                    ->visible(fn () => Auth::user()->role === UserRole::ADMIN),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
