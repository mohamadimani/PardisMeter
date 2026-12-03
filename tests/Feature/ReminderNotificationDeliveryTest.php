<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WorkReminder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReminderNotificationDeliveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_due_reminder_lands_in_the_bell_even_with_a_database_queue(): void
    {
        // The host queues to the database and runs no worker.
        config(['queue.default' => 'database']);
        $user = User::factory()->create(['is_admin' => true, 'is_super_admin' => true]);
        WorkReminder::create(['title' => 'زنگ به مشتری', 'remind_at' => now()->subMinute(), 'created_by' => $user->id]);

        $this->artisan('work-reminders:notify')->assertSuccessful();

        $this->assertSame(1, $user->notifications()->count());
        $this->assertSame('زمان یادآوری رسیده', $user->notifications()->first()->data['title']);
        $this->assertDatabaseCount('jobs', 0);
    }
}
