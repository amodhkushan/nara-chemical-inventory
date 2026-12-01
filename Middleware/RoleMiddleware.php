<?php
class RoleMiddleware
{
    /** $level: 'write' | 'manage'. Renders a 403 page and stops if the user lacks the permission. */
    public static function require(string $level): void
    {
        if (Auth::can($level)) return;
        (new ErrorController)->forbidden();
        exit;
    }
}
