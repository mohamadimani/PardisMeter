<?php

namespace App\Support;

use App\Models\Client;
use App\Models\FestivalOrder;
use App\Models\WorkTransaction;
use App\Support\Bale\BaleMessage;
use App\Support\Bale\BaleNotifier;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * What happens once a festival order is real (paid, or saved as a request
 * while no gateway is configured): the buyer joins the clients list, a paid
 * order becomes a paid income transaction, and the owner gets a Bale message.
 */
class FestivalOrders
{
    /** Mark paid exactly once; a repeated callback changes nothing. */
    public static function markPaid(FestivalOrder $order, string $refId, ?string $cardPan): FestivalOrder
    {
        $justPaid = DB::transaction(function () use ($order, $refId, $cardPan) {
            $fresh = FestivalOrder::query()->lockForUpdate()->find($order->id);
            if (! $fresh || $fresh->status === 'paid') {
                return false;
            }

            $fresh->forceFill([
                'status' => 'paid',
                'ref_id' => $refId,
                'card_pan' => $cardPan ?: null,
                'paid_at' => now(),
            ])->save();

            self::recordClient($fresh, paid: true);

            return true;
        });

        $order = $order->fresh();

        if ($justPaid) {
            self::notify($order);
        }

        return $order;
    }

    /** No gateway yet: keep the order as a lead and tell the owner. */
    public static function recordRequest(FestivalOrder $order): void
    {
        self::recordClient($order, paid: false);
        self::notify($order->fresh());
    }

    protected static function recordClient(FestivalOrder $order, bool $paid): void
    {
        // The work manager tables may not exist on an install without it.
        if (! Schema::hasTable('clients')) {
            return;
        }

        $client = self::findClient($order->phone) ?? Client::create([
            'name' => $order->name,
            'company' => $order->business_name,
            'phone' => $order->phone,
            'source' => mb_substr($order->festival?->title ?? 'جشنواره', 0, 100),
            'status' => $paid ? 'active' : 'lead',
            'notes' => 'سفارش جشنواره ' . $order->code . ' — ' . $order->package_title,
        ]);

        if ($paid && $client->status !== 'active') {
            $client->update(['status' => 'active']);
        }

        $order->forceFill(['client_id' => $client->id])->saveQuietly();

        if ($paid && Schema::hasTable('work_transactions')) {
            WorkTransaction::create([
                'client_id' => $client->id,
                'type' => 'income',
                'title' => mb_substr(($order->festival?->title ?? 'جشنواره') . ' — ' . $order->package_title, 0, 255),
                'amount' => $order->amount,
                'transaction_date' => now(LocalizedDate::displayTimezone())->toDateString(), // the Tehran day
                'status' => 'paid',
                'notes' => 'پرداخت آنلاین زرین‌پال، کد رهگیری ' . $order->ref_id . '، کد سفارش ' . $order->code,
            ]);
        }
    }

    /** An existing client with the same mobile number (digits compared). */
    protected static function findClient(string $phone): ?Client
    {
        $key = self::phoneKey($phone);
        if (strlen($key) < 8) {
            return null;
        }

        return Client::query()->whereNotNull('phone')->get(['id', 'phone', 'status'])
            ->first(fn (Client $c) => self::phoneKey($c->phone) === $key);
    }

    /** Last ten digits, Persian digits converted: 0912…, +98912…, ۰۹۱۲… match. */
    public static function phoneKey(?string $phone): string
    {
        $digits = preg_replace('/\D/', '', Phone::tel($phone));

        return substr($digits, -10);
    }

    protected static function notify(FestivalOrder $order): void
    {
        if (BaleNotifier::enabledFor('festival')) {
            BaleNotifier::sendAfterResponse(BaleMessage::festival($order));
        }
    }
}
