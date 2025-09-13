<?php

namespace App\Filament\Resources\Bookings\Pages;

use App\Enums\ApprovalStatus;
use App\Enums\UserRole;
use App\Filament\Resources\Bookings\BookingResource;
use App\Services\ApprovalWorkflowService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;

class ViewBooking extends ViewRecord
{
    protected static string $resource = BookingResource::class;

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Pemesanan')
                    ->schema([
                        TextEntry::make('vehicle.license_plate')
                            ->label('Kendaraan'),

                        TextEntry::make('vehicle.brand')
                            ->label('Merek'),

                        TextEntry::make('start_date')
                            ->label('Tanggal Mulai')
                            ->dateTime('d/m/Y H:i'),

                        TextEntry::make('end_date')
                            ->label('Tanggal Selesai')
                            ->dateTime('d/m/Y H:i'),

                        TextEntry::make('purpose')
                            ->label('Tujuan')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),

                Section::make('Informasi Penugasan')
                    ->schema([
                        TextEntry::make('applicant.name')
                            ->label('Pemohon'),

                        TextEntry::make('driver.name')
                            ->label('Driver'),

                        TextEntry::make('status.name')
                            ->label('Status')
                            ->badge()
                            ->color(fn (string $state): string => match ($state) {
                                'Menunggu Persetujuan' => 'warning',
                                'Disetujui Level 1' => 'info',
                                'Disetujui Final' => 'success',
                                'Ditolak' => 'danger',
                                default => 'gray',
                            }),

                        TextEntry::make('current_approval_level')
                            ->label('Level Persetujuan Saat Ini')
                            ->badge()
                            ->color('primary'),
                    ])
                    ->columns(2),

                Section::make('Riwayat Persetujuan')
                    ->schema([
                        RepeatableEntry::make('approvalFlows')
                            ->label('')
                            ->schema([
                                TextEntry::make('level')
                                    ->label('Level')
                                    ->badge()
                                    ->color('primary'),

                                TextEntry::make('approver.name')
                                    ->label('Approver'),

                                TextEntry::make('status')
                                    ->label('Status')
                                    ->badge()
                                    ->color(fn (ApprovalStatus $state): string => match ($state) {
                                        ApprovalStatus::PENDING => 'warning',
                                        ApprovalStatus::APPROVED => 'success',
                                        ApprovalStatus::REJECTED => 'danger',
                                    }),

                                TextEntry::make('notes')
                                    ->label('Catatan')
                                    ->placeholder('Tidak ada catatan'),

                                TextEntry::make('approved_at')
                                    ->label('Tanggal')
                                    ->dateTime('d/m/Y H:i')
                                    ->placeholder('-'),
                            ])
                            ->columns(5)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()
                ->visible(
                    fn (): bool => Auth::user()->role === UserRole::ADMIN ||
                        $this->record->applicant_id === Auth::id()
                ),

            Action::make('approve')
                ->label('Setujui')
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->form([
                    Textarea::make('notes')
                        ->label('Catatan (Opsional)')
                        ->rows(3),
                ])
                ->action(function (array $data): void {
                    $this->approveBooking($data['notes'] ?? null);
                })
                ->visible(fn (): bool => $this->canApprove()),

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
                ->action(function (array $data): void {
                    $this->rejectBooking($data['notes']);
                })
                ->visible(fn (): bool => $this->canApprove()),
        ];
    }

    private function canApprove(): bool
    {
        if (Auth::user()->role !== UserRole::APPROVER && Auth::user()->role !== UserRole::ADMIN) {
            return false;
        }

        $workflowService = new ApprovalWorkflowService;

        return $workflowService->canApprove($this->record, Auth::id());
    }

    private function approveBooking(?string $notes): void
    {
        $workflowService = new ApprovalWorkflowService;
        $success = $workflowService->processApproval($this->record, Auth::id(), $notes);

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
    }

    private function rejectBooking(string $notes): void
    {
        $workflowService = new ApprovalWorkflowService;
        $success = $workflowService->processRejection($this->record, Auth::id(), $notes);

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
    }
}
