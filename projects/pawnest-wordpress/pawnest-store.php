<?php
/**
 * Plugin Name:       PawNest Store
 * Description:       Pet store + veterinary booking platform for PawNest:
 *                    pet profiles, vet appointments, vaccination reminders,
 *                    grooming, autoship discounts and PawPoints loyalty on
 *                    top of WordPress + WooCommerce.
 * Version:           1.0.0
 * Author:            Taha Solutions
 * Requires at least: 6.4
 * Requires PHP:      8.2
 * WC requires at least: 8.0
 *
 * Concept build — fictional brand, demo data. This file is representative
 * production code for portfolio review; the customer-facing experience is
 * recreated in docs/demos/pawnest-wordpress/index.html.
 *
 * @package PawNest
 */

declare(strict_types=1);

namespace PawNest;

defined('ABSPATH') || exit;

define('PAWNEST_VERSION', '1.0.0');
define('PAWNEST_DIR', plugin_dir_path(__FILE__));

/**
 * Shared business rules. These mirror the values used by the interactive
 * demo so the storefront and the server can never disagree on pricing.
 */
final class Rules
{
    public const FREE_SHIPPING_THRESHOLD = 50.00; // USD
    public const FLAT_SHIPPING           = 4.99;
    public const COUPON_CODE             = 'PAW10';
    public const COUPON_PERCENT          = 10;
    public const AUTOSHIP_PERCENT        = 15;
    public const POINTS_PER_DOLLAR       = 1;
    public const POINTS_REDEEM_BLOCK     = 200;   // points …
    public const POINTS_REDEEM_VALUE     = 10.00; // … worth this many USD
}

require_once PAWNEST_DIR . 'includes/class-booking.php';
require_once PAWNEST_DIR . 'includes/class-loyalty.php';
require_once PAWNEST_DIR . 'includes/class-rest-api.php';

/**
 * Plugin bootstrap: registers post types, WooCommerce hooks, the launch
 * coupon and the daily vaccination-reminder cron.
 */
final class Plugin
{
    public static function boot(): void
    {
        add_action('init', [self::class, 'register_post_types']);
        add_action('init', [self::class, 'maybe_create_coupon']);
        add_action('rest_api_init', [Rest_Api::class, 'register_routes']);
        add_action('pawnest_daily_reminders', [self::class, 'send_due_reminders']);

        // Autoship: 15% off subscription line items in the cart.
        add_action('woocommerce_cart_calculate_fees', [self::class, 'autoship_discount']);

        // Loyalty: earn on completed orders, redeem as a cart discount.
        Loyalty::register_hooks();

        register_activation_hook(__FILE__, [self::class, 'activate']);
        register_deactivation_hook(__FILE__, [self::class, 'deactivate']);
    }

    public static function activate(): void
    {
        self::register_post_types();
        flush_rewrite_rules();

        if (! wp_next_scheduled('pawnest_daily_reminders')) {
            wp_schedule_event(time(), 'daily', 'pawnest_daily_reminders');
        }

        Loyalty::create_log_table();
    }

    public static function deactivate(): void
    {
        wp_clear_scheduled_hook('pawnest_daily_reminders');
        flush_rewrite_rules();
    }

    /**
     * Custom post types backing the customer account area.
     * All are private: customers only ever see their own records, enforced
     * by the REST layer and account templates querying by `_owner_id`.
     */
    public static function register_post_types(): void
    {
        $private = [
            'public'              => false,
            'show_ui'             => true,
            'show_in_rest'        => false, // exposed via pawnest/v1 instead
            'exclude_from_search' => true,
            'supports'            => ['title', 'author', 'custom-fields'],
            'capability_type'     => 'post',
            'map_meta_cap'        => true,
        ];

        register_post_type('pawnest_pet', $private + [
            'labels' => ['name' => 'Pet Profiles', 'singular_name' => 'Pet Profile'],
        ]);
        register_post_type('pawnest_appointment', $private + [
            'labels' => ['name' => 'Vet Appointments', 'singular_name' => 'Appointment'],
        ]);
        register_post_type('pawnest_vaccination', $private + [
            'labels' => ['name' => 'Vaccination Reminders', 'singular_name' => 'Reminder'],
        ]);
    }

    /**
     * Create the PAW10 launch coupon (10% off) once, if it does not exist.
     * In the demo the same code is validated client-side; here WooCommerce
     * owns validation, usage limits and expiry.
     */
    public static function maybe_create_coupon(): void
    {
        if (! class_exists('WC_Coupon') || get_option('pawnest_coupon_created')) {
            return;
        }

        $coupon = new \WC_Coupon();
        $coupon->set_code(Rules::COUPON_CODE);
        $coupon->set_discount_type('percent');
        $coupon->set_amount(Rules::COUPON_PERCENT);
        $coupon->set_description('PawNest launch offer — 10% off your first order.');
        $coupon->set_individual_use(false);
        $coupon->save();

        update_option('pawnest_coupon_created', 1);
    }

    /**
     * Apply the 15% autoship saving as a negative cart fee, calculated only
     * over line items flagged as subscriptions (`_pawnest_autoship` cart
     * item data, set when the customer toggles autoship on a product).
     */
    public static function autoship_discount(\WC_Cart $cart): void
    {
        if (is_admin() && ! wp_doing_ajax()) {
            return;
        }

        $subscription_subtotal = 0.0;
        foreach ($cart->get_cart() as $item) {
            if (! empty($item['pawnest_autoship'])) {
                $subscription_subtotal += (float) $item['line_subtotal'];
            }
        }

        if ($subscription_subtotal > 0) {
            $saving = round($subscription_subtotal * Rules::AUTOSHIP_PERCENT / 100, 2);
            $cart->add_fee(__('Autoship saving (15%)', 'pawnest'), -$saving);
        }
    }

    /**
     * Daily cron: email owners whose pets have a vaccination due within
     * 14 days (the same window the demo flags with an amber badge) and
     * that has not been marked complete.
     */
    public static function send_due_reminders(): void
    {
        $today   = new \DateTimeImmutable('today', wp_timezone());
        $horizon = $today->modify('+14 days')->format('Y-m-d');

        $due = get_posts([
            'post_type'      => 'pawnest_vaccination',
            'posts_per_page' => 200,
            'meta_query'     => [
                ['key' => '_due_date', 'value' => $horizon, 'compare' => '<=', 'type' => 'DATE'],
                ['key' => '_done', 'value' => '1', 'compare' => '!='],
                ['key' => '_reminded_at', 'compare' => 'NOT EXISTS'],
            ],
        ]);

        foreach ($due as $reminder) {
            $owner = get_userdata((int) get_post_meta($reminder->ID, '_owner_id', true));
            if (! $owner) {
                continue;
            }

            $pet     = get_post_meta($reminder->ID, '_pet_name', true);
            $vaccine = get_post_meta($reminder->ID, '_vaccine', true);
            $date    = get_post_meta($reminder->ID, '_due_date', true);

            wp_mail(
                $owner->user_email,
                sprintf('Vaccination reminder: %s is due soon', $pet),
                sprintf(
                    "Hi %s,\n\n%s's %s vaccination is due on %s. "
                    . "Book a vet visit in under two minutes on PawNest.\n\n— The PawNest team",
                    $owner->display_name,
                    $pet,
                    $vaccine,
                    $date
                )
            );

            update_post_meta($reminder->ID, '_reminded_at', $today->format('Y-m-d'));
        }
    }
}

Plugin::boot();
