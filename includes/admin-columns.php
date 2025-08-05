<?php
// If this file is called directly, abort.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Add custom columns to the Business CPT list view.
 */
function merii_rcm_add_business_columns( $columns ) {
    $new_columns = [];
    foreach ($columns as $key => $title) {
        $new_columns[$key] = $title;
        if ($key === 'title') {
            $new_columns['phone_number'] = __( 'Phone Number', 'merii-rcm' );
            $new_columns['subscription_plan'] = __( 'Plan', 'merii-rcm' );
            $new_columns['status'] = __( 'Status', 'merii-rcm' );
            $new_columns['expire_date'] = __( 'Expires On', 'merii-rcm' );
        }
    }
    return $new_columns;
}
add_filter( 'manage_merii_rcm_restaurant_posts_columns', 'merii_rcm_add_business_columns' );

/**
 * Populate the custom columns with data.
 */
function merii_rcm_render_business_columns( $column, $post_id ) {
    switch ( $column ) {
        case 'phone_number':
            echo esc_html( get_post_meta( $post_id, '_merii_rcm_phone', true ) );
            break;
        case 'subscription_plan':
            $plan_id = get_post_meta( $post_id, '_merii_rcm_subscription_id', true );
            echo $plan_id ? esc_html( get_the_title( $plan_id ) ) : 'N/A';
            break;
        case 'status':
            $status = get_post_meta( $post_id, '_merii_rcm_status', true );
            if ($status) {
                $status_details = merii_rcm_get_status_details( $status );
                echo '<span class="rcm-status-badge" style="display:inline-block;padding:4px 8px;border-radius:12px;color:#fff;background-color:' . esc_attr($status_details['color']) . ';">' . esc_html($status_details['label']) . '</span>';
            }
            break;
        case 'expire_date':
            $expire_date_str = get_post_meta( $post_id, '_merii_rcm_expire_date', true );
            echo $expire_date_str ? esc_html( date_format( date_create($expire_date_str), 'Y/m/d' ) ) : 'N/A';
            break;
    }
}
add_action( 'manage_merii_rcm_restaurant_posts_custom_column', 'merii_rcm_render_business_columns', 10, 2 );

/**
 * Make custom columns sortable.
 */
function merii_rcm_make_columns_sortable( $columns ) {
    $columns['subscription_plan'] = '_merii_rcm_subscription_id';
    $columns['status'] = '_merii_rcm_status';
    $columns['expire_date'] = '_merii_rcm_expire_date';
    return $columns;
}
add_filter( 'manage_edit-merii_rcm_restaurant_sortable_columns', 'merii_rcm_make_columns_sortable' );

/**
 * Add filtering dropdowns to the list view.
 */
function merii_rcm_add_column_filters( $post_type ) {
    if ( 'merii_rcm_restaurant' === $post_type ) {
        // Filter by Subscription Plan
        $plans = get_posts(['post_type' => 'merii_rcm_sub', 'numberposts' => -1]);
        $current_plan = $_GET['subscription_plan_filter'] ?? '';
        echo '<select name="subscription_plan_filter"><option value="">All Plans</option>';
        foreach ($plans as $plan) {
            printf( '<option value="%s"%s>%s</option>', esc_attr($plan->ID), selected($current_plan, $plan->ID, false), esc_html($plan->post_title) );
        }
        echo '</select>';

        // Filter by Status
        $statuses = ['demo', 'active', 'expiring_soon', 'on_hold', 'suspended', 'none'];
        $current_status = $_GET['status_filter'] ?? '';
        echo '<select name="status_filter"><option value="">All Statuses</option>';
        foreach ($statuses as $status) {
            $details = merii_rcm_get_status_details($status);
            printf( '<option value="%s"%s>%s</option>', esc_attr($status), selected($current_status, $status, false), esc_html($details['label']) );
        }
        echo '</select>';
    }
}
add_action( 'restrict_manage_posts', 'merii_rcm_add_column_filters' );

/**
 * Modifies the main query on the "All Businesses" admin page to handle custom filtering and searching.
 */
function merii_rcm_admin_list_query_modifications( $query ) {
    if ( ! is_admin() || ! $query->is_main_query() || $query->get('post_type') !== 'merii_rcm_restaurant' ) {
        return;
    }

    // --- Filtering Logic ---
    $meta_query = $query->get('meta_query') ?: [];
    if ( ! empty( $_GET['subscription_plan_filter'] ) ) {
        $meta_query[] = ['key' => '_merii_rcm_subscription_id', 'value' => sanitize_text_field($_GET['subscription_plan_filter'])];
    }
    if ( ! empty( $_GET['status_filter'] ) ) {
        $meta_query[] = ['key' => '_merii_rcm_status', 'value' => sanitize_text_field($_GET['status_filter'])];
    }
    if (count($meta_query) > 1) { $meta_query['relation'] = 'AND'; }
    if (!empty($meta_query)) { $query->set('meta_query', $meta_query); }

    // --- Comprehensive Search Logic ---
    $search_term = $query->get( 's' );
    if ( $search_term ) {
        add_filter( 'posts_join', 'merii_rcm_advanced_search_join' );
        add_filter( 'posts_where', 'merii_rcm_advanced_search_where' );
        add_filter( 'posts_distinct', 'merii_rcm_advanced_search_distinct' );
    }
}
add_action( 'pre_get_posts', 'merii_rcm_admin_list_query_modifications' );

function merii_rcm_advanced_search_join( $join ) {
    global $wpdb;
    $join .= " LEFT JOIN {$wpdb->postmeta} ON ({$wpdb->posts}.ID = {$wpdb->postmeta}.post_id) ";
    return $join;
}

function merii_rcm_advanced_search_where( $where ) {
    global $wpdb;
    $search_term = get_query_var( 's' );
    $search_term_like = '%' . $wpdb->esc_like( $search_term ) . '%';
    
    // Replace the default search clause with our more comprehensive one
    $where = preg_replace(
        "/\(\s*{$wpdb->posts}.post_title\s+LIKE\s*(\'[^\']+\')\s*\)/",
        $wpdb->prepare(
            "({$wpdb->posts}.post_title LIKE %s) OR ({$wpdb->posts}.post_content LIKE %s) OR ({$wpdb->postmeta}.meta_value LIKE %s AND {$wpdb->postmeta}.meta_key LIKE '_merii_rcm_%')",
            $search_term_like, $search_term_like, $search_term_like
        ),
        $where
    );
    
    // Remove our filter so it doesn't affect other queries
    remove_filter('posts_where', 'merii_rcm_advanced_search_where');
    return $where;
}

function merii_rcm_advanced_search_distinct() {
    remove_filter('posts_distinct', 'merii_rcm_advanced_search_distinct');
    return "DISTINCT";
}
