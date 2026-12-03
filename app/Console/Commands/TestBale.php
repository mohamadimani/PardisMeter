<?php

namespace App\Console\Commands;

use App\Support\Bale\BaleMessage;
use App\Support\Bale\BaleNotifier;
use App\Support\SiteSettings;
use Illuminate\Console\Command;

/**
 * Checks the Bale connection from wherever it is run.
 *
 * The point of having this as a console command rather than only a panel button
 * is that it can be run over SSH on the host itself. This server cannot reach
 * github.com or ip-api.com, so "it worked from my laptop" proves nothing about
 * whether it will work in production.
 *
 * Also finds the chat id, so nobody has to dig it out by hand.
 */
class TestBale extends Command
{
    protected $signature = 'bale:test
                            {--token= : Use this token instead of the saved one}
                            {--chat= : Send to this chat id instead of the saved one}
                            {--send : Actually send a test message}';

    protected $description = 'بررسی اتصال به پیام‌رسان بله و یافتن شناسه‌ی گفتگو';

    public function handle(): int
    {
        $token = $this->option('token') ?: BaleNotifier::token();

        $this->newLine();
        $this->line('بررسی اتصال به بله');
        $this->line(str_repeat('─', 50));

        // ── 1. Is the endpoint reachable at all from here? ───────────────
        $this->line('۱) دسترسی شبکه به tapi.bale.ai');

        $probe = BaleNotifier::verifyToken($token ?: 'probe:invalid');

        // A "token not found" answer is a success for this step: it means the
        // request reached Bale and came back. Only a transport error means the
        // host cannot get out.
        $reachable = $probe['ok'] || ! $this->looksLikeNetworkFailure($probe['error'] ?? '');

        if (! $reachable) {
            $this->error('   ✗ سرور به بله دسترسی ندارد.');
            $this->line('     ' . ($probe['error'] ?? ''));
            $this->newLine();
            $this->warn('   یعنی کد درست است ولی این سرور اجازه‌ی خروج به این آدرس را ندارد.');
            $this->line('   از پشتیبانی هاست بخواهید دسترسی به tapi.bale.ai باز شود.');

            return self::FAILURE;
        }

        $this->info('   ✓ در دسترس است');

        // ── 2. Token ─────────────────────────────────────────────────────
        $this->line('۲) توکن ربات');

        if (blank($token)) {
            $this->warn('   — توکنی ثبت نشده. از پنل: تنظیمات سایت ← پیام‌رسان بله');

            return self::SUCCESS;
        }

        if (! $probe['ok']) {
            $this->error('   ✗ ' . ($probe['error'] ?? 'نامعتبر'));

            return self::FAILURE;
        }

        $this->info('   ✓ ' . ($probe['name'] ?? '') . ' (@' . ($probe['username'] ?? '') . ')');

        // ── 3. Chat id ───────────────────────────────────────────────────
        $this->line('۳) شناسه‌ی گفتگو');

        $chatId = $this->option('chat') ?: BaleNotifier::chatId();

        if (blank($chatId)) {
            $found = BaleNotifier::discoverChats($token);

            if ($found['ok'] && ! empty($found['chats'])) {
                $this->warn('   — ثبت نشده، ولی این گفتگوها پیدا شدند:');
                foreach ($found['chats'] as $chat) {
                    $this->line('     ' . $chat['id'] . '  ' . $chat['name']);
                }
                $this->line('   یکی را در پنل ثبت کنید.');
            } else {
                $this->warn('   — ثبت نشده و گفتگویی هم پیدا نشد.');
                $this->line('   ربات را در بله باز کنید و یک بار /start بزنید.');
            }

            return self::SUCCESS;
        }

        $this->info('   ✓ ' . $chatId);

        // ── 4. Switches ──────────────────────────────────────────────────
        $this->line('۴) وضعیت کلیدها');
        $this->line('   ارسال فعال: ' . (SiteSettings::get('bale_enabled') ? 'بله' : 'خیر'));
        foreach (['contact' => 'تماس با ما', 'quote' => 'استعلام', 'pricing' => 'صفحه قیمت'] as $key => $label) {
            $this->line('   ' . str_pad($label, 12) . (SiteSettings::get("bale_notify_{$key}", true) ? '✓' : '✗'));
        }

        // ── 5. Real delivery ─────────────────────────────────────────────
        if (! $this->option('send')) {
            $this->newLine();
            $this->line('برای ارسال واقعی پیام آزمایشی:  php artisan bale:test --send');

            return self::SUCCESS;
        }

        $this->line('۵) ارسال پیام آزمایشی');

        if (BaleNotifier::send(BaleMessage::test(), $chatId, $token)) {
            $this->info('   ✓ فرستاده شد — بله را باز کنید.');

            return self::SUCCESS;
        }

        $this->error('   ✗ ارسال نشد. جزئیات در storage/logs/laravel.log');

        return self::FAILURE;
    }

    /** Transport-level failure, as opposed to Bale answering with a refusal. */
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
