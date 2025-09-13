<?php

namespace App\Filament\Resources\Bookings\Pages;

use App\Filament\Resources\Bookings\BookingResource;
use App\Models\BookingStatus;
use App\Services\ApprovalWorkflowService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class CreateBooking extends CreateRecord
{
    protected static string $resource = BookingResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Validasi double booking
        if (isset($data['vehicle_id']) && isset($data['start_date']) && isset($data['end_date'])) {
            $hasConflict = \App\Models\Booking::hasConflictingBooking(
                $data['vehicle_id'],
                $data['start_date'],
                $data['end_date']
            );

            if ($hasConflict) {
                $conflictingBookings = \App\Models\Booking::getConflictingBookings(
                    $data['vehicle_id'],
                    $data['start_date'],
                    $data['end_date']
                );

                $conflictDetails = $conflictingBookings->map(function ($booking) {
                    return "- {$booking->applicant->name} ({$booking->start_date->format('d/m/Y H:i')} - {$booking->end_date->format('d/m/Y H:i')}) - Status: {$booking->status->name}";
                })->join("\n");

                throw new \Exception("Kendaraan sudah dipesan pada waktu tersebut. Pemesanan yang bertabrakan:\n{$conflictDetails}");
            }
        }

        // Set applicant sebagai user yang sedang login jika belum diset
        if (! isset($data['applicant_id'])) {
            $data['applicant_id'] = Auth::id();
        }

        // Set status awal sebagai "Menunggu Persetujuan"
        $pendingStatus = BookingStatus::where('name', 'Pending')->first();
        if ($pendingStatus) {
            $data['status_id'] = $pendingStatus->id;
        }

        // Set current approval level ke 1
        $data['current_approval_level'] = 1;

        return $data;
    }

    protected function handleRecordCreation(array $data): Model
    {
        // Ambil data approval flows sebelum membuat booking
        $approvalFlows = $data['approval_flows'] ?? [];
        unset($data['approval_flows']);

        // Buat booking
        $booking = static::getModel()::create($data);

        // Initialize approval workflow
        $workflowService = new ApprovalWorkflowService;
        $workflowService->initializeWorkflow($booking, $approvalFlows);

        return $booking;
    }

    protected function getCreatedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title('Pemesanan Berhasil Dibuat')
            ->body('Pemesanan kendaraan telah dibuat dan menunggu persetujuan.');
    }

    protected function afterCreate(): void
    {
        // Workflow service sudah menangani notifikasi
        // Tidak perlu action tambahan
    }
}
