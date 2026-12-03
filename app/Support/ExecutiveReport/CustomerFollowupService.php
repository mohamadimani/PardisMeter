<?php

namespace App\Support\ExecutiveReport;

use App\Models\Client;
use Illuminate\Support\Carbon;

/**
 * Section «مشتریان نیازمند پیگیری».
 *
 * A client is listed only for a concrete, stated reason:
 *  - money: an overdue or upcoming payment (from the finance section)
 *  - projects: a delayed or due-soon project
 *  - reminders: a missed or today's reminder about them
 *  - follow-up tracking (phase 3, client_followups):
 *      · the follow-up date we set has come
 *      · they are waiting for our answer or action
 *      · they have an open project and nobody has talked to them for
 *        STALE_ACTIVE_DAYS days (or ever, if they are older than that)
 *      · a lead nobody has followed up for STALE_LEAD_DAYS days
 *      · we have been waiting for their answer for WAITING_CLIENT_DAYS days
 * Nobody is listed just for being old.
 */
class CustomerFollowupService
{
    public const STALE_ACTIVE_DAYS = 14;
    public const STALE_LEAD_DAYS = 7;
    public const WAITING_CLIENT_DAYS = 7;

    public function analyse(array $finance, array $projects, array $reminders, ?ReportPeriod $period = null): array
    {
        $p = $period ?? new ReportPeriod();
        $tracking = Client::followupTracking();
        $byClient = [];
        $add = function (?int $clientId, string $reason, string $action, bool $today, ?string $project = null) use (&$byClient) {
            if (! $clientId) {
                return;
            }
            $byClient[$clientId] ??= ['reasons' => [], 'actions' => [], 'projects' => [], 'today' => false];
            $byClient[$clientId]['reasons'][] = $reason;
            $byClient[$clientId]['actions'][] = $action;
            if ($project) $byClient[$clientId]['projects'][] = $project;
            $byClient[$clientId]['today'] = $byClient[$clientId]['today'] || $today;
        };

        foreach ($finance['receivable']['overdue'] as $t) {
            $add($t['client_id'], 'پرداخت معوق ' . number_format($t['amount']) . ' تومان (' . abs((int) $t['days']) . ' روز گذشته)',
                'تماس برای تعیین تکلیف پرداخت', true, $t['project']);
        }
        foreach ($finance['receivable']['upcoming'] as $t) {
            $add($t['client_id'], 'سررسید دریافت ' . number_format($t['amount']) . ' تومان ' . ($t['days'] === 0 ? 'امروز' : 'تا ' . $t['days'] . ' روز دیگر'),
                'یادآوری پرداخت به مشتری', $t['days'] === 0, $t['project']);
        }
        $openProjectClients = [];
        foreach ($projects['projects'] as $project) {
            if ($project['client_id']) $openProjectClients[$project['client_id']][] = $project['title'];
            if ($project['delayed']) {
                $add($project['client_id'], 'پروژه‌ی «' . $project['title'] . '» از موعد تحویل گذشته', 'اطلاع‌رسانی وضعیت و تعیین موعد جدید', true, $project['title']);
            } elseif ($project['due_soon']) {
                $add($project['client_id'], 'تحویل پروژه‌ی «' . $project['title'] . '» نزدیک است', 'هماهنگی تحویل و دریافت بازخورد', $project['due_in_days'] === 0, $project['title']);
            }
        }
        foreach (array_merge($reminders['missed'], array_filter($reminders['today'], fn ($r) => ! $r['done'])) as $r) {
            $add($r['client_id'], 'یادآوری: ' . $r['title'], 'انجام همین یادآوری', true);
        }

        if ($tracking) {
            $this->trackingReasons($p, $add, $openProjectClients);
        }

        if (! $byClient) {
            return ['counts' => ['total' => 0, 'today' => 0], 'clients' => [], 'last_contact_tracked' => $tracking];
        }

        $columns = ['id', 'name', 'company', 'phone'];
        if ($tracking) $columns = array_merge($columns, ['last_contacted_at', 'next_followup_at', 'waiting_on']);
        $clients = Client::query()->whereIn('id', array_keys($byClient))->get($columns)->keyBy('id');

        $rows = collect($byClient)->map(function ($info, $id) use ($clients, $tracking, $p) {
            $client = $clients[$id] ?? null;
            $last = $tracking ? $client?->last_contacted_at : null;

            return [
                'id' => $id,
                'name' => $client->name ?? '—',
                'phone' => $client->phone ?? null,
                'projects' => array_values(array_unique($info['projects'])),
                'last_contact' => $last ? ReportPeriod::date($last) : null,
                'days_since_contact' => $last ? $this->daysSince($p, $last) : null,
                'reasons' => array_values(array_unique($info['reasons'])),
                'next_action' => $info['actions'][0],
                'today' => $info['today'],
            ];
        })->sortByDesc('today')->values();

        return [
            'counts' => ['total' => $rows->count(), 'today' => $rows->where('today', true)->count()],
            'clients' => $rows->all(),
            'last_contact_tracked' => $tracking,
        ];
    }

    protected function trackingReasons(ReportPeriod $p, callable $add, array $openProjectClients): void
    {
        $clients = Client::query()->where('status', '!=', 'inactive')
            ->get(['id', 'status', 'created_at', 'last_contacted_at', 'next_followup_at', 'waiting_on']);

        foreach ($clients as $c) {
            $sinceContact = $c->last_contacted_at ? $this->daysSince($p, $c->last_contacted_at) : null;
            $age = $this->daysSince($p, $c->created_at);

            if ($c->next_followup_at && $c->next_followup_at->toDateString() <= $p->today) {
                $late = -$p->daysUntil($c->next_followup_at->toDateString());
                $add($c->id, 'موعد پیگیری برنامه‌ریزی‌شده ' . ($late === 0 ? 'امروز است' : $late . ' روز گذشته'), 'تماس طبق برنامه', true);
            }
            if ($c->waiting_on === 'us') {
                $add($c->id, 'منتظر پاسخ یا اقدام ماست' . ($sinceContact !== null ? ' (از ' . $sinceContact . ' روز پیش)' : ''), 'پاسخ یا اقدامی که منتظرش است را انجام بده', true);
            }
            if ($c->waiting_on === 'client' && $sinceContact !== null && $sinceContact >= self::WAITING_CLIENT_DAYS) {
                $add($c->id, $sinceContact . ' روز است منتظر پاسخ مشتری هستیم', 'یک پیام پیگیری کوتاه بفرست', false);
            }
            if (isset($openProjectClients[$c->id]) && ! $c->next_followup_at) {
                if ($sinceContact !== null && $sinceContact >= self::STALE_ACTIVE_DAYS) {
                    $add($c->id, 'پروژه‌ی فعال دارد و ' . $sinceContact . ' روز است تماسی ثبت نشده', 'یک گزارش وضعیت کوتاه برایش بفرست', false, $openProjectClients[$c->id][0]);
                } elseif ($sinceContact === null && $age >= self::STALE_ACTIVE_DAYS) {
                    $add($c->id, 'پروژه‌ی فعال دارد و هیچ پیگیری‌ای برایش ثبت نشده', 'یک گزارش وضعیت کوتاه برایش بفرست و پیگیری را ثبت کن', false, $openProjectClients[$c->id][0]);
                }
            }
            if ($c->status === 'lead' && ! $c->next_followup_at) {
                $quiet = $sinceContact ?? $age;
                if ($quiet >= self::STALE_LEAD_DAYS) {
                    $add($c->id, 'سرنخ ' . $quiet . ' روز بدون پیگیری مانده', 'یک پیام پیگیری بفرست یا وضعیتش را غیرفعال کن', false);
                }
            }
        }
    }

    protected function daysSince(ReportPeriod $p, Carbon $instant): int
    {
        return max(0, -$p->daysUntil($instant->copy()->setTimezone($p->now->timezone)->toDateString()));
    }
}
