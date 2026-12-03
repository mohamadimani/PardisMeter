<?php

namespace App\Support\ExecutiveReport;

use App\Models\DailyReport;
use App\Support\Ai\AiClient;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * «پیشنهاد مدیر هوشمند»: the AI reads the finished snapshot and writes the
 * manager's note — what matters today, in what order, and why.
 *
 * The model only ever sees the numbers MorningReportService already computed
 * (never the database, never SQL), is told to use nothing else, and its
 * output is stored as text. It cannot change any data.
 *
 * ai_status: pending (to run) | ok | failed (ai_error in the snapshot) |
 * skipped (no API key). When it fails, the statistics still show.
 */
class AIExecutiveAnalysisService
{
    public function analyse(DailyReport $report): DailyReport
    {
        if (! AiClient::configured()) {
            $report->forceFill(['ai_status' => 'skipped'])->save();

            return $report;
        }

        // The scheduler and an open page must not both pay for the same call.
        $lock = Cache::lock('morning-ai:' . $report->report_date->toDateString(), 120);
        if (! $lock->get()) {
            return $report->fresh() ?? $report;
        }

        try {
            $response = AiClient::chat([
                'messages' => [
                    ['role' => 'system', 'content' => $this->instructions()],
                    ['role' => 'user', 'content' => json_encode($this->context($report->data), JSON_UNESCAPED_UNICODE)],
                ],
                'temperature' => 0.3,
                'max_tokens' => 1100,
            ], 90);

            $text = trim((string) data_get($response, 'choices.0.message.content'));
            if ($text === '') {
                throw new \RuntimeException('پاسخ خالی از سرویس هوش مصنوعی دریافت شد.');
            }

            $data = $report->data;
            unset($data['ai_error']);
            $data['ai'] = ['model' => AiClient::model(), 'at' => now()->toIso8601String()];
            $report->forceFill(['ai_analysis' => $text, 'ai_status' => 'ok', 'data' => $data])->save();
        } catch (Throwable $exception) {
            report($exception);
            $data = $report->data;
            $data['ai_error'] = AiClient::describeFailure($exception);
            $report->forceFill(['ai_status' => 'failed', 'data' => $data])->save();
        } finally {
            $lock->release();
        }

        return $report;
    }

    protected function instructions(): string
    {
        return implode("\n", [
            'تو مدیر اجرایی و مشاور شخصی صاحب کسب‌وکار «بامبو وب» (یک تیم کوچک طراحی سایت) هستی.',
            'داده‌ی زیر گزارش امروز است که برنامه از دیتابیس حساب کرده. فقط بر اساس همین داده نظر بده.',
            'قوانین:',
            '- هیچ عدد، مبلغ، نام یا موردی را که در داده نیست نساز. مبلغ‌ها را همان‌طور که هست با «تومان» و جداکننده‌ی سه‌رقمی بنویس و خودت جمع نزن.',
            '- اگر داده برای قضاوتی کافی نیست (data_gaps یا مقدار null)، صریح بگو.',
            '- پیشنهادِ ثبت، حذف یا تغییر خودکار نده؛ فقط بگو چه کاری انجام بدهد.',
            '- لحن: فارسی، صمیمی، کوتاه و کاربردی، خطاب به «تو». بدون مقدمه‌ی طولانی.',
            'قالب پاسخ دقیقاً این بخش‌ها (بخشی که موردی ندارد را حذف کن):',
            'خلاصه: دو سه جمله با مهم‌ترین اعداد امروز.',
            'مهم‌ترین مسائل امروز: حداکثر ۴ مورد، هر کدام یک خط با دلیل.',
            'ترتیب پیشنهادی کارهای امروز: فهرست شماره‌دار ۳ تا ۶ کار از میان priorities و today_tasks، هر کدام با «چرا» در یک جمله. اول موارد مالی و تعهدات دارای موعد.',
            'می‌شود به بعد موکول کرد: فقط اگر موردی با اولویت پایین و بدون موعد نزدیک هست.',
            'تداخل‌ها و هشدارها: تداخل‌های زمانی (conflicts) و اطلاعات ناقص.',
            'اگر امروز کار مهمی نیست، همین را کوتاه بگو و یک کار مفید برای رشد کسب‌وکار پیشنهاد بده که به داده‌ها مربوط باشد.',
        ]);
    }

    /** A compact copy of the snapshot: only what the analysis needs. */
    public function context(array $r): array
    {
        $pick = fn (array $rows, array $keys, int $limit) => array_map(
            fn ($row) => array_intersect_key($row, array_flip($keys)),
            array_slice($rows, 0, $limit),
        );
        $f = $r['finance'];

        return [
            'date' => $r['meta']['date_jalali'],
            'week' => $r['meta']['week_jalali'],
            'today_counts' => $r['tasks']['counts'] + ['reminders' => $r['reminders']['counts']],
            'priorities' => $pick($r['priorities']['items'], ['type', 'title', 'reason', 'time'], 12),
            'conflicts' => $r['priorities']['conflicts'],
            'today_tasks' => $pick($r['tasks']['today'], ['title', 'time', 'priority_label', 'project', 'client', 'status'], 12),
            'overdue_tasks' => $pick($r['tasks']['overdue'], ['title', 'days_late', 'priority_label', 'project'], 10),
            'projects' => [
                'counts' => $r['projects']['counts'],
                'needing_attention' => $pick(
                    array_values(array_filter($r['projects']['projects'], fn ($p) => $p['needs_attention'])),
                    ['title', 'client', 'status_label', 'due', 'due_in_days', 'progress', 'tasks_open', 'remaining', 'reasons'], 10,
                ),
            ],
            'finance_toman' => [
                'today' => $f['today'],
                'this_week' => array_intersect_key($f['week'], array_flip(['income', 'expense'])),
                'receivable_total' => $f['receivable']['total'],
                'owed_by_clients_total' => $f['owed_by_clients']['total'] ?? null,
                'receivable_overdue' => $pick($f['receivable']['overdue'], ['title', 'amount', 'client', 'project', 'days'], 8),
                'receivable_upcoming' => $pick($f['receivable']['upcoming'], ['title', 'amount', 'client', 'date', 'days'], 8),
                'payable_overdue' => $pick($f['payable']['overdue'], ['title', 'amount', 'date'], 8),
                'payable_upcoming' => $pick($f['payable']['upcoming'], ['title', 'amount', 'date'], 8),
                'contracts_balance_total' => $f['contracts_with_balance']['total'],
                'contracts_with_balance' => $pick($f['contracts_with_balance']['items'], ['title', 'client', 'remaining'], 5),
            ],
            'customers_to_follow_up' => $pick($r['customers']['clients'], ['name', 'projects', 'reasons', 'next_action', 'today'], 8),
            'reminders' => [
                'missed' => $pick($r['reminders']['missed'], ['title', 'at', 'client'], 8),
                'today_open' => $pick(array_values(array_filter($r['reminders']['today'], fn ($x) => ! $x['done'])), ['title', 'time', 'client'], 8),
            ],
            'data_gaps' => $r['data_gaps'],
        ];
    }
}
