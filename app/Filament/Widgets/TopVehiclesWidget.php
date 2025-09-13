<?php

namespace App\Filament\Widgets;

use App\Enums\UserRole;
use App\Models\Booking;
use Carbon\Carbon;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class TopVehiclesWidget extends ChartWidget
{
    protected ?string $heading = 'Kendaraan Paling Sering Digunakan';

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '350px';

    public ?string $filter = '3months';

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
        $query = Booking::whereBetween('bookings.created_at', [$startDate, $endDate])
            ->whereHas('status', function ($q) {
                $q->whereIn('name', ['Disetujui Final', 'Selesai']);
            });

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

        // Ambil top 10 kendaraan paling sering digunakan
        $topVehicles = $query->join('vehicles', 'bookings.vehicle_id', '=', 'vehicles.id')
            ->select(
                'vehicles.license_plate',
                'vehicles.brand',
                'vehicles.model',
                DB::raw('count(*) as usage_count'),
                DB::raw('sum(EXTRACT(DAY FROM (bookings.end_date - bookings.start_date)) + 1) as total_days')
            )
            ->groupBy('vehicles.id', 'vehicles.license_plate', 'vehicles.brand', 'vehicles.model')
            ->orderBy('usage_count', 'desc')
            ->limit(10)
            ->get();

        if ($topVehicles->isEmpty()) {
            return [
                'datasets' => [
                    [
                        'data' => [0],
                        'backgroundColor' => ['rgb(229, 231, 235)'],
                        'borderWidth' => 0,
                    ],
                ],
                'labels' => ['Tidak ada data'],
            ];
        }

        // Warna untuk chart
        $colors = [
            'rgb(59, 130, 246)',   // Blue
            'rgb(16, 185, 129)',   // Green
            'rgb(245, 158, 11)',   // Yellow
            'rgb(239, 68, 68)',    // Red
            'rgb(139, 92, 246)',   // Purple
            'rgb(236, 72, 153)',   // Pink
            'rgb(6, 182, 212)',    // Cyan
            'rgb(34, 197, 94)',    // Emerald
            'rgb(251, 146, 60)',   // Orange
            'rgb(168, 85, 247)',   // Violet
        ];

        $labels = [];
        $usageData = [];
        $daysData = [];
        $backgroundColors = [];

        foreach ($topVehicles as $index => $vehicle) {
            $labels[] = $vehicle->license_plate.' ('.$vehicle->brand.')';
            $usageData[] = $vehicle->usage_count;
            $daysData[] = $vehicle->total_days;
            $backgroundColors[] = $colors[$index % count($colors)];
        }

        return [
            'datasets' => [
                [
                    'label' => 'Jumlah Penggunaan',
                    'data' => $usageData,
                    'backgroundColor' => $backgroundColors,
                    'borderColor' => $backgroundColors,
                    'borderWidth' => 2,
                    'yAxisID' => 'y',
                ],
                [
                    'label' => 'Total Hari Digunakan',
                    'data' => $daysData,
                    'backgroundColor' => array_map(function ($color) {
                        return str_replace('rgb', 'rgba', str_replace(')', ', 0.3)', $color));
                    }, $backgroundColors),
                    'borderColor' => $backgroundColors,
                    'borderWidth' => 2,
                    'type' => 'line',
                    'yAxisID' => 'y1',
                    'tension' => 0.4,
                    'fill' => false,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => [
                'legend' => [
                    'display' => true,
                    'position' => 'top',
                ],
                'tooltip' => [
                    'mode' => 'index',
                    'intersect' => false,
                ],
            ],
            'scales' => [
                'y' => [
                    'type' => 'linear',
                    'display' => true,
                    'position' => 'left',
                    'beginAtZero' => true,
                    'ticks' => [
                        'stepSize' => 1,
                    ],
                    'title' => [
                        'display' => true,
                        'text' => 'Jumlah Penggunaan',
                    ],
                ],
                'y1' => [
                    'type' => 'linear',
                    'display' => true,
                    'position' => 'right',
                    'beginAtZero' => true,
                    'grid' => [
                        'drawOnChartArea' => false,
                    ],
                    'title' => [
                        'display' => true,
                        'text' => 'Total Hari',
                    ],
                ],
                'x' => [
                    'title' => [
                        'display' => true,
                        'text' => 'Kendaraan',
                    ],
                    'ticks' => [
                        'maxRotation' => 45,
                        'minRotation' => 45,
                    ],
                ],
            ],
            'interaction' => [
                'mode' => 'nearest',
                'axis' => 'x',
                'intersect' => false,
            ],
            'responsive' => true,
            'maintainAspectRatio' => false,
        ];
    }

    public static function canView(): bool
    {
        return Auth::check();
    }
}
