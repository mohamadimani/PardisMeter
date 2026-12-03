<?php

namespace App\Support\Bale;

use App\Models\ContactMessage;
use App\Models\PricingRequest;
use App\Models\QuoteRequest;
use App\Support\LocalizedDate;
use Filament\Facades\Filament;

/**
 * Builds the text of each notification.
 *
 * Plain text rather than Telegram-style HTML on purpose: every one of these
 * messages embeds something a stranger typed into a form, and a single stray
 * angle bracket in a visitor's name would make Bale reject the whole send.
 *
 * Each message answers the same three questions in the same order — who, what,
 * and what to do next — so the shape is recognisable at a glance on a phone.
 */
class BaleMessage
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

    public static function festival(\App\Models\FestivalOrder $order): string
    {
        $title = match ($order->status) {
            'paid' => '🎉 سفارش جشنواره — پرداخت شد',
            'request' => '🎉 سفارش جشنواره — ثبت بدون پرداخت (درگاه تنظیم نشده)',
            default => '🎉 سفارش جشنواره',
        };

        $lines = [
            $title,
            '',
            '🏷 ' . ($order->festival?->title ?? '') . ' — ' . $order->package_title,
            '💰 ' . number_format($order->amount) . ' تومان',
            '👤 ' . $order->name,
            '📱 ' . $order->phone,
        ];

        if (filled($order->business_name)) {
            $lines[] = '🏢 ' . $order->business_name;
        }
        if (filled($order->domain)) {
            $lines[] = '🌐 ' . $order->domain;
        }
        if (filled($order->ref_id)) {
            $lines[] = '🧾 کد رهگیری درگاه: ' . $order->ref_id;
        }
        $lines[] = '🔖 کد سفارش: ' . $order->code;

        if (filled($order->notes)) {
            $lines[] = '';
            $lines[] = '💬 ' . self::clip($order->notes, 500);
        }

        return self::finish($lines, self::panelUrl('festival-orders', $order->id), $order->paid_at ?? $order->created_at);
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

        // The modules themselves, capped: a thirty-item list turns a glanceable
        // alert into something you have to scroll, and the panel has the full one.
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
            '✅ اتصال بله برقرار است',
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

    /**
     * A deep link into the panel record.
     *
     * getPath(), not getUrl(). getUrl() resolves to wherever the panel would
     * send the *current* visitor — and these notifications are built with
     * nobody logged in (after the response, or from the console), so it
     * returned the login URL and produced /admin/login/contact-messages/1/edit.
     *
     * getPath() is the panel's static prefix and does not depend on who is
     * asking. Wrapped because the panel may not be registered at all in a
     * console context.
     */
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
