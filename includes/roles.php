<?php
/**
 * Merii RCM - User Roles Management
 *
 * Handles the creation, removal, and permission management for custom user roles
 * including 'Business Owner' and 'Staff'.
 *
 * @package Merii_RCM
 * @version 2.1.0
 */

// If this file is called directly, abort.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Adds the 'Business Owner' role on plugin activation.
 */
function merii_rcm_add_business_owner_role() {
    remove_role( 'business_owner' );
    add_role(
        'business_owner',
        __( 'Business Owner', 'merii-rcm' ),
        [
            'read'         => true,
            'edit_posts'   => true,
            'upload_files' => true,
            'delete_posts' => true,
        ]
    );
}

/**
 * Removes the 'Business Owner' role on plugin deactivation.
 */
function merii_rcm_remove_business_owner_role() {
    remove_role( 'business_owner' );
}

/**
 * Adds the 'Staff' role on plugin activation.
 */
function merii_rcm_add_staff_role() {
    remove_role( 'staff' );
    add_role(
        'staff',
        __( 'Staff', 'merii-rcm' ),
        [
            'read' => true, // Core capability for logging in.
        ]
    );
}

/**
 * Removes the 'Staff' role on plugin deactivation.
 */
function merii_rcm_remove_staff_role() {
    remove_role( 'staff' );
}

/**
 * Restricts admin dashboard access for custom roles.
 */
function merii_rcm_restrict_admin_access() {
    if ( is_admin() && ! ( defined( 'DOING_AJAX' ) && DOING_AJAX ) ) {
        $user = wp_get_current_user();
        $allowed_pages_owner = ['profile.php', 'post.php', 'post-new.php', 'edit.php', 'media-upload.php', 'async-upload.php', 'upload.php'];
        
        if ( in_array('business_owner', $user->roles) && !in_array( $GLOBALS['pagenow'], $allowed_pages_owner ) ) {
            wp_redirect( home_url() );
            exit;
        }

        if ( in_array('staff', $user->roles) && $GLOBALS['pagenow'] !== 'profile.php' ) {
            $pos_page_url = home_url( '/pos' ); // IMPORTANT: Change '/pos' to your actual POS page slug.
            wp_redirect( $pos_page_url );
            exit;
        }
    }
}
add_action( 'admin_init', 'merii_rcm_restrict_admin_access' );

/**
 * Filters CPT lists to show only posts owned by the user.
 */
function merii_rcm_filter_posts_for_owner( $query ) {
    if ( is_admin() && $query->is_main_query() ) {
        $user = wp_get_current_user();
        
        if ( in_array('business_owner', $user->roles) ) {
            $post_type = $query->get('post_type');
            $relevant_post_types = ['merii_rcm_restaurant', 'merii_product', 'merii_product_class', 'merii_table', 'merii_order', 'merii_staff'];

            if ( in_array($post_type, $relevant_post_types) ) {
                $query->set( 'author', $user->ID );
            }
        }
    }
}
add_action( 'pre_get_posts', 'merii_rcm_filter_posts_for_owner' );
