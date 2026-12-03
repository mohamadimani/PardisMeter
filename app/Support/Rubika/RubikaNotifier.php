<?php

namespace App\Support\Rubika;

use App\Support\SiteSettings;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Sends site notifications to a Rubika bot.
 *
 * Mirrors BaleNotifier on purpose — same responsibilities, same safety
 * guarantees — but talks to Rubika's own Bot API (botapi.rubika.ir), which
 * is not Telegram-shaped: chat ids are GUID-like strings ("b0..."), and
 * getUpdates returns updates with the chat id at the top level rather than
 * nested under a chat object.
 *
 * Nothing in this class is allowed to break a form submission. The message is
 * already in the database by the time we get here; a messenger being down is
 * not a reason to lose the lead or show the visitor an error.
 */
class RubikaNotifier
{
    protected const BASE = 'https://botapi.rubika.ir/v3/';

    /** Five seconds, not the default 30 — see BaleNotifier for the reasoning. */
    protected const TIMEOUT = 5;

    public static function isConfigured(): bool
    {
        return filled(self::token()) && filled(self::chatId());
    }

    public static function isEnabled(): bool
    {
        return (bool) SiteSettings::get('rubika_enabled') && self::isConfigured();
    }

    /** Whether a given source is switched on — 'contact', 'quote', 'pricing'. */
    public static function enabledFor(string $source): bool
    {
        return self::isEnabled() && (bool) SiteSettings::get("rubika_notify_{$source}", true);
    }

    public static function token(): ?string
    {
        $token = SiteSettings::get('rubika_bot_token');

        return filled($token) ? trim((string) $token) : null;
    }

    public static function chatId(): ?string
    {
        $id = SiteSettings::get('rubika_chat_id');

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
                'disable_notification' => false,
            ]);

            if ($response->successful() && filled($response->json('data.message_id') ?? $response->json('message_id'))) {
                return true;
            }

            Log::warning('Rubika sendMessage failed', [
                'status' => $response->status(),
                'body' => $response->json(),
            ]);
        } catch (Throwable $e) {
            // Network unreachable, DNS failure, timeout — all end up here, and
            // none of them should surface to the visitor.
            Log::warning('Rubika sendMessage threw', ['message' => $e->getMessage()]);
        }

        return false;
    }

    /**
     * Fire and forget, after the response has been sent.
     *
     * The visitor sees "sent" immediately and the HTTP call to Rubika happens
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

            $bot = $response->json('data.bot') ?? $response->json('bot');

            if ($response->successful() && $bot) {
                return [
                    'ok' => true,
                    'name' => $bot['bot_title'] ?? $bot['title'] ?? $bot['first_name'] ?? null,
                    'username' => $bot['username'] ?? null,
                ];
            }

            return ['ok' => false, 'error' => self::errorMessage($response) ?: 'پاسخ نامعتبر از روبیکا'];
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

            if (! $response->successful()) {
                return ['ok' => false, 'error' => self::errorMessage($response) ?: 'پاسخ نامعتبر از روبیکا'];
            }

            $updates = $response->json('data.updates') ?? $response->json('updates') ?? [];

            $chats = [];

            foreach ($updates as $update) {
                $chatId = $update['chat_id'] ?? null;

                if (! $chatId) {
                    continue;
                }

                // Rubika's update payload has no ready-made display name (no
                // first_name like Bale/Telegram), only the sender's id — so
                // the chat is labelled by whatever hints are present, and the
                // id itself is always shown since it is what gets copied in.
                $senderId = $update['new_message']['sender_id'] ?? null;
                $type = $update['type'] ?? null;

                $chats[$chatId] = [
                    'id' => $chatId,
                    'name' => $senderId ? "کاربر {$senderId}" : ($type ?: 'بدون نام'),
                ];
            }

            return ['ok' => true, 'chats' => array_values($chats)];
        } catch (Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /** Best-effort error text out of whatever shape the response has. */
    protected static function errorMessage(Response $response): ?string
    {
        return $response->json('error_message')
            ?? $response->json('description')
            ?? $response->json('message')
            ?? null;
    }
}
