<?php

namespace App\Filament\Resources\Bookings\Pages;

use App\Enums\UserRole;
use App\Filament\Resources\Bookings\BookingResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class ListBookings extends ListRecords
{
    protected static string $resource = BookingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->visible(fn (): bool => Auth::user()->role === UserRole::ADMIN),
        ];
    }

    protected function getTableQuery(): Builder
    {
        $query = parent::getTableQuery();

        // Admin dapat melihat semua booking
        if (Auth::user()->role === UserRole::ADMIN) {
            return $query;
        }

        // Approver hanya melihat booking yang perlu disetujui atau yang sudah disetujui
        if (Auth::user()->role === UserRole::APPROVER) {
            return $query->whereHas('approvalFlows', function (Builder $query) {
                $query->where('approver_id', Auth::id());
            });
        }

        // User biasa hanya melihat booking mereka sendiri
        return $query->where('applicant_id', Auth::id());
    }

    protected function getHeaderWidgets(): array
    {
        return [
            // Widget statistik bisa ditambahkan di sini
        ];
    }
}
