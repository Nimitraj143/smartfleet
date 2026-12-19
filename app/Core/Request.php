<?php
namespace App\Core;

final class Request
{
    public readonly string $method;
    public readonly string $path;
    private array $json = [];

    public function __construct()
    {
        $m = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        // HTML forms only do GET/POST, so allow _method=PUT/DELETE
        if ($m === 'POST' && in_array(strtoupper($_POST['_method'] ?? ''), ['PUT', 'DELETE'], true)) {
            $m = strtoupper($_POST['_method']);
        }
        $this->method = $m;

        $uri  = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $base = self::basePath();
        if ($base !== '' && str_starts_with($uri, $base)) {
            $uri = substr($uri, strlen($base));
        }
        $this->path = '/' . trim($uri, '/');

        if (str_contains($this->header('Content-Type'), 'application/json')) {
            $d = json_decode(file_get_contents('php://input') ?: '', true);
            if (is_array($d)) $this->json = $d;
        }
    }

    /** Folder the app is served from, e.g. "/smartfleet/public" or "" */
    public static function basePath(): string
    {
        $root = rtrim(str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT'] ?? ''), '/');
        $file = str_replace('\\', '/', $_SERVER['SCRIPT_FILENAME'] ?? '');
        if ($root !== '' && str_starts_with($file, $root)) {
            $dir = dirname(substr($file, strlen($root)));
            return ($dir === '/' || $dir === '.') ? '' : rtrim($dir, '/');
        }
        return '';
    }

    public function header(string $name): string
    {
        return $_SERVER['HTTP_' . strtoupper(str_replace('-', '_', $name))]
            ?? ($name === 'Content-Type' ? ($_SERVER['CONTENT_TYPE'] ?? '') : '');
    }

    public function isApi(): bool { return str_starts_with($this->path, '/api/'); }

    /** All input: JSON body if sent, otherwise form fields. */
    public function input(): array { return $this->json ?: $_POST; }

    public function get(string $key, mixed $default = null): mixed { return $_GET[$key] ?? $default; }
}
