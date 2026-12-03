<?php

namespace App\Support;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

/**
 * Writes the panel's activity log (App\Models\ActivityLog).
 *
 * Wired in AppServiceProvider: Laravel's auth events give sign-ins, sign-outs
 * and failed attempts; Eloquent's created/updated/deleted events give every
 * change a signed-in user makes, whichever form or switch it came from.
 *
 * Deliberately quiet:
 *  - only changes made by a signed-in user are logged, so visitors sending
 *    the contact form, the analytics beacon and the like never appear;
 *  - bookkeeping fields (timestamps, read flags, view and click counters) do
 *    not count as a change, so opening a message does not log an edit;
 *  - secrets (passwords, bot tokens) are recorded as "changed", never stored.
 *
 * And it never breaks the action it records: any failure here is swallowed.
 */
class ActivityLogger
{
    /** Set while Impersonation switches accounts, so that is not logged as a sign-in. */
    public static bool $muted = false;

    /** Never logged: the log itself, and records written by the site, not by people. */
    protected const SKIP_MODELS = [
        ActivityLog::class,
        \App\Models\Visit::class,
        \App\Models\VisitDailyStat::class,
        \App\Models\SeederRun::class,
    ];

    /** Fields whose change alone is not worth a log line. */
    protected const IGNORED_FIELDS = [
        'updated_at', 'created_at', 'remember_token',
        'is_read', 'read_at', 'views', 'clicks', 'reading_time',
    ];

    /** Fields recorded as changed without their values. */
    protected const SECRET_FIELDS = ['password'];

    /** Setting keys whose values are never stored. */
    protected const SECRET_SETTINGS = ['bale_bot_token', 'rubika_bot_token'];

    protected static ?bool $tableExists = null;

    public static function log(
        string $event,
        ?Model $subject = null,
        ?array $changes = null,
        ?string $label = null,
        ?User $user = null,
    ): void {
        if (static::$muted || ! static::ready()) {
            return;
        }

        try {
            $request = request();
            $impersonatorId = Impersonation::active() ? session()->get('impersonator_id') : null;

            // A Livewire request's own URL is /livewire/update; the page the
            // user was actually on is in the Referer.
            $url = $request->is('livewire/*') ? $request->headers->get('referer') : $request->fullUrl();

            ActivityLog::create([
                'user_id' => $user?->getKey() ?? auth()->id(),
                'impersonator_id' => $impersonatorId,
                'event' => $event,
                'subject_type' => $subject ? $subject::class : null,
                'subject_id' => $subject?->getKey(),
                'subject_label' => $label ?? ($subject ? static::labelFor($subject) : null),
                'changes' => $changes ?: null,
                'ip_address' => $request->ip(),
                'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
                'url' => $url ? Str::limit($url, 495, '') : null,
                'created_at' => now(),
            ]);
        } catch (Throwable) {
            // See the class docblock: logging must never break the action.
        }
    }

    /** Called from the Eloquent listeners in AppServiceProvider. */
    public static function modelEvent(string $event, Model $model): void
    {
        if (! auth()->check() || app()->runningInConsole() || in_array($model::class, self::SKIP_MODELS, true)) {
            return;
        }

        $changes = null;

        if ($event === 'updated') {
            $changes = static::diff($model);

            if ($changes === []) {
                return; // only bookkeeping fields moved
            }
        }

        static::log($event, $model, $changes);
    }

    /** @return array<string, array{0: ?string, 1: ?string}> */
    protected static function diff(Model $model): array
    {
        $secretSetting = $model instanceof \App\Models\Setting && in_array($model->key, self::SECRET_SETTINGS, true);
        $changes = [];

        foreach (array_keys($model->getChanges()) as $field) {
            if (in_array($field, self::IGNORED_FIELDS, true)) {
                continue;
            }

            if ($secretSetting || in_array($field, self::SECRET_FIELDS, true)) {
                $changes[$field] = ['•••', '•••'];

                continue;
            }

            $old = static::readable($model->getRawOriginal($field));
            $new = static::readable($model->getAttributes()[$field] ?? null);

            if ($old !== $new) {
                $changes[$field] = [$old, $new];
            }
        }

        return $changes;
    }

    /**
     * A stored value as short readable text: JSON (translations, lists) is
     * unpacked, HTML is stripped, and long text is cut — the log says what
     * changed, it is not a version history of whole articles.
     */
    protected static function readable(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_string($value) && in_array($value[0] ?? '', ['{', '['], true)) {
            $decoded = json_decode($value, true);

            if (is_array($decoded)) {
                $value = $decoded;
            }
        }

        if (is_array($value)) {
            $parts = [];

            foreach ($value as $key => $item) {
                $text = is_scalar($item) || $item === null ? (string) $item : json_encode($item, JSON_UNESCAPED_UNICODE);
                $parts[] = (is_string($key) ? $key . ': ' : '') . static::clip($text, 160);
            }

            return static::clip(implode(' | ', $parts), 400);
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        return static::clip((string) $value, 300);
    }

    protected static function clip(string $text, int $max): string
    {
        $text = trim(preg_replace('/\s+/u', ' ', strip_tags($text)));

        return Str::limit($text, $max);
    }

    /** A record's name as people know it: its title, name or key. */
    public static function labelFor(Model $model): string
    {
        foreach (['title', 'name', 'label', 'key', 'slug', 'email'] as $field) {
            if (! array_key_exists($field, $model->getAttributes())) {
                continue;
            }

            $value = method_exists($model, 'getTranslation') && in_array($field, $model->translatable ?? [], true)
                ? ($model->getTranslation($field, 'fa', false) ?: $model->getTranslation($field, 'en', false))
                : $model->getAttribute($field);

            if (is_array($value)) {
                $value = reset($value);
            }

            if (filled($value) && is_scalar($value)) {
                return Str::limit(strip_tags((string) $value), 120);
            }
        }

        return '#' . $model->getKey();
    }

    /** Code reaches the host before its migration is run from the panel. */
    protected static function ready(): bool
    {
        try {
            return static::$tableExists ??= Schema::hasTable('activity_logs');
        } catch (Throwable) {
            return false;
        }
    }
}
