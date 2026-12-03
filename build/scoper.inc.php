<?php

declare(strict_types=1);

use Symfony\Component\Finder\Finder;

return [
    'prefix' => 'WooPanelInvoices\PdfVendor',
    'php-version' => '8.2',
    'expose-global-constants' => false,
    'expose-global-classes' => false,
    'expose-global-functions' => false,
    'patchers' => [
        static function (string $file, string $prefix, string $contents): string {
            $legacyFontConstants = ['_OTL_OLD_SPEC_COMPAT_2', '_TTF_MAC_HEADER', '_RECALC_PROFILE'];
            if (!in_array(basename($file), ['TTFontFile.php', 'OtlDump.php'], true)) {
                return $contents;
            }

            return implode('', array_map(static function (array|string $token) use ($prefix, $legacyFontConstants): string {
                if (is_string($token)) {
                    return $token;
                }
                if ($token[0] === T_STRING && in_array($token[1], $legacyFontConstants, true)) {
                    return '\\' . $prefix . '\\' . $token[1];
                }

                return $token[1];
            }, token_get_all($contents)));
        },
    ],
    'finders' => [
        Finder::create()->files()->name('*.php')->notName('out.php')->in([
            'mpdf/mpdf/src', 'mpdf/mpdf/data', 'mpdf/psr-http-message-shim/src', 'mpdf/psr-log-aware-trait/src',
            'myclabs/deep-copy/src', 'psr/http-message/src', 'psr/log/src', 'setasign/fpdi/src',
        ]),
    ],
];
