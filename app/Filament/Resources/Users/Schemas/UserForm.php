<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Enums\UserRole;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Dasar')
                    ->description('Informasi dasar pengguna')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextInput::make('name')
                                    ->label('Nama Lengkap')
                                    ->required()
                                    ->maxLength(255)
                                    ->placeholder('Masukkan nama lengkap'),
                                TextInput::make('email')
                                    ->label('Email')
                                    ->email()
                                    ->required()
                                    ->unique(ignoreRecord: true)
                                    ->maxLength(255)
                                    ->placeholder('user@example.com'),
                            ]),
                        TextInput::make('password')
                            ->label('Password')
                            ->password()
                            ->required(fn (string $context): bool => $context === 'create')
                            ->dehydrated(fn ($state) => filled($state))
                            ->rule(Password::default())
                            ->placeholder('Minimal 8 karakter')
                            ->helperText('Kosongkan jika tidak ingin mengubah password (saat edit)'),
                    ]),

                Section::make('Informasi Organisasi')
                    ->description('Informasi terkait organisasi dan jabatan')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                Select::make('office_id')
                                    ->label('Kantor')
                                    ->relationship('office', 'name')
                                    ->searchable()
                                    ->preload()
                                    ->placeholder('Pilih kantor')
                                    ->helperText('Kantor tempat pengguna bekerja'),
                                TextInput::make('position')
                                    ->label('Jabatan')
                                    ->maxLength(255)
                                    ->placeholder('Contoh: Manager, Staff, dll'),
                            ]),
                        Select::make('supervisor_id')
                            ->label('Supervisor')
                            ->relationship('supervisor', 'name', modifyQueryUsing: function (Builder $query) {
                                $query->where('can_approve', true)
                                    ->where('id', '!=', request()->route('record'));
                            })
                            ->searchable()
                            ->preload()
                            ->placeholder('Pilih supervisor')
                            ->helperText('Atasan langsung pengguna ini'),
                    ]),

                Section::make('Hak Akses & Persetujuan')
                    ->description('Pengaturan role dan hak akses pengguna')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                Select::make('role')
                                    ->label('Role')
                                    ->options([
                                        UserRole::ADMIN->value => 'Admin - Akses penuh sistem',
                                        UserRole::APPROVER->value => 'Approver - Dapat menyetujui booking',
                                        UserRole::USER->value => 'User - Dapat membuat booking',
                                    ])
                                    ->required()
                                    ->live()
                                    ->placeholder('Pilih role pengguna')
                                    ->helperText('Role menentukan hak akses pengguna'),
                                Toggle::make('can_approve')
                                    ->label('Dapat Menyetujui')
                                    ->helperText('Apakah pengguna dapat menyetujui booking?')
                                    ->live()
                                    ->afterStateUpdated(function ($state, callable $set) {
                                        if (! $state) {
                                            $set('approval_level', 0);
                                        }
                                    }),
                            ]),
                        TextInput::make('approval_level')
                            ->label('Level Persetujuan')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(2)
                            ->default(0)
                            ->placeholder('0, 1, atau 2')
                            ->helperText('0 = Tidak dapat menyetujui, 1 = Level 1, 2 = Level 2')
                            ->visible(fn (callable $get) => $get('can_approve'))
                            ->required(fn (callable $get) => $get('can_approve')),
                    ])
                    ->visible(fn () => Auth::user()->role === UserRole::ADMIN),
            ]);
    }
}
