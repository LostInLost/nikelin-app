<?php

namespace App\Filament\Resources\Users\Pages;

use App\Enums\UserRole;
use App\Filament\Resources\Users\UserResource;
use Filament\Actions;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;

class ViewUser extends ViewRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make()
                ->visible(fn () => Auth::user()->role === UserRole::ADMIN),
            Actions\DeleteAction::make()
                ->visible(fn () => Auth::user()->role === UserRole::ADMIN && $this->record->id !== Auth::id()),
        ];
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Dasar')
                    ->description('Informasi dasar pengguna')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextEntry::make('name')
                                    ->label('Nama Lengkap')
                                    ->icon('heroicon-o-user'),
                                TextEntry::make('email')
                                    ->label('Email')
                                    ->icon('heroicon-o-envelope')
                                    ->copyable(),
                            ]),
                        Grid::make(2)
                            ->schema([
                                TextEntry::make('created_at')
                                    ->label('Dibuat')
                                    ->dateTime()
                                    ->icon('heroicon-o-calendar'),
                                TextEntry::make('updated_at')
                                    ->label('Diperbarui')
                                    ->dateTime()
                                    ->icon('heroicon-o-clock'),
                            ]),
                    ]),

                Section::make('Informasi Organisasi')
                    ->description('Informasi terkait organisasi dan jabatan')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextEntry::make('office.name')
                                    ->label('Kantor')
                                    ->icon('heroicon-o-building-office')
                                    ->placeholder('Tidak ada kantor'),
                                TextEntry::make('position')
                                    ->label('Jabatan')
                                    ->icon('heroicon-o-briefcase')
                                    ->placeholder('Tidak ada jabatan'),
                            ]),
                        TextEntry::make('supervisor.name')
                            ->label('Supervisor')
                            ->icon('heroicon-o-user-group')
                            ->placeholder('Tidak ada supervisor'),
                    ]),

                Section::make('Hak Akses & Persetujuan')
                    ->description('Pengaturan role dan hak akses pengguna')
                    ->schema([
                        Grid::make(3)
                            ->schema([
                                TextEntry::make('role')
                                    ->label('Role')
                                    ->badge()
                                    ->color(fn (string $state): string => match ($state) {
                                        UserRole::ADMIN->value => 'primary',
                                        UserRole::APPROVER->value => 'success',
                                        UserRole::USER->value => 'secondary',
                                        default => 'gray',
                                    })
                                    ->icon('heroicon-o-shield-check'),
                                IconEntry::make('can_approve')
                                    ->label('Dapat Menyetujui')
                                    ->boolean()
                                    ->trueIcon('heroicon-o-check-circle')
                                    ->falseIcon('heroicon-o-x-circle')
                                    ->trueColor('success')
                                    ->falseColor('danger'),
                                TextEntry::make('approval_level')
                                    ->label('Level Persetujuan')
                                    ->badge()
                                    ->color(fn (int $state): string => match ($state) {
                                        0 => 'gray',
                                        1 => 'warning',
                                        2 => 'success',
                                        default => 'gray',
                                    })
                                    ->formatStateUsing(fn (int $state): string => match ($state) {
                                        0 => 'Tidak Ada',
                                        1 => 'Level 1',
                                        2 => 'Level 2',
                                        default => 'Tidak Diketahui',
                                    })
                                    ->icon('heroicon-o-star'),
                            ]),
                    ])
                    ->visible(fn () => Auth::user()->role === UserRole::ADMIN),

                Section::make('Statistik Aktivitas')
                    ->description('Statistik aktivitas pengguna')
                    ->schema([
                        Grid::make(3)
                            ->schema([
                                TextEntry::make('bookings_count')
                                    ->label('Total Booking')
                                    ->state(fn ($record) => $record->bookings()->count())
                                    ->icon('heroicon-o-calendar-days')
                                    ->color('primary'),
                                TextEntry::make('approved_bookings_count')
                                    ->label('Booking Disetujui')
                                    ->state(fn ($record) => $record->approvalFlows()
                                        ->where('status', 'approved')
                                        ->count())
                                    ->icon('heroicon-o-check-circle')
                                    ->color('success')
                                    ->visible(fn ($record) => $record->can_approve),
                                TextEntry::make('rejected_bookings_count')
                                    ->label('Booking Ditolak')
                                    ->state(fn ($record) => $record->approvalFlows()
                                        ->where('status', 'rejected')
                                        ->count())
                                    ->icon('heroicon-o-x-circle')
                                    ->color('danger')
                                    ->visible(fn ($record) => $record->can_approve),
                            ]),
                    ])
                    ->visible(fn () => Auth::user()->role === UserRole::ADMIN),
            ]);
    }

    public function getTitle(): string
    {
        return 'Detail Pengguna: '.$this->record->name;
    }
}
