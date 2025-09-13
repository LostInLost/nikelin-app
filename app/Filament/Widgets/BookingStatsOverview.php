<?php

namespace App\Filament\Widgets;

use App\Enums\ApprovalStatus;
use App\Enums\UserRole;
use App\Enums\VehicleStatus;
use App\Models\ApprovalFlow;
use App\Models\Booking;
use App\Models\Vehicle;
use Carbon\Carbon;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;

class BookingStatsOverview extends BaseWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $user = Auth::user();
        $stats = [];

        if ($user->role === UserRole::ADMIN) {
            // Admin melihat statistik keseluruhan
            $stats = [
                Stat::make('Total Pemesanan', $this->getTotalBookings())
                    ->description('Semua pemesanan')
                    ->descriptionIcon('heroicon-m-calendar-days')
                    ->color('primary'),

                Stat::make('Menunggu Persetujuan', $this->getPendingBookings())
                    ->description('Perlu diproses')
                    ->descriptionIcon('heroicon-m-clock')
                    ->color('warning'),

                Stat::make('Disetujui Bulan Ini', $this->getApprovedThisMonth())
                    ->description('Pemesanan disetujui')
                    ->descriptionIcon('heroicon-m-check-circle')
                    ->color('success'),

                Stat::make('Kendaraan Aktif', $this->getActiveVehicles())
                    ->description('Siap digunakan')
                    ->descriptionIcon('heroicon-m-truck')
                    ->color('info'),
            ];
        } elseif ($user->role === UserRole::APPROVER) {
            // Approver melihat statistik approval mereka
            $stats = [
                Stat::make('Menunggu Approval', $this->getPendingApprovalsForUser())
                    ->description('Perlu persetujuan Anda')
                    ->descriptionIcon('heroicon-m-exclamation-triangle')
                    ->color('warning'),

                Stat::make('Disetujui Bulan Ini', $this->getApprovedByUserThisMonth())
                    ->description('Yang Anda setujui')
                    ->descriptionIcon('heroicon-m-check-circle')
                    ->color('success'),

                Stat::make('Total Diproses', $this->getTotalProcessedByUser())
                    ->description('Semua yang diproses')
                    ->descriptionIcon('heroicon-m-clipboard-document-check')
                    ->color('primary'),

                Stat::make('Ditolak Bulan Ini', $this->getRejectedByUserThisMonth())
                    ->description('Yang Anda tolak')
                    ->descriptionIcon('heroicon-m-x-circle')
                    ->color('danger'),
            ];
        } else {
            // User biasa melihat statistik pemesanan mereka
            $stats = [
                Stat::make('Pemesanan Saya', $this->getMyBookings())
                    ->description('Total pemesanan')
                    ->descriptionIcon('heroicon-m-calendar-days')
                    ->color('primary'),

                Stat::make('Menunggu Persetujuan', $this->getMyPendingBookings())
                    ->description('Sedang diproses')
                    ->descriptionIcon('heroicon-m-clock')
                    ->color('warning'),

                Stat::make('Disetujui', $this->getMyApprovedBookings())
                    ->description('Pemesanan disetujui')
                    ->descriptionIcon('heroicon-m-check-circle')
                    ->color('success'),

                Stat::make('Bulan Ini', $this->getMyBookingsThisMonth())
                    ->description('Pemesanan bulan ini')
                    ->descriptionIcon('heroicon-m-calendar')
                    ->color('info'),
            ];
        }

        return $stats;
    }

    private function getTotalBookings(): int
    {
        return Booking::count();
    }

    private function getPendingBookings(): int
    {
        return Booking::whereHas('status', function ($query) {
            $query->whereIn('name', ['Menunggu Persetujuan', 'Disetujui Level 1']);
        })->count();
    }

    private function getApprovedThisMonth(): int
    {
        return Booking::whereHas('status', function ($query) {
            $query->where('name', 'Disetujui Final');
        })
            ->whereMonth('bookings.created_at', Carbon::now()->month)
            ->whereYear('bookings.created_at', Carbon::now()->year)
            ->count();
    }

    private function getActiveVehicles(): int
    {
        return Vehicle::where('status', VehicleStatus::AVAILABLE)->count();
    }

    private function getPendingApprovalsForUser(): int
    {
        return ApprovalFlow::where('approver_id', Auth::id())
            ->where('status', ApprovalStatus::PENDING)
            ->whereHas('booking', function ($query) {
                $query->whereColumn('current_approval_level', 'approval_flows.level');
            })
            ->count();
    }

    private function getApprovedByUserThisMonth(): int
    {
        return ApprovalFlow::where('approver_id', Auth::id())
            ->where('status', ApprovalStatus::APPROVED)
            ->whereMonth('approved_at', Carbon::now()->month)
            ->whereYear('approved_at', Carbon::now()->year)
            ->count();
    }

    private function getTotalProcessedByUser(): int
    {
        return ApprovalFlow::where('approver_id', Auth::id())
            ->whereIn('status', [ApprovalStatus::APPROVED, ApprovalStatus::REJECTED])
            ->count();
    }

    private function getRejectedByUserThisMonth(): int
    {
        return ApprovalFlow::where('approver_id', Auth::id())
            ->where('status', ApprovalStatus::REJECTED)
            ->whereMonth('approved_at', Carbon::now()->month)
            ->whereYear('approved_at', Carbon::now()->year)
            ->count();
    }

    private function getMyBookings(): int
    {
        return Booking::where('applicant_id', Auth::id())->count();
    }

    private function getMyPendingBookings(): int
    {
        return Booking::where('applicant_id', Auth::id())
            ->whereHas('status', function ($query) {
                $query->whereIn('name', ['Menunggu Persetujuan', 'Disetujui Level 1']);
            })
            ->count();
    }

    private function getMyApprovedBookings(): int
    {
        return Booking::where('applicant_id', Auth::id())
            ->whereHas('status', function ($query) {
                $query->where('name', 'Disetujui Final');
            })
            ->count();
    }

    private function getMyBookingsThisMonth(): int
    {
        return Booking::where('applicant_id', Auth::id())
            ->whereMonth('bookings.created_at', Carbon::now()->month)
            ->whereYear('bookings.created_at', Carbon::now()->year)
            ->count();
    }
}
