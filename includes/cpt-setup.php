<?php
// If this file is called directly, abort.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Registers the 'Business' Custom Post Type.
 */
function merii_rcm_register_cpt() {

    $labels = [
        'name'                  => _x( 'Businesses', 'Post Type General Name', 'merii-rcm' ),
        'singular_name'         => _x( 'Business', 'Post Type Singular Name', 'merii-rcm' ),
        'menu_name'             => __( 'Merii RCM', 'merii-rcm' ),
        'name_admin_bar'        => __( 'Business', 'merii-rcm' ),
        'archives'              => __( 'Business Archives', 'merii-rcm' ),
        'attributes'            => __( 'Business Attributes', 'merii-rcm' ),
        'parent_item_colon'     => __( 'Parent Business:', 'merii-rcm' ),
        'all_items'             => __( 'All Businesses', 'merii-rcm' ),
        'add_new_item'          => __( 'Add New Business', 'merii-rcm' ),
        'add_new'               => __( 'Add New', 'merii-rcm' ),
        'new_item'              => __( 'New Business', 'merii-rcm' ),
        'edit_item'             => __( 'Edit Business', 'merii-rcm' ),
        'update_item'           => __( 'Update Business', 'merii-rcm' ),
        'view_item'             => __( 'View Business', 'merii-rcm' ),
        'view_items'            => __( 'View Businesses', 'merii-rcm' ),
        'search_items'          => __( 'Search Business', 'merii-rcm' ),
        'not_found'             => __( 'Not found', 'merii-rcm' ),
        'not_found_in_trash'    => __( 'Not found in Trash', 'merii-rcm' ),
        'featured_image'        => __( 'Logo', 'merii-rcm' ),
        'set_featured_image'    => __( 'Set logo', 'merii-rcm' ),
        'remove_featured_image' => __( 'Remove logo', 'merii-rcm' ),
        'use_featured_image'    => __( 'Use as logo', 'merii-rcm' ),
    ];

    $args = [
        'label'               => __( 'Businesses', 'merii-rcm' ),
        'description'         => __( 'Post type for businesses like coffee shops and restaurants.', 'merii-rcm' ),
        'labels'              => $labels,
        'supports'            => [ 'title', 'editor', 'thumbnail' ],
        'hierarchical'        => false,
        'public'              => true,
        'show_ui'             => true,
        'show_in_menu'        => true,
        'menu_position'       => 5,
        'menu_icon'           => 'dashicons-store',
        'show_in_admin_bar'   => true,
        'show_in_nav_menus'   => true,
        'can_export'          => true,
        'has_archive'         => true,
        'exclude_from_search' => false,
        'publicly_queryable'  => true,
        'capability_type'     => 'post',
        'show_in_rest'        => true,
        'rewrite'             => ['slug' => 'businesses'], // Updated slug
    ];

    register_post_type( 'merii_rcm_restaurant', $args ); // The internal key remains for data integrity
}
add_action( 'init', 'merii_rcm_register_cpt', 0 );
