<?php
/**
 * Plugin Name:       WoodMart Custom Thank You Page
 * Plugin URI:        https://absoftlab.com/portfolio
 * Description:       Automatically creates and uses a custom WooCommerce Thank You page styled for WoodMart, showing Bengali order details.
 * Version:           2.2.0
 * Author:            absoftlab
 * Author URI:        https://absoftlab.com
 * License:           GPL-2.0-or-later
 * Text Domain:       woodmart-custom-thank-you
 *
 * @package WoodMart_Custom_Thank_You
 */

if (! defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

// -----------------------------------------------------------------------------
// Constants
// -----------------------------------------------------------------------------
define('WCTY_VERSION', '2.2.0');
define('WCTY_PLUGIN_FILE', __FILE__);
define('WCTY_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('WCTY_PLUGIN_URL', plugin_dir_url(__FILE__));
define('WCTY_OPTION_PAGE_ID', 'wcty_page_id');

// -----------------------------------------------------------------------------
// Helpers
// -----------------------------------------------------------------------------
if (! function_exists('wcty_wc_active')) {
    /**
     * Check if WooCommerce is active.
     *
     * @return bool
     */
    function wcty_wc_active()
    {
        return class_exists('WooCommerce');
    }
}

// -----------------------------------------------------------------------------
// Activation / Deactivation
// -----------------------------------------------------------------------------

/**
 * Plugin activation callback.
 * - Creates the "ধন্যবাদ" page with slug 'thank-you-custom' if not present.
 * - Sets content to our shortcode.
 * - Saves page ID in an option for later use.
 * - Flushes rewrite rules.
 */
function wcty_activate()
{
    // Desired properties
    $title     = 'ধন্যবাদ';
    $slug      = 'thank-you-custom';
    $shortcode = '[woodmart_custom_thank_you_page]';

    // Try to find an existing page by path/slug.
    $page = get_page_by_path($slug, OBJECT, 'page');

    if ($page) {
        // Ensure it contains our shortcode so it's functional.
        if (strpos($page->post_content, $shortcode) === false) {
            wp_update_post([
                'ID'           => $page->ID,
                'post_content' => $shortcode,
            ]);
        }
        $page_id = $page->ID;
    } else {
        // Create a brand new page.
        $page_id = wp_insert_post([
            'post_title'   => $title,
            'post_name'    => $slug,
            'post_type'    => 'page',
            'post_status'  => 'publish',
            'post_content' => $shortcode,
            'post_excerpt' => '',
            'post_author'  => get_current_user_id(),
        ]);
    }

    if ($page_id && ! is_wp_error($page_id)) {
        update_option(WCTY_OPTION_PAGE_ID, intval($page_id));
    }

    flush_rewrite_rules();
}
register_activation_hook(__FILE__, 'wcty_activate');

/**
 * Plugin deactivation callback.
 * - Keeps the page (non-destructive), but you can remove the option.
 * - Flushes rewrite rules.
 */
function wcty_deactivate()
{
    delete_option(WCTY_OPTION_PAGE_ID);
    flush_rewrite_rules();
}
register_deactivation_hook(__FILE__, 'wcty_deactivate');

// -----------------------------------------------------------------------------
// Assets
// -----------------------------------------------------------------------------

/**
 * Enqueue CSS only on our custom Thank You page.
 */
function wcty_enqueue_assets()
{
    $page_id = intval(get_option(WCTY_OPTION_PAGE_ID));
    if ($page_id && is_page($page_id)) {
        wp_enqueue_style(
            'wcty-styles',
            WCTY_PLUGIN_URL . 'css/styles.css',
            [],
            WCTY_VERSION
        );
    }
}
add_action('wp_enqueue_scripts', 'wcty_enqueue_assets');

// -----------------------------------------------------------------------------
// Shortcode
// -----------------------------------------------------------------------------

/**
 * Register the main shortcode that renders the Thank You page content.
 *
 * Usage: [woodmart_custom_thank_you_page]
 */
function wcty_register_shortcode()
{
    add_shortcode('woodmart_custom_thank_you_page', 'wcty_shortcode_render');
}
add_action('init', 'wcty_register_shortcode');

/**
 * Shortcode callback to render custom Thank You page.
 *
 * This reads order data from the URL (?order=ID&key=ORDER_KEY) and outputs
 * a Bengali, WoodMart-friendly layout with order details.
 *
 * @return string
 */
function wcty_shortcode_render()
{
    ob_start();

    // Editable custom text (you can change this string as needed or via filter).
    $custom_text = apply_filters(
        'wcty_custom_text',
        'আপনার অর্ডারের জন্য আপনাকে অসংখ্য ধন্যবাদ। আপনার অর্ডারের সকল তথ্য নিচে দেওয়া হলো।'
    );

                                                                                          // Try to load the order using query vars.
    $order_id = isset($_GET['order']) ? absint($_GET['order']) : 0;                       // phpcs:ignore WordPress.Security.NonceVerification
    $key      = isset($_GET['key']) ? sanitize_text_field(wp_unslash($_GET['key'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification

    $order = null;
    if ($order_id && $key) {
        $order = wc_get_order($order_id);
        if ($order && $order->get_order_key() !== $key) {
            $order = null; // Key mismatch, don't expose data.
        }
    }

    $template = WCTY_PLUGIN_DIR . 'templates/thank-you.php';
    if (file_exists($template)) {
        include $template; // This template echoes the markup.
    } else {
        echo '<div class="wcty-container">';
        echo '<h2>আপনার অর্ডার সফল হয়েছে!</h2>';
        echo '<p>' . esc_html($custom_text) . '</p>';
        echo '</div>';
    }

    return ob_get_clean();
}

// -----------------------------------------------------------------------------
// Redirect WooCommerce "Order Received" (Thank You) URL to our custom page
// -----------------------------------------------------------------------------

/**
 * Filter the WooCommerce "Order received" URL to point at our custom page.
 *
 * This effectively "sets" our page as the Thank You page.
 *
 * @param string   $return_url Original URL.
 * @param WC_Order $order      Order object.
 * @return string
 */
function wcty_override_thankyou_url($return_url, $order)
{
    $page_id = intval(get_option(WCTY_OPTION_PAGE_ID));
    if (! $page_id) {
        return $return_url;
    }

    $permalink = get_permalink($page_id);
    if (! $permalink) {
        return $return_url;
    }

    // Pass order ID and order key so our shortcode can render the details securely.
    $args = [
        'order' => $order instanceof WC_Order ? $order->get_id() : 0,
        'key'   => $order instanceof WC_Order ? $order->get_order_key() : '',
    ];

    $custom_url = add_query_arg($args, $permalink);
    return $custom_url ? $custom_url : $return_url;
}
add_filter('woocommerce_get_checkout_order_received_url', 'wcty_override_thankyou_url', 10, 2);

// -----------------------------------------------------------------------------
// Admin Notice if WooCommerce is missing
// -----------------------------------------------------------------------------

/**
 * Warn admins if WooCommerce is not active.
 */
function wcty_admin_notice_woo_missing()
{
    if (current_user_can('manage_options') && ! wcty_wc_active()) {
        echo '<div class="notice notice-warning"><p>';
        echo esc_html__('WoodMart Custom Thank You Page: WooCommerce is not active. Please activate WooCommerce to use the custom Thank You page.', 'woodmart-custom-thank-you');
        echo '</p></div>';
    }
}
add_action('admin_notices', 'wcty_admin_notice_woo_missing');
