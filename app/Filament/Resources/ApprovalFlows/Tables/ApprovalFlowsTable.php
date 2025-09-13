<?php

namespace App\Filament\Resources\ApprovalFlows\Tables;

use App\Enums\ApprovalStatus;
use App\Models\ApprovalFlow;
use App\Services\ApprovalWorkflowService;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class ApprovalFlowsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('booking.vehicle.license_plate')
                    ->label('Kendaraan')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('booking.applicant.name')
                    ->label('Pemohon')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('booking.start_date')
                    ->label('Tanggal Mulai')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),

                TextColumn::make('booking.end_date')
                    ->label('Tanggal Selesai')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),

                TextColumn::make('booking.purpose')
                    ->label('Tujuan')
                    ->limit(30)
                    ->tooltip(function (TextColumn $column): ?string {
                        $state = $column->getState();
                        if (strlen($state) <= 30) {
                            return null;
                        }

                        return $state;
                    }),

                TextColumn::make('level')
                    ->badge()
                    ->label('Level')
                    ->colors([
                        'primary' => 1,
                        'success' => 2,
                    ]),

                TextColumn::make('status')
                    ->badge()
                    ->label('Status')
                    ->colors([
                        'warning' => ApprovalStatus::PENDING->value,
                        'success' => ApprovalStatus::APPROVED->value,
                        'danger' => ApprovalStatus::REJECTED->value,
                    ]),

                TextColumn::make('notes')
                    ->label('Catatan')
                    ->limit(30)
                    ->placeholder('Tidak ada catatan')
                    ->tooltip(function (TextColumn $column): ?string {
                        $state = $column->getState();
                        if (! $state || strlen($state) <= 30) {
                            return null;
                        }

                        return $state;
                    }),

                TextColumn::make('approved_at')
                    ->label('Tanggal Diproses')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('-')
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        ApprovalStatus::PENDING->value => 'Menunggu',
                        ApprovalStatus::APPROVED->value => 'Disetujui',
                        ApprovalStatus::REJECTED->value => 'Ditolak',
                    ])
                    ->default(ApprovalStatus::PENDING->value),

                SelectFilter::make('level')
                    ->label('Level')
                    ->options([
                        1 => 'Level 1',
                        2 => 'Level 2',
                    ]),

                SelectFilter::make('booking.vehicle_id')
                    ->label('Kendaraan')
                    ->relationship('booking.vehicle', 'license_plate'),
            ])
            ->actions([
                Action::make('approve')
                    ->label('Setujui')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->form([
                        Textarea::make('notes')
                            ->label('Catatan (Opsional)')
                            ->rows(3),
                    ])
                    ->action(function (ApprovalFlow $record, array $data): void {
                        $workflowService = new ApprovalWorkflowService;
                        $success = $workflowService->processApproval(
                            $record->booking,
                            Auth::id(),
                            $data['notes'] ?? null
                        );

                        if ($success) {
                            Notification::make()
                                ->success()
                                ->title('Pemesanan Disetujui')
                                ->body('Pemesanan telah berhasil disetujui.')
                                ->send();
                        } else {
                            Notification::make()
                                ->danger()
                                ->title('Gagal Menyetujui')
                                ->body('Terjadi kesalahan saat memproses persetujuan.')
                                ->send();
                        }
                    })
                    ->visible(
                        fn (ApprovalFlow $record): bool => $record->status === ApprovalStatus::PENDING &&
                            $record->approver_id === Auth::id() &&
                            $record->booking->current_approval_level === $record->level
                    ),

                Action::make('reject')
                    ->label('Tolak')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->form([
                        Textarea::make('notes')
                            ->label('Alasan Penolakan')
                            ->required()
                            ->rows(3),
                    ])
                    ->action(function (ApprovalFlow $record, array $data): void {
                        $workflowService = new ApprovalWorkflowService;
                        $success = $workflowService->processRejection(
                            $record->booking,
                            Auth::id(),
                            $data['notes']
                        );

                        if ($success) {
                            Notification::make()
                                ->success()
                                ->title('Pemesanan Ditolak')
                                ->body('Pemesanan telah ditolak.')
                                ->send();
                        } else {
                            Notification::make()
                                ->danger()
                                ->title('Gagal Menolak')
                                ->body('Terjadi kesalahan saat memproses penolakan.')
                                ->send();
                        }
                    })
                    ->visible(
                        fn (ApprovalFlow $record): bool => $record->status === ApprovalStatus::PENDING &&
                            $record->approver_id === Auth::id() &&
                            $record->booking->current_approval_level === $record->level
                    ),

                ViewAction::make()
                    ->url(
                        fn (ApprovalFlow $record): string => route('filament.admin.resources.bookings.view', $record->booking)
                    ),
            ])
            ->bulkActions([
                // Tidak ada bulk action untuk approval
            ])
            ->defaultSort('created_at', 'desc')
            ->poll('30s'); // Auto refresh setiap 30 detik
    }
}
