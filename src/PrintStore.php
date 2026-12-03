<?php

declare(strict_types=1);

namespace WooPanelInvoices;

use RuntimeException;
use wpdb;

final class PrintStore
{
    private const VERSION = '1';
    private const OPTION = 'woopanel_invoices_schema';
    private string $table;

    public function __construct(private readonly wpdb $db)
    {
        $this->table = self::table($db);
        if (get_option(self::OPTION) !== self::VERSION) {
            self::install();
        }
    }

    public static function install(): void
    {
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        $table = self::table($wpdb);
        $charset = $wpdb->get_charset_collate();
        dbDelta("CREATE TABLE $table (
            order_id bigint(20) unsigned NOT NULL,
            printed_at datetime NOT NULL,
            print_count bigint(20) unsigned NOT NULL DEFAULT 1,
            PRIMARY KEY  (order_id)
        ) ENGINE=InnoDB $charset;");
        if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table))) !== $table) {
            throw new RuntimeException('ساخت جدول سابقهٔ چاپ امکان‌پذیر نبود.');
        }
        update_option(self::OPTION, self::VERSION, false);
    }

    public function ids(): array
    {
        $rows = $this->db->get_col($this->db->prepare('SELECT order_id FROM %i', $this->table));
        if ($this->db->last_error !== '') {
            throw new RuntimeException('خواندن سابقهٔ چاپ ممکن نبود.');
        }

        return array_map('intval', $rows);
    }

    public function forOrders(array $ids): array
    {
        if ($ids === []) {
            return [];
        }
        $slots = implode(',', array_fill(0, count($ids), '%d'));
        $rows = $this->db->get_results($this->db->prepare("SELECT * FROM %i WHERE order_id IN ($slots)", $this->table, ...$ids), ARRAY_A);
        if ($this->db->last_error !== '') {
            throw new RuntimeException('خواندن سابقهٔ چاپ ممکن نبود.');
        }

        return array_column($rows, null, 'order_id');
    }

    public function update(array $ids, bool $printed): void
    {
        if ($ids === []) {
            return;
        }
        if ($printed) {
            $slots = implode(',', array_fill(0, count($ids), '(%d,%s,1)'));
            $values = [$this->table];
            $now = gmdate('Y-m-d H:i:s');
            foreach ($ids as $id) {
                $values[] = $id;
                $values[] = $now;
            }
            $sql = $this->db->prepare("INSERT INTO %i (order_id,printed_at,print_count) VALUES $slots
                ON DUPLICATE KEY UPDATE printed_at=VALUES(printed_at), print_count=print_count+1", ...$values);
        } else {
            $slots = implode(',', array_fill(0, count($ids), '%d'));
            $sql = $this->db->prepare("DELETE FROM %i WHERE order_id IN ($slots)", $this->table, ...$ids);
        }
        if ($this->db->query($sql) === false) {
            throw new RuntimeException('ذخیرهٔ سابقهٔ چاپ ممکن نبود.');
        }
    }

    private static function table(wpdb $db): string
    {
        return $db->prefix . 'woopanel_invoice_prints';
    }
}
