<?php

namespace App\Filament\Widgets;

use App\Enums\VehicleStatus;
use App\Models\Booking;
use App\Models\Vehicle;
use Carbon\Carbon;
use Filament\Widgets\ChartWidget;

class VehicleUsageChart extends ChartWidget
{
    protected ?string $heading = 'Penggunaan Kendaraan per Bulan';

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '300px';

    public ?string $filter = 'year';

    protected function getFilters(): ?array
    {
        return [
            'year' => 'Tahun Ini',
            '6months' => '6 Bulan Terakhir',
            '3months' => '3 Bulan Terakhir',
        ];
    }

    protected function getData(): array
    {
        $filter = $this->filter;

        // Tentukan periode berdasarkan filter
        switch ($filter) {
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

        // Ambil data kendaraan aktif
        $vehicles = Vehicle::where('status', VehicleStatus::AVAILABLE)
            ->orderBy('license_plate')
            ->get();

        // Generate labels bulan
        $months = [];
        $current = $startDate->copy();
        while ($current <= $endDate) {
            $months[] = $current->format('M Y');
            $current->addMonth();
        }

        // Ambil data booking per kendaraan per bulan
        $datasets = [];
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

        foreach ($vehicles as $index => $vehicle) {
            $data = [];
            $current = $startDate->copy();

            while ($current <= $endDate) {
                $monthStart = $current->copy()->startOfMonth();
                $monthEnd = $current->copy()->endOfMonth();

                $count = Booking::where('vehicle_id', $vehicle->id)
                    ->where('start_date', '>=', $monthStart)
                    ->where('start_date', '<=', $monthEnd)
                    ->whereHas('status', function ($query) {
                        $query->whereIn('name', ['Approved', 'Completed']);
                    })
                    ->count();

                $data[] = $count;
                $current->addMonth();
            }

            $color = $colors[$index % count($colors)];

            $datasets[] = [
                'label' => $vehicle->license_plate,
                'data' => $data,
                'backgroundColor' => $color,
                'borderColor' => $color,
                'borderWidth' => 2,
                'fill' => false,
                'tension' => 0.4,
            ];
        }

        return [
            'datasets' => $datasets,
            'labels' => $months,
        ];
    }

    protected function getType(): string
    {
        return 'line';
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
                    'beginAtZero' => true,
                    'ticks' => [
                        'stepSize' => 1,
                    ],
                    'title' => [
                        'display' => true,
                        'text' => 'Jumlah Penggunaan',
                    ],
                ],
                'x' => [
                    'title' => [
                        'display' => true,
                        'text' => 'Bulan',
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
}
