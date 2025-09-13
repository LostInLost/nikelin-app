<?php

namespace App\Services;

use App\Enums\ApprovalStatus;
use App\Models\ApprovalFlow;
use App\Models\Booking;
use App\Models\BookingStatus;
use App\Notifications\BookingApprovalNotification;
use Illuminate\Support\Facades\DB;

class ApprovalWorkflowService
{
    /**
     * Initialize approval workflow for a booking
     */
    public function initializeWorkflow(Booking $booking, array $approvers): void
    {
        DB::transaction(function () use ($booking, $approvers) {
            // Create approval flows
            foreach ($approvers as $approver) {
                ApprovalFlow::create([
                    'booking_id' => $booking->id,
                    'approver_id' => $approver['approver_id'],
                    'level' => $approver['level'],
                    'status' => ApprovalStatus::PENDING,
                ]);
            }

            // Set initial status and level
            $booking->update([
                'current_approval_level' => 1,
                'status_id' => $this->getStatusId('Pending'),
            ]);

            // Notify first level approver
            $this->notifyApprover($booking, 1);
        });
    }

    /**
     * Process approval for current level
     */
    public function processApproval(Booking $booking, string $approverId, ?string $notes = null): bool
    {
        return DB::transaction(function () use ($booking, $approverId, $notes) {
            $currentLevel = $booking->current_approval_level;

            // Find current approval flow
            $currentApproval = $booking->approvalFlows()
                ->where('approver_id', $approverId)
                ->where('level', $currentLevel)
                ->where('status', ApprovalStatus::PENDING)
                ->first();

            if (! $currentApproval) {
                return false;
            }

            // Approve current level
            $currentApproval->approve($notes);

            // Check if there's next level
            $nextLevel = $currentLevel + 1;
            $nextApproval = $booking->approvalFlows()
                ->where('level', $nextLevel)
                ->first();

            if ($nextApproval) {
                // Move to next level
                $booking->update([
                    'current_approval_level' => $nextLevel,
                    'status_id' => $this->getStatusId('Approved Level '.$currentLevel),
                ]);

                // Notify next level approver
                $this->notifyApprover($booking, $nextLevel);
            } else {
                // Final approval
                $booking->update([
                    'status_id' => $this->getStatusId('Approved'),
                ]);

                // Notify applicant
                $this->notifyApplicant($booking, 'approved');
            }

            return true;
        });
    }

    /**
     * Process rejection
     */
    public function processRejection(Booking $booking, string $approverId, string $notes): bool
    {
        return DB::transaction(function () use ($booking, $approverId, $notes) {
            $currentLevel = $booking->current_approval_level;

            // Find current approval flow
            $currentApproval = $booking->approvalFlows()
                ->where('approver_id', $approverId)
                ->where('level', $currentLevel)
                ->where('status', ApprovalStatus::PENDING)
                ->first();

            if (! $currentApproval) {
                return false;
            }

            // Reject current level
            $currentApproval->reject($notes);

            // Update booking status to rejected
            $booking->update([
                'status_id' => $this->getStatusId('Ditolak'),
            ]);

            // Notify applicant
            $this->notifyApplicant($booking, 'rejected', $notes);

            return true;
        });
    }

    /**
     * Check if user can approve current booking
     */
    public function canApprove(Booking $booking, string $userId): bool
    {
        $currentLevel = $booking->current_approval_level;

        $userApproval = $booking->approvalFlows()
            ->where('approver_id', $userId)
            ->where('level', $currentLevel)
            ->where('status', ApprovalStatus::PENDING)
            ->exists();

        return $userApproval;
    }

    /**
     * Get pending approvals for user
     */
    public function getPendingApprovalsForUser(string $userId)
    {
        return Booking::whereHas('approvalFlows', function ($query) use ($userId) {
            $query->where('approver_id', $userId)
                ->where('status', ApprovalStatus::PENDING);
        })->with(['vehicle', 'applicant', 'status'])->get();
    }

    /**
     * Reset approval workflow (for editing)
     */
    public function resetWorkflow(Booking $booking, array $newApprovers): void
    {
        DB::transaction(function () use ($booking, $newApprovers) {
            // Delete existing approval flows
            $booking->approvalFlows()->delete();

            // Create new approval flows
            foreach ($newApprovers as $approver) {
                ApprovalFlow::create([
                    'booking_id' => $booking->id,
                    'approver_id' => $approver['approver_id'],
                    'level' => $approver['level'],
                    'status' => ApprovalStatus::PENDING,
                ]);
            }

            // Reset to level 1
            $booking->update([
                'current_approval_level' => 1,
                'status_id' => $this->getStatusId('Menunggu Persetujuan'),
            ]);

            // Notify first level approver
            $this->notifyApprover($booking, 1);
        });
    }

    /**
     * Get booking status ID by name
     */
    private function getStatusId(string $statusName): ?string
    {
        return BookingStatus::where('name', $statusName)->first()?->id;
    }

    /**
     * Notify approver for specific level
     */
    private function notifyApprover(Booking $booking, int $level): void
    {
        $approver = $booking->approvalFlows()
            ->where('level', $level)
            ->first()?->approver;

        if ($approver) {
            $approver->notify(
                new BookingApprovalNotification($booking, 'new_approval')
            );
        }
    }

    /**
     * Notify applicant about approval result
     */
    private function notifyApplicant(Booking $booking, string $result, ?string $notes = null): void
    {
        if ($booking->applicant) {
            $type = $result === 'approved' ? 'approved' : 'rejected';
            $booking->applicant->notify(
                new BookingApprovalNotification($booking, $type, $notes)
            );
        }
    }
}
