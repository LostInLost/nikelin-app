<?php

namespace App\Filament\Resources\ApprovalFlows\Pages;

use App\Enums\ApprovalStatus;
use App\Enums\UserRole;
use App\Filament\Resources\ApprovalFlows\ApprovalFlowResource;
use App\Models\ApprovalFlow;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class ListApprovalFlows extends ListRecords
{
    protected static string $resource = ApprovalFlowResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Tidak ada action untuk create karena approval flow dibuat otomatis
        ];
    }

    public function getTabs(): array
    {
        $tabs = [];

        // Tab Semua (hanya untuk Admin)
        if (Auth::user()->role === UserRole::ADMIN) {
            $tabs['all'] = Tab::make('Semua')
                ->badge(ApprovalFlow::count());
        }

        // Tab Menunggu Persetujuan
        $pendingQuery = ApprovalFlow::where('status', ApprovalStatus::PENDING)
            ->whereHas('booking', function (Builder $query) {
                $query->whereColumn('current_approval_level', 'approval_flows.level');
            });

        if (Auth::user()->role === UserRole::APPROVER) {
            $pendingQuery->where('approver_id', Auth::id());
        }

        $tabs['pending'] = Tab::make('Menunggu Persetujuan')
            ->modifyQueryUsing(fn (Builder $query) => $query->where('status', ApprovalStatus::PENDING)
                ->whereHas('booking', function (Builder $subQuery) {
                    $subQuery->whereColumn('current_approval_level', 'approval_flows.level');
                })
                ->when(Auth::user()->role === UserRole::APPROVER, function (Builder $subQuery) {
                    $subQuery->where('approver_id', Auth::id());
                })
            )
            ->badge($pendingQuery->count())
            ->badgeColor('warning');

        // Tab Disetujui
        $approvedQuery = ApprovalFlow::where('status', ApprovalStatus::APPROVED);
        if (Auth::user()->role === UserRole::APPROVER) {
            $approvedQuery->where('approver_id', Auth::id());
        }

        $tabs['approved'] = Tab::make('Disetujui')
            ->modifyQueryUsing(fn (Builder $query) => $query->where('status', ApprovalStatus::APPROVED)
                ->when(Auth::user()->role === UserRole::APPROVER, function (Builder $subQuery) {
                    $subQuery->where('approver_id', Auth::id());
                })
            )
            ->badge($approvedQuery->count())
            ->badgeColor('success');

        // Tab Ditolak
        $rejectedQuery = ApprovalFlow::where('status', ApprovalStatus::REJECTED);
        if (Auth::user()->role === UserRole::APPROVER) {
            $rejectedQuery->where('approver_id', Auth::id());
        }

        $tabs['rejected'] = Tab::make('Ditolak')
            ->modifyQueryUsing(fn (Builder $query) => $query->where('status', ApprovalStatus::REJECTED)
                ->when(Auth::user()->role === UserRole::APPROVER, function (Builder $subQuery) {
                    $subQuery->where('approver_id', Auth::id());
                })
            )
            ->badge($rejectedQuery->count())
            ->badgeColor('danger');

        // Tab Level 1 (hanya untuk Admin)
        if (Auth::user()->role === UserRole::ADMIN) {
            $tabs['level1'] = Tab::make('Level 1')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('level', 1))
                ->badge(ApprovalFlow::where('level', 1)->count());
        }

        // Tab Level 2 (hanya untuk Admin)
        if (Auth::user()->role === UserRole::ADMIN) {
            $tabs['level2'] = Tab::make('Level 2')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('level', 2))
                ->badge(ApprovalFlow::where('level', 2)->count());
        }

        return $tabs;
    }

    public function getDefaultActiveTab(): string|int|null
    {
        // Default ke tab pending untuk approver, all untuk admin
        return Auth::user()->role === UserRole::APPROVER ? 'pending' : 'all';
    }

    protected function getTableQuery(): Builder
    {
        $query = parent::getTableQuery();

        // Eager load relationships untuk performa
        $query->with([
            'booking.vehicle',
            'booking.applicant',
            'booking.driver',
            'approver',
        ]);

        return $query;
    }

    public function getTitle(): string
    {
        return 'Daftar Persetujuan';
    }

    protected function getHeaderWidgets(): array
    {
        return [
            // Bisa ditambahkan widget statistik approval di sini
        ];
    }
}
