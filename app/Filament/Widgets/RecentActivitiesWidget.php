<?php

namespace App\Filament\Widgets;

use App\Enums\ApprovalStatus;
use App\Enums\UserRole;
use App\Models\Booking;
use Carbon\Carbon;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class RecentActivitiesWidget extends BaseWidget
{
    protected static ?string $heading = 'Aktivitas Terbaru';

    protected static ?int $sort = 5;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $maxHeight = '400px';

    public function table(Table $table): Table
    {
        $user = Auth::user();

        // Query berdasarkan role
        if ($user->role === UserRole::ADMIN) {
            // Admin melihat semua aktivitas
            $query = Booking::with(['applicant', 'vehicle', 'status', 'approvalFlows.approver'])
                ->orderBy('updated_at', 'desc')
                ->limit(20);
        } elseif ($user->role === UserRole::APPROVER) {
            // Approver melihat booking yang mereka handle + booking yang butuh approval mereka
            $query = Booking::with(['applicant', 'vehicle', 'status', 'approvalFlows.approver'])
                ->where(function (Builder $q) use ($user) {
                    // Booking yang sudah mereka handle
                    $q->whereHas('approvalFlows', function ($subQ) use ($user) {
                        $subQ->where('approver_id', $user->id);
                    })
                    // Atau booking yang menunggu approval mereka
                        ->orWhereHas('approvalFlows', function ($subQ) use ($user) {
                            $subQ->where('approver_id', $user->id)
                                ->where('status', ApprovalStatus::PENDING);
                        });
                })
                ->orderBy('updated_at', 'desc')
                ->limit(15);
        } else {
            // User biasa hanya melihat booking mereka sendiri
            $query = Booking::with(['applicant', 'vehicle', 'status', 'approvalFlows.approver'])
                ->where('applicant_id', $user->id)
                ->orderBy('updated_at', 'desc')
                ->limit(10);
        }

        return $table
            ->query($query)
            ->columns([
                TextColumn::make('applicant.name')
                    ->label('Pemohon')
                    ->searchable()
                    ->sortable()
                    ->toggleable()
                    ->visible(fn () => Auth::user()->role !== UserRole::USER),

                TextColumn::make('vehicle.license_plate')
                    ->label('Kendaraan')
                    ->formatStateUsing(fn ($record) => $record->vehicle->license_plate.' - '.$record->vehicle->brand.' '.$record->vehicle->model)
                    ->searchable(['license_plate', 'brand', 'model'])
                    ->sortable()
                    ->wrap(),

                TextColumn::make('start_date')
                    ->label('Tanggal Mulai')
                    ->date('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('end_date')
                    ->label('Tanggal Selesai')
                    ->date('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(),

                BadgeColumn::make('status.name')
                    ->label('Status')
                    ->colors([
                        'warning' => 'Menunggu Persetujuan',
                        'info' => 'Disetujui Level 1',
                        'success' => fn ($state) => in_array($state, ['Disetujui Final', 'Selesai']),
                        'danger' => fn ($state) => in_array($state, ['Ditolak', 'Dibatalkan']),
                    ])
                    ->sortable(),

                TextColumn::make('updated_at')
                    ->label('Terakhir Diupdate')
                    ->since()
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('latest_approval')
                    ->label('Approval Terakhir')
                    ->getStateUsing(function ($record) {
                        $latestApproval = $record->approvalFlows
                            ->where('status', '!=', ApprovalStatus::PENDING)
                            ->sortByDesc('updated_at')
                            ->first();

                        if (! $latestApproval) {
                            $pendingApproval = $record->approvalFlows
                                ->where('status', ApprovalStatus::PENDING)
                                ->first();

                            return $pendingApproval ? 'Menunggu: '.$pendingApproval->approver->name : '-';
                        }

                        $statusText = $latestApproval->status === ApprovalStatus::APPROVED ? 'Disetujui' : 'Ditolak';

                        return $statusText.' oleh '.$latestApproval->approver->name;
                    })
                    ->wrap()
                    ->toggleable()
                    ->visible(fn () => Auth::user()->role !== UserRole::USER),
            ])
            ->defaultSort('updated_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->relationship('status', 'name')
                    ->label('Status')
                    ->multiple()
                    ->preload(),

                Filter::make('date_range')
                    ->form([
                        DatePicker::make('from')
                            ->label('Dari Tanggal'),
                        DatePicker::make('until')
                            ->label('Sampai Tanggal'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['from'],
                                fn (Builder $query, $date): Builder => $query->whereDate('start_date', '>=', $date),
                            )
                            ->when(
                                $data['until'],
                                fn (Builder $query, $date): Builder => $query->whereDate('end_date', '<=', $date),
                            );
                    })
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];
                        if ($data['from'] ?? null) {
                            $indicators['from'] = 'Dari: '.Carbon::parse($data['from'])->toFormattedDateString();
                        }
                        if ($data['until'] ?? null) {
                            $indicators['until'] = 'Sampai: '.Carbon::parse($data['until'])->toFormattedDateString();
                        }

                        return $indicators;
                    }),
            ])
            ->actions([
                ViewAction::make()
                    ->url(fn ($record) => route('filament.admin.resources.bookings.view', $record))
                    ->openUrlInNewTab(),
            ])
            ->emptyStateHeading('Tidak ada aktivitas')
            ->emptyStateDescription('Belum ada aktivitas booking yang tercatat.')
            ->emptyStateIcon('heroicon-o-inbox')
            ->striped()
            ->paginated(false);
    }

    public static function canView(): bool
    {
        return Auth::check();
    }
}
