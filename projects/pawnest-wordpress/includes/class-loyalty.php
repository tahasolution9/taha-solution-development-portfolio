<?php
/**
 * PawPoints loyalty programme: earn on orders, redeem at checkout, tiers.
 *
 * Rules (shared with the demo via Rules constants): 1 point per $1 spent,
 * every 200 points redeemable for $10 off. Every balance change is written
 * to an audit log so support can always answer "where did my points go?".
 *
 * @package PawNest
 */

declare(strict_types=1);

namespace PawNest;

defined('ABSPATH') || exit;

final class Loyalty
{
    private const META_KEY = '_pawnest_points';

    /** Membership tiers by lifetime balance, as shown in the demo. */
    private const TIERS = [
        1000 => 'Gold member 🏆',
        500  => 'Silver member 🥈',
        0    => 'Bronze member 🥉',
    ];

    public static function register_hooks(): void
    {
        // Earn when an order is paid/completed — never on pending orders.
        add_action('woocommerce_order_status_completed', [self::class, 'earn_for_order']);
        add_action('woocommerce_order_status_processing', [self::class, 'earn_for_order']);

        // Redeem: customer ticks "Redeem 200 PawPoints" in the cart; the
        // choice is stored in the WooCommerce session and applied as a fee.
        add_action('woocommerce_cart_calculate_fees', [self::class, 'apply_redemption']);
        add_action('woocommerce_checkout_order_processed', [self::class, 'settle_redemption']);
    }

    public static function balance(int $user_id): int
    {
        return max(0, (int) get_user_meta($user_id, self::META_KEY, true));
    }

    public static function tier(int $user_id): string
    {
        $balance = self::balance($user_id);
        foreach (self::TIERS as $threshold => $label) {
            if ($balance >= $threshold) {
                return $label;
            }
        }
        return self::TIERS[0];
    }

    /** Progress (0–100) toward the next tier, for the account progress bar. */
    public static function tier_progress(int $user_id): int
    {
        $balance = self::balance($user_id);
        $next    = $balance >= 1000 ? 1000 : ($balance >= 500 ? 1000 : 500);

        return (int) min(100, round($balance / $next * 100));
    }

    /**
     * Award points for a paid order: 1 point per whole $1 of subtotal
     * (shipping excluded), matching the demo's order-confirmation maths.
     * Idempotent per order via an order meta flag, because both the
     * "processing" and "completed" transitions can fire.
     */
    public static function earn_for_order(int $order_id): void
    {
        $order = wc_get_order($order_id);
        if (! $order || $order->get_meta('_pawnest_points_awarded')) {
            return;
        }

        $user_id = $order->get_customer_id();
        if (! $user_id) {
            return; // Guest checkout earns nothing; account is encouraged.
        }

        $points = (int) floor((float) $order->get_subtotal()) * Rules::POINTS_PER_DOLLAR;
        if ($points > 0) {
            self::adjust($user_id, $points, 'order', $order_id);
        }

        $order->update_meta_data('_pawnest_points_awarded', $points);
        $order->save();
    }

    /**
     * Apply the $10 redemption as a negative cart fee when the customer
     * opted in and actually holds at least 200 points. The balance check
     * runs here, server-side — the demo's client-side block is only UX.
     */
    public static function apply_redemption(\WC_Cart $cart): void
    {
        if (! is_user_logged_in() || ! WC()->session?->get('pawnest_redeem_points')) {
            return;
        }

        if (self::balance(get_current_user_id()) < Rules::POINTS_REDEEM_BLOCK) {
            WC()->session->set('pawnest_redeem_points', false);
            wc_add_notice(
                sprintf('You need %d PawPoints to redeem $10 off.', Rules::POINTS_REDEEM_BLOCK),
                'error'
            );
            return;
        }

        $cart->add_fee(
            __('PawPoints redeemed (200 pts)', 'pawnest'),
            -Rules::POINTS_REDEEM_VALUE
        );
    }

    /** Deduct the redeemed points once the order is actually placed. */
    public static function settle_redemption(int $order_id): void
    {
        if (! WC()->session?->get('pawnest_redeem_points')) {
            return;
        }

        $order = wc_get_order($order_id);
        if ($order && $order->get_customer_id()) {
            self::adjust(
                $order->get_customer_id(),
                -Rules::POINTS_REDEEM_BLOCK,
                'redemption',
                $order_id
            );
        }

        WC()->session->set('pawnest_redeem_points', false);
    }

    /**
     * Single choke point for balance changes: updates user meta and writes
     * an audit row. Balances are clamped at zero.
     */
    public static function adjust(int $user_id, int $delta, string $reason, int $reference_id = 0): int
    {
        global $wpdb;

        $new_balance = max(0, self::balance($user_id) + $delta);
        update_user_meta($user_id, self::META_KEY, $new_balance);

        $wpdb->insert($wpdb->prefix . 'pawnest_points_log', [
            'user_id'      => $user_id,
            'delta'        => $delta,
            'balance'      => $new_balance,
            'reason'       => $reason, // order | redemption | adjustment
            'reference_id' => $reference_id,
            'created_at'   => current_time('mysql'),
        ]);

        return $new_balance;
    }

    public static function create_log_table(): void
    {
        global $wpdb;

        $table   = $wpdb->prefix . 'pawnest_points_log';
        $charset = $wpdb->get_charset_collate();

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta("CREATE TABLE {$table} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id BIGINT UNSIGNED NOT NULL,
            delta INT NOT NULL,
            balance INT NOT NULL,
            reason VARCHAR(32) NOT NULL,
            reference_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            KEY user_id (user_id)
        ) {$charset};");
    }
}
