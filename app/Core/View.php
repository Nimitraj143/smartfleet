<?php
namespace App\Core;

final class View
{
    /** Render app/Views/<view>.php inside the layout. */
    public static function render(string $view, array $data = []): void
    {
        $content = (static function () use ($view, $data): string {
            extract($data, EXTR_SKIP);
            ob_start();
            require __DIR__ . '/../Views/' . $view . '.php';
            return ob_get_clean();
        })();
        $title   = $data['title']   ?? 'SmartFleet';
        $scripts = $data['scripts'] ?? [];
        $leaflet = $data['leaflet'] ?? false;
        require __DIR__ . '/../Views/layout.php';
    }

    public static function partial(string $name, array $data = []): void
    {
        extract($data, EXTR_SKIP);
        require __DIR__ . '/../Views/partials/' . $name . '.php';
    }
}
