<?php

namespace App\Support\Payment;

use App\Support\SiteSettings;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * ZarinPal REST v4 — request a payment, send the payer to StartPay, verify on
 * return. Plain HTTP, no package (composer cannot run on the host).
 *
 * Settings (panel → تنظیمات سایت → درگاه پرداخت): zarinpal_merchant_id and
 * zarinpal_sandbox. Amounts are passed in toman (currency IRT).
 */
class ZarinPal
{
    protected const TIMEOUT = 15;

    public static function merchantId(): ?string
    {
        $id = trim((string) SiteSettings::get('zarinpal_merchant_id'));

        return $id !== '' ? $id : null;
    }

    public static function isConfigured(): bool
    {
        return self::merchantId() !== null;
    }

    protected static function host(): string
    {
        return SiteSettings::get('zarinpal_sandbox') ? 'https://sandbox.zarinpal.com' : 'https://payment.zarinpal.com';
    }

    /**
     * @return array{ok:bool, authority?:string, url?:string, error?:string}
     */
    public static function request(int $amount, string $callbackUrl, string $description, ?string $mobile = null): array
    {
        try {
            $response = Http::timeout(self::TIMEOUT)->acceptJson()->post(self::host() . '/pg/v4/payment/request.json', array_filter([
                'merchant_id' => self::merchantId(),
                'amount' => $amount,
                'currency' => 'IRT',
                'callback_url' => $callbackUrl,
                'description' => $description,
                'metadata' => $mobile ? ['mobile' => $mobile] : null,
            ]));

            $code = (int) $response->json('data.code');
            $authority = (string) $response->json('data.authority');

            if ($code === 100 && $authority !== '') {
                return ['ok' => true, 'authority' => $authority, 'url' => self::host() . '/pg/StartPay/' . $authority];
            }

            Log::warning('ZarinPal request failed', ['status' => $response->status(), 'errors' => $response->json('errors')]);

            return ['ok' => false, 'error' => (string) ($response->json('errors.message') ?: 'پاسخ نامعتبر از درگاه')];
        } catch (Throwable $e) {
            Log::warning('ZarinPal request threw', ['message' => $e->getMessage()]);

            return ['ok' => false, 'error' => 'اتصال به درگاه برقرار نشد'];
        }
    }

    /**
     * 100 = verified now, 101 = already verified earlier: both mean paid.
     *
     * @return array{ok:bool, ref_id?:string, card_pan?:string, error?:string}
     */
    public static function verify(int $amount, string $authority): array
    {
        try {
            $response = Http::timeout(self::TIMEOUT)->acceptJson()->post(self::host() . '/pg/v4/payment/verify.json', [
                'merchant_id' => self::merchantId(),
                'amount' => $amount,
                'currency' => 'IRT',
                'authority' => $authority,
            ]);

            $code = (int) $response->json('data.code');

            if (in_array($code, [100, 101], true)) {
                return [
                    'ok' => true,
                    'ref_id' => (string) $response->json('data.ref_id'),
                    'card_pan' => (string) $response->json('data.card_pan'),
                ];
            }

            return ['ok' => false, 'error' => (string) ($response->json('errors.message') ?: 'پرداخت تأیید نشد')];
        } catch (Throwable $e) {
            Log::warning('ZarinPal verify threw', ['message' => $e->getMessage()]);

            return ['ok' => false, 'error' => 'اتصال به درگاه برقرار نشد'];
        }
    }
}
