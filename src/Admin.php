<?php

declare(strict_types=1);

namespace WooPanelInvoices;

use DateTimeZone;
use RuntimeException;

final readonly class Admin
{
    public const ACTION = 'woopanel_invoices';
    private const NONCE = 'woopanel_invoices_write';

    public function __construct(private string $root, private string $assets)
    {
    }

    public function register(): void
    {
        add_action('admin_menu', [$this, 'menu']);
        add_action('admin_post_' . self::ACTION, [$this, 'screen']);
        add_action('admin_post_nopriv_' . self::ACTION, [$this, 'screen']);
    }

    public function menu(): void
    {
        if ($this->allowed()) {
            add_menu_page('چاپ فاکتور WooPanel', 'چاپ فاکتور WooPanel', 'manage_options',
                'woopanel-invoices', [$this, 'frame'], 'dashicons-printer', 57);
        }
    }

    public function frame(): void
    {
        $this->authorize();
        echo '<iframe src="' . esc_url(self::url()) . '" title="چاپ فاکتور WooPanel" style="display:block;width:100%;height:calc(100vh - 65px);border:0"></iframe>';
    }

    public function screen(): void
    {
        $this->authorize();
        if (!function_exists('wc_get_orders') || !extension_loaded('intl') || !extension_loaded('mbstring')) {
            wp_die('برای نمایش فاکتورها، ووکامرس و افزونه‌های PHP با نام Intl و Mbstring را فعال کنید.', '', ['response' => 503]);
        }
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if (!in_array($method, ['GET', 'POST'], true)) {
            wp_die('روش درخواست معتبر نیست.', '', ['response' => 405]);
        }
        if ($method === 'POST' && !wp_verify_nonce(self::field($_POST, 'csrf'), self::NONCE)) {
            wp_die('درخواست معتبر نیست. صفحه را دوباره باز کنید.', '', ['response' => 403]);
        }
        $route = self::field($_GET, 'view', 'orders');
        if (!in_array($route, ['orders', 'invoice', 'pdf', 'mark', 'unmark', 'print'], true)) {
            wp_die('صفحه پیدا نشد.', '', ['response' => 404]);
        }
        if (in_array($route, ['pdf', 'mark', 'unmark', 'print'], true) && $method !== 'POST') {
            wp_die('این عملیات از فرم سفارش‌ها انجام می‌شود.', '', ['response' => 405]);
        }
        nocache_headers();
        header('X-Frame-Options: SAMEORIGIN');
        header('X-Content-Type-Options: nosniff');
        header("Content-Security-Policy: default-src 'self'; frame-ancestors 'self'; base-uri 'none'; form-action 'self'");
        header('Content-Type: text/html; charset=utf-8');

        try {
            global $wpdb;
            $view = new View($this->root, $this->assets . 'assets/');
            $woo = new WooRepository();
            $store = new PrintStore($wpdb);
            $zone = new DateTimeZone('Asia/Tehran');
            $csrf = wp_create_nonce(self::NONCE);
            $data = compact('zone', 'csrf');
            if ($route === 'orders') {
                echo $view->render('orders', ['title' => 'سفارش‌ها'] + $this->orderList($woo, $store) + $data);
            } else {
                $this->invoices($route, $method === 'POST', $woo, $store, $view, $data);
            }
        } catch (RuntimeException $error) {
            wp_die(esc_html($error->getMessage()), '', ['response' => 500]);
        } catch (\Throwable $error) {
            error_log('WooPanel Invoices: ' . $error::class . ' in ' . basename($error->getFile()) . ':' . $error->getLine());
            wp_die('اجرای عملیات چاپ یا ساخت PDF با خطا روبه‌رو شد.', '', ['response' => 500]);
        }
        exit;
    }

    public static function url(array $query = []): string
    {
        return admin_url('admin-post.php') . '?' . http_build_query(['action' => self::ACTION] + $query, '', '&', PHP_QUERY_RFC3986);
    }

    private function orderList(WooRepository $woo, PrintStore $store): array
    {
        $page = max(1, min(1_000_000, (int) self::field($_GET, 'page', '1')));
        $size = (int) self::field($_GET, 'size', '20');
        $size = in_array($size, [20, 50, 100], true) ? $size : 20;
        $status = self::field($_GET, 'status');
        $search = mb_substr(trim(self::field($_GET, 'q')), 0, 200);
        $printed = self::field($_GET, 'printed');
        $printed = in_array($printed, ['yes', 'no'], true) ? $printed : '';
        [$orders, $total] = $woo->search($status, $search, $printed, $printed === '' ? [] : $store->ids(), $page, $size);
        $tracking = $store->forOrders(array_column($orders, 'id'));
        $statuses = wc_get_order_statuses();

        return compact('orders', 'total', 'page', 'size', 'status', 'search', 'printed', 'tracking', 'statuses');
    }

    private function invoices(string $route, bool $post, WooRepository $woo, PrintStore $store, View $view, array $data): void
    {
        $source = $post ? $_POST : $_GET;
        $ids = is_array($source['ids'] ?? null) ? $source['ids'] : explode(',', self::field($source, 'ids'));
        if ($route === 'pdf' && isset($_POST['single_id'])) {
            $ids = [self::field($_POST, 'single_id')];
        }
        $ids = array_values(array_unique(array_filter(array_map(
            static fn(mixed $id): int => is_scalar($id) ? (int) filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : 0,
            $ids,
        ))));
        if ($ids === [] || count($ids) > 100) {
            wp_die('بین یک تا صد سفارش انتخاب کنید.', '', ['response' => 422]);
        }
        sort($ids, SORT_NUMERIC);
        $orders = $woo->orders($ids);
        if ($orders === []) {
            wp_die('سفارشی پیدا نشد.', '', ['response' => 404]);
        }
        $ids = array_column($orders, 'id');
        $invoice = apply_filters('woopanel_invoices_sender', [
            'title' => 'B E N I C O', 'subtitle' => 'BY  BEHNAZ  &  BAHAR',
            'sender' => 'مزون BENICO', 'postbox' => '14875/139',
        ]);
        $data += compact('orders', 'invoice') + ['title' => 'فاکتورها'];
        if ($route === 'pdf') {
            if (!extension_loaded('gd') || !is_readable($this->root . '/pdf-vendor/autoload.php')) {
                wp_die('برای تولید PDF، افزونهٔ PHP با نام GD و بستهٔ کامل چاپ فاکتور لازم است.', '', ['response' => 503]);
            }
            require_once $this->root . '/pdf-vendor/autoload.php';
            $pdf = InvoicePdf::render($this->root, $view, $data);
            if (!isset($_POST['single_id'])) {
                $store->update($ids, true);
            }
            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="invoices-' . gmdate('Ymd-His') . '.pdf"');
            echo $pdf;
            return;
        }
        if (in_array($route, ['mark', 'unmark', 'print'], true)) {
            $store->update($ids, $route !== 'unmark');
            $target = $route === 'print' || self::field($source, 'return') === 'invoice'
                ? ['view' => 'invoice', 'ids' => implode(',', $ids)] : ['view' => 'orders'];
            if ($route === 'print') {
                $target['print'] = '1';
            }
            wp_safe_redirect(self::url($target), 303, 'WooPanel Invoices');
            return;
        }
        $tracking = $store->forOrders($ids);
        $autoPrint = !$post && self::field($_GET, 'print') === '1';
        echo $view->render('invoices', $data + compact('tracking', 'autoPrint'));
    }

    private function allowed(): bool
    {
        return is_user_logged_in() && current_user_can('manage_options')
            && (in_array('administrator', wp_get_current_user()->roles, true) || (is_multisite() && is_super_admin()));
    }

    private function authorize(): void
    {
        if (!$this->allowed()) {
            wp_die('این بخش فقط برای مدیران وردپرس در دسترس است.', '', ['response' => 403]);
        }
    }

    private static function field(array $source, string $key, string $default = ''): string
    {
        return is_string($source[$key] ?? null) ? wp_unslash($source[$key]) : $default;
    }
}
