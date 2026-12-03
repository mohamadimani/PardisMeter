<?php

namespace App\Support;

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use App\Support\ActivityLogger;

/**
 * "Log in as this user" for super admins, to see the panel exactly as a
 * colleague sees it and check their permissions — and get back without
 * logging out and in again.
 *
 * The original account's id waits in the session; the "back to my panel"
 * link only ever returns to that id, so it cannot be used to jump anywhere
 * else. Logging out ends both, since the session is thrown away.
 */
class Impersonation
{
    protected const SESSION_KEY = 'impersonator_id';

    /**
     * Super admins only, never yourself, never another super admin (it would
     * show nothing new), never someone who cannot enter the panel, and no
     * switching again from inside a switched session.
     */
    public static function canImpersonate(?User $actor, User $target): bool
    {
        return $actor !== null
            && $actor->isSuperAdmin()
            && ! static::active()
            && ! $actor->is($target)
            && ! $target->isSuperAdmin()
            && (bool) $target->is_admin;
    }

    public static function start(User $target): void
    {
        $actor = Auth::user();

        abort_unless($actor instanceof User && static::canImpersonate($actor, $target), 403);

        // Logged before the switch, as the super admin, naming who they became.
        ActivityLogger::log('impersonate_start', $target, user: $actor);

        session()->put(self::SESSION_KEY, $actor->getKey());
        static::switchTo($target);

        Log::info('Admin impersonation started', ['by' => $actor->getKey(), 'as' => $target->getKey()]);
    }

    public static function stop(): void
    {
        $id = session()->pull(self::SESSION_KEY);
        $original = $id ? User::find($id) : null;

        // Only back to the account that started it, and only if it is still a super admin.
        abort_unless($original instanceof User && $original->isSuperAdmin(), 403);

        $from = Auth::user();
        static::switchTo($original);

        if ($from instanceof User) {
            ActivityLogger::log('impersonate_stop', $from, user: $original);
        }

        Log::info('Admin impersonation ended', ['by' => $original->getKey(), 'was' => $from?->getKey()]);
    }

    public static function active(): bool
    {
        return session()->has(self::SESSION_KEY);
    }

    public static function impersonator(): ?User
    {
        $id = session()->get(self::SESSION_KEY);

        return $id ? User::find($id) : null;
    }

    protected static function switchTo(User $user): void
    {
        $guard = Filament::getAuthGuard() ?: 'web';

        // Not a sign-in: the switch is logged as impersonate_start/stop instead.
        ActivityLogger::$muted = true;

        try {
            Auth::guard($guard)->login($user);
        } finally {
            ActivityLogger::$muted = false;
        }

        // The panel runs AuthenticateSession, which logs out any session whose
        // stored password hash no longer matches the signed-in user. Without
        // this the switch would end in a logout on the very next request.
        session()->put('password_hash_' . $guard, $user->getAuthPassword());

        session()->regenerate();
    }
}
