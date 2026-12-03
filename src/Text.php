<?php

declare(strict_types=1);

namespace WooPanelInvoices;

use DateTimeImmutable;
use DateTimeZone;
use IntlDateFormatter;

final class Text
{
    public const STATUSES = [
        'wc-processing' => 'در حال انجام', 'wc-completed' => 'تکمیل شده',
        'wc-on-hold' => 'در انتظار بررسی', 'wc-pending' => 'در انتظار پرداخت',
        'wc-cancelled' => 'لغو شده', 'wc-refunded' => 'مسترد شده', 'wc-failed' => 'ناموفق',
    ];

    public static function digits(string $text): string
    {
        return strtr($text, array_combine(
            preg_split('//u', '۰۱۲۳۴۵۶۷۸۹٠١٢٣٤٥٦٧٨٩', -1, PREG_SPLIT_NO_EMPTY),
            str_split('01234567890123456789'),
        ));
    }

    public static function decimal(mixed $value): string
    {
        $text = trim((string) $value);

        return preg_match('/^[+-]?(?:\d+(?:\.\d*)?|\.\d+)$/D', $text) ? $text : '0';
    }

    public static function date(?string $utc, DateTimeZone $zone, bool $time = true): string
    {
        if ($utc === null || $utc === '' || str_starts_with($utc, '0000-')) {
            return '—';
        }
        static $formatters = [];
        $key = $zone->getName() . (int) $time;
        $formatter = $formatters[$key] ??= new IntlDateFormatter(
            'fa_IR@calendar=persian', 0, 0, $zone, IntlDateFormatter::TRADITIONAL, $time ? 'yyyy/MM/dd HH:mm' : 'yyyy/MM/dd',
        );

        return self::digits((string) $formatter->format(new DateTimeImmutable($utc, new DateTimeZone('UTC'))));
    }

    public static function parseDate(string $value, DateTimeZone $zone): DateTimeImmutable
    {
        $formatter = new IntlDateFormatter(
            'fa_IR@calendar=persian', 0, 0, $zone, IntlDateFormatter::TRADITIONAL, 'yyyy/MM/dd HH:mm',
        );
        $formatter->setLenient(false);
        $offset = 0;
        $value = self::digits(trim($value));
        $stamp = $formatter->parse($value, $offset);
        if ($stamp === false || $offset !== strlen($value)) {
            throw new \InvalidArgumentException('تاریخ شمسی را به صورت ۱۴۰۵/۰۹/۰۱ ۱۳:۳۰ وارد کنید.');
        }

        return new DateTimeImmutable('@' . $stamp);
    }

    public static function name(array $address): string
    {
        return trim(($address['first_name'] ?? '') . ' ' . ($address['last_name'] ?? ''));
    }

    public static function state(string $code): string
    {
        $names = [
            'KHZ'=>'خوزستان', 'THR'=>'تهران', 'ILM'=>'ایلام', 'BHR'=>'بوشهر', 'ADL'=>'اردبیل',
            'ESF'=>'اصفهان', 'YZD'=>'یزد', 'KRH'=>'کرمانشاه', 'KRN'=>'کرمان', 'HDN'=>'همدان',
            'GZN'=>'قزوین', 'ZJN'=>'زنجان', 'LRS'=>'لرستان', 'ABZ'=>'البرز', 'EAZ'=>'آذربایجان شرقی',
            'WAZ'=>'آذربایجان غربی', 'CHB'=>'چهارمحال و بختیاری', 'SKH'=>'خراسان جنوبی',
            'RKH'=>'خراسان رضوی', 'NKH'=>'خراسان شمالی', 'SMN'=>'سمنان', 'FRS'=>'فارس', 'QHM'=>'قم',
            'KRD'=>'کردستان', 'KBD'=>'کهگیلویه و بویراحمد', 'GLS'=>'گلستان', 'GIL'=>'گیلان',
            'MZN'=>'مازندران', 'MKZ'=>'مرکزی', 'HRZ'=>'هرمزگان', 'SBN'=>'سیستان و بلوچستان',
        ];

        return $names[strtoupper($code)] ?? $code;
    }

    public static function line(array $line): string
    {
        $attributes = $line['attributes'] === '' ? '' : ' (' . $line['attributes'] . ')';

        $quantity = $line['qty'] > 1 ? ' (' . $line['qty'] . ' عدد)' : '';

        return $line['name'] . $attributes . $quantity;
    }
}
