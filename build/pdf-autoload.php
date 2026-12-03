<?php

declare(strict_types=1);

namespace WooPanelInvoices\PdfVendor;

defined('ABSPATH') || exit;

spl_autoload_register(static function (string $class): void {
    $prefix = __NAMESPACE__ . '\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $name = substr($class, strlen($prefix));
    $paths = [
        'Mpdf\PsrHttpMessageShim\\' => 'mpdf/psr-http-message-shim/src/',
        'Mpdf\PsrLogAwareTrait\\' => 'mpdf/psr-log-aware-trait/src/',
        'Mpdf\\' => 'mpdf/mpdf/src/',
        'DeepCopy\\' => 'myclabs/deep-copy/src/DeepCopy/',
        'Psr\Http\Message\\' => 'psr/http-message/src/',
        'Psr\Log\\' => 'psr/log/src/',
        'setasign\Fpdi\\' => 'setasign/fpdi/src/',
    ];
    foreach ($paths as $namespace => $directory) {
        if (str_starts_with($name, $namespace)) {
            $file = __DIR__ . '/' . $directory . str_replace('\\', '/', substr($name, strlen($namespace))) . '.php';
            if (is_file($file)) {
                require $file;
            }
            return;
        }
    }
});

require_once __DIR__ . '/myclabs/deep-copy/src/DeepCopy/deep_copy.php';
require_once __DIR__ . '/mpdf/mpdf/src/functions.php';
