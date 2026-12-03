<?php

namespace App\Support\ExecutiveReport;

/**
 * Section «اولویت‌های امروز»: one ranked list built from the other sections
 * with fixed, explainable rules (no AI): overdue money and overdue urgent work
 * first, then today's fixed-time commitments, then the rest.
 *
 * Also lists clashes: two timed items today less than 30 minutes apart.
 */
class DailyPriorityService
{
    public function rank(array $tasks, array $projects, array $finance, array $reminders): array
    {
        $items = [];
        $push = function (int $score, string $type, int $id, string $title, string $reason, ?string $time = null) use (&$items) {
            $items[] = compact('score', 'type', 'id', 'title', 'reason', 'time');
        };

        foreach ($finance['receivable']['overdue'] as $t) {
            $push(100, 'transaction', $t['id'], 'پیگیری دریافت: ' . $t['title'],
                number_format($t['amount']) . ' تومان' . ($t['client'] ? ' از ' . $t['client'] : '') . '، ' . abs((int) $t['days']) . ' روز از سررسید گذشته');
        }
        foreach ($tasks['overdue'] as $t) {
            $score = ['urgent' => 95, 'high' => 90][$t['priority']] ?? 70;
            $push($score, 'task', $t['id'], $t['title'], 'وظیفه‌ی عقب‌افتاده (' . $t['days_late'] . ' روز)، اولویت ' . $t['priority_label']);
        }
        foreach ($reminders['missed'] as $r) {
            $push(85, 'reminder', $r['id'], $r['title'], 'یادآوری انجام‌نشده از ' . $r['at']);
        }
        foreach ($tasks['today'] as $t) {
            $score = ['urgent' => 88, 'high' => 82, 'normal' => 60][$t['priority']] ?? 40;
            $push($score, 'task', $t['id'], $t['title'], 'موعد امروز' . ($t['time'] ? ' ساعت ' . $t['time'] : '') . '، اولویت ' . $t['priority_label'], $t['time']);
        }
        foreach ($projects['projects'] as $project) {
            if ($project['delayed']) {
                $push(80, 'project', $project['id'], 'پروژه‌ی ' . $project['title'], implode('، ', $project['reasons']));
            } elseif ($project['due_soon'] && $project['due_in_days'] <= 2) {
                $push(72, 'project', $project['id'], 'پروژه‌ی ' . $project['title'], implode('، ', $project['reasons']));
            }
        }
        foreach ($reminders['today'] as $r) {
            if (! $r['done']) {
                $push(75, 'reminder', $r['id'], $r['title'], 'یادآوری امروز ساعت ' . $r['time'], $r['time']);
            }
        }
        foreach ($finance['receivable']['upcoming'] as $t) {
            if ($t['days'] === 0) {
                $push(78, 'transaction', $t['id'], 'دریافت امروز: ' . $t['title'], number_format($t['amount']) . ' تومان' . ($t['client'] ? ' از ' . $t['client'] : ''));
            }
        }
        foreach ($finance['payable']['overdue'] as $t) {
            $push(65, 'transaction', $t['id'], 'پرداخت معوق: ' . $t['title'], number_format($t['amount']) . ' تومان، ' . abs((int) $t['days']) . ' روز از سررسید گذشته');
        }

        usort($items, fn ($a, $b) => [$b['score'], $a['time'] ?? '99'] <=> [$a['score'], $b['time'] ?? '99']);

        return [
            'items' => array_slice($items, 0, 12),
            'total' => count($items),
            'conflicts' => $this->conflicts($items),
        ];
    }

    /** Timed items today that start less than 30 minutes apart. */
    protected function conflicts(array $items): array
    {
        $timed = array_values(array_filter($items, fn ($i) => $i['time']));
        $toMinutes = function (string $hhmm) {
            $latin = strtr($hhmm, ['۰' => 0, '۱' => 1, '۲' => 2, '۳' => 3, '۴' => 4, '۵' => 5, '۶' => 6, '۷' => 7, '۸' => 8, '۹' => 9]);
            [$h, $m] = array_map('intval', explode(':', $latin) + [0, 0]);

            return $h * 60 + $m;
        };
        usort($timed, fn ($a, $b) => $toMinutes($a['time']) <=> $toMinutes($b['time']));

        $out = [];
        for ($i = 1; $i < count($timed); $i++) {
            if ($toMinutes($timed[$i]['time']) - $toMinutes($timed[$i - 1]['time']) < 30) {
                $out[] = ['a' => $timed[$i - 1]['title'], 'b' => $timed[$i]['title'], 'time' => $timed[$i - 1]['time'] . ' و ' . $timed[$i]['time']];
            }
        }

        return $out;
    }
}
