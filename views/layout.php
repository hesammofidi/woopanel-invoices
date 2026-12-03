<?php defined('ABSPATH') || exit; ?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $e($title) ?> | WooPanel</title>
    <link rel="stylesheet" href="<?= $e($assets . 'bootstrap.rtl.min.css') ?>">
    <link rel="stylesheet" href="<?= $e($assets . 'app.css') ?>">
    <link rel="stylesheet" href="<?= $e($assets . 'invoice.css') ?>">
    <script defer src="<?= $e($assets . 'app.js') ?>"></script>
</head>
<body class="dashboard-body">
<aside class="dashboard-sidebar no-print">
    <a class="brand" href="<?= $e($url(['view' => 'orders'])) ?>">
        <span class="brand-mark" aria-hidden="true">W</span><span><b>WooPanel</b><small>مدیریت فاکتورها</small></span>
    </a>
    <nav class="dashboard-nav" aria-label="منوی پنل چاپ">
        <a href="<?= $e($url(['view' => 'orders'])) ?>" aria-current="page"><span class="nav-icon icon-orders" aria-hidden="true"></span>سفارش‌ها</a>
    </nav>
</aside>
<main class="dashboard-main" id="main-content"><?= $content ?></main>
</body>
</html>
