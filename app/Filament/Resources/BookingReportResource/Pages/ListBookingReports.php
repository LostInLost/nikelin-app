<?php

namespace App\Filament\Resources\BookingReportResource\Pages;

use App\Enums\UserRole;
use App\Filament\Resources\BookingReportResource;
use App\Models\Booking;
use App\Models\Vehicle;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class ListBookingReports extends ListRecords
{
    protected static string $resource = BookingReportResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Header actions sudah didefinisikan di Resource
        ];
    }

    public function getTabs(): array
    {
        $tabs = [];

        // Tab Semua
        $tabs['all'] = Tab::make('Semua')
            ->badge($this->getAllBookingsCount());

        // Tab Bulan Ini
        $tabs['this_month'] = Tab::make('Bulan Ini')
            ->modifyQueryUsing(fn (Builder $query) => $query->whereMonth('created_at', now()->month)
                ->whereYear('created_at', now()->year)
            )
            ->badge($this->getThisMonthBookingsCount())
            ->badgeColor('primary');

        // Tab Bulan Lalu
        $tabs['last_month'] = Tab::make('Bulan Lalu')
            ->modifyQueryUsing(fn (Builder $query) => $query->whereMonth('created_at', now()->subMonth()->month)
                ->whereYear('created_at', now()->subMonth()->year)
            )
            ->badge($this->getLastMonthBookingsCount())
            ->badgeColor('secondary');

        // Tab Tahun Ini
        $tabs['this_year'] = Tab::make('Tahun Ini')
            ->modifyQueryUsing(fn (Builder $query) => $query->whereYear('created_at', now()->year)
            )
            ->badge($this->getThisYearBookingsCount())
            ->badgeColor('success');

        // Tab Disetujui
        $tabs['approved'] = Tab::make('Disetujui')
            ->modifyQueryUsing(fn (Builder $query) => $query->whereHas('status', function (Builder $subQuery) {
                $subQuery->whereIn('name', ['Disetujui Final', 'Selesai']);
            })
            )
            ->badge($this->getApprovedBookingsCount())
            ->badgeColor('success');

        // Tab Ditolak
        $tabs['rejected'] = Tab::make('Ditolak')
            ->modifyQueryUsing(fn (Builder $query) => $query->whereHas('status', function (Builder $subQuery) {
                $subQuery->where('name', 'Ditolak');
            })
            )
            ->badge($this->getRejectedBookingsCount())
            ->badgeColor('danger');

        // Tab per Kendaraan (hanya untuk Admin)
        if (Auth::user()->role === UserRole::ADMIN) {
            $topVehicles = $this->getTopVehicles();
            foreach ($topVehicles as $vehicle) {
                $tabs['vehicle_'.$vehicle->id] = Tab::make($vehicle->license_plate)
                    ->modifyQueryUsing(fn (Builder $query) => $query->where('vehicle_id', $vehicle->id)
                    )
                    ->badge($vehicle->bookings_count)
                    ->badgeColor('info');
            }
        }

        return $tabs;
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return 'all';
    }

    protected function getTableQuery(): Builder
    {
        $query = parent::getTableQuery();

        // Eager load relationships untuk performa
        $query->with([
            'vehicle',
            'applicant',
            'driver',
            'status',
            'approvalFlows.approver',
        ]);

        return $query;
    }

    public function getTitle(): string
    {
        return 'Laporan Pemesanan Kendaraan';
    }

    protected function getHeaderWidgets(): array
    {
        return [
            // Bisa ditambahkan widget statistik laporan di sini
        ];
    }

    // Helper methods untuk menghitung badge counts
    private function getAllBookingsCount(): int
    {
        $query = Booking::query();

        if (Auth::user()->role !== UserRole::ADMIN) {
            $query->where('applicant_id', Auth::id());
        }

        return $query->count();
    }

    private function getThisMonthBookingsCount(): int
    {
        $query = Booking::whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year);

        if (Auth::user()->role !== UserRole::ADMIN) {
            $query->where('applicant_id', Auth::id());
        }

        return $query->count();
    }

    private function getLastMonthBookingsCount(): int
    {
        $query = Booking::whereMonth('created_at', now()->subMonth()->month)
            ->whereYear('created_at', now()->subMonth()->year);

        if (Auth::user()->role !== UserRole::ADMIN) {
            $query->where('applicant_id', Auth::id());
        }

        return $query->count();
    }

    private function getThisYearBookingsCount(): int
    {
        $query = Booking::whereYear('created_at', now()->year);

        if (Auth::user()->role !== UserRole::ADMIN) {
            $query->where('applicant_id', Auth::id());
        }

        return $query->count();
    }

    private function getApprovedBookingsCount(): int
    {
        $query = Booking::whereHas('status', function (Builder $subQuery) {
            $subQuery->whereIn('name', ['Disetujui Final', 'Selesai']);
        });

        if (Auth::user()->role !== UserRole::ADMIN) {
            $query->where('applicant_id', Auth::id());
        }

        return $query->count();
    }

    private function getRejectedBookingsCount(): int
    {
        $query = Booking::whereHas('status', function (Builder $subQuery) {
            $subQuery->where('name', 'Ditolak');
        });

        if (Auth::user()->role !== UserRole::ADMIN) {
            $query->where('applicant_id', Auth::id());
        }

        return $query->count();
    }

    private function getTopVehicles(int $limit = 5)
    {
        return Vehicle::withCount('bookings')
            ->orderBy('bookings_count', 'desc')
            ->limit($limit)
            ->get();
    }
}
