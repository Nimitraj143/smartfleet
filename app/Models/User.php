<?php
namespace App\Models;

use App\Core\Database as DB;

final class User
{
    public static function find(int $id): ?array { return DB::one('SELECT * FROM users WHERE id = ?', [$id]); }

    public static function findByEmail(string $email): ?array
    {
        return DB::one('SELECT * FROM users WHERE email = ?', [strtolower($email)]);
    }

    public static function drivers(): array
    {
        return DB::all("SELECT id, name FROM users WHERE role = 'driver' ORDER BY name");
    }

    public static function setRememberToken(int $id, ?string $hash): void
    {
        DB::run('UPDATE users SET remember_token = ? WHERE id = ?', [$hash, $id]);
    }
}
