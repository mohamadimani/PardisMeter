<?php

namespace Tests\Feature;

use App\Filament\Resources\WorkProjectResource\Pages\ListWorkProjects;
use App\Models\Client;
use App\Models\User;
use App\Models\WorkProject;
use App\Models\WorkTransaction;
use App\Support\Receivables;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** «ثبت پرداخت» in the project row menu and «تسویه‌ی کامل» for old projects. */
class ProjectPaymentActionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['is_admin' => true, 'is_super_admin' => true]));
    }

    public function test_payment_from_the_row_menu_reduces_the_balance(): void
    {
        $client = Client::create(['name' => 'مهدی عبداللهی', 'status' => 'active']);
        $project = WorkProject::create(['client_id' => $client->id, 'title' => 'فروشگاه کیدلی', 'status' => 'active', 'progress' => 0, 'paid_amount' => 0, 'budget' => 10000000]);

        Livewire::test(ListWorkProjects::class)
            ->mountTableAction('payment', $project)
            ->assertTableActionDataSet(['amount' => 10000000, 'status' => 'paid'])
            ->setTableActionData(['amount' => '4,000,000', 'transaction_date' => '۱۴۰۵/۰۸/۲۰'])
            ->callMountedTableAction()
            ->assertHasNoTableActionErrors();

        $t = WorkTransaction::firstOrFail();
        $this->assertSame([4000000, 'income', 'paid', $project->id, $client->id], [$t->amount, $t->type, $t->status, $t->work_project_id, $t->client_id]);
        $this->assertSame('2026-11-11', $t->transaction_date->toDateString());
        $this->assertSame(4000000, $project->fresh()->paid_amount);
        $this->assertSame(6000000, Receivables::total());
    }

    public function test_bulk_settle_clears_old_projects(): void
    {
        $old = WorkProject::create(['title' => 'قدیمی', 'status' => 'completed', 'progress' => 100, 'paid_amount' => 0, 'budget' => 8000000, 'due_date' => '2026-08-01']);
        $half = WorkProject::create(['title' => 'نصفه', 'status' => 'completed', 'progress' => 100, 'paid_amount' => 0, 'budget' => 6000000, 'due_date' => '2026-07-10']);
        WorkTransaction::create(['work_project_id' => $half->id, 'type' => 'income', 'status' => 'paid', 'title' => 'پیش', 'amount' => 2000000, 'transaction_date' => '2026-06-01']);
        $noBudget = WorkProject::create(['title' => 'بی‌قرارداد', 'status' => 'completed', 'progress' => 100, 'paid_amount' => 0]);

        Livewire::test(ListWorkProjects::class)->callTableBulkAction('settle', [$old, $half, $noBudget], data: ['transaction_date' => null]);

        $this->assertSame(0, Receivables::total());
        $this->assertSame('2026-08-01', WorkTransaction::where('work_project_id', $old->id)->firstOrFail()->transaction_date->toDateString()); // dated on delivery
        $this->assertSame(4000000, WorkTransaction::where('work_project_id', $half->id)->where('title', 'like', 'تسویه%')->firstOrFail()->amount);
        $this->assertSame(0, WorkTransaction::where('work_project_id', $noBudget->id)->count());
    }

    public function test_complete_from_the_row_menu(): void
    {
        $project = WorkProject::create(['title' => 'آریا زاگرس', 'status' => 'active', 'progress' => 100, 'paid_amount' => 0]);

        Livewire::test(ListWorkProjects::class)->callTableAction('complete', $project)->assertHasNoTableActionErrors();

        $project->refresh();
        $this->assertSame(['completed', 100], [$project->status, $project->progress]);
        $this->assertNotNull($project->completed_at);
        Livewire::test(ListWorkProjects::class)->assertTableActionHidden('complete', $project);
    }
}
