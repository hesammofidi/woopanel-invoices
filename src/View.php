<?php

declare(strict_types=1);

namespace WooPanelInvoices;

final readonly class View
{
    public function __construct(private string $root, private string $assets)
    {
    }

    public function render(string $template, array $data = [], bool $layout = true): string
    {
        $e = static fn(mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $url = Admin::url(...);
        $money = static fn(mixed $value): string => number_format((float) Text::decimal($value));
        $assets = $this->assets;
        extract($data, EXTR_SKIP);
        ob_start();
        try {
            require $this->root . '/views/' . $template . '.php';
            $content = ob_get_clean();
        } catch (\Throwable $error) {
            ob_end_clean();
            throw $error;
        }
        if (!$layout) {
            return $content;
        }
        ob_start();
        require $this->root . '/views/layout.php';

        return ob_get_clean();
    }
}
