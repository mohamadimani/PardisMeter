<?php

namespace Tests\Feature;

use App\Filament\Resources\WorkProjectResource\Pages\ListWorkProjects;
use App\Filament\Resources\WorkTransactionResource\Pages\ListWorkTransactions;
use App\Models\Client;
use App\Models\User;
use App\Models\WorkProject;
use App\Models\WorkTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * "Received" on a project is the sum of its paid income transactions — it was
 * a hand-typed number (Kidly showed 0 with a payment recorded, Aria Zagros 9
 * with none).
 */
class ProjectReceivedAmountTest extends TestCase
{
    use RefreshDatabase;

    public function test_received_follows_the_transactions(): void
    {
        $kidly = WorkProject::create(['title' => 'فروشگاه کیدلی', 'status' => 'active', 'progress' => 0, 'paid_amount' => 0, 'budget' => 20000000]);
        $aria = WorkProject::create(['title' => 'آریا زاگرس', 'status' => 'active', 'progress' => 0, 'paid_amount' => 9]);

        $payment = WorkTransaction::create(['work_project_id' => $kidly->id, 'type' => 'income', 'title' => 'پیش‌پرداخت', 'amount' => 5000000, 'transaction_date' => now()->toDateString(), 'status' => 'paid']);
        WorkTransaction::create(['work_project_id' => $kidly->id, 'type' => 'income', 'title' => 'قسط دوم', 'amount' => 3000000, 'transaction_date' => now()->toDateString(), 'status' => 'pending']);
        WorkTransaction::create(['work_project_id' => $kidly->id, 'type' => 'expense', 'title' => 'هاست', 'amount' => 700000, 'transaction_date' => now()->toDateString(), 'status' => 'paid']);
        $this->assertSame(5000000, $kidly->fresh()->paid_amount); // pending income and expenses do not count

        // Moved to another project: both are recalculated.
        $payment->update(['work_project_id' => $aria->id]);
        $this->assertSame(0, $kidly->fresh()->paid_amount);
        $this->assertSame(5000000, $aria->fresh()->paid_amount);

        $payment->delete();
        $this->assertSame(0, $aria->fresh()->paid_amount);
    }

    public function test_migration_fixes_existing_hand_typed_values(): void
    {
        $aria = WorkProject::create(['title' => 'آریا زاگرس', 'status' => 'active', 'progress' => 0, 'paid_amount' => 0]);
        WorkTransaction::create(['work_project_id' => $aria->id, 'type' => 'income', 'title' => 'x', 'amount' => 4000000, 'transaction_date' => now()->toDateString(), 'status' => 'paid']);
        WorkProject::query()->whereKey($aria->id)->update(['paid_amount' => 9]); // a stale hand-typed value

        (require base_path('database/migrations/2026_11_12_000001_sync_work_project_paid_amounts.php'))->up();

        $this->assertSame(4000000, $aria->fresh()->paid_amount);
    }

    public function test_lists_show_project_and_received(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true, 'is_super_admin' => true]));
        $client = Client::create(['name' => 'مهدی عبداللهی', 'status' => 'active']);
        $kidly = WorkProject::create(['client_id' => $client->id, 'title' => 'فروشگاه کیدلی', 'status' => 'active', 'progress' => 0, 'paid_amount' => 0, 'budget' => 20000000]);
        WorkTransaction::create(['client_id' => $client->id, 'work_project_id' => $kidly->id, 'type' => 'income', 'title' => 'پیش‌پرداخت', 'amount' => 5000000, 'transaction_date' => now()->toDateString(), 'status' => 'paid']);

        Livewire::test(ListWorkProjects::class)->assertSee('5,000,000 تومان')->assertSee('مانده');
        Livewire::test(ListWorkTransactions::class)->assertSee('بابت پروژه')->assertSee('فروشگاه کیدلی');
    }
}
