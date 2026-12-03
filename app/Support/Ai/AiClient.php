<?php

namespace App\Support\Ai;

use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/**
 * The OpenAI-compatible chat endpoint (GapGPT on the host: OPENAI_BASE_URL),
 * shared by the assistant chat and the morning report analysis.
 */
class AiClient
{
    public static function configured(): bool
    {
        return filled(config('services.openai.key'));
    }

    public static function model(): string
    {
        return (string) config('services.openai.model', 'gpt-4o-mini');
    }

    /** POST /chat/completions; returns the decoded JSON, throws on HTTP errors. */
    public static function chat(array $payload, int $timeout = 60): array
    {
        return Http::withToken((string) config('services.openai.key'))->acceptJson()->timeout($timeout)
            ->post(rtrim((string) config('services.openai.base_url'), '/') . '/chat/completions', $payload + ['model' => static::model()])
            ->throw()->json();
    }

    /**
     * A message the owner can act on. Everything used to end in one generic
     * line, so "no credit left" (HTTP 429) looked like a broken server.
     */
    public static function describeFailure(Throwable $exception, string $suffix = ''): string
    {
        // Our own RuntimeExceptions carry a Persian message meant for the owner.
        if ($exception instanceof RuntimeException && preg_match('/\p{Arabic}/u', $exception->getMessage())) {
            return $exception->getMessage();
        }

        if ($exception instanceof \Illuminate\Http\Client\ConnectionException) {
            return 'سرور به سرویس هوش مصنوعی وصل نشد (قطعی شبکه یا پاسخ دیر).' . $suffix;
        }

        if ($exception instanceof \Illuminate\Http\Client\RequestException) {
            $status = $exception->response->status();
            $code = (string) data_get($exception->response->json(), 'error.code', '');

            return match (true) {
                $code === 'insufficient_quota' => 'اعتبار حساب سرویس هوش مصنوعی تمام شده است؛ حساب را شارژ کن.' . $suffix,
                $status === 429 => 'تعداد درخواست‌ها به سقف رسیده؛ یک دقیقه‌ی دیگر دوباره امتحان کن.' . $suffix,
                $status === 401 => 'کلید OPENAI_API_KEY روی سرور نامعتبر است یا باطل شده.' . $suffix,
                $status === 404 => 'مدل تنظیم‌شده (OPENAI_MODEL) پیدا نشد یا برای این حساب فعال نیست.' . $suffix,
                $status >= 500 => 'سرویس هوش مصنوعی موقتاً پاسخ نمی‌دهد؛ کمی بعد دوباره امتحان کن.' . $suffix,
                default => 'سرویس هوش مصنوعی درخواست را نپذیرفت (کد ' . $status . ').' . $suffix,
            };
        }

        return 'در ارتباط با سرویس هوش مصنوعی مشکلی پیش آمد.' . $suffix;
    }
}
