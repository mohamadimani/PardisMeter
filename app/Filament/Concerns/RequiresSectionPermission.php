<?php

namespace App\Filament\Concerns;

use App\Support\AdminPermissions;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;

/**
 * Gates a resource behind the signed-in user's section permissions.
 *
 * Filament routes every check — the menu entry, the list/create/edit pages,
 * each table action — through can() / authorize(), so hooking those two
 * covers typing a URL directly as well as the hidden menu item.
 */
trait RequiresSectionPermission
{
    public static function can(string $action, ?Model $record = null): bool
    {
        if (! AdminPermissions::allows(static::class)) {
            return false;
        }

        return parent::can($action, $record);
    }

    public static function authorize(string $action, ?Model $record = null): ?Response
    {
        if (! AdminPermissions::allows(static::class)) {
            throw new AuthorizationException('شما به این بخش دسترسی ندارید.');
        }

        return parent::authorize($action, $record);
    }
}
