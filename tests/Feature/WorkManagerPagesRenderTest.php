<?php

namespace Tests\Feature;

use App\Filament\Pages\AssistantChat;
use App\Filament\Pages\WorkCalendar;
use App\Filament\Pages\WorkManagerDashboard;
use App\Filament\Pages\WorkReports;
use App\Filament\Resources;
use App\Models\AssistantConversation;
use App\Models\Client;
use App\Models\User;
use App\Models\WorkProject;
use App\Models\WorkReminder;
use App\Models\WorkTask;
use App\Models\WorkTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Every work-manager page renders with real data (the redesigned views). */
class WorkManagerPagesRenderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['is_admin' => true, 'is_super_admin' => true]));

        $client = Client::create(['name' => 'شاه‌نشین', 'status' => 'active', 'phone' => '09120000000']);
        $project = WorkProject::create(['client_id' => $client->id, 'title' => 'آریا زاگرس', 'status' => 'active', 'progress' => 40, 'paid_amount' => 0, 'due_date' => now()->addDays(3)->toDateString()]);
        WorkProject::create(['title' => 'پروژه‌ی دیرکرد', 'status' => 'active', 'progress' => 10, 'paid_amount' => 0, 'due_date' => now()->subDays(3)->toDateString()]);
        // A busy day: ten tasks at once.
        foreach (range(1, 10) as $i) {
            WorkTask::create(['work_project_id' => $project->id, 'title' => "کار شماره $i", 'status' => 'todo', 'priority' => ['low', 'normal', 'high', 'urgent'][$i % 4], 'due_at' => now()->addHours($i % 3)]);
        }
        WorkTask::create(['title' => 'عقب‌افتاده', 'status' => 'todo', 'priority' => 'urgent', 'due_at' => now()->subDays(2)]);
        WorkReminder::create(['client_id' => $client->id, 'title' => 'پیگیری پیش‌پرداخت', 'remind_at' => now()->addHours(5)]);
        WorkTransaction::create(['client_id' => $client->id, 'type' => 'income', 'title' => 'پیش‌پرداخت', 'amount' => 5000000, 'transaction_date' => now()->toDateString(), 'status' => 'paid']);
        WorkTransaction::create(['type' => 'expense', 'title' => 'هاست', 'amount' => 800000, 'transaction_date' => now()->toDateString(), 'status' => 'paid']);
    }

    public function test_dashboard(): void
    {
        Livewire::test(WorkManagerDashboard::class)->assertOk()
            ->assertSee('کارهای امروز')->assertSee('عقب‌افتاده')->assertSee('آریا زاگرس')->assertSee('پیگیری پیش‌پرداخت')
            ->assertSee('4,200,000');
    }

    public function test_reports_with_presets(): void
    {
        Livewire::test(WorkReports::class)->assertOk()->assertSee('5,000,000')->assertSee('شاه‌نشین')
            ->call('setPreset', 'this_year')->assertOk()->assertSet('preset', 'this_year')
            ->call('setPreset', 'last_month')->assertOk()
            ->set('from', '۱۴۰۵/۰۱/۰۱')->set('to', '۱۴۰۵/۱۲/۲۹')->call('applyFilters')->assertHasNoErrors()
            ->set('from', 'abc')->call('applyFilters')->assertHasErrors('from');
    }

    public function test_calendar_folds_a_busy_day(): void
    {
        Livewire::test(WorkCalendar::class)->assertOk()->assertSee('مورد دیگر')->assertSee('کار شماره')
            ->call('nextMonth')->assertOk()->call('thisMonth')->assertOk();
    }

    public function test_chat_empty_and_with_messages(): void
    {
        Livewire::test(AssistantChat::class)->assertOk()->assertSee('از کجا شروع کنیم');

        $conversation = AssistantConversation::create(['user_id' => auth()->id(), 'title' => 'x']);
        $conversation->messages()->create(['role' => 'user', 'content' => 'سلام']);
        $conversation->messages()->create(['role' => 'assistant', 'content' => "پیشنهاد ثبت وظیفه را آماده کردم:\n\nعنوان: تست\n\nآیا این اطلاعات را تأیید می‌کنی؟",
            'metadata' => ['pending_action' => ['type' => 'task', 'status' => 'pending', 'payload' => ['title' => 'تست', 'priority' => 'normal']]]]);

        Livewire::test(AssistantChat::class)->set('conversationId', $conversation->id)->assertOk()
            ->assertSee('عنوان: تست')->assertSee('منتظر تأیید')->assertDontSee('آیا این اطلاعات را تأیید می‌کنی؟');
    }

    public function test_resource_lists(): void
    {
        foreach ([Resources\ClientResource::class, Resources\WorkProjectResource::class, Resources\WorkTaskResource::class,
            Resources\WorkReminderResource::class, Resources\WorkTransactionResource::class] as $resource) {
            $this->get($resource::getUrl('index'))->assertOk();
            $this->get($resource::getUrl('create'))->assertOk();
        }
    }

    public function test_project_list_tabs_and_money_columns(): void
    {
        WorkProject::create(["title" => "پروژه‌ی تمام‌شده", "status" => "completed", "progress" => 100, "budget" => 20000000, "paid_amount" => 20000000]);
        WorkProject::query()->where("title", "آریا زاگرس")->update(["budget" => 30000000, "paid_amount" => 5000000]);

        \Livewire\Livewire::test(Resources\WorkProjectResource\Pages\ListWorkProjects::class)
            ->assertSet("activeTab", "all")->assertSee("پروژه‌ی تمام‌شده")
            ->set("activeTab", "open")
            ->assertSee("آریا زاگرس")->assertDontSee("پروژه‌ی تمام‌شده")
            ->assertSee("مانده")->assertSee("مبلغ قرارداد")
            ->set("activeTab", "completed")
            ->assertSee("پروژه‌ی تمام‌شده")->assertDontSee("آریا زاگرس");
    }
}
