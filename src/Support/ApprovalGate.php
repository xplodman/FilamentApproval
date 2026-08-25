<?php

namespace Xplodman\FilamentApproval\Support;

use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Single source of truth for the three permission checks the plugin performs:
 * approve, reject, and bypass. A config key left empty always allows the action.
 */
class ApprovalGate
{
    public static function canApprove(?Authenticatable $user = null): bool
    {
        return static::check('approve', $user);
    }

    public static function canReject(?Authenticatable $user = null): bool
    {
        return static::check('reject', $user);
    }

    public static function canBypass(?Authenticatable $user = null): bool
    {
        return static::check('bypass', $user);
    }

    protected static function check(string $action, ?Authenticatable $user = null): bool
    {
        $permission = config("filamentapproval.permissions.{$action}");

        if (empty($permission)) {
            return true;
        }

        $user ??= auth()->user();

        return $user?->can($permission) ?? false;
    }
}
