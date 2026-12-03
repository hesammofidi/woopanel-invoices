<?php defined('ABSPATH') || exit; ?>
<?php use WooPanelInvoices\Text; ?>
<header class="page-hero">
    <div><h1>سفارش‌ها</h1><p>سفارش‌های فروشگاه را بررسی کنید و فاکتورها را برای چاپ آماده کنید.</p></div>
    <div class="hero-stat"><strong><?= $e($money($total)) ?></strong><span>سفارش در این فهرست</span></div>
</header>
<form class="filter-panel surface order-filters" method="get">
    <input type="hidden" name="action" value="<?= $e(\WooPanelInvoices\Admin::ACTION) ?>">
    <input type="hidden" name="view" value="orders">
    <label class="search-field">جست‌وجو
        <input type="search" name="q" class="form-control" value="<?= $e($search) ?>" placeholder="شماره سفارش، نام یا موبایل" maxlength="200">
    </label>
    <label>وضعیت
        <select name="status" class="form-select">
            <option value="">همه وضعیت‌ها</option>
            <?php foreach ($statuses as $key => $label): ?>
                <option value="<?= $e($key) ?>" <?= $status === $key ? 'selected' : '' ?>><?= $e($label) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>وضعیت چاپ
        <select name="printed" class="form-select">
            <?php foreach (['' => 'همه', 'yes' => 'چاپ شده', 'no' => 'چاپ نشده'] as $key => $label): ?>
                <option value="<?= $e($key) ?>" <?= $printed === $key ? 'selected' : '' ?>><?= $e($label) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>تعداد در صفحه
        <select name="size" class="form-select">
            <?php foreach ([20, 50, 100] as $limit): ?>
                <option value="<?= $limit ?>" <?= $size === $limit ? 'selected' : '' ?>><?= $limit ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <button class="btn btn-primary">اعمال فیلتر</button>
    <?php if ($status !== '' || $printed !== '' || $search !== '' || $size !== 20): ?>
        <a class="btn btn-light" href="<?= $e($url(['view' => 'orders'])) ?>">پاک‌کردن</a>
    <?php endif; ?>
</form>
<section class="surface table-panel" aria-label="فهرست سفارش‌ها">
<form method="post" action="<?= $e($url(['view' => 'invoice'])) ?>" data-selection>
    <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
    <div class="table-toolbar">
        <span class="selection-chip" aria-live="polite"><b data-count>0</b> انتخاب‌شده</span>
        <button class="btn btn-sm btn-primary" data-selected disabled>نمایش فاکتورها</button>
        <button class="btn btn-sm btn-light" formaction="<?= $e($url(['view' => 'pdf'])) ?>" data-selected disabled>دانلود PDF</button>
        <button class="btn btn-sm btn-outline-success" formaction="<?= $e($url(['view' => 'mark'])) ?>" data-selected disabled>علامت چاپ شده</button>
        <button class="btn btn-sm btn-outline-danger" formaction="<?= $e($url(['view' => 'unmark'])) ?>" data-selected disabled>حذف علامت چاپ</button>
        <button type="button" class="btn btn-sm btn-link" data-clear data-selected disabled>لغو انتخاب</button>
    </div>
    <p class="small text-muted px-3" role="status" data-selection-limit hidden>حداکثر ۱۰۰ سفارش را می‌توانید هم‌زمان انتخاب کنید.</p>
    <div data-other-pages></div>
    <div class="table-responsive">
        <table class="table dashboard-table orders-table align-middle" role="table">
            <thead role="rowgroup">
                <tr role="row">
                    <th scope="col">
                        <label class="select-page"><input type="checkbox" class="form-check-input" data-all aria-label="انتخاب همهٔ سفارش‌های صفحه">
                            <span>انتخاب همهٔ سفارش‌های صفحه</span></label>
                    </th>
                    <th>سفارش</th><th>گیرنده</th><th>استان / شهر</th><th>اقلام</th><th>مبلغ</th><th>درگاه</th>
                    <th>وضعیت</th><th>چاپ</th><th>فاکتور</th>
                </tr>
            </thead>
            <tbody role="rowgroup">
            <?php foreach ($orders as $order): ?>
                <?php $id = (int) $order['id']; $address = $order['recipient']; $print = $tracking[$id] ?? null; ?>
                <tr class="order-row" role="row">
                    <td><input type="checkbox" class="form-check-input" name="ids[]" value="<?= $id ?>" aria-label="انتخاب سفارش <?= $id ?>"></td>
                    <td class="text-nowrap"><b class="order-number" dir="ltr">#<?= $e($order['number']) ?></b>
                        <small class="cell-subtitle"><bdi><?= $e(Text::date($order['date_utc'], $zone)) ?></bdi></small></td>
                    <td class="text-nowrap"><b><?= $e(Text::name($address)) ?></b>
                        <small class="cell-subtitle"><bdi><?= $e($order['phone']) ?></bdi></small></td>
                    <td data-field="استان / شهر"><?= $e(implode(' / ', array_filter([$address['state'] ?? '', $address['city'] ?? '']))) ?></td>
                    <td class="order-lines" data-field="اقلام">
                        <?php foreach (array_slice($order['lines'], 0, 3) as $line): ?>
                            <div><?= $e(Text::line($line)) ?></div>
                        <?php endforeach; ?>
                        <?php if (count($order['lines']) > 3): ?>
                            <small class="text-muted">و <?= count($order['lines']) - 3 ?> قلم دیگر</small>
                        <?php endif; ?>
                    </td>
                    <td class="text-nowrap amount" data-field="مبلغ"><?= $e($money($order['total'] ?? null)) ?></td>
                    <td data-field="درگاه"><?= $e($order['payment_title']) ?></td>
                    <td><span class="status-tag" data-status="<?= $e($order['status']) ?>"><?= $e($statuses[$order['status']] ?? $order['status']) ?></span></td>
                    <td class="text-nowrap" data-field="چاپ"><?= $print === null ? 'چاپ نشده' : '✓ ' . $e(Text::date($print['printed_at'], $zone, false)) ?></td>
                    <td class="text-nowrap order-actions">
                        <a class="btn btn-sm btn-light" href="<?= $e($url(['view' => 'invoice', 'ids' => $id])) ?>">نمایش</a>
                        <button class="btn btn-sm btn-light" name="single_id" value="<?= $id ?>" formaction="<?= $e($url(['view' => 'pdf'])) ?>">PDF</button>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($orders === []): ?>
                <tr><td class="empty-state" colspan="10">سفارشی مطابق فیلترهای انتخابی پیدا نشد.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</form>
<?php
$filters = ['view' => 'orders', 'status' => $status, 'q' => $search, 'printed' => $printed, 'size' => $size];
$lastPage = max(1, (int) ceil($total / $size));
$near = min($lastPage, $page);
$pages = array_unique([1, ...range(max(1, $near - 2), min($lastPage, $near + 2)), $lastPage]);
?>
<nav class="table-pagination" aria-label="صفحه‌بندی سفارش‌ها">
    <span><?= $orders === [] ? '۰ سفارش در این صفحه' : $money(($page - 1) * $size + 1) . ' تا ' . $money(min($total, $page * $size)) . ' از ' . $money($total) . ' سفارش' ?></span>
    <div class="page-links">
        <?php if ($page > 1): ?><a href="<?= $e($url($filters + ['page' => min($lastPage, $page - 1)])) ?>">قبلی</a><?php endif; ?>
        <?php $previous = 0; foreach ($pages as $index): ?>
            <?php if ($previous && $index - $previous > 1): ?><span aria-hidden="true">…</span><?php endif; ?>
            <?php if ($index === $page): ?>
                <span aria-current="page"><?= $index ?></span>
            <?php else: ?>
                <a aria-label="صفحهٔ <?= $index ?>" href="<?= $e($url($filters + ['page' => $index])) ?>"><?= $index ?></a>
            <?php endif; ?>
            <?php $previous = $index; ?>
        <?php endforeach; ?>
        <?php if ($page < $lastPage): ?><a href="<?= $e($url($filters + ['page' => $page + 1])) ?>">بعدی</a><?php endif; ?>
    </div>
</nav>
</section>
