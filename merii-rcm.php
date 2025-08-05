<?php
/**
 * Plugin Name:       Merii RCM
 * Description:       A complete Restaurant & Cafe Management (RCM) system for WordPress.
 * Version:           2.0.0
 * Author:            Mouheb Merii
 * Author URI:        https://mouhebmerii.tn/
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       merii-rcm
 */

// If this file is called directly, abort.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Define plugin constants
define( 'MERII_RCM_PATH', plugin_dir_path( __FILE__ ) );
define( 'MERII_RCM_URL', plugin_dir_url( __FILE__ ) );

// Core Plugin Setup
require_once MERII_RCM_PATH . 'includes/cpt-setup.php';
require_once MERII_RCM_PATH . 'includes/roles.php';
require_once MERII_RCM_PATH . 'includes/meta-boxes.php';
require_once MERII_RCM_PATH . 'includes/admin-menu.php';
require_once MERII_RCM_PATH . 'includes/admin-columns.php';

// Custom Post Type Definitions
require_once MERII_RCM_PATH . 'includes/subscription-cpt.php';
require_once MERII_RCM_PATH . 'includes/pending-subs-cpt.php';
require_once MERII_RCM_PATH . 'includes/product-classification.php';
require_once MERII_RCM_PATH . 'includes/products-cpt.php';
require_once MERII_RCM_PATH . 'includes/tables-cpt.php';
require_once MERII_RCM_PATH . 'includes/orders-cpt.php';
require_once MERII_RCM_PATH . 'includes/staff-cpt.php'; // New Staff CPT

// Business Logic
require_once MERII_RCM_PATH . 'includes/subscription-logic.php';
require_once MERII_RCM_PATH . 'includes/manage-bs.php';
require_once MERII_RCM_PATH . 'includes/bank-payment-methods.php';


/**
 * Load Elementor integration.
 */
add_action( 'plugins_loaded', function() {
    if ( did_action( 'elementor/loaded' ) ) {
        require_once MERII_RCM_PATH . 'includes/elementor/loader.php';
    }
} );

/**
 * Add rewrite rules for the table menu page.
 */
function merii_rcm_add_rewrite_rules() {
    add_rewrite_rule( '^table-menu/?$', 'index.php?merii_table_menu=1', 'top' );
}
add_action( 'init', 'merii_rcm_add_rewrite_rules' );

/**
 * Add query vars for the table menu.
 */
function merii_rcm_add_query_vars( $vars ) {
    $vars[] = 'merii_table_menu';
    return $vars;
}
add_filter( 'query_vars', 'merii_rcm_add_query_vars' );

/**
 * Template redirect for the table menu page.
 */
function merii_rcm_template_redirect() {
    if ( get_query_var( 'merii_table_menu' ) ) {
        $template_path = MERII_RCM_PATH . 'table-menu-template.php';
        if ( file_exists( $template_path ) ) {
            include $template_path;
            exit;
        }
    }
}
add_action( 'template_redirect', 'merii_rcm_template_redirect' );

/**
 * Plugin activation hook.
 */
function merii_rcm_activate() {
    // Register all CPTs
    merii_rcm_register_cpt();
    merii_rcm_register_subscription_cpt();
    merii_rcm_register_pending_sub_cpt();
    merii_rcm_register_product_classification_cpt();
    merii_rcm_register_product_cpt();
    merii_rcm_register_table_cpt();
    merii_rcm_register_order_cpt();
    merii_rcm_register_staff_cpt();

    // Add custom roles
    merii_rcm_add_business_owner_role();
    merii_rcm_add_staff_role();
    
    // Add rewrite rules and flush
    merii_rcm_add_rewrite_rules();
    flush_rewrite_rules();

    // Schedule cron job
    if ( ! wp_next_scheduled( 'merii_rcm_daily_status_update' ) ) {
        wp_schedule_event( time(), 'daily', 'merii_rcm_daily_status_update' );
    }

    // Create QR codes directory
    $upload_dir = wp_upload_dir();
    $qr_dir = $upload_dir['basedir'] . '/merii-qr-codes/';
    if ( ! is_dir( $qr_dir ) ) {
        wp_mkdir_p( $qr_dir );
    }
}
register_activation_hook( __FILE__, 'merii_rcm_activate' );

/**
 * Plugin deactivation hook.
 */
function merii_rcm_deactivate() {
    wp_clear_scheduled_hook( 'merii_rcm_daily_status_update' );
    merii_rcm_remove_business_owner_role();
    merii_rcm_remove_staff_role();
    flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'merii_rcm_deactivate' );

/**
 * Redirect staff users to the POS page on login.
 */
function merii_rcm_staff_login_redirect( $redirect_to, $request, $user ) {
    if ( isset( $user->roles ) && is_array( $user->roles ) && in_array( 'staff', $user->roles ) ) {
        // Find the business this staff member is linked to.
        $staff_posts = get_posts([
            'post_type' => 'merii_staff',
            'meta_key' => '_merii_staff_user_id',
            'meta_value' => $user->ID,
            'numberposts' => 1
        ]);

        if ( ! empty( $staff_posts ) ) {
            // Assuming your POS page has the slug 'pos'
            $pos_page_url = home_url( '/pos' ); 
            return $pos_page_url;
        }
    }
    return $redirect_to;
}
add_filter( 'login_redirect', 'merii_rcm_staff_login_redirect', 10, 3 );