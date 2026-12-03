<?php

namespace App\Console\Commands;

use App\Support\Rubika\RubikaMessage;
use App\Support\Rubika\RubikaNotifier;
use App\Support\SiteSettings;
use Illuminate\Console\Command;

/**
 * Checks the Rubika connection from wherever it is run.
 *
 * Mirrors bale:test — see that command for why this exists as a console
 * command rather than only a panel button (the production host may not be
 * able to reach botapi.rubika.ir even when a laptop can).
 */
class TestRubika extends Command
{
    protected $signature = 'rubika:test
                            {--token= : Use this token instead of the saved one}
                            {--chat= : Send to this chat id instead of the saved one}
                            {--send : Actually send a test message}';

    protected $description = 'بررسی اتصال به پیام‌رسان روبیکا و یافتن شناسه‌ی گفتگو';

    public function handle(): int
    {
        $token = $this->option('token') ?: RubikaNotifier::token();

        $this->newLine();
        $this->line('بررسی اتصال به روبیکا');
        $this->line(str_repeat('─', 50));

        // ── 1. Is the endpoint reachable at all from here? ───────────────
        $this->line('۱) دسترسی شبکه به botapi.rubika.ir');

        $probe = RubikaNotifier::verifyToken($token ?: 'probe:invalid');

        $reachable = $probe['ok'] || ! $this->looksLikeNetworkFailure($probe['error'] ?? '');

        if (! $reachable) {
            $this->error('   ✗ سرور به روبیکا دسترسی ندارد.');
            $this->line('     ' . ($probe['error'] ?? ''));
            $this->newLine();
            $this->warn('   یعنی کد درست است ولی این سرور اجازه‌ی خروج به این آدرس را ندارد.');
            $this->line('   از پشتیبانی هاست بخواهید دسترسی به botapi.rubika.ir باز شود.');

            return self::FAILURE;
        }

        $this->info('   ✓ در دسترس است');

        // ── 2. Token ─────────────────────────────────────────────────────
        $this->line('۲) توکن ربات');

        if (blank($token)) {
            $this->warn('   — توکنی ثبت نشده. از پنل: تنظیمات سایت ← پیام‌رسان روبیکا');

            return self::SUCCESS;
        }

        if (! $probe['ok']) {
            $this->error('   ✗ ' . ($probe['error'] ?? 'نامعتبر'));

            return self::FAILURE;
        }

        $this->info('   ✓ ' . ($probe['name'] ?? '') . (filled($probe['username'] ?? null) ? ' (@' . $probe['username'] . ')' : ''));

        // ── 3. Chat id ───────────────────────────────────────────────────
        $this->line('۳) شناسه‌ی گفتگو');

        $chatId = $this->option('chat') ?: RubikaNotifier::chatId();

        if (blank($chatId)) {
            $found = RubikaNotifier::discoverChats($token);

            if ($found['ok'] && ! empty($found['chats'])) {
                $this->warn('   — ثبت نشده، ولی این گفتگوها پیدا شدند:');
                foreach ($found['chats'] as $chat) {
                    $this->line('     ' . $chat['id'] . '  ' . $chat['name']);
                }
                $this->line('   یکی را در پنل ثبت کنید.');
            } else {
                $this->warn('   — ثبت نشده و گفتگویی هم پیدا نشد.');
                $this->line('   ربات را در روبیکا باز کنید و یک بار /start بزنید.');
            }

            return self::SUCCESS;
        }

        $this->info('   ✓ ' . $chatId);

        // ── 4. Switches ──────────────────────────────────────────────────
        $this->line('۴) وضعیت کلیدها');
        $this->line('   ارسال فعال: ' . (SiteSettings::get('rubika_enabled') ? 'بله' : 'خیر'));
        foreach (['contact' => 'تماس با ما', 'quote' => 'استعلام', 'pricing' => 'صفحه قیمت'] as $key => $label) {
            $this->line('   ' . str_pad($label, 12) . (SiteSettings::get("rubika_notify_{$key}", true) ? '✓' : '✗'));
        }

        // ── 5. Real delivery ─────────────────────────────────────────────
        if (! $this->option('send')) {
            $this->newLine();
            $this->line('برای ارسال واقعی پیام آزمایشی:  php artisan rubika:test --send');

            return self::SUCCESS;
        }

        $this->line('۵) ارسال پیام آزمایشی');

        if (RubikaNotifier::send(RubikaMessage::test(), $chatId, $token)) {
            $this->info('   ✓ فرستاده شد — روبیکا را باز کنید.');

            return self::SUCCESS;
        }

        $this->error('   ✗ ارسال نشد. جزئیات در storage/logs/laravel.log');

        return self::FAILURE;
    }

    /** Transport-level failure, as opposed to Rubika answering with a refusal. */
    protected function looksLikeNetworkFailure(string $error): bool
    {
        foreach (['could not resolve', 'connection', 'timed out', 'timeout', 'refused', 'ssl', 'network', 'cURL'] as $needle) {
            if (stripos($error, $needle) !== false) {
                return true;
            }
        }

        return false;
    }
}
