<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Collection;

/**
 * In-App Only Notification Dispatcher (Filament Database Notifications).
 * Zero external WhatsApp / SMS / Email HTTP calls.
 */
class VoltNotifier
{
    /**
     * @param  list<string>  $roles
     */
    public function notifyBranchStaff(
        ?int $branchId,
        string $title,
        ?string $body = null,
        string $level = 'info',
        array $roles = ['Super Admin', 'Owner', 'Branch Manager'],
    ): void {
        /** @var Collection<int, User> $recipients */
        $recipients = User::query()
            ->where('is_active', true)
            ->whereHas('roles', fn ($q) => $q->whereIn('name', $roles))
            ->when($branchId !== null, function ($q) use ($branchId): void {
                $q->where(fn ($sub) => $sub->where('branch_id', $branchId)->orWhereNull('branch_id'));
            })
            ->get();

        if ($recipients->isEmpty()) {
            return;
        }

        $notification = Notification::make()->title($title);

        if (filled($body)) {
            $notification->body($body);
        }

        match ($level) {
            'success' => $notification->success(),
            'warning' => $notification->warning(),
            'danger' => $notification->danger(),
            default => $notification->info(),
        };

        $databaseNotification = $notification->toDatabase();

        foreach ($recipients as $recipient) {
            // Notify synchronously here because callers (ProcessDomainAlertJob) already run on the queue
            // and Filament's DatabaseNotification implements ShouldQueue (avoiding a redundant second hop).
            $recipient->notifyNow($databaseNotification);
        }
    }
}
