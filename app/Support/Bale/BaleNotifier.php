<?php

namespace App\Support\Bale;

use App\Support\SiteSettings;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Sends site notifications to a Bale bot.
 *
 * Bale's bot API mirrors Telegram's, so a plain HTTP POST is all this needs —
 * no package, which matters here because vendor/ is uploaded to the host by
 * hand and composer cannot run there.
 *
 * Nothing in this class is allowed to break a form submission. The message is
 * already in the database by the time we get here; a messenger being down is
 * not a reason to lose the lead or show the visitor an error.
 */
class BaleNotifier
{
    protected const BASE = 'https://tapi.bale.ai/bot';

    /**
     * Five seconds, not the default 30.
     *
     * This runs after the response in normal use, but a long hang would still
     * tie up a PHP worker on shared hosting. If Bale cannot answer in five
     * seconds the notification is not worth the process.
     */
    protected const TIMEOUT = 5;

    public static function isConfigured(): bool
    {
        return filled(self::token()) && filled(self::chatId());
    }

    public static function isEnabled(): bool
    {
        return (bool) SiteSettings::get('bale_enabled') && self::isConfigured();
    }

    /** Whether a given source is switched on — 'contact', 'quote', 'pricing'. */
    public static function enabledFor(string $source): bool
    {
        return self::isEnabled() && (bool) SiteSettings::get("bale_notify_{$source}", true);
    }

    public static function token(): ?string
    {
        $token = SiteSettings::get('bale_bot_token');

        return filled($token) ? trim((string) $token) : null;
    }

    public static function chatId(): ?string
    {
        $id = SiteSettings::get('bale_chat_id');

        return filled($id) ? trim((string) $id) : null;
    }

    /**
     * Send a message. Returns true only on a confirmed delivery.
     *
     * @param  ?string  $chatId  overrides the configured chat, used by the tester
     * @param  ?string  $token   overrides the configured token, so settings can be
     *                           verified before they are saved
     */
    public static function send(string $text, ?string $chatId = null, ?string $token = null): bool
    {
        $token ??= self::token();
        $chatId ??= self::chatId();

        if (blank($token) || blank($chatId)) {
            return false;
        }

        try {
            $response = self::call($token, 'sendMessage', [
                'chat_id' => $chatId,
                'text' => $text,
                // Bale accepts Telegram-style HTML. Kept off: the message bodies
                // are visitor-supplied and a stray < would break the whole send.
                'disable_web_page_preview' => true,
            ]);

            if ($response->successful() && ($response->json('ok') === true)) {
                return true;
            }

            Log::warning('Bale sendMessage failed', [
                'status' => $response->status(),
                'description' => $response->json('description'),
            ]);
        } catch (Throwable $e) {
            // Network unreachable, DNS failure, timeout — all end up here, and
            // none of them should surface to the visitor.
            Log::warning('Bale sendMessage threw', ['message' => $e->getMessage()]);
        }

        return false;
    }

    /**
     * Fire and forget, after the response has been sent.
     *
     * The visitor sees "sent" immediately and the HTTP call to Bale happens
     * once the browser already has its answer. No queue worker involved, which
     * shared hosting does not reliably provide.
     */
    public static function sendAfterResponse(string $text): void
    {
        dispatch(function () use ($text) {
            self::send($text);
        })->afterResponse();
    }

    /** Raw API call — also used by the tester to read getMe / getUpdates. */
    public static function call(string $token, string $method, array $payload = []): Response
    {
        return Http::timeout(self::TIMEOUT)
            ->acceptJson()
            ->post(self::BASE . $token . '/' . $method, $payload);
    }

    /**
     * Confirm a token is real and return the bot's own identity.
     *
     * @return array{ok:bool, name?:string, username?:string, error?:string}
     */
    public static function verifyToken(string $token): array
    {
        try {
            $response = self::call($token, 'getMe');

            if ($response->successful() && $response->json('ok') === true) {
                return [
                    'ok' => true,
                    'name' => $response->json('result.first_name'),
                    'username' => $response->json('result.username'),
                ];
            }

            return ['ok' => false, 'error' => $response->json('description') ?: 'پاسخ نامعتبر از بله'];
        } catch (Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Find the chat id from whoever has messaged the bot most recently.
     *
     * This is why the owner has to press /start once: a bot cannot open a
     * conversation, so until someone writes to it there is no chat to reply to
     * and getUpdates returns nothing.
     *
     * @return array{ok:bool, chats?:array<int, array{id:string, name:string}>, error?:string}
     */
    public static function discoverChats(string $token): array
    {
        try {
            $response = self::call($token, 'getUpdates', ['limit' => 50]);

            if (! $response->successful() || $response->json('ok') !== true) {
                return ['ok' => false, 'error' => $response->json('description') ?: 'پاسخ نامعتبر از بله'];
            }

            $chats = [];

            foreach ($response->json('result', []) as $update) {
                $chat = $update['message']['chat'] ?? $update['edited_message']['chat'] ?? null;

                if (! $chat || ! isset($chat['id'])) {
                    continue;
                }

                $chats[(string) $chat['id']] = [
                    'id' => (string) $chat['id'],
                    'name' => trim(($chat['first_name'] ?? '') . ' ' . ($chat['last_name'] ?? ''))
                        ?: ($chat['title'] ?? $chat['username'] ?? 'بدون نام'),
                ];
            }

            return ['ok' => true, 'chats' => array_values($chats)];
        } catch (Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }
}
