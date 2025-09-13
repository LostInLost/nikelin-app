<?php

namespace App\Filament\Widgets;

use App\Enums\UserRole;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;

class NotificationsWidget extends Widget
{
    protected string $view = 'filament.widgets.notifications-widget';

    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = 1;

    public function getViewData(): array
    {
        $user = Auth::user();

        // Hanya tampilkan notifikasi yang relevan berdasarkan role
        $query = $user->unreadNotifications()
            ->where('type', 'App\\Notifications\\BookingApprovalNotification')
            ->latest()
            ->limit(5); // Kurangi limit untuk performa yang lebih baik

        // Filter notifikasi berdasarkan role user
        if ($user->role === UserRole::APPROVER) {
            // Approver hanya melihat notifikasi yang memerlukan persetujuan mereka
            $query->whereJsonContains('data->type', 'new_approval');
        } elseif ($user->role === UserRole::USER) {
            // User biasa hanya melihat notifikasi tentang status pemesanan mereka
            $query->whereJsonContains('data->type', ['approved', 'rejected']);
        }
        // Admin melihat semua notifikasi (tidak ada filter tambahan)

        $notifications = $query->get();

        return [
            'notifications' => $notifications,
        ];
    }

    public static function canView(): bool
    {
        return false;
    }

    public function getPollingInterval(): ?string
    {
        return '30s'; // Auto refresh setiap 30 detik untuk notifikasi real-time
    }
}
