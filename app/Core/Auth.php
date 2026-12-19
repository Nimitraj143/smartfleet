<?php
namespace App\Core;

use App\Models\User;

/** Session login + optional "remember me" cookie. */
final class Auth
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_set_cookie_params([
                'httponly' => true,
                'samesite' => 'Lax',
                'secure'   => !empty($_SERVER['HTTPS']),
            ]);
            session_start();
        }
    }

    public static function user(): ?array
    {
        self::start();
        return $_SESSION['user'] ?? self::viaRememberCookie();
    }

    public static function login(array $u, bool $remember = false): void
    {
        self::start();
        session_regenerate_id(true); // prevents session fixation
        $_SESSION['user'] = ['id' => (int)$u['id'], 'name' => $u['name'], 'email' => $u['email'], 'role' => $u['role']];

        if ($remember) {
            $token = bin2hex(random_bytes(32));
            User::setRememberToken((int)$u['id'], hash('sha256', $token));
            setcookie('remember', $u['id'] . ':' . $token, [
                'expires' => time() + 60 * 60 * 24 * 30, 'path' => '/',
                'httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS']),
            ]);
        }
    }

    public static function logout(): void
    {
        self::start();
        if (isset($_SESSION['user'])) User::setRememberToken((int)$_SESSION['user']['id'], null);
        setcookie('remember', '', ['expires' => time() - 3600, 'path' => '/']);
        $_SESSION = [];
        session_destroy();
    }

    private static function viaRememberCookie(): ?array
    {
        $cookie = $_COOKIE['remember'] ?? '';
        if (!str_contains($cookie, ':')) return null;
        [$id, $token] = explode(':', $cookie, 2);
        $u = User::find((int)$id);
        if ($u && $u['remember_token'] && hash_equals($u['remember_token'], hash('sha256', $token))) {
            $_SESSION['user'] = ['id' => (int)$u['id'], 'name' => $u['name'], 'email' => $u['email'], 'role' => $u['role']];
            return $_SESSION['user'];
        }
        return null;
    }

    public static function hasRole(string ...$roles): bool
    {
        $u = self::user();
        return $u !== null && in_array($u['role'], $roles, true);
    }
}
