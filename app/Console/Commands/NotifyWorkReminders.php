<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Models\WorkReminder;
use Filament\Notifications\Notification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class NotifyWorkReminders extends Command
{
    protected $signature = 'work-reminders:notify';

    protected $description = 'Send database notifications for due personal work reminders';

    public function handle(): int
    {
        $sent = 0;

        WorkReminder::query()
            ->whereNull('completed_at')
            ->whereNull('notified_at')
            ->where('remind_at', '<=', now())
            ->orderBy('id')
            ->chunkById(100, function ($reminders) use (&$sent): void {
                foreach ($reminders as $reminder) {
                    $wasSent = DB::transaction(function () use ($reminder): bool {
                        // Re-check under a row lock: overlapping scheduler runs
                        // must not deliver the same reminder twice.
                        $lockedReminder = WorkReminder::query()
                            ->whereKey($reminder->getKey())
                            ->lockForUpdate()
                            ->first();

                        if (
                            ! $lockedReminder
                            || $lockedReminder->completed_at
                            || $lockedReminder->notified_at
                            || $lockedReminder->remind_at->isFuture()
                        ) {
                            return false;
                        }

                        $recipients = $lockedReminder->created_by
                            ? User::query()->whereKey($lockedReminder->created_by)->get()
                            : User::query()->where('is_super_admin', true)->get();

                        if ($recipients->isEmpty()) {
                            return false;
                        }

                        // notifyNow, not sendToDatabase: Filament's database
                        // notification is queued, and the host runs no queue
                        // worker, so the bell stayed empty while the reminder
                        // was marked as notified.
                        foreach ($recipients as $user) {
                            $user->notifyNow(Notification::make()
                                ->title('زمان یادآوری رسیده')
                                ->body($lockedReminder->title)
                                ->icon('heroicon-o-bell-alert')
                                ->toDatabase());
                        }

                        $lockedReminder->forceFill(['notified_at' => now()])->save();

                        return true;
                    });

                    if ($wasSent) {
                        $sent++;
                    }
                }
            });

        $this->info("Sent {$sent} reminder notification(s).");

        return self::SUCCESS;
    }
}
