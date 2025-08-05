<?php
/**
 * Merii RCM - Product Classification System with Linked Business
 * Custom Post Type for Product Classifications - Title + Linked Business
 * 
 * @package Merii_RCM
 * @version 1.0.0
 */

// If this file is called directly, abort.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Registers the 'Product Classification' Custom Post Type
 */
function merii_rcm_register_product_classification_cpt() {
    $labels = [
        'name'                  => _x( 'Product Classifications', 'Post Type General Name', 'merii-rcm' ),
        'singular_name'         => _x( 'Product Classification', 'Post Type Singular Name', 'merii-rcm' ),
        'menu_name'             => __( 'Classifications', 'merii-rcm' ),
        'name_admin_bar'        => __( 'Product Classification', 'merii-rcm' ),
        'archives'              => __( 'Classification Archives', 'merii-rcm' ),
        'attributes'            => __( 'Classification Attributes', 'merii-rcm' ),
        'parent_item_colon'     => __( 'Parent Classification:', 'merii-rcm' ),
        'all_items'             => __( 'All Classifications', 'merii-rcm' ),
        'add_new_item'          => __( 'Add New Classification', 'merii-rcm' ),
        'add_new'               => __( 'Add New', 'merii-rcm' ),
        'new_item'              => __( 'New Classification', 'merii-rcm' ),
        'edit_item'             => __( 'Edit Classification', 'merii-rcm' ),
        'update_item'           => __( 'Update Classification', 'merii-rcm' ),
        'view_item'             => __( 'View Classification', 'merii-rcm' ),
        'view_items'            => __( 'View Classifications', 'merii-rcm' ),
        'search_items'          => __( 'Search Classifications', 'merii-rcm' ),
        'not_found'             => __( 'Not found', 'merii-rcm' ),
        'not_found_in_trash'    => __( 'Not found in Trash', 'merii-rcm' ),
    ];

    $args = [
        'label'               => __( 'Product Classifications', 'merii-rcm' ),
        'description'         => __( 'Product classification system linked to businesses.', 'merii-rcm' ),
        'labels'              => $labels,
        'supports'            => [ 'title' ], // ONLY TITLE
        'hierarchical'        => false,
        'public'              => true,
        'show_ui'             => true,
        'show_in_menu'        => false, // We'll add it manually to the menu
        'menu_position'       => 25,
        'show_in_admin_bar'   => true,
        'show_in_nav_menus'   => true,
        'can_export'          => true,
        'has_archive'         => true,
        'exclude_from_search' => false,
        'publicly_queryable'  => true,
        'capability_type'     => 'post',
        'show_in_rest'        => true, // Important for Elementor compatibility
        'rewrite'             => ['slug' => 'product-classifications'],
        
        // Important for ACF and Elementor compatibility
        'map_meta_cap'        => true,
        'query_var'           => true,
    ];

    register_post_type( 'merii_product_class', $args );
}
add_action( 'init', 'merii_rcm_register_product_classification_cpt', 0 );

/**
 * Add Product Classification submenu under Merii RCM menu
 */
function merii_rcm_add_classification_menu() {
    add_submenu_page(
        'edit.php?post_type=merii_rcm_restaurant',
        'Product Classifications',
        'Classification Prod', 
        'manage_options',
        'edit.php?post_type=merii_product_class'
    );
}
add_action( 'admin_menu', 'merii_rcm_add_classification_menu', 20 );

/**
 * Add meta box for Linked Business
 */
function merii_rcm_add_classification_meta_boxes() {
    add_meta_box(
        'merii_rcm_linked_business',
        'Linked Business',
        'merii_rcm_render_linked_business_meta_box',
        'merii_product_class',
        'side',
        'high'
    );
}
add_action( 'add_meta_boxes', 'merii_rcm_add_classification_meta_boxes' );

/**
 * Render the Linked Business meta box
 */
function merii_rcm_render_linked_business_meta_box( $post ) {
    wp_nonce_field( 'merii_rcm_classification_save', 'merii_rcm_classification_nonce' );

    // Get current linked business
    $linked_business_id = get_post_meta( $post->ID, '_merii_linked_business_id', true );
    
    // Get all businesses
    $businesses = get_posts([
        'post_type' => 'merii_rcm_restaurant',
        'posts_per_page' => -1,
        'post_status' => 'publish',
        'orderby' => 'title',
        'order' => 'ASC'
    ]);
    ?>
    <style>
        .merii-linked-business-field {
            margin: 15px 0;
        }
        .merii-linked-business-field label {
            display: block;
            font-weight: 600;
            margin-bottom: 8px;
            color: #222;
            font-size: 14px;
        }
        .merii-linked-business-field select {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid #ccd0d4;
            border-radius: 4px;
            background-color: #fff;
            box-shadow: inset 0 1px 2px rgba(0,0,0,.07);
            transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
        }
        .merii-linked-business-field select:focus {
            border-color: #2271b1;
            box-shadow: 0 0 0 1px #2271b1;
            outline: 2px solid transparent;
        }
        .merii-linked-business-field .description {
            font-style: italic;
            color: #646970;
            font-size: 13px;
            margin-top: 5px;
        }
        .business-info {
            margin-top: 10px;
            padding: 10px;
            background: #f0f6fc;
            border-radius: 4px;
            border-left: 4px solid #0073aa;
        }
    </style>
    
    <div class="merii-linked-business-field">
        <label for="merii_linked_business_id">Select Business *</label>
        <select name="merii_linked_business_id" id="merii_linked_business_id" required>
            <option value="">-- Select a Business --</option>
            <?php foreach ( $businesses as $business ) : ?>
                <option value="<?php echo esc_attr( $business->ID ); ?>" <?php selected( $linked_business_id, $business->ID ); ?>>
                    <?php echo esc_html( $business->post_title ); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <p class="description">This classification will belong to the selected business</p>
        
        <?php if ( $linked_business_id && $linked_business = get_post( $linked_business_id ) ) : ?>
            <div class="business-info">
                <strong>📍 Current Business:</strong><br>
                <strong><?php echo esc_html( $linked_business->post_title ); ?></strong><br>
                <small>ID: <?php echo $linked_business_id; ?></small>
            </div>
        <?php endif; ?>
    </div>
    
    <?php if ( empty( $businesses ) ) : ?>
        <div style="padding: 15px; background: #fff3cd; border: 1px solid #ffeaa7; border-radius: 4px; color: #856404;">
            <strong>⚠️ No Businesses Found</strong><br>
            You need to create at least one business before adding classifications.
            <br><br>
            <a href="<?php echo admin_url( 'post-new.php?post_type=merii_rcm_restaurant' ); ?>" class="button button-secondary">
                Add New Business
            </a>
        </div>
    <?php endif; ?>
    <?php
}

/**
 * Save classification meta data
 */
function merii_rcm_save_classification_meta_data( $post_id ) {
    // Security checks
    if ( ! isset( $_POST['merii_rcm_classification_nonce'] ) || ! wp_verify_nonce( $_POST['merii_rcm_classification_nonce'], 'merii_rcm_classification_save' ) ) {
        return;
    }

    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
        return;
    }

    if ( ! current_user_can( 'edit_post', $post_id ) ) {
        return;
    }

    if ( ! isset( $_POST['post_type'] ) || $_POST['post_type'] !== 'merii_product_class' ) {
        return;
    }

    // Save the linked business ID
    if ( isset( $_POST['merii_linked_business_id'] ) ) {
        $business_id = absint( $_POST['merii_linked_business_id'] );
        
        if ( $business_id > 0 ) {
            update_post_meta( $post_id, '_merii_linked_business_id', $business_id );
        } else {
            delete_post_meta( $post_id, '_merii_linked_business_id' );
        }
    }
}
add_action( 'save_post', 'merii_rcm_save_classification_meta_data' );

/**
 * Add custom columns to the classifications list
 */
function merii_rcm_add_classification_columns( $columns ) {
    $new_columns = [];
    foreach ( $columns as $key => $title ) {
        $new_columns[$key] = $title;
        if ( $key === 'title' ) {
            $new_columns['linked_business'] = __( 'Linked Business', 'merii-rcm' );
        }
    }
    return $new_columns;
}
add_filter( 'manage_merii_product_class_posts_columns', 'merii_rcm_add_classification_columns' );

/**
 * Populate custom columns with data
 */
function merii_rcm_render_classification_columns( $column, $post_id ) {
    switch ( $column ) {
        case 'linked_business':
            $business_id = get_post_meta( $post_id, '_merii_linked_business_id', true );
            if ( $business_id ) {
                $business = get_post( $business_id );
                if ( $business ) {
                    echo '<a href="' . get_edit_post_link( $business_id ) . '">';
                    echo '<strong>' . esc_html( $business->post_title ) . '</strong>';
                    echo '</a>';
                } else {
                    echo '<span style="color: #d63638;">❌ Business Deleted</span>';
                }
            } else {
                echo '<span style="color: #999;">⚠️ No Business</span>';
            }
            break;
    }
}
add_action( 'manage_merii_product_class_posts_custom_column', 'merii_rcm_render_classification_columns', 10, 2 );

/**
 * Make columns sortable
 */
function merii_rcm_classification_sortable_columns( $columns ) {
    $columns['linked_business'] = '_merii_linked_business_id';
    return $columns;
}
add_filter( 'manage_edit-merii_product_class_sortable_columns', 'merii_rcm_classification_sortable_columns' );

/**
 * Add filtering options by business
 */
function merii_rcm_add_classification_admin_filters( $post_type ) {
    if ( $post_type == 'merii_product_class' ) {
        // Filter by linked business
        $current_business = $_GET['business_filter'] ?? '';
        echo '<select name="business_filter">';
        echo '<option value="">All Businesses</option>';
        
        $businesses = get_posts([
            'post_type' => 'merii_rcm_restaurant',
            'posts_per_page' => -1,
            'orderby' => 'title',
            'order' => 'ASC'
        ]);
        
        foreach ( $businesses as $business ) {
            printf( 
                '<option value="%s"%s>%s</option>', 
                esc_attr( $business->ID ), 
                selected( $current_business, $business->ID, false ), 
                esc_html( $business->post_title ) 
            );
        }
        echo '</select>';
    }
}
add_action( 'restrict_manage_posts', 'merii_rcm_add_classification_admin_filters' );

/**
 * Handle the filtering
 */
function merii_rcm_filter_classification_admin_query( $query ) {
    if ( ! is_admin() || ! $query->is_main_query() || $query->get( 'post_type' ) !== 'merii_product_class' ) {
        return;
    }

    if ( ! empty( $_GET['business_filter'] ) ) {
        $meta_query = [
            [
                'key' => '_merii_linked_business_id',
                'value' => absint( $_GET['business_filter'] ),
                'compare' => '='
            ]
        ];
        $query->set( 'meta_query', $meta_query );
    }
}
add_action( 'pre_get_posts', 'merii_rcm_filter_classification_admin_query' );

/**
 * Remove meta boxes we don't need (keep it clean)
 */
function merii_rcm_remove_classification_meta_boxes() {
    remove_meta_box( 'commentstatusdiv', 'merii_product_class', 'normal' );
    remove_meta_box( 'commentsdiv', 'merii_product_class', 'normal' );
    remove_meta_box( 'slugdiv', 'merii_product_class', 'normal' );
    remove_meta_box( 'authordiv', 'merii_product_class', 'normal' );
}
add_action( 'admin_menu', 'merii_rcm_remove_classification_meta_boxes' );

/**
 * Enhanced shortcode to display classification with business info
 */
function merii_rcm_classification_shortcode( $atts ) {
    $atts = shortcode_atts( [
        'id' => 0,
        'show_business' => 'no'
    ], $atts );

    if ( ! $atts['id'] ) {
        return '';
    }

    $post = get_post( $atts['id'] );
    if ( ! $post || $post->post_type !== 'merii_product_class' ) {
        return '';
    }

    $output = esc_html( $post->post_title );
    
    if ( $atts['show_business'] === 'yes' ) {
        $business_id = get_post_meta( $post->ID, '_merii_linked_business_id', true );
        if ( $business_id ) {
            $business = get_post( $business_id );
            if ( $business ) {
                $output .= ' (' . esc_html( $business->post_title ) . ')';
            }
        }
    }
    
    return $output;
}
add_shortcode( 'merii_classification', 'merii_rcm_classification_shortcode' );

/**
 * Register classifications with Elementor (if available)
 */
function merii_rcm_register_classification_elementor_support() {
    if ( did_action( 'elementor/loaded' ) ) {
        add_post_type_support( 'merii_product_class', 'elementor' );
    }
}
add_action( 'init', 'merii_rcm_register_classification_elementor_support' );

/**
 * Register meta field for REST API (Elementor Pro compatibility)
 */
function merii_rcm_classification_acf_compatibility() {
    register_meta( 'post', '_merii_linked_business_id', [
        'object_subtype' => 'merii_product_class',
        'type' => 'integer',
        'description' => 'Linked business ID',
        'single' => true,
        'show_in_rest' => true,
        'auth_callback' => function() {
            return current_user_can( 'edit_posts' );
        }
    ]);
}
add_action( 'init', 'merii_rcm_classification_acf_compatibility' );

/**
 * Add custom CSS for clean admin experience
 */
function merii_rcm_classification_admin_styles() {
    $screen = get_current_screen();
    if ( $screen && $screen->post_type === 'merii_product_class' ) {
        ?>
        <style>

            
            .post-type-merii_product_class .wrap h1::before {
                content: "🏷️";
                margin-right: 10px;
            }
            
            /* Custom column styling */
            .fixed .column-linked_business { width: 200px; }
            
            /* Hide unnecessary elements for clean interface */
            .post-type-merii_product_class #minor-publishing-actions .misc-pub-section,
            .post-type-merii_product_class #misc-publishing-actions .misc-pub-curtime,
            .post-type-merii_product_class #misc-publishing-actions .misc-pub-visibility {
                display: none;
            }
        </style>
        <?php
    }
}
add_action( 'admin_head', 'merii_rcm_classification_admin_styles' );

/**
 * Helper function to get all classifications
 */
function merii_rcm_get_all_classifications() {
    return get_posts([
        'post_type' => 'merii_product_class',
        'posts_per_page' => -1,
        'orderby' => 'title',
        'order' => 'ASC'
    ]);
}

/**
 * Helper function to get classifications by business
 */
function merii_rcm_get_classifications_by_business( $business_id ) {
    return get_posts([
        'post_type' => 'merii_product_class',
        'meta_query' => [
            [
                'key' => '_merii_linked_business_id',
                'value' => $business_id,
                'compare' => '='
            ]
        ],
        'posts_per_page' => -1,
        'orderby' => 'title',
        'order' => 'ASC'
    ]);
}

/**
 * Helper function to get linked business for a classification
 */
function merii_rcm_get_classification_business( $classification_id ) {
    $business_id = get_post_meta( $classification_id, '_merii_linked_business_id', true );
    return $business_id ? get_post( $business_id ) : null;
}

/**
 * Add admin notices for better UX
 */
function merii_rcm_classification_admin_notices() {
    $screen = get_current_screen();
    if ( $screen && $screen->post_type === 'merii_product_class' && $screen->base === 'edit' ) {
        ?>
        <div class="notice notice-info is-dismissible">
            <p>
                <strong>🏷️ Product Classifications with Business Link!</strong> 
                Each classification must be linked to a business. Use shortcodes: 
                <code>[merii_classification id="ID"]</code> or 
                <code>[merii_classification id="ID" show_business="yes"]</code>
            </p>
        </div>
        <?php
    }
}
add_action( 'admin_notices', 'merii_rcm_classification_admin_notices' );

// End of Product Classification System with Linked Business

function merii_rcm_classification_ajax_handler() {
    check_ajax_referer('merii_pos_ajax_nonce', 'security');

    if ( !current_user_can('edit_posts') ) {
        wp_send_json_error(['message' => 'You do not have permission to manage classifications.']);
    }

    $action = isset($_POST['classification_action']) ? sanitize_text_field($_POST['classification_action']) : '';

    switch ($action) {
        case 'add':
            merii_rcm_ajax_add_classification();
            break;
        case 'edit':
            merii_rcm_ajax_edit_classification();
            break;
        case 'delete':
            merii_rcm_ajax_delete_classification();
            break;
        default:
            wp_send_json_error(['message' => 'Invalid classification action.']);
    }
}
add_action('wp_ajax_merii_classification_actions', 'merii_rcm_classification_ajax_handler');

/**
 * AJAX action to add a new classification.
 */
function merii_rcm_ajax_add_classification() {
    $business_id = isset($_POST['business_id']) ? absint($_POST['business_id']) : 0;
    $classification_name = isset($_POST['classification_name']) ? sanitize_text_field($_POST['classification_name']) : '';

    if (empty($classification_name)) {
        wp_send_json_error(['message' => 'Classification name is required.']);
    }

    if (empty($business_id)) {
        wp_send_json_error(['message' => 'Business ID is required.']);
    }

    // Check if business exists
    $business = get_post($business_id);
    if (!$business || $business->post_type !== 'merii_rcm_restaurant') {
        wp_send_json_error(['message' => 'Invalid business.']);
    }

    // Create classification
    $classification_id = wp_insert_post([
        'post_type' => 'merii_product_class',
        'post_title' => $classification_name,
        'post_status' => 'publish'
    ]);

    if (is_wp_error($classification_id)) {
        wp_send_json_error(['message' => $classification_id->get_error_message()]);
    }

    // Link to business
    update_post_meta($classification_id, '_merii_linked_business_id', $business_id);

    wp_send_json_success([
        'message' => 'Classification created successfully.',
        'classification' => [
            'id' => $classification_id,
            'name' => $classification_name,
            'business_id' => $business_id
        ]
    ]);
}

/**
 * AJAX action to edit an existing classification.
 */
function merii_rcm_ajax_edit_classification() {
    $classification_id = isset($_POST['classification_id']) ? absint($_POST['classification_id']) : 0;
    $classification_name = isset($_POST['classification_name']) ? sanitize_text_field($_POST['classification_name']) : '';

    if (empty($classification_id) || empty($classification_name)) {
        wp_send_json_error(['message' => 'Classification ID and name are required.']);
    }

    $classification = get_post($classification_id);
    if (!$classification || $classification->post_type !== 'merii_product_class') {
        wp_send_json_error(['message' => 'Classification not found.']);
    }

    // Update classification
    $updated = wp_update_post([
        'ID' => $classification_id,
        'post_title' => $classification_name
    ]);

    if (is_wp_error($updated)) {
        wp_send_json_error(['message' => 'Failed to update classification.']);
    }

    wp_send_json_success([
        'message' => 'Classification updated successfully.',
        'classification' => [
            'id' => $classification_id,
            'name' => $classification_name
        ]
    ]);
}

/**
 * AJAX action to delete a classification.
 */
function merii_rcm_ajax_delete_classification() {
    $classification_id = isset($_POST['classification_id']) ? absint($_POST['classification_id']) : 0;

    if (empty($classification_id)) {
        wp_send_json_error(['message' => 'Classification ID is required.']);
    }

    $classification = get_post($classification_id);
    if (!$classification || $classification->post_type !== 'merii_product_class') {
        wp_send_json_error(['message' => 'Classification not found.']);
    }

    // Check if classification is used by products
    $products_using = get_posts([
        'post_type' => 'merii_product',
        'meta_query' => [
            [
                'key' => '_merii_product_classification_id',
                'value' => $classification_id,
                'compare' => '='
            ]
        ],
        'posts_per_page' => 1
    ]);

    if (!empty($products_using)) {
        wp_send_json_error(['message' => 'Cannot delete classification. It is being used by products.']);
    }

    // Delete classification
    $deleted = wp_delete_post($classification_id, true);

    if (!$deleted) {
        wp_send_json_error(['message' => 'Failed to delete classification.']);
    }

    wp_send_json_success(['message' => 'Classification deleted successfully.']);
}


function merii_rcm_product_ajax_handler() {
    check_ajax_referer('merii_pos_ajax_nonce', 'security');

    if ( !current_user_can('edit_posts') ) {
        wp_send_json_error(['message' => 'You do not have permission to manage products.']);
    }

    $action = isset($_POST['product_action']) ? sanitize_text_field($_POST['product_action']) : '';

    switch ($action) {
        case 'add':
            merii_rcm_ajax_add_product();
            break;
        case 'edit':
            merii_rcm_ajax_edit_product();
            break;
        case 'delete':
            merii_rcm_ajax_delete_product();
            break;
        case 'toggle_featured':
            merii_rcm_ajax_toggle_featured_product();
            break;
        case 'upload_image':
            merii_rcm_ajax_upload_product_image();
            break;
        default:
            wp_send_json_error(['message' => 'Invalid product action.']);
    }
}
add_action('wp_ajax_merii_product_actions', 'merii_rcm_product_ajax_handler');

/**
 * AJAX action to add a new product.
 */
function merii_rcm_ajax_add_product() {
    $business_id = isset($_POST['business_id']) ? absint($_POST['business_id']) : 0;
    $product_name = isset($_POST['product_name']) ? sanitize_text_field($_POST['product_name']) : '';
    $product_description = isset($_POST['product_description']) ? sanitize_textarea_field($_POST['product_description']) : '';
    $product_price = isset($_POST['product_price']) ? floatval($_POST['product_price']) : 0;
    $product_sale_price = isset($_POST['product_sale_price']) ? floatval($_POST['product_sale_price']) : 0;
    $product_sku = isset($_POST['product_sku']) ? sanitize_text_field($_POST['product_sku']) : '';
    $product_stock = isset($_POST['product_stock']) ? sanitize_text_field($_POST['product_stock']) : 'in_stock';
    $product_classification = isset($_POST['product_classification']) ? absint($_POST['product_classification']) : 0;
    $product_currency = isset($_POST['product_currency']) ? sanitize_text_field($_POST['product_currency']) : '';
    $product_featured = isset($_POST['product_featured']) ? 1 : 0;

    if (empty($product_name) || empty($business_id) || $product_price <= 0) {
        wp_send_json_error(['message' => 'Product name, business, and price are required.']);
    }

    // Check if business exists
    $business = get_post($business_id);
    if (!$business || $business->post_type !== 'merii_rcm_restaurant') {
        wp_send_json_error(['message' => 'Invalid business.']);
    }

    // Create product
    $product_id = wp_insert_post([
        'post_type' => 'merii_product',
        'post_title' => $product_name,
        'post_content' => $product_description,
        'post_status' => 'publish'
    ]);

    if (is_wp_error($product_id)) {
        wp_send_json_error(['message' => $product_id->get_error_message()]);
    }

    // Handle product image upload - NEW!
    $image_url = null;
    if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] === UPLOAD_ERR_OK) {
        $image_result = merii_rcm_handle_product_image_upload();
        if ($image_result['success']) {
            set_post_thumbnail($product_id, $image_result['attachment_id']);
            $image_url = $image_result['image_url'];
        }
    }

    // Save meta fields
    update_post_meta($product_id, '_merii_product_business_id', $business_id);
    update_post_meta($product_id, '_merii_product_price', $product_price);
    
    if ($product_sale_price > 0) {
        update_post_meta($product_id, '_merii_product_sale_price', $product_sale_price);
    }
    
    if (!empty($product_sku)) {
        update_post_meta($product_id, '_merii_product_sku', $product_sku);
    }
    
    update_post_meta($product_id, '_merii_product_stock_status', $product_stock);
    
    if ($product_classification > 0) {
        update_post_meta($product_id, '_merii_product_classification_id', $product_classification);
    }
    
    // Handle currency
    if (!empty($product_currency)) {
        update_post_meta($product_id, '_merii_product_currency', $product_currency);
    } else {
        $business_currency = merii_rcm_get_business_currency($business_id);
        update_post_meta($product_id, '_merii_product_currency', $business_currency);
    }
    
    update_post_meta($product_id, '_merii_product_featured', $product_featured);

    // Get final currency info
    $final_currency = merii_rcm_get_product_currency($product_id);
    $currency_symbol = merii_rcm_get_currency_symbol($final_currency);

    // Get classification name if set
    $classification_name = '';
    if ($product_classification > 0) {
        $classification = get_post($product_classification);
        if ($classification) {
            $classification_name = $classification->post_title;
        }
    }

    wp_send_json_success([
        'message' => 'Product created successfully.',
        'product' => [
            'id' => $product_id,
            'name' => $product_name,
            'description' => $product_description,
            'price' => $product_price,
            'sale_price' => $product_sale_price,
            'currency' => $final_currency,
            'currency_symbol' => $currency_symbol,
            'stock' => $product_stock,
            'sku' => $product_sku,
            'featured' => $product_featured,
            'business_id' => $business_id,
            'classification_id' => $product_classification,
            'classification_name' => $classification_name,
            'image_url' => $image_url // NEW!
        ]
    ]);
}

/**
 * AJAX action to edit an existing product.
 */
function merii_rcm_ajax_edit_product() {
    $product_id = isset($_POST['product_id']) ? absint($_POST['product_id']) : 0;
    $product_name = isset($_POST['product_name']) ? sanitize_text_field($_POST['product_name']) : '';
    $product_description = isset($_POST['product_description']) ? sanitize_textarea_field($_POST['product_description']) : '';
    $product_price = isset($_POST['product_price']) ? floatval($_POST['product_price']) : 0;
    $product_sale_price = isset($_POST['product_sale_price']) ? floatval($_POST['product_sale_price']) : 0;
    $product_sku = isset($_POST['product_sku']) ? sanitize_text_field($_POST['product_sku']) : '';
    $product_stock = isset($_POST['product_stock']) ? sanitize_text_field($_POST['product_stock']) : 'in_stock';
    $product_classification = isset($_POST['product_classification']) ? absint($_POST['product_classification']) : 0;
    $product_currency = isset($_POST['product_currency']) ? sanitize_text_field($_POST['product_currency']) : '';
   $product_featured = isset($_POST['product_featured']) ? absint($_POST['product_featured']) : 0;

    if (empty($product_id) || empty($product_name) || $product_price <= 0) {
        wp_send_json_error(['message' => 'Product ID, name, and price are required.']);
    }

    $product = get_post($product_id);
    if (!$product || $product->post_type !== 'merii_product') {
        wp_send_json_error(['message' => 'Product not found.']);
    }

    // Update product
    $updated = wp_update_post([
        'ID' => $product_id,
        'post_title' => $product_name,
        'post_content' => $product_description
    ]);

    if (is_wp_error($updated)) {
        wp_send_json_error(['message' => 'Failed to update product.']);
    }

    // Handle product image upload - NEW!
    $image_url = get_the_post_thumbnail_url($product_id, 'medium'); // Keep existing image
    if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] === UPLOAD_ERR_OK) {
        $image_result = merii_rcm_handle_product_image_upload();
        if ($image_result['success']) {
            set_post_thumbnail($product_id, $image_result['attachment_id']);
            $image_url = $image_result['image_url'];
        }
    }

    // Update meta fields
    update_post_meta($product_id, '_merii_product_price', $product_price);
    
    if ($product_sale_price > 0) {
        update_post_meta($product_id, '_merii_product_sale_price', $product_sale_price);
    } else {
        delete_post_meta($product_id, '_merii_product_sale_price');
    }
    
    if (!empty($product_sku)) {
        update_post_meta($product_id, '_merii_product_sku', $product_sku);
    } else {
        delete_post_meta($product_id, '_merii_product_sku');
    }
    
    update_post_meta($product_id, '_merii_product_stock_status', $product_stock);
    
    if ($product_classification > 0) {
        update_post_meta($product_id, '_merii_product_classification_id', $product_classification);
    } else {
        delete_post_meta($product_id, '_merii_product_classification_id');
    }
    
    // Handle currency
    if (!empty($product_currency)) {
        update_post_meta($product_id, '_merii_product_currency', $product_currency);
    } else {
        $business_id = get_post_meta($product_id, '_merii_product_business_id', true);
        $business_currency = merii_rcm_get_business_currency($business_id);
        update_post_meta($product_id, '_merii_product_currency', $business_currency);
    }
    
    update_post_meta($product_id, '_merii_product_featured', $product_featured);

    // Get final currency info
    $final_currency = merii_rcm_get_product_currency($product_id);
    $currency_symbol = merii_rcm_get_currency_symbol($final_currency);

    // Get classification name if set
    $classification_name = '';
    if ($product_classification > 0) {
        $classification = get_post($product_classification);
        if ($classification) {
            $classification_name = $classification->post_title;
        }
    }

    wp_send_json_success([
        'message' => 'Product updated successfully.',
        'product' => [
            'id' => $product_id,
            'name' => $product_name,
            'description' => $product_description,
            'price' => $product_price,
            'sale_price' => $product_sale_price,
            'currency' => $final_currency,
            'currency_symbol' => $currency_symbol,
            'stock' => $product_stock,
            'sku' => $product_sku,
            'featured' => $product_featured,
            'classification_id' => $product_classification,
            'classification_name' => $classification_name,
            'image_url' => $image_url // NEW!
        ]
    ]);
}

/**
 * AJAX action to delete a product.
 */
function merii_rcm_ajax_delete_product() {
    $product_id = isset($_POST['product_id']) ? absint($_POST['product_id']) : 0;

    if (empty($product_id)) {
        wp_send_json_error(['message' => 'Product ID is required.']);
    }

    $product = get_post($product_id);
    if (!$product || $product->post_type !== 'merii_product') {
        wp_send_json_error(['message' => 'Product not found.']);
    }

    // Check if product is used in orders
    global $wpdb;
    $used_in_orders = $wpdb->get_var($wpdb->prepare("
        SELECT COUNT(*) FROM {$wpdb->postmeta} 
        WHERE meta_key = '_merii_order_items' 
        AND meta_value LIKE %s
    ", '%"product_id":"' . $product_id . '"%'));

    if ($used_in_orders > 0) {
        wp_send_json_error(['message' => 'Cannot delete product. It is used in existing orders.']);
    }

    // Delete product
    $deleted = wp_delete_post($product_id, true);

    if (!$deleted) {
        wp_send_json_error(['message' => 'Failed to delete product.']);
    }

    wp_send_json_success(['message' => 'Product deleted successfully.']);
}

/**
 * AJAX action to toggle featured status.
 */
function merii_rcm_ajax_toggle_featured_product() {
    $product_id = isset($_POST['product_id']) ? absint($_POST['product_id']) : 0;

    if (empty($product_id)) {
        wp_send_json_error(['message' => 'Product ID is required.']);
    }

    $product = get_post($product_id);
    if (!$product || $product->post_type !== 'merii_product') {
        wp_send_json_error(['message' => 'Product not found.']);
    }

    $current_featured = get_post_meta($product_id, '_merii_product_featured', true);
    $new_featured = $current_featured ? '0' : '1';
    
    update_post_meta($product_id, '_merii_product_featured', $new_featured);

    wp_send_json_success([
        'message' => 'Featured status updated successfully.',
        'product_id' => $product_id,
        'featured' => $new_featured,
        'featured_text' => $new_featured ? 'Featured' : 'Not Featured'
    ]);
}

/**
 * AJAX action to upload product image.
 */
function merii_rcm_ajax_upload_product_image() {
    if (!isset($_FILES['product_image']) || $_FILES['product_image']['error'] !== UPLOAD_ERR_OK) {
        wp_send_json_error(['message' => 'No file uploaded or upload error.']);
    }

    $product_id = isset($_POST['product_id']) ? absint($_POST['product_id']) : 0;
    if (empty($product_id)) {
        wp_send_json_error(['message' => 'Product ID is required.']);
    }

    $product = get_post($product_id);
    if (!$product || $product->post_type !== 'merii_product') {
        wp_send_json_error(['message' => 'Product not found.']);
    }

    if (!function_exists('wp_handle_upload')) {
        require_once(ABSPATH . 'wp-admin/includes/file.php');
    }

    $uploadedfile = $_FILES['product_image'];
    $upload_overrides = array('test_form' => false);
    $movefile = wp_handle_upload($uploadedfile, $upload_overrides);

    if ($movefile && !isset($movefile['error'])) {
        $attachment = array(
            'post_mime_type' => $movefile['type'],
            'post_title' => sanitize_file_name($uploadedfile['name']),
            'post_content' => '',
            'post_author' => get_current_user_id(),
            'post_status' => 'inherit'
        );

        $attachment_id = wp_insert_attachment($attachment, $movefile['file']);

        if ($attachment_id && !is_wp_error($attachment_id)) {
            if (!function_exists('wp_generate_attachment_metadata')) {
                require_once(ABSPATH . 'wp-admin/includes/image.php');
            }

            $attach_data = wp_generate_attachment_metadata($attachment_id, $movefile['file']);
            wp_update_attachment_metadata($attachment_id, $attach_data);

            // Set as featured image
            set_post_thumbnail($product_id, $attachment_id);

            $image_url = wp_get_attachment_image_url($attachment_id, 'medium');

            wp_send_json_success([
                'message' => 'Product image uploaded successfully!',
                'image_url' => $image_url,
                'attachment_id' => $attachment_id
            ]);
        }
    }

    wp_send_json_error(['message' => 'Failed to upload image. Please try again.']);
}