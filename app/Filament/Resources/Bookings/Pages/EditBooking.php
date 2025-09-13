<?php

namespace App\Filament\Resources\Bookings\Pages;

use App\Enums\UserRole;
use App\Filament\Resources\Bookings\BookingResource;
use App\Models\Booking;
use App\Services\ApprovalWorkflowService;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class EditBooking extends EditRecord
{
    protected static string $resource = BookingResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->record]);
    }

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make()
                ->visible(fn (): bool => Auth::user()->role === UserRole::ADMIN &&
                    $this->record->status->name === 'Menunggu Persetujuan'
                ),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        // Load approval flows data untuk form
        $approvalFlows = $this->record->approvalFlows()->orderBy('level')->get();
        $data['approval_flows'] = $approvalFlows->map(function ($flow) {
            return [
                'approver_id' => $flow->approver_id,
                'level' => $flow->level,
            ];
        })->toArray();

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        // Cek apakah booking masih bisa diedit
        if ($record->status->name !== 'Menunggu Persetujuan') {
            Notification::make()
                ->danger()
                ->title('Tidak Dapat Mengedit')
                ->body('Pemesanan yang sudah diproses tidak dapat diedit.')
                ->send();

            return $record;
        }

        // Validasi double booking (exclude current record)
        if (isset($data['vehicle_id']) && isset($data['start_date']) && isset($data['end_date'])) {
            $hasConflict = \App\Models\Booking::hasConflictingBooking(
                $data['vehicle_id'],
                $data['start_date'],
                $data['end_date'],
                $record->id
            );

            if ($hasConflict) {
                $conflictingBookings = \App\Models\Booking::getConflictingBookings(
                    $data['vehicle_id'],
                    $data['start_date'],
                    $data['end_date'],
                    $record->id
                );

                $conflictDetails = $conflictingBookings->map(function ($booking) {
                    return "- {$booking->applicant->name} ({$booking->start_date->format('d/m/Y H:i')} - {$booking->end_date->format('d/m/Y H:i')}) - Status: {$booking->status->name}";
                })->join("\n");

                Notification::make()
                    ->danger()
                    ->title('Konflik Pemesanan')
                    ->body("Kendaraan sudah dipesan pada waktu tersebut. Pemesanan yang bertabrakan:\n{$conflictDetails}")
                    ->send();

                return $record;
            }
        }

        // Ambil data approval flows
        $approvalFlows = $data['approval_flows'] ?? [];
        unset($data['approval_flows']);

        // Update booking
        $record->update($data);

        // Reset approval workflow
        $workflowService = new ApprovalWorkflowService;
        $workflowService->resetWorkflow($record, $approvalFlows);

        return $record;
    }

    protected function getSavedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title('Pemesanan Berhasil Diperbarui')
            ->body('Pemesanan kendaraan telah diperbarui dan menunggu persetujuan ulang.');
    }

    protected function afterSave(): void
    {
        // Workflow service sudah menangani notifikasi
        // Tidak perlu action tambahan
    }

    public static function canEdit(Model $record): bool
    {
        // Hanya admin atau pemohon yang bisa edit
        if (Auth::user()->role !== UserRole::ADMIN && $record->applicant_id !== Auth::id()) {
            return false;
        }

        // Hanya bisa edit jika masih menunggu persetujuan
        return $record->status->name === 'Menunggu Persetujuan';
    }
}
