<?php
class AuthMiddleware
{
    /** Redirects to the auth-service login if nobody is signed in. */
    public static function handle(): void
    {
        if (Auth::user()) return;
        $login = (string) config('auth.login_url');
        $sep   = str_contains($login, '?') ? '&' : '?';
        header('Location: ' . $login . $sep . 'return=' . urlencode($_SERVER['REQUEST_URI'] ?? '/'));
        exit;
    }
}
