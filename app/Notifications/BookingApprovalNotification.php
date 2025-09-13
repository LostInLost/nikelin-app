<?php

namespace App\Notifications;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BookingApprovalNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Booking $booking,
        public string $type, // 'new_approval', 'approved', 'rejected'
        public ?string $notes = null
    ) {}

    public function via($notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        $subject = match ($this->type) {
            'new_approval' => 'Pemesanan Kendaraan Menunggu Persetujuan',
            'approved' => 'Pemesanan Kendaraan Disetujui',
            'rejected' => 'Pemesanan Kendaraan Ditolak',
            default => 'Notifikasi Pemesanan Kendaraan'
        };

        $greeting = "Halo {$notifiable->name},";

        $message = new MailMessage;
        $message->subject($subject)
            ->greeting($greeting);

        switch ($this->type) {
            case 'new_approval':
                $message->line('Ada pemesanan kendaraan yang memerlukan persetujuan Anda.')
                    ->line('**Detail Pemesanan:**')
                    ->line("Pemohon: {$this->booking->applicant->name}")
                    ->line("Kendaraan: {$this->booking->vehicle->license_plate}")
                    ->line("Tanggal: {$this->booking->start_date->format('d/m/Y H:i')} - {$this->booking->end_date->format('d/m/Y H:i')}")
                    ->line("Tujuan: {$this->booking->purpose}")
                    ->action('Lihat Detail & Setujui', url('/admin/bookings/'.$this->booking->id))
                    ->line('Silakan login ke sistem untuk memproses persetujuan.');
                break;

            case 'approved':
                $message->line('Pemesanan kendaraan Anda telah disetujui.')
                    ->line('**Detail Pemesanan:**')
                    ->line("Kendaraan: {$this->booking->vehicle->license_plate}")
                    ->line("Tanggal: {$this->booking->start_date->format('d/m/Y H:i')} - {$this->booking->end_date->format('d/m/Y H:i')}")
                    ->line("Tujuan: {$this->booking->purpose}");

                if ($this->notes) {
                    $message->line("**Catatan:** {$this->notes}");
                }

                $message->action('Lihat Detail', url('/admin/bookings/'.$this->booking->id))
                    ->line('Terima kasih telah menggunakan sistem pemesanan kendaraan.');
                break;

            case 'rejected':
                $message->line('Pemesanan kendaraan Anda ditolak.')
                    ->line('**Detail Pemesanan:**')
                    ->line("Kendaraan: {$this->booking->vehicle->license_plate}")
                    ->line("Tanggal: {$this->booking->start_date->format('d/m/Y H:i')} - {$this->booking->end_date->format('d/m/Y H:i')}")
                    ->line("Tujuan: {$this->booking->purpose}")
                    ->line("**Alasan Penolakan:** {$this->notes}")
                    ->action('Lihat Detail', url('/admin/bookings/'.$this->booking->id))
                    ->line('Anda dapat mengajukan pemesanan baru dengan penyesuaian yang diperlukan.');
                break;
        }

        return $message;
    }

    public function toDatabase($notifiable): array
    {
        $title = match ($this->type) {
            'new_approval' => 'Persetujuan Diperlukan',
            'approved' => 'Pemesanan Disetujui',
            'rejected' => 'Pemesanan Ditolak',
            default => 'Notifikasi Pemesanan'
        };

        $body = match ($this->type) {
            'new_approval' => "Pemesanan kendaraan {$this->booking->vehicle->license_plate} dari {$this->booking->applicant->name} memerlukan persetujuan Anda.",
            'approved' => "Pemesanan kendaraan {$this->booking->vehicle->license_plate} Anda telah disetujui.",
            'rejected' => "Pemesanan kendaraan {$this->booking->vehicle->license_plate} Anda ditolak.",
            default => 'Notifikasi pemesanan kendaraan'
        };

        return [
            'title' => $title,
            'body' => $body,
            'booking_id' => $this->booking->id,
            'type' => $this->type,
            'notes' => $this->notes,
            'action_url' => url('/admin/bookings/'.$this->booking->id),
            'created_at' => now(),
        ];
    }

    public function toArray($notifiable): array
    {
        return $this->toDatabase($notifiable);
    }
}
