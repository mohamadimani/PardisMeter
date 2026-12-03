<?php

namespace Tests\Feature;

use App\Filament\Pages\WorkReports;
use App\Filament\Resources\WorkProjectResource\Pages\CreateWorkProject;
use App\Filament\Resources\WorkReminderResource\Pages\ListWorkReminders;
use App\Filament\Resources\WorkTaskResource\Pages\ListWorkTasks;
use App\Filament\Resources\WorkTransactionResource\Pages\CreateWorkTransaction;
use App\Models\User;
use App\Models\WorkProject;
use App\Models\WorkReminder;
use App\Models\WorkTask;
use App\Models\WorkTransaction;
use App\Support\Receivables;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ListsTabsAndReceivablesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['is_admin' => true, 'is_super_admin' => true]));
    }

    public function test_owed_by_clients_counts_contract_balances_once(): void
    {
        // 10M contract, 5M paid → 5M owed. A pending 3M instalment of the same
        // contract is already inside those 5M.
        $p = WorkProject::create(['title' => 'کیدلی', 'status' => 'active', 'progress' => 0, 'paid_amount' => 0, 'budget' => 10000000]);
        WorkTransaction::create(['work_project_id' => $p->id, 'type' => 'income', 'status' => 'paid', 'title' => 'پیش', 'amount' => 5000000, 'transaction_date' => now()->toDateString()]);
        WorkTransaction::create(['work_project_id' => $p->id, 'type' => 'income', 'status' => 'pending', 'title' => 'قسط', 'amount' => 3000000, 'transaction_date' => now()->toDateString()]);
        // A pending payment with no contract behind it.
        WorkTransaction::create(['type' => 'income', 'status' => 'pending', 'title' => 'پشتیبانی', 'amount' => 1000000, 'transaction_date' => now()->toDateString()]);
        // Cancelled and fully paid projects owe nothing.
        WorkProject::create(['title' => 'لغو', 'status' => 'cancelled', 'progress' => 0, 'paid_amount' => 0, 'budget' => 50000000]);

        $this->assertSame(['total' => 6000000, 'contracts' => 5000000, 'pending_outside_contracts' => 1000000], Receivables::summary());

        Livewire::test(WorkReports::class)->assertSee('6,000,000')->assertSee('مانده‌ی قراردادها');
    }

    public function test_reminder_tabs(): void
    {
        WorkReminder::create(['title' => 'پیش رو', 'remind_at' => now()->addDay()]);
        WorkReminder::create(['title' => 'زنگ خورده', 'remind_at' => now()->subHour(), 'notified_at' => now()]);
        WorkReminder::create(['title' => 'REM-DONE', 'remind_at' => now()->subDay(), 'notified_at' => now(), 'completed_at' => now()]);

        Livewire::test(ListWorkReminders::class)
            ->assertSee('پیش رو')->assertDontSee('زنگ خورده')->assertDontSee('REM-DONE')
            ->set('activeTab', 'notified')->assertSee('زنگ خورده')->assertDontSee('پیش رو')
            ->set('activeTab', 'done')->assertSee('REM-DONE')->assertDontSee('زنگ خورده');
    }

    public function test_task_tabs(): void
    {
        foreach (['todo' => 'شروع‌نشده', 'doing' => 'در جریان', 'done' => 'تمام‌شده', 'cancelled' => 'لغوی'] as $status => $title) {
            WorkTask::create(['title' => $title, 'status' => $status, 'priority' => 'normal']);
        }

        Livewire::test(ListWorkTasks::class)
            ->assertSee('شروع‌نشده')->assertSee('در جریان')->assertDontSee('تمام‌شده')
            ->set('activeTab', 'doing')->assertSee('در جریان')->assertDontSee('شروع‌نشده')
            ->set('activeTab', 'done')->assertSee('تمام‌شده')->assertDontSee('در جریان');
    }

    public function test_create_goes_back_to_the_list(): void
    {
        Livewire::test(CreateWorkProject::class)
            ->fillForm(['title' => 'پروژه‌ی تازه', 'status' => 'active', 'progress' => 0])
            ->call('create')->assertHasNoFormErrors()
            ->assertRedirect(\App\Filament\Resources\WorkProjectResource::getUrl('index'));

        Livewire::test(CreateWorkTransaction::class)
            ->fillForm(['title' => 'x', 'type' => 'income', 'amount' => '1,000', 'status' => 'paid', 'transaction_date' => '۱۴۰۵/۰۸/۲۰'])
            ->call('create')->assertHasNoFormErrors()
            ->assertRedirect(\App\Filament\Resources\WorkTransactionResource::getUrl('index'));
    }
}
