<?php

namespace Tests\Feature;

use App\Filament\Resources\WorkReminderResource\Pages\CreateWorkReminder;
use App\Filament\Resources\WorkReminderResource\Pages\EditWorkReminder;
use App\Filament\Resources\WorkTaskResource\Pages\EditWorkTask;
use App\Models\User;
use App\Models\WorkReminder;
use App\Models\WorkTask;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * The reminder edit form showed the stored UTC clock (3.5h early) after saving
 * and reloading. The form must always show Tehran time and store UTC.
 */
class ReminderEditTimezoneTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['is_admin' => true, 'is_super_admin' => true]));
    }

    public function test_edit_form_shows_and_keeps_tehran_time(): void
    {
        // 12:20 Tehran = 08:50 UTC.
        $reminder = WorkReminder::create(['title' => 'تست', 'remind_at' => '2027-01-10 08:50:00']);

        $page = Livewire::test(EditWorkReminder::class, ['record' => $reminder->getKey()]);
        $this->assertSame('۱۴۰۵/۱۰/۲۰ ۱۲:۲۰', $page->get('data.remind_at'));

        // Change to 14:00 Tehran and save twice: no drift.
        $page->set('data.remind_at', '۱۴۰۵/۱۰/۲۰ ۱۴:۰۰')->call('save')->assertHasNoFormErrors();
        $this->assertSame('۱۴۰۵/۱۰/۲۰ ۱۴:۰۰', $page->get('data.remind_at'));
        $page->call('save')->assertHasNoFormErrors();
        $this->assertSame('2027-01-10 10:30:00', $reminder->fresh()->getRawOriginal('remind_at'));

        $reloaded = Livewire::test(EditWorkReminder::class, ['record' => $reminder->getKey()]);
        $this->assertSame('۱۴۰۵/۱۰/۲۰ ۱۴:۰۰', $reloaded->get('data.remind_at'));
    }

    public function test_create_form_stores_tehran_time_as_utc(): void
    {
        Livewire::test(CreateWorkReminder::class)
            ->set('data.title', 'جدید')
            ->set('data.remind_at', '۱۴۰۵/۱۰/۲۰ ۱۲:۲۰')
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame('2027-01-10 08:50:00', WorkReminder::firstOrFail()->getRawOriginal('remind_at'));
    }

    public function test_task_due_time_round_trips_in_tehran_time(): void
    {
        $task = WorkTask::create(['title' => 'T', 'status' => 'todo', 'priority' => 'normal', 'due_at' => '2027-01-10 08:50:00']);

        $page = Livewire::test(EditWorkTask::class, ['record' => $task->getKey()]);
        $this->assertSame('۱۴۰۵/۱۰/۲۰ ۱۲:۲۰', $page->get('data.due_at'));

        $page->call('save')->assertHasNoFormErrors();
        $this->assertSame('2027-01-10 08:50:00', $task->fresh()->getRawOriginal('due_at'));
        $this->assertSame('۱۴۰۵/۱۰/۲۰ ۱۲:۲۰', $page->get('data.due_at'));
    }
}
