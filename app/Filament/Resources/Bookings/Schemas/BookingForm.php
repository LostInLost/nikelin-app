<?php

namespace App\Filament\Resources\Bookings\Schemas;

use App\Enums\UserRole;
use App\Models\User;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;

class BookingForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Pemesanan')
                    ->schema([
                        Select::make('vehicle_id')
                            ->label('Kendaraan')
                            ->relationship('vehicle', 'license_plate')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->live()
                            ->afterStateUpdated(function ($state, callable $set, callable $get) {
                                // Trigger validation when vehicle changes
                                $startDate = $get('start_date');
                                $endDate = $get('end_date');

                                if ($state && $startDate && $endDate) {
                                    // Re-validate the dates
                                    $set('end_date', $endDate); // This will trigger validation
                                }
                            })
                            ->columnSpanFull(),

                        DateTimePicker::make('start_date')
                            ->label('Tanggal & Jam Mulai')
                            ->required()
                            ->seconds(false)
                            ->live()
                            ->afterStateUpdated(function ($state, callable $set, callable $get) {
                                // Clear end_date if start_date changes
                                if ($state) {
                                    $endDate = $get('end_date');
                                    if ($endDate && $endDate <= $state) {
                                        $set('end_date', null);
                                    }
                                }
                            })
                            ->columnSpan(1),

                        DateTimePicker::make('end_date')
                            ->label('Tanggal & Jam Selesai')
                            ->required()
                            ->after('start_date')
                            ->seconds(false)
                            ->live()
                            ->rules([
                                function () {
                                    return function (string $attribute, $value, \Closure $fail) {
                                        $vehicleId = request()->input('data.vehicle_id');
                                        $startDate = request()->input('data.start_date');
                                        $recordId = request()->route('record'); // For edit mode

                                        if ($vehicleId && $startDate && $value) {
                                            $hasConflict = \App\Models\Booking::hasConflictingBooking(
                                                $vehicleId,
                                                $startDate,
                                                $value,
                                                $recordId
                                            );

                                            if ($hasConflict) {
                                                $conflictingBookings = \App\Models\Booking::getConflictingBookings(
                                                    $vehicleId,
                                                    $startDate,
                                                    $value,
                                                    $recordId
                                                );

                                                $conflictDetails = $conflictingBookings->map(function ($booking) {
                                                    return "- {$booking->applicant->name} ({$booking->start_date->format('d/m/Y H:i')} - {$booking->end_date->format('d/m/Y H:i')}) - Status: {$booking->status->name}";
                                                })->join("\n");

                                                $fail("Kendaraan sudah dipesan pada waktu tersebut. Pemesanan yang bertabrakan:\n{$conflictDetails}");
                                            }
                                        }
                                    };
                                },
                            ])
                            ->columnSpan(1),

                        Textarea::make('purpose')
                            ->label('Tujuan Perjalanan')
                            ->required()
                            ->rows(3)
                            ->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                Section::make('Penugasan')
                    ->schema([
                        Select::make('driver_id')
                            ->searchable()
                            ->relationship(name: 'driver', titleAttribute: 'name', modifyQueryUsing: function ($query) {
                                $query->users();
                            })
                            ->getSearchResultsUsing(fn (string $search): array => User::query()->users()
                                ->where('name', 'ilike', "%{$search}%")
                                ->limit(50)
                                ->pluck('name', 'id')
                                ->all())
                            // ->getOptionLabelsUsing(fn(array $values): array => User::query()->users()
                            //     ->whereIn('id', $values)
                            //     ->pluck('name', 'id')
                            //     ->all())
                            ->columnSpanFull()
                            ->preload(),
                        // Select::make('driver_id')
                        //     ->label('Driver')
                        //     ->relationship('driver', 'name')
                        //     ->searchable()
                        //     ->preload()
                        //     ->required()
                        //     ->columnSpan(1),

                        // Select::make('applicant_id')
                        //     ->label('Pemohon')
                        //     ->relationship('applicant', 'name')
                        //     ->searchable()
                        //     ->preload()
                        //     ->default(Auth::id())
                        //     ->required()
                        //     ->columnSpan(1),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                Section::make('Persetujuan')
                    ->schema([
                        Repeater::make('approvalFlows')
                            ->label('Approver')
                            ->relationship()
                            ->schema([
                                Select::make('approver_id')
                                    ->label('Approver')
                                    ->options(
                                        User::where('role', UserRole::APPROVER)
                                            ->orWhere('role', UserRole::ADMIN)
                                            ->pluck('name', 'id')
                                    )
                                    ->searchable()
                                    ->required(),

                                Select::make('level')
                                    ->label('Level')
                                    ->options([
                                        1 => 'Level 1',
                                        2 => 'Level 2',
                                    ])
                                    ->required(),
                            ])
                            ->columns(2)
                            ->minItems(2)
                            ->maxItems(2)
                            ->defaultItems(2)
                            ->itemLabel(fn (array $state): ?string => 'Approver Level '.($state['level'] ?? ''))
                            ->collapsed(false)
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
