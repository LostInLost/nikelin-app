<?php

namespace App\Filament\Resources;

use App\Enums\UserRole;
use App\Exports\BookingReportExport;
use App\Filament\Resources\BookingReportResource\Pages;
use App\Models\Booking;
use BackedEnum;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Facades\Excel;

class BookingReportResource extends Resource
{
    protected static ?string $model = Booking::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocument;

    protected static ?string $navigationLabel = 'Laporan';

    protected static ?string $modelLabel = 'Laporan Pemesanan';

    protected static ?string $pluralModelLabel = 'Laporan Pemesanan';

    protected static ?int $navigationSort = 4;

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')
                    ->label('Tanggal Pemesanan')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),

                TextColumn::make('applicant.name')
                    ->label('Pemohon')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('vehicle.license_plate')
                    ->label('Kendaraan')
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
                    ->limit(30)
                    ->tooltip(function (TextColumn $column): ?string {
                        $state = $column->getState();
                        if (strlen($state) <= 30) {
                            return null;
                        }

                        return $state;
                    }),

                TextColumn::make('driver.name')
                    ->label('Driver')
                    ->placeholder('Belum ditentukan'),

                BadgeColumn::make('status.name')
                    ->label('Status')
                    ->colors([
                        'warning' => 'Menunggu Persetujuan',
                        'info' => 'Disetujui Level 1',
                        'success' => 'Disetujui Final',
                        'danger' => 'Ditolak',
                        'secondary' => 'Selesai',
                    ]),

                TextColumn::make('duration')
                    ->label('Durasi')
                    ->getStateUsing(function (Booking $record): string {
                        $start = Carbon::parse($record->start_date);
                        $end = Carbon::parse($record->end_date);
                        $days = $start->diffInDays($end) + 1;

                        return $days.' hari';
                    }),

                TextColumn::make('estimated_cost')
                    ->label('Estimasi Biaya')
                    ->getStateUsing(function (Booking $record): string {
                        $start = Carbon::parse($record->start_date);
                        $end = Carbon::parse($record->end_date);
                        $days = $start->diffInDays($end) + 1;
                        $cost = $days * 100000; // Rp 100,000 per day

                        return 'Rp '.number_format($cost, 0, ',', '.');
                    }),
            ])
            ->filters([
                Filter::make('date_range')
                    ->form([
                        DatePicker::make('start_date')
                            ->label('Tanggal Mulai'),
                        DatePicker::make('end_date')
                            ->label('Tanggal Selesai'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['start_date'],
                                fn (Builder $query, $date): Builder => $query->whereDate('start_date', '>=', $date),
                            )
                            ->when(
                                $data['end_date'],
                                fn (Builder $query, $date): Builder => $query->whereDate('start_date', '<=', $date),
                            );
                    })
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];
                        if ($data['start_date'] ?? null) {
                            $indicators['start_date'] = 'Mulai: '.Carbon::parse($data['start_date'])->format('d/m/Y');
                        }
                        if ($data['end_date'] ?? null) {
                            $indicators['end_date'] = 'Selesai: '.Carbon::parse($data['end_date'])->format('d/m/Y');
                        }

                        return $indicators;
                    }),

                SelectFilter::make('vehicle_id')
                    ->label('Kendaraan')
                    ->relationship('vehicle', 'license_plate')
                    ->searchable()
                    ->preload(),

                SelectFilter::make('status_id')
                    ->label('Status')
                    ->relationship('status', 'name')
                    ->preload(),

                SelectFilter::make('applicant_id')
                    ->label('Pemohon')
                    ->relationship('applicant', 'name')
                    ->searchable()
                    ->preload()
                    ->visible(fn () => Auth::user()->role === UserRole::ADMIN),

                Filter::make('this_month')
                    ->label('Bulan Ini')
                    ->query(fn (Builder $query): Builder => $query->whereMonth('created_at', now()->month))
                    ->toggle(),

                Filter::make('this_year')
                    ->label('Tahun Ini')
                    ->query(fn (Builder $query): Builder => $query->whereYear('created_at', now()->year))
                    ->toggle(),
            ])
            ->headerActions([
                Action::make('export_excel')
                    ->label('Export Excel')
                    ->icon('heroicon-o-document-arrow-down')
                    ->color('success')
                    ->form([
                        DatePicker::make('start_date')
                            ->label('Tanggal Mulai')
                            ->default(now()->startOfMonth()),
                        DatePicker::make('end_date')
                            ->label('Tanggal Selesai')
                            ->default(now()->endOfMonth()),
                        Select::make('vehicle_id')
                            ->label('Kendaraan (Opsional)')
                            ->relationship('vehicle', 'license_plate')
                            ->searchable()
                            ->preload(),
                        Select::make('status_id')
                            ->label('Status (Opsional)')
                            ->relationship('status', 'name')
                            ->preload(),
                        Select::make('applicant_id')
                            ->label('Pemohon (Opsional)')
                            ->relationship('applicant', 'name')
                            ->searchable()
                            ->preload()
                            ->visible(fn () => Auth::user()->role === UserRole::ADMIN),
                    ])
                    ->action(function (array $data) {
                        $filename = 'laporan-pemesanan-kendaraan-'.now()->format('Y-m-d-H-i-s').'.xlsx';

                        try {
                            return Excel::download(
                                new BookingReportExport(
                                    $data['start_date'] ?? null,
                                    $data['end_date'] ?? null,
                                    $data['vehicle_id'] ?? null,
                                    $data['status_id'] ?? null,
                                    $data['applicant_id'] ?? null
                                ),
                                $filename
                            );
                        } catch (\Exception $e) {
                            Notification::make()
                                ->danger()
                                ->title('Export Gagal')
                                ->body('Terjadi kesalahan saat mengexport data: '.$e->getMessage())
                                ->send();
                        }
                    }),

                Action::make('export_summary')
                    ->label('Export Ringkasan')
                    ->icon('heroicon-o-chart-bar')
                    ->color('info')
                    ->form([
                        Select::make('period')
                            ->label('Periode')
                            ->options([
                                'this_month' => 'Bulan Ini',
                                'last_month' => 'Bulan Lalu',
                                'this_year' => 'Tahun Ini',
                                'custom' => 'Custom',
                            ])
                            ->default('this_month')
                            ->reactive(),
                        DatePicker::make('custom_start')
                            ->label('Tanggal Mulai')
                            ->visible(fn (callable $get) => $get('period') === 'custom'),
                        DatePicker::make('custom_end')
                            ->label('Tanggal Selesai')
                            ->visible(fn (callable $get) => $get('period') === 'custom'),
                    ])
                    ->action(function (array $data) {
                        // Logic untuk export ringkasan
                        Notification::make()
                            ->success()
                            ->title('Export Ringkasan')
                            ->body('Fitur export ringkasan akan segera tersedia.')
                            ->send();
                    }),
            ])
            ->actions([
                ViewAction::make()
                    ->url(
                        fn (Booking $record): string => route('filament.admin.resources.bookings.view', $record)
                    ),
            ])
            ->defaultSort('created_at', 'desc')
            ->poll('60s');
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        // Admin dapat melihat semua laporan
        if (Auth::user()->role === UserRole::ADMIN) {
            return $query;
        }

        // User lain hanya melihat pemesanan mereka sendiri
        // return $query->where('applicant_id', Auth::id());
        return $query;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBookingReports::route('/'),
        ];
    }

    public static function canViewAny(): bool
    {
        return Auth::check();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }
}
