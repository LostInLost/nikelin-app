<?php

namespace App\Exports;

use App\Models\Booking;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class BookingReportExport implements FromQuery, ShouldAutoSize, WithColumnWidths, WithHeadings, WithMapping, WithStyles, WithTitle
{
    protected $startDate;

    protected $endDate;

    protected $vehicleId;

    protected $statusId;

    protected $applicantId;

    public function __construct(
        ?string $startDate = null,
        ?string $endDate = null,
        ?int $vehicleId = null,
        ?int $statusId = null,
        ?int $applicantId = null
    ) {
        $this->startDate = $startDate ? Carbon::parse($startDate) : null;
        $this->endDate = $endDate ? Carbon::parse($endDate)->endOfDay() : null;
        $this->vehicleId = $vehicleId;
        $this->statusId = $statusId;
        $this->applicantId = $applicantId;
    }

    public function query()
    {
        return Booking::query()
            ->with([
                'vehicle',
                'applicant',
                'driver',
                'status',
                'approvalFlows.approver',
            ])
            ->when($this->startDate, function (Builder $query) {
                $query->where('start_date', '>=', $this->startDate);
            })
            ->when($this->endDate, function (Builder $query) {
                $query->where('start_date', '<=', $this->endDate);
            })
            ->when($this->vehicleId, function (Builder $query) {
                $query->where('vehicle_id', $this->vehicleId);
            })
            ->when($this->statusId, function (Builder $query) {
                $query->where('status_id', $this->statusId);
            })
            ->when($this->applicantId, function (Builder $query) {
                $query->where('applicant_id', $this->applicantId);
            })
            ->orderBy('created_at', 'desc');
    }

    public function headings(): array
    {
        return [
            'No',
            'Tanggal Pemesanan',
            'Pemohon',
            'Kendaraan',
            'Tanggal Mulai',
            'Tanggal Selesai',
            'Tujuan',
            'Driver',
            'Status',
            'Approver Level 1',
            'Status Level 1',
            'Tanggal Approval L1',
            'Catatan L1',
            'Approver Level 2',
            'Status Level 2',
            'Tanggal Approval L2',
            'Catatan L2',
            'Total Hari',
            'Biaya Estimasi',
        ];
    }

    public function map($booking): array
    {
        static $counter = 0;
        $counter++;

        // Get approval flows
        $level1Approval = $booking->approvalFlows->where('level', 1)->first();
        $level2Approval = $booking->approvalFlows->where('level', 2)->first();

        // Calculate duration
        $startDate = Carbon::parse($booking->start_date);
        $endDate = Carbon::parse($booking->end_date);
        $totalDays = $startDate->diffInDays($endDate) + 1;

        // Estimate cost (example calculation)
        $estimatedCost = $totalDays * 100000; // Rp 100,000 per day

        return [
            $counter,
            $booking->created_at->format('d/m/Y H:i'),
            $booking->applicant->name ?? '-',
            $booking->vehicle->license_plate ?? '-',
            $booking->start_date ? Carbon::parse($booking->start_date)->format('d/m/Y H:i') : '-',
            $booking->end_date ? Carbon::parse($booking->end_date)->format('d/m/Y H:i') : '-',
            $booking->purpose ?? '-',
            $booking->driver->name ?? '-',
            $booking->status->name ?? '-',
            $level1Approval?->approver?->name ?? '-',
            $level1Approval ? $this->getStatusLabel($level1Approval->status->value) : '-',
            $level1Approval?->approved_at ? Carbon::parse($level1Approval->approved_at)->format('d/m/Y H:i') : '-',
            $level1Approval?->notes ?? '-',
            $level2Approval?->approver?->name ?? '-',
            $level2Approval ? $this->getStatusLabel($level2Approval->status->value) : '-',
            $level2Approval?->approved_at ? Carbon::parse($level2Approval->approved_at)->format('d/m/Y H:i') : '-',
            $level2Approval?->notes ?? '-',
            $totalDays.' hari',
            'Rp '.number_format($estimatedCost, 0, ',', '.'),
        ];
    }

    private function getStatusLabel(string $status): string
    {
        return match ($status) {
            'pending' => 'Menunggu',
            'approved' => 'Disetujui',
            'rejected' => 'Ditolak',
            default => $status
        };
    }

    public function styles(Worksheet $sheet)
    {
        return [
            // Header row styling
            1 => [
                'font' => [
                    'bold' => true,
                    'color' => ['rgb' => 'FFFFFF'],
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '4F46E5'],
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => '000000'],
                    ],
                ],
            ],
            // Data rows styling
            'A2:S1000' => [
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => 'CCCCCC'],
                    ],
                ],
                'alignment' => [
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
            ],
            // Number column alignment
            'A:A' => [
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                ],
            ],
            // Date columns alignment
            'B:B' => [
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                ],
            ],
            'E:F' => [
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                ],
            ],
            'L:L' => [
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                ],
            ],
            'P:P' => [
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                ],
            ],
            // Cost column alignment
            'S:S' => [
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_RIGHT,
                ],
            ],
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 5,   // No
            'B' => 18,  // Tanggal Pemesanan
            'C' => 20,  // Pemohon
            'D' => 15,  // Kendaraan
            'E' => 18,  // Tanggal Mulai
            'F' => 18,  // Tanggal Selesai
            'G' => 30,  // Tujuan
            'H' => 20,  // Driver
            'I' => 15,  // Status
            'J' => 20,  // Approver Level 1
            'K' => 12,  // Status Level 1
            'L' => 18,  // Tanggal Approval L1
            'M' => 25,  // Catatan L1
            'N' => 20,  // Approver Level 2
            'O' => 12,  // Status Level 2
            'P' => 18,  // Tanggal Approval L2
            'Q' => 25,  // Catatan L2
            'R' => 12,  // Total Hari
            'S' => 15,  // Biaya Estimasi
        ];
    }

    public function title(): string
    {
        $title = 'Laporan Pemesanan Kendaraan';

        if ($this->startDate && $this->endDate) {
            $title .= ' ('.$this->startDate->format('d/m/Y').' - '.$this->endDate->format('d/m/Y').')';
        } elseif ($this->startDate) {
            $title .= ' (Mulai '.$this->startDate->format('d/m/Y').')';
        } elseif ($this->endDate) {
            $title .= ' (Sampai '.$this->endDate->format('d/m/Y').')';
        }

        return $title;
    }
}
