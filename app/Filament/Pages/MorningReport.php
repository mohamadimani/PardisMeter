<?php

namespace App\Filament\Pages;

use App\Filament\Resources\ClientResource;
use App\Filament\Resources\WorkProjectResource;
use App\Filament\Resources\WorkReminderResource;
use App\Filament\Resources\WorkTaskResource;
use App\Filament\Resources\WorkTransactionResource;
use App\Models\DailyReport;
use App\Support\AdminPermissions;
use App\Support\ExecutiveReport\MorningReportService;
use App\Support\LocalizedDate;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

/**
 * «گزارش صبحگاهی»: today's stored report (built on first visit if the 09:00
 * schedule has not run), a refresh button, and the previous days' reports.
 */
class MorningReport extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-sun';
    protected static ?string $navigationGroup = 'پیگیری و عملیات';
    protected static ?int $navigationSort = 8;
    protected static string $view = 'filament.pages.morning-report';

    /** null = today's report */
    public ?int $reportId = null;

    public static function getNavigationLabel(): string { return 'گزارش صبحگاهی'; }
    public function getTitle(): string { return 'گزارش صبحگاهی'; }
    public static function canAccess(): bool { return AdminPermissions::allows(static::class); }

    public function refreshReport(MorningReportService $reports): void
    {
        $reports->forToday(auth()->id(), force: true);
        $this->reportId = null;
        Notification::make()->title('گزارش از روی اطلاعات فعلی دوباره ساخته شد.')->success()->send();
    }

    /**
     * Runs the AI note for the report on screen. Called by the page right
     * after it renders (wire:init), so the statistics never wait for the AI.
     */
    public function runAnalysis(\App\Support\ExecutiveReport\AIExecutiveAnalysisService $analysis): void
    {
        if (! MorningReportService::available()) {
            return;
        }
        $report = $this->reportId ? DailyReport::query()->find($this->reportId) : app(MorningReportService::class)->forToday(auth()->id());
        if ($report && in_array($report->ai_status, ['pending', 'failed'], true)) {
            $analysis->analyse($report);
        }
    }

    public function showReport(?int $id): void
    {
        $this->reportId = $id ?: null;
    }

    protected function getViewData(): array
    {
        if (! MorningReportService::available()) {
            return ['missing' => true];
        }

        $reports = app(MorningReportService::class);
        $report = $this->reportId
            ? DailyReport::query()->find($this->reportId)
            : $reports->forToday(auth()->id());
        $report ??= $reports->forToday(auth()->id());

        // A report marked "no AI" (built before the key was set, or by the
        // phase-1 code) gets its analysis once the AI is configured.
        if ($report->ai_status === 'skipped' && \App\Support\Ai\AiClient::configured()) {
            $report->forceFill(['ai_status' => 'pending'])->save();
        }

        $editors = [
            'task' => WorkTaskResource::class, 'project' => WorkProjectResource::class,
            'reminder' => WorkReminderResource::class, 'transaction' => WorkTransactionResource::class,
            'client' => ClientResource::class,
        ];

        return [
            'missing' => false,
            'report' => $report,
            'r' => $report->data,
            'isToday' => $report->report_date->toDateString() === now(LocalizedDate::displayTimezone())->toDateString(),
            'generatedAt' => LocalizedDate::toJalaliDateTime($report->generated_at),
            'history' => $reports->history(),
            'url' => fn (string $type, ?int $id) => $id && isset($editors[$type]) ? $editors[$type]::getUrl('edit', ['record' => $id]) : null,
            'chatUrl' => AssistantChat::getUrl(),
        ];
    }
}
