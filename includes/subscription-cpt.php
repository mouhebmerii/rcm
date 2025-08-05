<?php
// If this file is called directly, abort.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Registers the 'Subscription' Custom Post Type.
 */
function merii_rcm_register_subscription_cpt() {
    $labels = [ 'name' => _x( 'Subscriptions', 'Post Type General Name', 'merii-rcm' ), 'singular_name' => _x( 'Subscription', 'Post Type Singular Name', 'merii-rcm' ), 'menu_name' => __( 'Subscriptions', 'merii-rcm' ), 'parent_item_colon' => __( 'Parent Subscription:', 'merii-rcm' ), 'all_items' => __( 'All Subscriptions', 'merii-rcm' ), 'view_item' => __( 'View Subscription', 'merii-rcm' ), 'add_new_item' => __( 'Add New Subscription', 'merii-rcm' ), 'add_new' => __( 'Add New', 'merii-rcm' ), 'edit_item' => __( 'Edit Subscription', 'merii-rcm' ), 'update_item' => __( 'Update Subscription', 'merii-rcm' ), 'search_items' => __( 'Search Subscriptions', 'merii-rcm' ), 'not_found' => __( 'Not found', 'merii-rcm' ), 'not_found_in_trash' => __( 'Not found in Trash', 'merii-rcm' ), ];
    $args = [
        'label'               => __( 'Subscriptions', 'merii-rcm' ),
        'description'         => __( 'Subscription plans for businesses.', 'merii-rcm' ),
        'labels'              => $labels,
        'supports'            => [ 'title', 'editor' ],
        'hierarchical'        => false,
        'public'              => false,
        'show_ui'             => true,
        'show_in_menu'        => 'edit.php?post_type=merii_rcm_restaurant',
        'show_in_admin_bar'   => false,
        'show_in_nav_menus'   => false,
        'can_export'          => true,
        'has_archive'         => false,
        'exclude_from_search' => true,
        'publicly_queryable'  => false,
        'capability_type'     => 'post',
        'show_in_rest'        => true,
    ];
    register_post_type( 'merii_rcm_sub', $args );
}
add_action( 'init', 'merii_rcm_register_subscription_cpt', 0 );

/**
 * Adds meta boxes for subscription details.
 */
function merii_rcm_sub_add_meta_boxes() {
    add_meta_box( 'merii_rcm_sub_details_meta_box', 'Subscription Details', 'merii_rcm_sub_render_meta_box', 'merii_rcm_sub', 'normal', 'high' );
}
add_action( 'add_meta_boxes', 'merii_rcm_sub_add_meta_boxes' );

/**
 * Renders the meta box for subscription details.
 */
function merii_rcm_sub_render_meta_box( $post ) {
    wp_nonce_field( 'merii_rcm_sub_save_meta_data', 'merii_rcm_sub_nonce' );
    $price = get_post_meta( $post->ID, '_merii_rcm_sub_price', true );
    $duration = get_post_meta( $post->ID, '_merii_rcm_sub_duration', true );
    ?>
    <div class="merii-rcm-field-group"><label for="merii_rcm_sub_price">Price (in your currency)</label><input type="number" id="merii_rcm_sub_price" name="merii_rcm_sub_price" value="<?php echo esc_attr( $price ); ?>" placeholder="e.g., 29.99" step="0.01" style="width:100%; max-width: 200px;"></div>
    <div class="merii-rcm-field-group"><label for="merii_rcm_sub_duration">Duration (in days)</label><input type="number" id="merii_rcm_sub_duration" name="merii_rcm_sub_duration" value="<?php echo esc_attr( $duration ); ?>" placeholder="e.g., 30" step="1" style="width:100%; max-width: 200px;"></div>
    <?php
}

/**
 * Saves the meta data for subscription details.
 */
function merii_rcm_sub_save_meta_data( $post_id ) {
    if ( ! isset( $_POST['merii_rcm_sub_nonce'] ) || ! wp_verify_nonce( $_POST['merii_rcm_sub_nonce'], 'merii_rcm_sub_save_meta_data' ) ) return;
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
    if ( ! current_user_can( 'edit_post', $post_id ) ) return;
    if ( isset( $_POST['merii_rcm_sub_price'] ) ) { update_post_meta( $post_id, '_merii_rcm_sub_price', sanitize_text_field( $_POST['merii_rcm_sub_price'] ) ); }
    if ( isset( $_POST['merii_rcm_sub_duration'] ) ) { update_post_meta( $post_id, '_merii_rcm_sub_duration', absint( $_POST['merii_rcm_sub_duration'] ) ); }
}
add_action( 'save_post', 'merii_rcm_sub_save_meta_data' );
