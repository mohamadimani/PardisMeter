<?php

namespace App\Support\Rubika;

use App\Models\ContactMessage;
use App\Models\PricingRequest;
use App\Models\QuoteRequest;
use App\Support\LocalizedDate;
use Filament\Facades\Filament;

/**
 * Builds the text of each Rubika notification.
 *
 * Identical in spirit and content to BaleMessage — same three questions
 * answered in the same order (who, what, what to do next) — kept as its own
 * class rather than shared so the two messengers can drift independently
 * (e.g. if Rubika's text formatting rules ever differ from Bale's).
 */
class RubikaMessage
{
    public static function contact(ContactMessage $message): string
    {
        $lines = [
            '📬 پیام جدید از فرم تماس',
            '',
            '👤 ' . $message->name,
        ];

        if (filled($message->phone)) {
            $lines[] = '📱 ' . $message->phone;
        }

        if (filled($message->email)) {
            $lines[] = '📧 ' . $message->email;
        }

        if (filled($message->subject)) {
            $lines[] = '📋 ' . $message->subject;
        }

        $lines[] = '';
        $lines[] = '💬 ' . self::clip($message->message, 700);

        return self::finish($lines, self::panelUrl('contact-messages', $message->id), $message->created_at, $message->sourceLabel());
    }

    public static function quote(QuoteRequest $request): string
    {
        $lines = [
            '📝 درخواست استعلام جدید',
            '',
            '👤 ' . $request->name,
            '📱 ' . $request->phone,
        ];

        if (filled($request->company)) {
            $lines[] = '🏢 ' . $request->company;
        }

        if (filled($request->product)) {
            $lines[] = '📦 ' . $request->product
                . (filled($request->quantity) ? ' — ' . $request->quantity : '');
        }

        if (filled($request->message)) {
            $lines[] = '';
            $lines[] = '💬 ' . self::clip($request->message, 500);
        }

        return self::finish($lines, self::panelUrl('quote-requests', $request->id), $request->created_at, $request->sourceLabel());
    }

    public static function pricing(PricingRequest $request): string
    {
        $modules = collect($request->selected_features ?? [])
            ->reject(fn ($row) => ! empty($row['included']));

        $lines = [
            '💰 درخواست از صفحه قیمت',
            '',
            '👤 ' . $request->name,
            '📱 ' . $request->phone,
        ];

        if (filled($request->tab_title)) {
            $lines[] = '🌐 ' . $request->tab_title;
        }

        $lines[] = '🧮 ' . number_format((int) $request->total_price) . ' تومان'
            . ' (' . $modules->count() . ' امکان)';

        if ($modules->isNotEmpty()) {
            $lines[] = '';
            foreach ($modules->take(6) as $row) {
                $lines[] = '• ' . ($row['title'] ?? '—');
            }

            if ($modules->count() > 6) {
                $lines[] = '• … و ' . ($modules->count() - 6) . ' مورد دیگر';
            }
        }

        if (filled($request->custom_features)) {
            $lines[] = '';
            $lines[] = '✳️ خارج از فهرست: ' . self::clip($request->custom_features, 300);
        }

        if (filled($request->message)) {
            $lines[] = '';
            $lines[] = '💬 ' . self::clip($request->message, 400);
        }

        return self::finish($lines, self::panelUrl('pricing-requests', $request->id), $request->created_at, $request->sourceLabel());
    }

    /** A short delivery test, sent from the settings page and the console. */
    public static function test(): string
    {
        return implode("\n", [
            '✅ اتصال روبیکا برقرار است',
            '',
            'این یک پیام آزمایشی از ' . config('app.name') . ' است.',
            'از این پس پیام‌های سایت به همین گفتگو می‌آید.',
            '',
            '🕐 ' . (LocalizedDate::toJalaliDateTime(now()) ?? now()->format('Y-m-d H:i')),
        ]);
    }

    /** Timestamp and panel link, appended to every real notification. */
    protected static function finish(array $lines, ?string $url, $createdAt, ?string $source = null): string
    {
        $lines[] = '';

        // Where the sender came from that day (App\Support\Analytics\Attribution).
        if ($source) {
            $lines[] = '📍 منبع: ' . $source;
        }
        $lines[] = '🕐 ' . (LocalizedDate::toJalaliDateTime($createdAt ?? now())
            ?? ($createdAt ?? now())->format('Y-m-d H:i'));

        if ($url) {
            $lines[] = '🔗 ' . $url;
        }

        return implode("\n", $lines);
    }

    /** A deep link into the panel record — see BaleMessage::panelUrl for why getPath(). */
    protected static function panelUrl(string $resource, int|string $id): ?string
    {
        try {
            $path = trim(Filament::getPanel('admin')->getPath(), '/');

            return url("/{$path}/{$resource}/{$id}/edit");
        } catch (\Throwable) {
            return null;
        }
    }

    protected static function clip(?string $text, int $limit): string
    {
        $text = trim((string) $text);

        return mb_strlen($text) > $limit
            ? mb_substr($text, 0, $limit) . '…'
            : $text;
    }
}
