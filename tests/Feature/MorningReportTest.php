<?php

namespace Tests\Feature;

use App\Filament\Pages\MorningReport;
use App\Models\Client;
use App\Models\DailyReport;
use App\Models\User;
use App\Models\WorkProject;
use App\Models\WorkReminder;
use App\Models\WorkTask;
use App\Models\WorkTransaction;
use App\Support\ExecutiveReport\MorningReportService;
use App\Support\ExecutiveReport\ReportPeriod;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * The morning report's numbers, against the scenarios in the brief (§8).
 * "Now" is Thursday 1405/08/21 10:00 Tehran = 2026-11-12 06:30 UTC; the
 * Iranian week is Sat 2026-11-07 … Fri 2026-11-13.
 */
class MorningReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-11-12 10:00', 'Asia/Tehran'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    protected function build(): array
    {
        return app(MorningReportService::class)->build(new ReportPeriod());
    }

    protected function tehran(string $at): Carbon
    {
        return Carbon::parse($at, 'Asia/Tehran')->utc();
    }

    // 1
    public function test_no_tasks_today_gives_zeros_not_inventions(): void
    {
        $r = $this->build();
        $this->assertSame(0, $r['tasks']['counts']['today_total']);
        $this->assertSame([], $r['tasks']['today']);
        $this->assertSame([], $r['priorities']['items']);
        $this->assertContains('هنوز هیچ وظیفه‌ای ثبت نشده است.', $r['data_gaps']);
    }

    // 2 + counts
    public function test_overdue_and_today_tasks_are_counted_in_tehran_days(): void
    {
        WorkTask::create(['title' => 'دیروز', 'status' => 'todo', 'priority' => 'urgent', 'due_at' => $this->tehran('2026-11-11 15:00')]);
        WorkTask::create(['title' => 'امروز صبح', 'status' => 'doing', 'priority' => 'high', 'due_at' => $this->tehran('2026-11-12 09:00')]);
        WorkTask::create(['title' => 'امروز شب', 'status' => 'todo', 'priority' => 'normal', 'due_at' => $this->tehran('2026-11-12 23:30')]);
        // 01:00 Tehran tomorrow is still "today" in UTC — must not count.
        WorkTask::create(['title' => 'فردا بامداد', 'status' => 'todo', 'priority' => 'normal', 'due_at' => $this->tehran('2026-11-13 01:00')]);
        WorkTask::create(['title' => 'تمام‌شده امروز', 'status' => 'done', 'priority' => 'normal', 'due_at' => $this->tehran('2026-11-10 10:00'), 'completed_at' => $this->tehran('2026-11-12 08:00')]);

        $c = $this->build()['tasks']['counts'];
        $this->assertSame(2, $c['today_total']);
        $this->assertSame(1, $c['today_doing']);
        $this->assertSame(1, $c['today_todo']);
        $this->assertSame(1, $c['today_done']);
        $this->assertSame(1, $c['overdue']);
        $this->assertSame(2, $c['high_priority_open']);

        $priorities = $this->build()['priorities']['items'];
        $this->assertSame('دیروز', $priorities[0]['title']); // overdue urgent first
    }

    // 3 + 4
    public function test_delayed_projects_are_flagged_and_completed_ones_are_not(): void
    {
        WorkProject::create(['title' => 'تأخیری', 'status' => 'active', 'progress' => 30, 'paid_amount' => 0, 'due_date' => '2026-11-05']);
        WorkProject::create(['title' => 'تمام‌شده', 'status' => 'completed', 'progress' => 100, 'paid_amount' => 0, 'due_date' => '2026-11-01']);
        WorkProject::create(['title' => 'نزدیک', 'status' => 'active', 'progress' => 0, 'paid_amount' => 0, 'due_date' => '2026-11-14']);
        WorkProject::create(['title' => 'بی‌موعد', 'status' => 'planning', 'progress' => 0, 'paid_amount' => 0]);

        $r = $this->build()['projects'];
        $byTitle = collect($r['projects'])->keyBy('title');
        $this->assertFalse($byTitle->has('تمام‌شده'));
        $this->assertTrue($byTitle['تأخیری']['delayed']);
        $this->assertSame(-7, $byTitle['تأخیری']['due_in_days']);
        $this->assertTrue($byTitle['نزدیک']['due_soon']);
        $this->assertNull($byTitle['نزدیک']['progress']); // 0% and no tasks: unknown, not "0%"
        $this->assertSame(1, $r['counts']['delayed']);
        $this->assertSame(1, $r['counts']['without_due_date']);
    }

    // 5 + 6
    public function test_week_money_matches_the_database_and_income_expense_are_separate(): void
    {
        $t = fn ($type, $status, $amount, $date) => WorkTransaction::create(['type' => $type, 'status' => $status, 'title' => 'x', 'amount' => $amount, 'transaction_date' => $date]);
        $t('income', 'paid', 5000000, '2026-11-12');    // today
        $t('income', 'paid', 2000000, '2026-11-07');    // Saturday, this week
        $t('income', 'paid', 9000000, '2026-11-06');    // last Friday: not this week
        $t('expense', 'paid', 800000, '2026-11-10');
        $t('income', 'pending', 3000000, '2026-11-01'); // overdue receivable
        $t('income', 'pending', 4000000, '2026-11-15'); // upcoming receivable
        $t('expense', 'pending', 600000, '2026-11-09');  // overdue payable

        $f = $this->build()['finance'];
        $this->assertSame(5000000, $f['today']['income']);
        $this->assertSame(0, $f['today']['expense']);
        $this->assertSame(7000000, $f['week']['income']);
        $this->assertSame(800000, $f['week']['expense']);
        $this->assertSame(7000000, $f['receivable']['total']);
        $this->assertSame(3000000, $f['receivable']['overdue_total']);
        $this->assertCount(1, $f['receivable']['upcoming']);
        $this->assertSame(600000, $f['payable']['overdue_total']);
    }

    public function test_contract_balances_come_from_paid_income(): void
    {
        $p = WorkProject::create(['title' => 'کیدلی', 'status' => 'active', 'progress' => 0, 'paid_amount' => 0, 'budget' => 20000000]);
        WorkTransaction::create(['work_project_id' => $p->id, 'type' => 'income', 'status' => 'paid', 'title' => 'پیش', 'amount' => 5000000, 'transaction_date' => '2026-11-01']);

        $f = $this->build()['finance'];
        $this->assertSame(15000000, $f['contracts_with_balance']['total']);
    }

    // 7
    public function test_done_reminders_are_separate_from_open_ones(): void
    {
        WorkReminder::create(['title' => 'امروز باز', 'remind_at' => $this->tehran('2026-11-12 16:00')]);
        WorkReminder::create(['title' => 'امروز انجام‌شده', 'remind_at' => $this->tehran('2026-11-12 08:00'), 'completed_at' => now()]);
        WorkReminder::create(['title' => 'جامانده', 'remind_at' => $this->tehran('2026-11-10 10:00')]);
        WorkReminder::create(['title' => 'قدیمی انجام‌شده', 'remind_at' => $this->tehran('2026-11-09 10:00'), 'completed_at' => now()]);

        $c = $this->build()['reminders']['counts'];
        $this->assertSame([2, 1, 1, 1], [$c['today'], $c['today_open'], $c['today_done'], $c['missed']]);
    }

    // 8
    public function test_clients_are_listed_only_for_a_concrete_reason(): void
    {
        $owes = Client::create(['name' => 'بدهکار', 'status' => 'active']);
        Client::create(['name' => 'قدیمی بی‌کار', 'status' => 'lead']);
        WorkTransaction::create(['client_id' => $owes->id, 'type' => 'income', 'status' => 'pending', 'title' => 'قسط', 'amount' => 3000000, 'transaction_date' => '2026-11-01']);

        $c = $this->build()['customers'];
        $this->assertSame(['بدهکار'], array_column($c['clients'], 'name'));
        $this->assertTrue($c['clients'][0]['today']);
        $this->assertNull($c['clients'][0]['last_contact']); // not tracked yet: never guessed
    }

    // 9 + 10
    public function test_one_report_per_tehran_day_even_when_opened_many_times(): void
    {
        $service = app(MorningReportService::class);
        $a = $service->forToday();
        $b = $service->forToday();
        $this->assertSame($a->id, $b->id);
        $this->assertSame('2026-11-12', $a->report_date->toDateString());

        // 23:00 Tehran is still the same day; 01:00 the next day is a new report.
        $c = $service->forToday(null, false, Carbon::parse('2026-11-12 23:00', 'Asia/Tehran'));
        $d = $service->forToday(null, false, Carbon::parse('2026-11-13 01:00', 'Asia/Tehran'));
        $this->assertSame($a->id, $c->id);
        $this->assertNotSame($a->id, $d->id);
        $this->assertSame(2, DailyReport::count());

        // Refresh rebuilds the same row.
        WorkTask::create(['title' => 'جدید', 'status' => 'todo', 'priority' => 'normal', 'due_at' => $this->tehran('2026-11-12 18:00')]);
        $e = $service->forToday(null, true);
        $this->assertSame($a->id, $e->id);
        $this->assertSame(1, $e->data['tasks']['counts']['today_total']);
    }

    public function test_scheduled_command_builds_the_report(): void
    {
        $this->artisan('morning-report:generate')->assertSuccessful();
        $this->artisan('morning-report:generate')->assertSuccessful();
        $this->assertSame(1, DailyReport::count());
    }

    // 11
    public function test_only_super_admin_sees_the_page(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true, 'is_super_admin' => false]));
        $this->get(MorningReport::getUrl())->assertForbidden();
    }

    // 12 (phase 1 has no AI call; the page must work without any API key)
    public function test_page_renders_with_data_and_without_ai(): void
    {
        config(['services.openai.key' => null]);
        $this->actingAs(User::factory()->create(['is_admin' => true, 'is_super_admin' => true]));
        $client = Client::create(['name' => 'شاه‌نشین', 'status' => 'active']);
        $project = WorkProject::create(['client_id' => $client->id, 'title' => 'آریا زاگرس', 'status' => 'active', 'progress' => 40, 'paid_amount' => 0, 'budget' => 30000000, 'due_date' => '2026-11-10']);
        WorkTask::create(['work_project_id' => $project->id, 'title' => 'طراحی صفحه اصلی', 'status' => 'todo', 'priority' => 'high', 'due_at' => $this->tehran('2026-11-12 14:00')]);
        WorkReminder::create(['client_id' => $client->id, 'title' => 'تماس با شاه‌نشین', 'remind_at' => $this->tehran('2026-11-12 14:10')]);
        WorkTransaction::create(['client_id' => $client->id, 'work_project_id' => $project->id, 'type' => 'income', 'status' => 'pending', 'title' => 'قسط دوم', 'amount' => 10000000, 'transaction_date' => '2026-11-11']);

        Livewire::test(MorningReport::class)->assertOk()
            ->assertSee('صبح بخیر')->assertSee('آریا زاگرس')->assertSee('طراحی صفحه اصلی')
            ->assertSee('قسط دوم')->assertSee('شاه‌نشین')->assertSee('تداخل زمانی')
            ->call('refreshReport')->assertOk()->assertNotified();
        $this->assertSame(1, DailyReport::count());
    }
}
