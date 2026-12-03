# WooPanel Invoice Printing

افزونهٔ مستقل پیش‌نمایش، چاپ گروهی و دانلود PDF فارسی فاکتورهای ووکامرس. پنل برای مدیران وردپرس در دسترس است و از نشست وردپرس استفاده می‌کند.

## نصب

بستهٔ نصب افزونه را بسازید و فایل `release/woopanel-invoices.zip` را از مسیر **افزونه‌ها ← افزودن افزونه ← بارگذاری افزونه** بارگذاری و فعال کنید. بخش **چاپ فاکتور WooPanel** در پیشخوان اضافه می‌شود.

این افزونه به WordPress 6.5 یا جدیدتر، WooCommerce و PHP 8.2 با Intl و Mbstring نیاز دارد. تولید PDF به GD هم نیاز دارد. سابقهٔ چاپ در جدول `<prefix>woopanel_invoice_prints` ذخیره می‌شود. برای تغییر مشخصات فرستنده، فیلتر `woopanel_invoices_sender` در اختیار توسعه‌دهنده است.

## ساخت ZIP

در PowerShell مسیر PHP 8.2، یک نسخهٔ PHP سازگار با PHP-Scoper، Composer PHAR و فایل ورودی PHP-Scoper نصب‌شده با Composer را مشخص کنید.

```powershell
.\build.ps1 -Php82 $php82 -PhpBuild $phpBuild -Composer $composerPhar -Scoper $phpScoper
```

بستهٔ ZIP شامل کتابخانهٔ PDF با فضای نام خصوصی افزونه است. نصب Composer روی هاست نیاز نیست.
