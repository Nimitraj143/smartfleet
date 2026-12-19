<?php
namespace App\Core;

/** CSRF protection: a random token stored in the session must come back with every POST/PUT/DELETE. */
final class Csrf
{
    public static function token(): string
    {
        Auth::start();
        return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    }

    public static function field(): string
    {
        return '<input type="hidden" name="_csrf" value="' . e(self::token()) . '">';
    }

    public static function valid(Request $r): bool
    {
        $sent = $_POST['_csrf'] ?? $r->header('X-CSRF-Token');
        return is_string($sent) && $sent !== '' && hash_equals(self::token(), $sent);
    }
}
