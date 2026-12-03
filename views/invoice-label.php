<?php defined('ABSPATH') || exit; ?>
<?php

use WooPanelInvoices\Text;

$address = $order['recipient'];
$fullAddress = implode('، ', array_filter(array_map(
    static fn(string $key): string => trim((string) ($address[$key] ?? '')),
    ['city', 'address_1', 'address_2'],
)));
?>
<section class="invoice-page" dir="rtl">
    <div class="invoice-brand">
        <div class="invoice-brand-title"><?= $e($invoice['title']) ?></div>
        <div class="invoice-brand-subtitle"><?= $e($invoice['subtitle']) ?></div>
    </div>
    <div class="invoice-sender">
        <span>نام فرستنده: <?= $e($invoice['sender']) ?></span>
        <span>صندوق پستی: <?= $e($invoice['postbox']) ?></span>
    </div>
    <table class="invoice-grid">
        <colgroup><col width="17%"><col width="30%"><col width="23%"><col width="20%"><col width="10%"></colgroup>
        <tbody>
            <tr class="invoice-first-row">
                <th>نام گیرنده:</th><td><?= $e(Text::name($address)) ?></td>
                <th>تاریخ سفارش:</th><td class="invoice-strong"><?= $e(Text::date($order['date_utc'], $zone, false)) ?></td>
                <td class="invoice-small"><?= $e($order['methods']) ?></td>
            </tr>
            <tr>
                <th>شماره تماس:</th><td><?= $e($order['phone']) ?></td>
                <th>شماره سفارش:</th><td class="invoice-strong"><?= $e($order['number']) ?></td><td></td>
            </tr>
            <tr>
                <th>استان:</th><td><?= $e($address['state'] ?? '') ?></td>
                <th>کد پستی:</th><td><?= $e($address['postcode'] ?? '') ?></td><td></td>
            </tr>
            <tr><td colspan="5" class="invoice-address"><?= $e($fullAddress) ?></td></tr>
            <tr>
                <th>سفارش:</th>
                <td colspan="4" class="invoice-items <?= count($order['lines']) > 3 ? 'invoice-items-many' : '' ?>">
                    <?php foreach ($order['lines'] as $line): ?>
                        <div><?= $e(Text::line($line)) ?></div>
                    <?php endforeach; ?>
                </td>
            </tr>
            <?php if (trim((string) $order['note']) !== ''): ?>
                <tr><th>توضیحات:</th><td colspan="4" class="invoice-note"><?= $e($order['note']) ?></td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</section>
