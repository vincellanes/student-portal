<?php
declare(strict_types=1);

namespace App\Core;

/** Renders PHP templates from app/Views. All dynamic output must go through e(). */
final class View
{
    public static string $dir = '';

    public static function render(string $template, array $data = [], ?string $layout = 'partials/layout'): string
    {
        $content = self::partial($template, $data);
        if ($layout === null) {
            return $content;
        }
        return self::partial($layout, $data + ['content' => $content]);
    }

    public static function partial(string $template, array $data = []): string
    {
        $file = self::$dir . '/' . $template . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException("View not found: $template");
        }
        extract($data, EXTR_SKIP);
        ob_start();
        try {
            include $file;
        } catch (\Throwable $t) {
            ob_end_clean();
            throw $t;
        }
        return (string) ob_get_clean();
    }
}
