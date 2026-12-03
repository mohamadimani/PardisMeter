<?php

namespace App\Console\Commands;

use App\Support\ExecutiveReport\AIExecutiveAnalysisService;
use App\Support\ExecutiveReport\MorningReportService;
use Illuminate\Console\Command;

class GenerateMorningReport extends Command
{
    protected $signature = 'morning-report:generate {--force : Rebuild today\'s report even if it exists}';

    protected $description = 'Build and store today\'s morning report (Tehran date)';

    public function handle(MorningReportService $reports, AIExecutiveAnalysisService $analysis): int
    {
        if (! MorningReportService::available()) {
            $this->warn('daily_reports table is missing; run the migrations first.');

            return self::SUCCESS;
        }

        $report = $reports->forToday(null, (bool) $this->option('force'));
        if (in_array($report->ai_status, ['pending', 'failed'], true) || ($report->ai_status === 'skipped' && \App\Support\Ai\AiClient::configured())) {
            $report = $analysis->analyse($report);
            $this->info('AI analysis: ' . $report->ai_status);
        }
        $this->info('Morning report for ' . $report->report_date->toDateString() . ' is ready (generated ' . $report->generated_at . ' UTC).');

        return self::SUCCESS;
    }
}
