<?php defined('ABSPATH') || exit; ?>
<?php use WooPanelInvoices\Text; ?>
<header class="page-hero no-print">
    <div><h1>فاکتورها</h1><p>پیش‌نمایش، چاپ و دریافت فاکتورهای انتخاب‌شده</p></div>
    <a class="btn btn-light" href="<?= $e($url(['view' => 'orders'])) ?>">بازگشت به سفارش‌ها</a>
</header>
<div class="surface table-toolbar invoice-toolbar no-print">
    <form method="post" action="<?= $e($url(['view' => 'print'])) ?>" class="d-flex flex-wrap gap-2">
        <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
        <input type="hidden" name="return" value="invoice">
        <?php foreach ($orders as $order): ?>
            <input type="hidden" name="ids[]" value="<?= (int) $order['id'] ?>">
        <?php endforeach; ?>
        <button class="btn btn-sm btn-primary">چاپ فاکتورها</button>
        <button class="btn btn-sm btn-light" formaction="<?= $e($url(['view' => 'pdf'])) ?>">دانلود PDF</button>
        <button class="btn btn-sm btn-outline-success" formaction="<?= $e($url(['view' => 'mark'])) ?>">علامت چاپ شده</button>
        <button class="btn btn-sm btn-outline-danger" formaction="<?= $e($url(['view' => 'unmark'])) ?>">حذف علامت چاپ</button>
    </form>
</div>
<div class="invoice-list" <?= $autoPrint ? 'data-auto-print' : '' ?>>
    <?php foreach ($orders as $order): ?>
        <div class="invoice-wrapper">
        <?php $print = $tracking[$order['id']] ?? null; ?>
        <div class="no-print text-muted small mb-1">
            <?php if ($print !== null): ?>
                <?= (int) $print['print_count'] ?> بار چاپ · <?= $e(Text::date($print['printed_at'], $zone)) ?>
            <?php else: ?>
                چاپ نشده
            <?php endif; ?>
        </div>
        <?= $this->render('invoice-label', compact('order', 'zone', 'invoice'), false) ?>
        </div>
    <?php endforeach; ?>
</div>
