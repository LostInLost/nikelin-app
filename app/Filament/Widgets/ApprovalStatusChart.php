<?php

namespace App\Filament\Widgets;

use App\Enums\UserRole;
use App\Models\Booking;
use Carbon\Carbon;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ApprovalStatusChart extends ChartWidget
{
    protected ?string $heading = 'Status Persetujuan Pemesanan';

    protected int|string|array $columnSpan = 'full';

    public ?string $filter = 'month';

    protected function getFilters(): ?array
    {
        return [
            'month' => 'Bulan Ini',
            '3months' => '3 Bulan Terakhir',
            '6months' => '6 Bulan Terakhir',
            'year' => 'Tahun Ini',
        ];
    }

    protected function getData(): array
    {
        $filter = $this->filter;

        // Tentukan periode berdasarkan filter
        switch ($filter) {
            case 'month':
                $startDate = Carbon::now()->startOfMonth();
                $endDate = Carbon::now()->endOfMonth();
                break;
            case '3months':
                $startDate = Carbon::now()->subMonths(3)->startOfMonth();
                $endDate = Carbon::now()->endOfMonth();
                break;
            case '6months':
                $startDate = Carbon::now()->subMonths(6)->startOfMonth();
                $endDate = Carbon::now()->endOfMonth();
                break;
            default: // year
                $startDate = Carbon::now()->startOfYear();
                $endDate = Carbon::now()->endOfMonth();
                break;
        }

        // Query berdasarkan role user
        $query = Booking::whereBetween('bookings.created_at', [$startDate, $endDate]);

        if (Auth::user()->role === UserRole::APPROVER) {
            // Approver hanya melihat booking yang mereka handle
            $query->whereHas('approvalFlows', function ($q) {
                $q->where('approver_id', Auth::id());
            });
        } elseif (Auth::user()->role === UserRole::USER) {
            // User hanya melihat booking mereka sendiri
            $query->where('applicant_id', Auth::id());
        }
        // Admin melihat semua

        // Hitung berdasarkan status
        $statusCounts = $query->join('booking_statuses', 'bookings.status_id', '=', 'booking_statuses.id')
            ->select('booking_statuses.name as status_name', DB::raw('count(*) as count'))
            ->groupBy('booking_statuses.name')
            ->pluck('count', 'status_name')
            ->toArray();

        // Definisi status dan warna
        $statusLabels = [
            'Menunggu Persetujuan' => 'Menunggu Persetujuan',
            'Disetujui Level 1' => 'Disetujui Level 1',
            'Disetujui Final' => 'Disetujui Final',
            'Ditolak' => 'Ditolak',
            'Selesai' => 'Selesai',
            'Dibatalkan' => 'Dibatalkan',
        ];

        $colors = [
            'Menunggu Persetujuan' => 'rgb(245, 158, 11)', // Yellow
            'Disetujui Level 1' => 'rgb(59, 130, 246)',    // Blue
            'Disetujui Final' => 'rgb(34, 197, 94)',       // Green
            'Ditolak' => 'rgb(239, 68, 68)',               // Red
            'Selesai' => 'rgb(16, 185, 129)',              // Emerald
            'Dibatalkan' => 'rgb(107, 114, 128)',           // Gray
        ];

        $labels = [];
        $data = [];
        $backgroundColor = [];

        foreach ($statusLabels as $key => $label) {
            $count = $statusCounts[$key] ?? 0;
            if ($count > 0) {
                $labels[] = $label;
                $data[] = $count;
                $backgroundColor[] = $colors[$key];
            }
        }

        return [
            'datasets' => [
                [
                    'data' => $data,
                    'backgroundColor' => $backgroundColor,
                    'borderWidth' => 2,
                    'borderColor' => '#ffffff',
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => [
                'legend' => [
                    'display' => true,
                    'position' => 'bottom',
                ],
                'tooltip' => [
                    'callbacks' => [
                        'label' => 'function(context) {
                            const label = context.label || "";
                            const value = context.parsed;
                            const total = context.dataset.data.reduce((a, b) => a + b, 0);
                            const percentage = ((value / total) * 100).toFixed(1);
                            return label + ": " + value + " (" + percentage + "%)";
                        }',
                    ],
                ],
            ],
            'responsive' => true,
            'maintainAspectRatio' => false,
            'cutout' => '50%',
        ];
    }

    public static function canView(): bool
    {
        return Auth::check();
    }
}
