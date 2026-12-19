<?php
use App\Core\Request;

/** Escape output (prevents XSS). */
function e(mixed $v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

/** Build a URL that works in any folder (XAMPP subfolder or php -S). */
function url(string $path = '/'): string { return Request::basePath() . '/' . ltrim($path, '/'); }

function flash(string $type, string $msg): void { $_SESSION['flash'][] = [$type, $msg]; }
function pull_flash(): array { $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f; }
