<?php
// /includes/staff-role.php

// If this file is called directly, abort.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Adds the custom 'Staff' role on plugin activation.
 * This role has basic permissions to access the POS.
 */
function merii_rcm_add_staff_role() {
    add_role(
        'staff',
        __( 'Staff', 'merii-rcm' ),
        [
            'read'         => true,
        ]
    );
}

/**
 * Removes the custom 'Staff' role on plugin deactivation.
 */
function merii_rcm_remove_staff_role() {
    remove_role( 'staff' );
}

/**
 * Restricts 'Staff' users from accessing the admin dashboard,
 * except for their profile page.
 */
function merii_rcm_staff_admin_access_redirect() {
    if ( current_user_can('staff') && is_admin() && ! ( defined( 'DOING_AJAX' ) && DOING_AJAX ) ) {
        global $pagenow;
        if ( $pagenow !== 'profile.php' ) {
            wp_redirect( home_url() ); // Or redirect to a custom POS URL
            exit;
        }
    }
}
add_action( 'admin_init', 'merii_rcm_staff_admin_access_redirect' );