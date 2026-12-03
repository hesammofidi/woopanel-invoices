<?php

declare(strict_types=1);

namespace WooPanelInvoices;

use WC_Order;
use WC_Order_Item_Product;

final class WooRepository
{
    public function search(string $status, string $search, string $printed, array $printedIds, int $page, int $size): array
    {
        $statuses = array_keys(wc_get_order_statuses());
        if ($status !== '' && !in_array($status, $statuses, true)) {
            return [[], 0];
        }
        $args = ['type' => 'shop_order', 'status' => $status === '' ? $statuses : [$status],
            'orderby' => 'date', 'order' => 'DESC'];
        $tokens = preg_split('/\s+/u', Text::digits($search), 20, PREG_SPLIT_NO_EMPTY) ?: [];
        if ($tokens === [] && ($printed === '' || ($printed === 'no' && $printedIds === []))) {
            $result = wc_get_orders($args + ['limit' => $size, 'paged' => $page, 'paginate' => true]);
            return [array_map($this->mapOrder(...), $result->orders), (int) $result->total];
        }
        if ($printed === 'yes' && $printedIds === []) {
            return [[], 0];
        }
        $marked = array_fill_keys($printedIds, true);
        $found = [];
        $total = 0;
        $chunk = 1;
        $skip = ($page - 1) * $size;
        do {
            $orders = wc_get_orders($args + ['limit' => 100, 'paged' => $chunk++]);
            foreach ($orders as $order) {
                $id = $order->get_id();
                if ($printed !== '' && isset($marked[$id]) !== ($printed === 'yes')) {
                    continue;
                }
                if (!$this->matches($order, $tokens)) {
                    continue;
                }
                if ($total >= $skip && count($found) < $size) {
                    $found[] = $this->mapOrder($order);
                }
                $total++;
            }
        } while (count($orders) === 100);

        return [$found, $total];
    }

    public function orders(array $ids): array
    {
        $orders = [];
        foreach ($ids as $id) {
            $order = wc_get_order($id);
            if ($order && $order->get_type() === 'shop_order' && isset(wc_get_order_statuses()['wc-' . $order->get_status()])) {
                $orders[] = $this->mapOrder($order);
            }
        }

        return $orders;
    }

    private function matches(WC_Order $order, array $tokens): bool
    {
        $person = implode(' ', [
            $order->get_billing_first_name(), $order->get_billing_last_name(), $order->get_billing_phone(),
            $order->get_shipping_first_name(), $order->get_shipping_last_name(), $order->get_shipping_phone(),
        ]);
        $person = Text::digits($person);
        foreach ($tokens as $token) {
            if ($token !== (string) $order->get_id() && $token !== Text::digits((string) $order->get_order_number()) && mb_stripos($person, $token) === false) {
                return false;
            }
        }

        return true;
    }

    private function mapOrder(WC_Order $order): array
    {
        $billing = $order->get_address('billing');
        $shipping = $order->get_address('shipping');
        $useShipping = trim((string) ($shipping['first_name'] ?? '')) !== '' || trim((string) ($shipping['address_1'] ?? '')) !== '';
        $recipient = $useShipping ? $shipping : $billing;
        $recipient['state'] = $this->location((string) ($recipient['state'] ?? ''), true);
        $recipient['city'] = $this->location((string) ($recipient['city'] ?? ''), false);
        $phone = $useShipping ? $order->get_shipping_phone() : $order->get_billing_phone();
        $lines = [];
        foreach ($order->get_items() as $item) {
            if (!$item instanceof WC_Order_Item_Product) {
                continue;
            }
            $attributes = [];
            foreach ($item->get_formatted_meta_data() as $entry) {
                $key = html_entity_decode(wp_strip_all_tags($entry->display_key), ENT_QUOTES, 'UTF-8');
                $value = html_entity_decode(wp_strip_all_tags($entry->display_value), ENT_QUOTES, 'UTF-8');
                if ($key !== '' && $value !== '') {
                    $attributes[] = "$key: $value";
                }
            }
            $lines[] = ['name' => $item->get_name(), 'qty' => (int) $item->get_quantity(), 'attributes' => implode('، ', $attributes)];
        }
        $date = $order->get_date_created('edit');
        $method = $order->get_payment_method('edit');

        return [
            'id' => $order->get_id(), 'number' => $order->get_order_number(), 'recipient' => $recipient,
            'phone' => $phone !== '' ? $phone : $order->get_billing_phone(),
            'status' => 'wc-' . $order->get_status(), 'date_utc' => $date ? gmdate('Y-m-d H:i:s', $date->getTimestamp()) : '',
            'total' => $order->get_total('edit'), 'lines' => $lines, 'note' => $order->get_customer_note('edit'),
            'methods' => implode('، ', array_unique(array_map(static fn($item): string => $item->get_name(), $order->get_items('shipping')))),
            'payment_title' => $order->get_payment_method_title('edit') ?: ($method ?: 'بدون درگاه (ثبت دستی)'),
        ];
    }

    private function location(string $value, bool $state): string
    {
        if (ctype_digit($value) && (int) $value > 0) {
            $term = get_term((int) $value);
            if ($term instanceof \WP_Term) {
                return $term->name;
            }
        }

        return $state ? Text::state($value) : $value;
    }
}
