<?php
namespace App\Core;

final class Config
{
    private static ?array $cfg = null;
    public static function get(string $key): mixed
    {
        self::$cfg ??= require __DIR__ . '/../../config/config.php';
        return self::$cfg[$key] ?? null;
    }
}
