<?php
// If this file is called directly, abort.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Get the details of a subscription status.
 */
function merii_rcm_get_status_details( $status ) {
    $statuses = [
        'demo' => ['label' => 'Demo', 'color' => '#ff9800'],
        'active' => ['label' => 'Active', 'color' => '#4caf50'],
        'expiring_soon' => ['label' => 'Expiring Soon', 'color' => '#2196f3'],
        'on_hold' => ['label' => 'On Hold', 'color' => '#9c27b0'],
        'suspended' => ['label' => 'Suspended', 'color' => '#f44336'],
        'none' => ['label' => 'No Plan', 'color' => '#757575'],
    ];
    return $statuses[$status] ?? $statuses['none'];
}

/**
 * Determines the correct status for a business based on its subscription data.
 * @param int $business_id The ID of the business post.
 * @return string The calculated status key.
 */
function merii_rcm_calculate_business_status( $business_id ) {
    $expire_date_str = get_post_meta( $business_id, '_merii_rcm_expire_date', true );
    $current_plan_id = get_post_meta( $business_id, '_merii_rcm_subscription_id', true );
    
    if ( empty( $current_plan_id ) ) return 'none';

    if ( empty( $expire_date_str ) ) {
        $post_date = get_the_date('Y-m-d', $business_id);
        $expire_date = new DateTime($post_date);
        $expire_date->modify('+1 day');
        if (new DateTime() > $expire_date) return 'suspended';
        return 'demo';
    }

    $expire_date = new DateTime( $expire_date_str );
    $now = new DateTime();
    $diff = $now->diff($expire_date);

    if ( $now > $expire_date ) {
        if ( $diff->days <= 3 ) return 'on_hold';
        else return 'suspended';
    }

    if ( $diff->days <= 5 ) return 'expiring_soon';

    return 'active';
}

/**
 * Daily cron job to update all business statuses.
 */
function merii_rcm_update_all_statuses_daily() {
    $businesses = get_posts([
        'post_type' => 'merii_rcm_restaurant',
        'numberposts' => -1,
        'post_status' => 'any',
    ]);

    foreach ($businesses as $business) {
        $new_status = merii_rcm_calculate_business_status($business->ID);
        update_post_meta($business->ID, '_merii_rcm_status', $new_status);
    }
}
add_action('merii_rcm_daily_status_update', 'merii_rcm_update_all_statuses_daily');

/**
 * Set default status for a new business.
 */
function merii_rcm_set_default_status_on_create( $post_id, $post, $update ) {
    if ( $post->post_type === 'merii_rcm_restaurant' && !$update ) {
        update_post_meta( $post_id, '_merii_rcm_status', 'demo' );
    }
}
add_action( 'wp_insert_post', 'merii_rcm_set_default_status_on_create', 10, 3 );
