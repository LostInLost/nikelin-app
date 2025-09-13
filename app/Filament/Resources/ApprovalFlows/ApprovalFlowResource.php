<?php

namespace App\Filament\Resources\ApprovalFlows;

use App\Enums\ApprovalStatus;
use App\Enums\UserRole;
use App\Filament\Resources\ApprovalFlows\Tables\ApprovalFlowsTable;
use App\Models\ApprovalFlow;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class ApprovalFlowResource extends Resource
{
    protected static ?string $model = ApprovalFlow::class;

    protected static null|string|BackedEnum $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $navigationLabel = 'Persetujuan';

    protected static ?string $modelLabel = 'Persetujuan';

    protected static ?string $pluralModelLabel = 'Daftar Persetujuan';

    protected static ?int $navigationSort = 3;

    public static function table(Table $table): Table
    {
        return ApprovalFlowsTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        // Admin dapat melihat semua approval
        if (Auth::user()->role === UserRole::ADMIN) {
            return $query;
        }

        // Approver hanya melihat approval mereka
        return $query->where('approver_id', Auth::id());
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListApprovalFlows::route('/'),
        ];
    }

    public static function canViewAny(): bool
    {
        return Auth::user()->role === UserRole::APPROVER;
    }

    public static function canCreate(): bool
    {
        return false; // Approval flow dibuat otomatis dari booking
    }

    public static function canEdit($record): bool
    {
        return false; // Approval flow tidak bisa diedit
    }

    public static function canDelete($record): bool
    {
        return false; // Approval flow tidak bisa dihapus
    }

    public static function getNavigationBadge(): ?string
    {
        if (Auth::user()->role !== UserRole::APPROVER && Auth::user()->role !== UserRole::ADMIN) {
            return null;
        }

        $count = ApprovalFlow::where('approver_id', Auth::id())
            ->where('status', ApprovalStatus::PENDING)
            ->whereHas('booking', function (Builder $query) {
                $query->whereColumn('current_approval_level', 'approval_flows.level');
            })
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }
}
