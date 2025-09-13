<?php

namespace App\Filament\Widgets;

use App\Enums\ApprovalStatus;
use App\Enums\UserRole;
use App\Models\ApprovalFlow;
use App\Services\ApprovalWorkflowService;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class PendingApprovalsTable extends BaseWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                ApprovalFlow::query()
                    ->where('status', ApprovalStatus::PENDING)
                    ->whereHas('booking', function (Builder $query) {
                        $query->whereColumn('current_approval_level', 'approval_flows.level');
                    })
                    ->when(Auth::user()->role === UserRole::APPROVER, function (Builder $query) {
                        $query->where('approver_id', Auth::id());
                    })
                    ->with([
                        'booking.vehicle',
                        'booking.applicant',
                        'booking.driver',
                        'approver',
                    ])
                    ->orderBy('created_at', 'desc')
            )
            ->heading('Persetujuan Menunggu')
            ->description('Daftar pemesanan yang menunggu persetujuan')
            ->columns([
                TextColumn::make('booking.vehicle.license_plate')
                    ->label('Kendaraan')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('booking.applicant.name')
                    ->label('Pemohon')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('booking.start_date')
                    ->label('Tanggal Mulai')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),

                TextColumn::make('booking.purpose')
                    ->label('Tujuan')
                    ->limit(40)
                    ->tooltip(function (TextColumn $column): ?string {
                        $state = $column->getState();
                        if (strlen($state) <= 40) {
                            return null;
                        }

                        return $state;
                    }),

                BadgeColumn::make('level')
                    ->label('Level')
                    ->colors([
                        'primary' => 1,
                        'success' => 2,
                    ]),

                TextColumn::make('approver.name')
                    ->label('Approver')
                    ->visible(fn () => Auth::user()->role === UserRole::ADMIN),

                TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->since()
                    ->sortable(),
            ])
            ->actions([
                Action::make('approve')
                    ->label('Setujui')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->size('sm')
                    ->form([
                        Textarea::make('notes')
                            ->label('Catatan (Opsional)')
                            ->rows(3),
                    ])
                    ->action(function (ApprovalFlow $record, array $data): void {
                        $workflowService = new ApprovalWorkflowService;
                        $success = $workflowService->processApproval(
                            $record->booking,
                            Auth::id(),
                            $data['notes'] ?? null
                        );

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
                    })
                    ->visible(fn (ApprovalFlow $record): bool => $record->approver_id === Auth::id()
                    ),

                Action::make('reject')
                    ->label('Tolak')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->size('sm')
                    ->form([
                        Textarea::make('notes')
                            ->label('Alasan Penolakan')
                            ->required()
                            ->rows(3),
                    ])
                    ->action(function (ApprovalFlow $record, array $data): void {
                        $workflowService = new ApprovalWorkflowService;
                        $success = $workflowService->processRejection(
                            $record->booking,
                            Auth::id(),
                            $data['notes']
                        );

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
                    })
                    ->visible(fn (ApprovalFlow $record): bool => $record->approver_id === Auth::id()
                    ),

                ViewAction::make()
                    ->url(fn (ApprovalFlow $record): string => route('filament.admin.resources.bookings.view', $record->booking)
                    )
                    ->openUrlInNewTab(),
            ])
            ->emptyStateHeading('Tidak Ada Persetujuan Menunggu')
            ->emptyStateDescription('Semua pemesanan sudah diproses atau tidak ada yang perlu disetujui.')
            ->emptyStateIcon('heroicon-o-check-circle')
            ->poll('30s'); // Auto refresh setiap 30 detik
    }

    public static function canView(): bool
    {
        return Auth::user()->role === UserRole::ADMIN ||
               Auth::user()->role === UserRole::APPROVER;
    }
}
