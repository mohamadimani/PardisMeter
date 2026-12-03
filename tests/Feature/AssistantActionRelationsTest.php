<?php

namespace Tests\Feature;

use App\Filament\Pages\AssistantChat;
use App\Models\Client;
use App\Models\WorkProject;
use App\Models\WorkTask;
use Illuminate\Foundation\Testing\RefreshDatabase;
use ReflectionClass;
use Tests\TestCase;

class AssistantActionRelationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_project_client_is_inferred_when_only_project_is_selected(): void
    {
        $client = Client::query()->create(['name' => 'مشتری آزمایشی']);
        $project = WorkProject::query()->create([
            'client_id' => $client->id,
            'title' => 'پروژه آزمایشی',
        ]);

        [$payload, $error] = $this->normalize([
            'title' => 'پیگیری پروژه',
            'work_project_id' => $project->id,
        ], 'task');

        $this->assertNull($error);
        $this->assertSame($client->id, $payload['client_id']);
    }

    public function test_project_and_client_must_belong_together(): void
    {
        $firstClient = Client::query()->create(['name' => 'مشتری اول']);
        $secondClient = Client::query()->create(['name' => 'مشتری دوم']);
        $project = WorkProject::query()->create([
            'client_id' => $firstClient->id,
            'title' => 'پروژه اول',
        ]);

        [$payload, $error] = $this->normalize([
            'title' => 'پیگیری پروژه',
            'client_id' => $secondClient->id,
            'work_project_id' => $project->id,
        ], 'task');

        $this->assertNotNull($error);
        $this->assertSame($secondClient->id, $payload['client_id']);
    }

    public function test_reminder_inherits_links_from_related_task(): void
    {
        $client = Client::query()->create(['name' => 'مشتری آزمایشی']);
        $project = WorkProject::query()->create([
            'client_id' => $client->id,
            'title' => 'پروژه آزمایشی',
        ]);
        $task = WorkTask::query()->create([
            'work_project_id' => $project->id,
            'title' => 'تماس با مشتری',
        ]);

        [$payload, $error] = $this->normalize([
            'title' => 'یادآوری تماس',
            'work_task_id' => $task->id,
        ], 'reminder');

        $this->assertNull($error);
        $this->assertSame($client->id, $payload['client_id']);
        $this->assertSame($project->id, $payload['work_project_id']);
    }

    public function test_reminder_rejects_a_client_that_conflicts_with_related_task(): void
    {
        $firstClient = Client::query()->create(['name' => 'مشتری اول']);
        $secondClient = Client::query()->create(['name' => 'مشتری دوم']);
        $task = WorkTask::query()->create([
            'client_id' => $firstClient->id,
            'title' => 'تماس با مشتری',
        ]);

        [$payload, $error] = $this->normalize([
            'title' => 'یادآوری تماس',
            'client_id' => $secondClient->id,
            'work_task_id' => $task->id,
        ], 'reminder');

        $this->assertNotNull($error);
    }

    public function test_transaction_preview_does_not_require_reminder_fields(): void
    {
        $reflection = new ReflectionClass(AssistantChat::class);
        $page = $reflection->newInstanceWithoutConstructor();
        $method = $reflection->getMethod('formatActionPreview');

        $preview = $method->invoke($page, 'transaction', [
            'title' => 'دریافت مرحله اول',
            'type' => 'income',
            'amount' => 1500000,
            'transaction_date' => '2026-11-11',
            'status' => 'paid',
        ]);

        $this->assertStringContainsString('1,500,000', $preview);
        $this->assertStringContainsString('دریافتی', $preview);
    }

    public function test_task_update_preview_uses_existing_task_title(): void
    {
        $task = WorkTask::query()->create(['title' => 'عنوان قبلی']);
        $reflection = new ReflectionClass(AssistantChat::class);
        $page = $reflection->newInstanceWithoutConstructor();
        $method = $reflection->getMethod('formatActionPreview');

        $preview = $method->invoke($page, 'task_update', [
            'task_id' => $task->id,
            'title' => 'عنوان جدید',
        ]);

        $this->assertStringContainsString('عنوان جدید', $preview);
        $this->assertStringContainsString((string) $task->id, $preview);
    }

    public function test_assistant_search_uses_database_records_for_current_query(): void
    {
        $client = Client::query()->create(['name' => 'مشتری بامبو وب']);

        $reflection = new ReflectionClass(AssistantChat::class);
        $page = $reflection->newInstanceWithoutConstructor();
        $method = $reflection->getMethod('searchRecords');
        $results = $method->invoke($page, 'جستجو برای بامبو');

        $this->assertTrue($results['clients']->contains('id', $client->id));
    }

    private function normalize(array $payload, string $type): array
    {
        $reflection = new ReflectionClass(AssistantChat::class);
        $page = $reflection->newInstanceWithoutConstructor();
        $method = $reflection->getMethod('normalizeActionRelations');

        return $method->invoke($page, $payload, $type);
    }
}
