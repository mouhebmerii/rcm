<?php
/**
 * Merii Bank - Payment Methods System
 * Custom Post Type for Bank Payment Methods
 * 
 * @package Merii_RCM
 * @version 1.0.0
 */

// If this file is called directly, abort.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Registers the 'Payment Method' Custom Post Type for Merii Bank
 */
function merii_bank_register_payment_method_cpt() {
    $labels = [
        'name'                  => _x( 'Payment Methods', 'Post Type General Name', 'merii-rcm' ),
        'singular_name'         => _x( 'Payment Method', 'Post Type Singular Name', 'merii-rcm' ),
        'menu_name'             => __( 'Merii Bank', 'merii-rcm' ),
        'name_admin_bar'        => __( 'Payment Method', 'merii-rcm' ),
        'archives'              => __( 'Payment Method Archives', 'merii-rcm' ),
        'attributes'            => __( 'Payment Method Attributes', 'merii-rcm' ),
        'parent_item_colon'     => __( 'Parent Payment Method:', 'merii-rcm' ),
        'all_items'             => __( 'All Payment Methods', 'merii-rcm' ),
        'add_new_item'          => __( 'Add New Payment Method', 'merii-rcm' ),
        'add_new'               => __( 'Add New', 'merii-rcm' ),
        'new_item'              => __( 'New Payment Method', 'merii-rcm' ),
        'edit_item'             => __( 'Edit Payment Method', 'merii-rcm' ),
        'update_item'           => __( 'Update Payment Method', 'merii-rcm' ),
        'view_item'             => __( 'View Payment Method', 'merii-rcm' ),
        'view_items'            => __( 'View Payment Methods', 'merii-rcm' ),
        'search_items'          => __( 'Search Payment Methods', 'merii-rcm' ),
        'not_found'             => __( 'Not found', 'merii-rcm' ),
        'not_found_in_trash'    => __( 'Not found in Trash', 'merii-rcm' ),
        'featured_image'        => __( 'Payment Method Logo', 'merii-rcm' ),
        'set_featured_image'    => __( 'Set payment logo', 'merii-rcm' ),
        'remove_featured_image' => __( 'Remove payment logo', 'merii-rcm' ),
        'use_featured_image'    => __( 'Use as payment logo', 'merii-rcm' ),
    ];

    $args = [
        'label'               => __( 'Payment Methods', 'merii-rcm' ),
        'description'         => __( 'Bank payment methods and financial options for businesses.', 'merii-rcm' ),
        'labels'              => $labels,
        'supports'            => [ 'title', 'editor', 'thumbnail', 'custom-fields' ],
        'hierarchical'        => false,
        'public'              => true,
        'show_ui'             => true,
        'show_in_menu'        => 'edit.php?post_type=merii_rcm_restaurant', // Add under Merii RCM
        'menu_position'       => 25,
        'show_in_admin_bar'   => true,
        'show_in_nav_menus'   => true,
        'can_export'          => true,
        'has_archive'         => true,
        'exclude_from_search' => false,
        'publicly_queryable'  => true,
        'capability_type'     => 'post',
        'show_in_rest'        => true, // Important for Elementor compatibility
        'rewrite'             => ['slug' => 'payment-methods'],
        
        // Important for ACF and Elementor compatibility
        'map_meta_cap'        => true,
        'query_var'           => true,
    ];

    register_post_type( 'merii_bank_payment', $args );
}
add_action( 'init', 'merii_bank_register_payment_method_cpt', 0 );

/**
 * Add meta boxes for payment method details
 */
function merii_bank_add_payment_meta_boxes() {
    add_meta_box(
        'merii_bank_payment_details',
        'Payment Method Details',
        'merii_bank_render_payment_details_meta_box',
        'merii_bank_payment',
        'normal',
        'high'
    );
    
    add_meta_box(
        'merii_bank_payment_status',
        'Payment Status',
        'merii_bank_render_payment_status_meta_box',
        'merii_bank_payment',
        'side',
        'high'
    );
}
add_action( 'add_meta_boxes', 'merii_bank_add_payment_meta_boxes' );

/**
 * Render the payment details meta box
 */
/**
 * Render the payment details meta box - SIMPLIFIED VERSION
 */
function merii_bank_render_payment_details_meta_box( $post ) {
    wp_nonce_field( 'merii_bank_payment_save', 'merii_bank_payment_nonce' );
    wp_enqueue_media();

    // Get current values - ONLY the fields you want
    $payment_details = get_post_meta( $post->ID, '_merii_bank_payment_details', true );
    $payment_type = get_post_meta( $post->ID, '_merii_bank_payment_type', true );
    $is_active = get_post_meta( $post->ID, '_merii_bank_is_active', true );
    $sort_order = get_post_meta( $post->ID, '_merii_bank_sort_order', true );
    ?>
    <style>
        .merii-bank-field-group {
            background: #fff;
            border: 1px solid #ccd0d4;
            border-radius: 4px;
            padding: 16px;
            margin-bottom: 16px;
            box-shadow: 0 1px 1px rgba(0,0,0,.04);
        }
        .merii-bank-field-group label {
            display: block;
            font-weight: 600;
            margin-bottom: 8px;
            color: #222;
            font-size: 14px;
        }
        .merii-bank-field-group input[type="text"],
        .merii-bank-field-group input[type="number"],
        .merii-bank-field-group select,
        .merii-bank-field-group textarea {
            width: 100%;
            max-width: 500px;
            padding: 8px 12px;
            border: 1px solid #ccd0d4;
            border-radius: 4px;
            background-color: #fff;
            box-shadow: inset 0 1px 2px rgba(0,0,0,.07);
            transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
        }
        .merii-bank-field-group input:focus,
        .merii-bank-field-group select:focus,
        .merii-bank-field-group textarea:focus {
            border-color: #2271b1;
            box-shadow: 0 0 0 1px #2271b1;
            outline: 2px solid transparent;
        }
        .merii-bank-field-group .description {
            font-style: italic;
            color: #646970;
            font-size: 13px;
            margin-top: 5px;
        }
        .merii-bank-row {
            display: flex;
            gap: 20px;
            margin-bottom: 16px;
        }
        .merii-bank-col {
            flex: 1;
        }
    </style>
    
    <div class="merii-bank-fields-container">
        <div class="merii-bank-field-group">
            <label for="merii_bank_payment_type">Payment Type</label>
            <select name="merii_bank_payment_type" id="merii_bank_payment_type">
                <option value="">-- Select Type --</option>
                <option value="bank_transfer" <?php selected( $payment_type, 'bank_transfer' ); ?>>Bank Transfer</option>
                <option value="mobile_money" <?php selected( $payment_type, 'mobile_money' ); ?>>Mobile Money</option>
                <option value="credit_card" <?php selected( $payment_type, 'credit_card' ); ?>>Credit Card</option>
                <option value="digital_wallet" <?php selected( $payment_type, 'digital_wallet' ); ?>>Digital Wallet</option>
                <option value="cryptocurrency" <?php selected( $payment_type, 'cryptocurrency' ); ?>>Cryptocurrency</option>
                <option value="other" <?php selected( $payment_type, 'other' ); ?>>Other</option>
            </select>
            <p class="description">Select the type of payment method</p>
        </div>

        <div class="merii-bank-field-group">
            <label for="merii_bank_payment_details">Payment Details (ACF Compatible Field)</label>
            <textarea id="merii_bank_payment_details" name="merii_bank_payment_details" rows="6" placeholder="Enter detailed payment instructions, account details, fees, processing time, etc."><?php echo esc_textarea( $payment_details ); ?></textarea>
            <p class="description"><strong>🎯 This field is ACF compatible!</strong> Use it in Elementor loops and queries. Add payment instructions, account details, fees, processing times, or any custom information.</p>
        </div>

        <div class="merii-bank-row">
            <div class="merii-bank-col">
                <div class="merii-bank-field-group">
                    <label for="merii_bank_sort_order">Sort Order</label>
                    <input type="number" id="merii_bank_sort_order" name="merii_bank_sort_order" value="<?php echo esc_attr( $sort_order ); ?>" placeholder="0" min="0">
                    <p class="description">Order in which this payment method appears (0 = first)</p>
                </div>
            </div>
            <div class="merii-bank-col">
                <div class="merii-bank-field-group">
                    <label for="merii_bank_is_active">Status</label>
                    <select name="merii_bank_is_active" id="merii_bank_is_active">
                        <option value="1" <?php selected( $is_active, '1' ); ?>>Active</option>
                        <option value="0" <?php selected( $is_active, '0' ); ?>>Inactive</option>
                    </select>
                    <p class="description">Whether this payment method is currently available</p>
                </div>
            </div>
        </div>
    </div>

    <div style="margin-top: 20px; padding: 15px; background: #e7f3ff; border-radius: 4px; border-left: 4px solid #0073aa;">
        <h4 style="margin: 0 0 10px 0; color: #0073aa;">🚀 Elementor Integration Ready!</h4>
        <p style="margin: 0; font-size: 14px;">This payment method can be used in:</p>
        <ul style="margin: 5px 0 0 20px; font-size: 14px;">
            <li><strong>Elementor Post Loops</strong> - Query "Payment Methods" post type</li>
            <li><strong>ACF Fields</strong> - Access custom fields like payment_details</li>
            <li><strong>Dynamic Content</strong> - Use title, description, featured image</li>
            <li><strong>Custom Queries</strong> - Filter by payment type, status, etc.</li>
        </ul>
    </div>
    <?php
}

/**
 * Render the payment status meta box
 */
function merii_bank_render_payment_status_meta_box( $post ) {
    $is_active = get_post_meta( $post->ID, '_merii_bank_is_active', true );
    $payment_type = get_post_meta( $post->ID, '_merii_bank_payment_type', true );
    $created_date = get_the_date( 'F j, Y', $post->ID );
    $modified_date = get_the_modified_date( 'F j, Y', $post->ID );
    ?>
    <style>
        .merii-bank-status-overview {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        .merii-bank-status-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 14px;
            padding: 8px 0;
            border-bottom: 1px solid #f0f0f1;
        }
        .merii-bank-status-item:last-child {
            border-bottom: none;
        }
        .merii-bank-status-item strong {
            color: #2c3338;
        }
        .merii-bank-status-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 5px;
            font-size: 12px;
            font-weight: 600;
            color: #fff;
            line-height: 1.4;
        }
        .status-active { background-color: #00a32a; }
        .status-inactive { background-color: #dba617; }
        .type-badge {
            background: #2271b1;
            color: white;
            padding: 2px 8px;
            border-radius: 3px;
            font-size: 11px;
            text-transform: uppercase;
        }
    </style>
    
    <div class="merii-bank-status-overview">
        <div class="merii-bank-status-item">
            <strong>Status:</strong>
            <span class="merii-bank-status-badge <?php echo $is_active ? 'status-active' : 'status-inactive'; ?>">
                <?php echo $is_active ? 'Active' : 'Inactive'; ?>
            </span>
        </div>
        <div class="merii-bank-status-item">
            <strong>Type:</strong>
            <span class="type-badge"><?php echo esc_html( $payment_type ? ucfirst( str_replace( '_', ' ', $payment_type ) ) : 'Not Set' ); ?></span>
        </div>
        <div class="merii-bank-status-item">
            <strong>Created:</strong>
            <span><?php echo esc_html( $created_date ); ?></span>
        </div>
        <div class="merii-bank-status-item">
            <strong>Modified:</strong>
            <span><?php echo esc_html( $modified_date ); ?></span>
        </div>
    </div>
    
    <div style="margin-top: 15px; padding: 10px; background: #f6f7f7; border-radius: 4px; text-align: center;">
        <p style="margin: 0; font-size: 12px; color: #646970;">
            <strong>Post ID:</strong> <?php echo $post->ID; ?><br>
            <strong>Shortcode:</strong> <code>[merii_payment id="<?php echo $post->ID; ?>"]</code>
        </p>
    </div>
    <?php
}

 function merii_bank_save_payment_meta_data( $post_id ) {
    // Security checks
    if ( ! isset( $_POST['merii_bank_payment_nonce'] ) || ! wp_verify_nonce( $_POST['merii_bank_payment_nonce'], 'merii_bank_payment_save' ) ) {
        return;
    }

    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
        return;
    }

    if ( ! current_user_can( 'edit_post', $post_id ) ) {
        return;
    }

    if ( ! isset( $_POST['post_type'] ) || $_POST['post_type'] !== 'merii_bank_payment' ) {
        return;
    }

    // Save ONLY the fields you want
    $fields_map = [
        'merii_bank_payment_details' => '_merii_bank_payment_details',
        'merii_bank_payment_type' => '_merii_bank_payment_type',
        'merii_bank_is_active' => '_merii_bank_is_active',
        'merii_bank_sort_order' => '_merii_bank_sort_order',
    ];

    foreach ( $fields_map as $post_field => $meta_key ) {
        if ( isset( $_POST[ $post_field ] ) ) {
            $value = $_POST[ $post_field ];
            
            // Apply appropriate sanitization based on field type
            switch ( $meta_key ) {
                case '_merii_bank_payment_details':
                    $value = sanitize_textarea_field( $value );
                    break;
                case '_merii_bank_is_active':
                case '_merii_bank_sort_order':
                    $value = absint( $value );
                    break;
                default:
                    $value = sanitize_text_field( $value );
                    break;
            }
            
            // Save the meta field
            if ( ! empty( $value ) || $value === '0' ) {
                update_post_meta( $post_id, $meta_key, $value );
            } else {
                delete_post_meta( $post_id, $meta_key );
            }
        }
    }
}
add_action( 'save_post', 'merii_bank_save_payment_meta_data' );

/**
 * Add custom columns to the payment methods list
 */
/**
 * Add custom columns to the payment methods list - SIMPLIFIED
 */
function merii_bank_add_payment_columns( $columns ) {
    $new_columns = [];
    foreach ( $columns as $key => $title ) {
        $new_columns[$key] = $title;
        if ( $key === 'title' ) {
            $new_columns['payment_type'] = __( 'Type', 'merii-rcm' );
            $new_columns['status'] = __( 'Status', 'merii-rcm' );
            $new_columns['sort_order'] = __( 'Order', 'merii-rcm' );
        }
    }
    return $new_columns;
}
add_filter( 'manage_merii_bank_payment_posts_columns', 'merii_bank_add_payment_columns' );

/**
 * Populate custom columns with data - SIMPLIFIED
 */
function merii_bank_render_payment_columns( $column, $post_id ) {
    switch ( $column ) {
        case 'payment_type':
            $type = get_post_meta( $post_id, '_merii_bank_payment_type', true );
            if ( $type ) {
                echo '<span style="background: #2271b1; color: white; padding: 2px 8px; border-radius: 3px; font-size: 11px; text-transform: uppercase;">' . esc_html( str_replace( '_', ' ', $type ) ) . '</span>';
            } else {
                echo '<span style="color: #999;">Not Set</span>';
            }
            break;
            
        case 'status':
            $is_active = get_post_meta( $post_id, '_merii_bank_is_active', true );
            if ( $is_active ) {
                echo '<span style="display:inline-block;padding:4px 8px;border-radius:12px;color:#fff;background-color:#00a32a;font-size:11px;font-weight:600;">Active</span>';
            } else {
                echo '<span style="display:inline-block;padding:4px 8px;border-radius:12px;color:#fff;background-color:#dba617;font-size:11px;font-weight:600;">Inactive</span>';
            }
            break;
            
        case 'sort_order':
            $order = get_post_meta( $post_id, '_merii_bank_sort_order', true );
            echo $order ? esc_html( $order ) : '0';
            break;
    }
}
add_action( 'manage_merii_bank_payment_posts_custom_column', 'merii_bank_render_payment_columns', 10, 2 );

/**
 * Make columns sortable - SIMPLIFIED
 */
function merii_bank_sortable_columns( $columns ) {
    $columns['payment_type'] = '_merii_bank_payment_type';
    $columns['status'] = '_merii_bank_is_active';
    $columns['sort_order'] = '_merii_bank_sort_order';
    return $columns;
}
add_filter( 'manage_edit-merii_bank_payment_sortable_columns', 'merii_bank_sortable_columns' );

/**
 * Add filtering options to the payment methods list
 */
function merii_bank_add_admin_filters( $post_type ) {
    if ( $post_type == 'merii_bank_payment' ) {
        // Filter by payment type
        $current_type = $_GET['payment_type_filter'] ?? '';
        echo '<select name="payment_type_filter">';
        echo '<option value="">All Payment Types</option>';
        $types = [
            'bank_transfer' => 'Bank Transfer',
            'mobile_money' => 'Mobile Money',
            'credit_card' => 'Credit Card',
            'digital_wallet' => 'Digital Wallet',
            'cryptocurrency' => 'Cryptocurrency',
            'other' => 'Other'
        ];
        foreach ( $types as $value => $label ) {
            printf( '<option value="%s"%s>%s</option>', 
                esc_attr( $value ), 
                selected( $current_type, $value, false ), 
                esc_html( $label ) 
            );
        }
        echo '</select>';

        // Filter by status
        $current_status = $_GET['status_filter'] ?? '';
        echo '<select name="status_filter">';
        echo '<option value="">All Statuses</option>';
        echo '<option value="1"' . selected( $current_status, '1', false ) . '>Active</option>';
        echo '<option value="0"' . selected( $current_status, '0', false ) . '>Inactive</option>';
        echo '</select>';
    }
}
add_action( 'restrict_manage_posts', 'merii_bank_add_admin_filters' );

/**
 * Handle the filtering
 */
function merii_bank_filter_admin_query( $query ) {
    if ( ! is_admin() || ! $query->is_main_query() || $query->get( 'post_type' ) !== 'merii_bank_payment' ) {
        return;
    }

    $meta_query = [];

    if ( ! empty( $_GET['payment_type_filter'] ) ) {
        $meta_query[] = [
            'key' => '_merii_bank_payment_type',
            'value' => sanitize_text_field( $_GET['payment_type_filter'] ),
            'compare' => '='
        ];
    }

    if ( isset( $_GET['status_filter'] ) && $_GET['status_filter'] !== '' ) {
        $meta_query[] = [
            'key' => '_merii_bank_is_active',
            'value' => sanitize_text_field( $_GET['status_filter'] ),
            'compare' => '='
        ];
    }

    if ( ! empty( $meta_query ) ) {
        if ( count( $meta_query ) > 1 ) {
            $meta_query['relation'] = 'AND';
        }
        $query->set( 'meta_query', $meta_query );
    }
}
add_action( 'pre_get_posts', 'merii_bank_filter_admin_query' );

/**
 * Set default sort order by sort_order field
 */
function merii_bank_default_sort_order( $query ) {
    if ( ! is_admin() && $query->is_main_query() && $query->get( 'post_type' ) == 'merii_bank_payment' ) {
        $query->set( 'meta_key', '_merii_bank_sort_order' );
        $query->set( 'orderby', 'meta_value_num' );
        $query->set( 'order', 'ASC' );
    }
}
add_action( 'pre_get_posts', 'merii_bank_default_sort_order' );

/**
 * Simple shortcode to display payment method
 */
function merii_bank_payment_shortcode( $atts ) {
    $atts = shortcode_atts( [
        'id' => 0,
        'field' => 'all'
    ], $atts );

    if ( ! $atts['id'] ) {
        return '';
    }

    $post = get_post( $atts['id'] );
    if ( ! $post || $post->post_type !== 'merii_bank_payment' ) {
        return '';
    }

    if ( $atts['field'] !== 'all' ) {
        return get_post_meta( $post->ID, '_merii_bank_' . $atts['field'], true );
    }

    $bank_name = get_post_meta( $post->ID, '_merii_bank_name', true );
    $account = get_post_meta( $post->ID, '_merii_bank_account_number', true );
    $details = get_post_meta( $post->ID, '_merii_bank_payment_details', true );

    ob_start();
    ?>
    <div class="merii-payment-method">
        <h4><?php echo esc_html( $post->post_title ); ?></h4>
        <?php if ( $bank_name ) : ?>
            <p><strong>Bank:</strong> <?php echo esc_html( $bank_name ); ?></p>
        <?php endif; ?>
        <?php if ( $account ) : ?>
            <p><strong>Account:</strong> <?php echo esc_html( $account ); ?></p>
        <?php endif; ?>
        <?php if ( $details ) : ?>
            <div class="payment-details"><?php echo wp_kses_post( wpautop( $details ) ); ?></div>
        <?php endif; ?>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode( 'merii_payment', 'merii_bank_payment_shortcode' );

/**
 * Register payment methods with Elementor (if available)
 */
function merii_bank_register_elementor_support() {
    if ( did_action( 'elementor/loaded' ) ) {
        // This ensures Elementor recognizes our post type for loops and queries
        add_post_type_support( 'merii_bank_payment', 'elementor' );
    }
}
add_action( 'init', 'merii_bank_register_elementor_support' );

/**
 * Add custom fields support for ACF compatibility
 */
function merii_bank_acf_compatibility() {
    // Register meta fields for REST API (Elementor Pro compatibility)
    register_meta( 'post', '_merii_bank_payment_details', [
        'object_subtype' => 'merii_bank_payment',
        'type' => 'string',
        'description' => 'Payment method details',
        'single' => true,
        'show_in_rest' => true,
        'auth_callback' => function() {
            return current_user_can( 'edit_posts' );
        }
    ]);

    register_meta( 'post', '_merii_bank_account_number', [
        'object_subtype' => 'merii_bank_payment',
        'type' => 'string',
        'description' => 'Account number',
        'single' => true,
        'show_in_rest' => true,
        'auth_callback' => function() {
            return current_user_can( 'edit_posts' );
        }
    ]);

    register_meta( 'post', '_merii_bank_name', [
        'object_subtype' => 'merii_bank_payment',
        'type' => 'string',
        'description' => 'Bank or institution name',
        'single' => true,
        'show_in_rest' => true,
        'auth_callback' => function() {
            return current_user_can( 'edit_posts' );
        }
    ]);

    register_meta( 'post', '_merii_bank_swift_code', [
        'object_subtype' => 'merii_bank_payment',
        'type' => 'string',
        'description' => 'SWIFT/BIC code',
        'single' => true,
        'show_in_rest' => true,
        'auth_callback' => function() {
            return current_user_can( 'edit_posts' );
        }
    ]);

    register_meta( 'post', '_merii_bank_iban', [
        'object_subtype' => 'merii_bank_payment',
        'type' => 'string',
        'description' => 'IBAN',
        'single' => true,
        'show_in_rest' => true,
        'auth_callback' => function() {
            return current_user_can( 'edit_posts' );
        }
    ]);

    register_meta( 'post', '_merii_bank_payment_type', [
        'object_subtype' => 'merii_bank_payment',
        'type' => 'string',
        'description' => 'Payment type',
        'single' => true,
        'show_in_rest' => true,
        'auth_callback' => function() {
            return current_user_can( 'edit_posts' );
        }
    ]);

    register_meta( 'post', '_merii_bank_is_active', [
        'object_subtype' => 'merii_bank_payment',
        'type' => 'boolean',
        'description' => 'Whether payment method is active',
        'single' => true,
        'show_in_rest' => true,
        'auth_callback' => function() {
            return current_user_can( 'edit_posts' );
        }
    ]);

    register_meta( 'post', '_merii_bank_sort_order', [
        'object_subtype' => 'merii_bank_payment',
        'type' => 'integer',
        'description' => 'Sort order for display',
        'single' => true,
        'show_in_rest' => true,
        'auth_callback' => function() {
            return current_user_can( 'edit_posts' );
        }
    ]);
}
add_action( 'init', 'merii_bank_acf_compatibility' );

/**
 * Add helpful admin notices for Elementor integration
 */
function merii_bank_admin_notices() {
    $screen = get_current_screen();
    if ( $screen && $screen->post_type === 'merii_bank_payment' && $screen->base === 'edit' ) {
        ?>
        <div class="notice notice-info is-dismissible">
            <p>
                <strong>🚀 Elementor Integration Ready!</strong> 
                Your payment methods can now be used in Elementor Post Loops. 
                Query the <strong>"Payment Methods"</strong> post type and access custom fields like 
                <code>payment_details</code>, <code>bank_name</code>, <code>account_number</code>, etc.
            </p>
        </div>
        <?php
    }
}
add_action( 'admin_notices', 'merii_bank_admin_notices' );

/**
 * Set default values for new payment methods
 */
function merii_bank_set_defaults( $post_id, $post, $update ) {
    if ( $post->post_type === 'merii_bank_payment' && ! $update ) {
        // Set default active status
        update_post_meta( $post_id, '_merii_bank_is_active', 1 );
        
        // Set default sort order
        $max_order = get_posts([
            'post_type' => 'merii_bank_payment',
            'meta_key' => '_merii_bank_sort_order',
            'orderby' => 'meta_value_num',
            'order' => 'DESC',
            'posts_per_page' => 1,
            'fields' => 'ids'
        ]);
        
        $next_order = 0;
        if ( ! empty( $max_order ) ) {
            $current_max = get_post_meta( $max_order[0], '_merii_bank_sort_order', true );
            $next_order = intval( $current_max ) + 1;
        }
        
        update_post_meta( $post_id, '_merii_bank_sort_order', $next_order );
    }
}
add_action( 'wp_insert_post', 'merii_bank_set_defaults', 10, 3 );

/**
 * Add custom CSS for better admin experience
 */
function merii_bank_admin_styles() {
    $screen = get_current_screen();
    if ( $screen && $screen->post_type === 'merii_bank_payment' ) {
        ?>
        <style>
            .post-type-merii_bank_payment .page-title-action {
                background: #2271b1 !important;
                border-color: #2271b1 !important;
            }
            
            .post-type-merii_bank_payment .page-title-action:hover {
                background: #135e96 !important;
                border-color: #135e96 !important;
            }
            
            .post-type-merii_bank_payment .wrap h1 {
                position: relative;
            }
            
            .post-type-merii_bank_payment .wrap h1::before {
                content: "🏦";
                margin-right: 10px;
            }
            
            /* Custom column styling */
            .fixed .column-payment_type { width: 120px; }
            .fixed .column-bank_name { width: 200px; }
            .fixed .column-account_number { width: 150px; }
            .fixed .column-status { width: 100px; }
            .fixed .column-sort_order { width: 80px; }
            
            /* Featured image styling for payment logos */
            .post-type-merii_bank_payment #postimagediv .inside img {
                max-width: 200px;
                height: auto;
                border: 1px solid #ddd;
                border-radius: 4px;
                padding: 10px;
                background: #f9f9f9;
            }
        </style>
        <?php
    }
}
add_action( 'admin_head', 'merii_bank_admin_styles' );

/**
 * Add helpful contextual help
 */
function merii_bank_contextual_help( $screen ) {
    if ( $screen->post_type !== 'merii_bank_payment' ) {
        return;
    }

    $screen->add_help_tab([
        'id' => 'merii_bank_overview',
        'title' => 'Overview',
        'content' => '
            <h3>Merii Bank - Payment Methods</h3>
            <p>This system allows you to create and manage payment methods for your business. Each payment method can include:</p>
            <ul>
                <li><strong>Title & Description:</strong> Name and details of the payment method</li>
                <li><strong>Logo/Image:</strong> Visual representation (use Featured Image)</li>
                <li><strong>Bank Details:</strong> Account numbers, SWIFT codes, IBAN, etc.</li>
                <li><strong>Payment Details:</strong> Custom instructions and information</li>
                <li><strong>Status & Ordering:</strong> Control visibility and display order</li>
            </ul>
        '
    ]);

    $screen->add_help_tab([
        'id' => 'merii_bank_elementor',
        'title' => 'Elementor Integration',
        'content' => '
            <h3>Using with Elementor</h3>
            <p>Your payment methods are fully compatible with Elementor:</p>
            <ul>
                <li><strong>Post Loops:</strong> Query "Payment Methods" post type</li>
                <li><strong>Dynamic Content:</strong> Display title, content, featured image</li>
                <li><strong>Custom Fields:</strong> Access payment_details, bank_name, account_number, etc.</li>
                <li><strong>Filtering:</strong> Filter by payment type, status, or custom criteria</li>
            </ul>
            <h4>Available Custom Fields:</h4>
            <ul>
                <li><code>payment_details</code> - Main payment instructions</li>
                <li><code>account_number</code> - Account number or identifier</li>
                <li><code>bank_name</code> - Bank or institution name</li>
                <li><code>swift_code</code> - SWIFT/BIC code</li>
                <li><code>iban</code> - IBAN number</li>
                <li><code>payment_type</code> - Type of payment method</li>
                <li><code>is_active</code> - Active status (1/0)</li>
                <li><code>sort_order</code> - Display order</li>
            </ul>
        '
    ]);

    $screen->add_help_tab([
        'id' => 'merii_bank_shortcodes',
        'title' => 'Shortcodes',
        'content' => '
            <h3>Available Shortcodes</h3>
            <p>You can use these shortcodes to display payment methods:</p>
            <h4>Display Full Payment Method:</h4>
            <code>[merii_payment id="123"]</code>
            
            <h4>Display Specific Field:</h4>
            <code>[merii_payment id="123" field="payment_details"]</code>
            <code>[merii_payment id="123" field="bank_name"]</code>
            <code>[merii_payment id="123" field="account_number"]</code>
            
            <p><strong>Note:</strong> Replace "123" with the actual payment method ID.</p>
        '
    ]);

    $screen->set_help_sidebar('
        <h4>For More Help</h4>
        <p><a href="https://elementor.com/help/query-loop/" target="_blank">Elementor Post Loops Documentation</a></p>
        <p><a href="https://www.advancedcustomfields.com/resources/" target="_blank">ACF Documentation</a></p>
    ');
}
add_action( 'load-post.php', function() {
    add_action( 'current_screen', 'merii_bank_contextual_help' );
});
add_action( 'load-edit.php', function() {
    add_action( 'current_screen', 'merii_bank_contextual_help' );
});

/**
 * Add quick actions to payment methods list
 */
function merii_bank_row_actions( $actions, $post ) {
    if ( $post->post_type === 'merii_bank_payment' ) {
        $is_active = get_post_meta( $post->ID, '_merii_bank_is_active', true );
        
        // Add toggle status action
        $toggle_text = $is_active ? 'Deactivate' : 'Activate';
        $toggle_url = wp_nonce_url(
            admin_url( 'admin-post.php?action=merii_bank_toggle_status&post_id=' . $post->ID ),
            'toggle_payment_status_' . $post->ID
        );
        
        $actions['toggle_status'] = sprintf(
            '<a href="%s">%s</a>',
            esc_url( $toggle_url ),
            esc_html( $toggle_text )
        );
        
        // Add shortcode info
        $actions['shortcode'] = sprintf(
            '<span style="color: #666;">[merii_payment id="%d"]</span>',
            $post->ID
        );
    }
    
    return $actions;
}
add_filter( 'post_row_actions', 'merii_bank_row_actions', 10, 2 );

/**
 * Handle toggle status action
 */
function merii_bank_handle_toggle_status() {
    if ( ! isset( $_GET['post_id'] ) || ! wp_verify_nonce( $_GET['_wpnonce'], 'toggle_payment_status_' . $_GET['post_id'] ) ) {
        wp_die( 'Invalid request' );
    }
    
    $post_id = absint( $_GET['post_id'] );
    $is_active = get_post_meta( $post_id, '_merii_bank_is_active', true );
    $new_status = $is_active ? 0 : 1;
    
    update_post_meta( $post_id, '_merii_bank_is_active', $new_status );
    
    $redirect_url = add_query_arg([
        'post_type' => 'merii_bank_payment',
        'status_updated' => 1
    ], admin_url( 'edit.php' ));
    
    wp_redirect( $redirect_url );
    exit;
}
add_action( 'admin_post_merii_bank_toggle_status', 'merii_bank_handle_toggle_status' );

/**
 * Show status update notice
 */
function merii_bank_status_update_notice() {
    if ( isset( $_GET['status_updated'] ) && $_GET['status_updated'] === '1' ) {
        ?>
        <div class="notice notice-success is-dismissible">
            <p>Payment method status updated successfully!</p>
        </div>
        <?php
    }
}
add_action( 'admin_notices', 'merii_bank_status_update_notice' );

/**
 * Custom dashboard widget for payment methods overview
 */
function merii_bank_dashboard_widget() {
    wp_add_dashboard_widget(
        'merii_bank_overview',
        '🏦 Merii Bank - Payment Methods',
        'merii_bank_dashboard_widget_content'
    );
}
add_action( 'wp_dashboard_setup', 'merii_bank_dashboard_widget' );

/**
 * Dashboard widget content
 */
function merii_bank_dashboard_widget_content() {
    $total = wp_count_posts( 'merii_bank_payment' );
    $active = get_posts([
        'post_type' => 'merii_bank_payment',
        'meta_query' => [
            [
                'key' => '_merii_bank_is_active',
                'value' => '1'
            ]
        ],
        'posts_per_page' => -1,
        'fields' => 'ids'
    ]);
    
    $types = get_posts([
        'post_type' => 'merii_bank_payment',
        'posts_per_page' => -1,
        'meta_key' => '_merii_bank_payment_type',
        'fields' => 'ids'
    ]);
    
    $type_counts = [];
    foreach ( $types as $type_id ) {
        $type = get_post_meta( $type_id, '_merii_bank_payment_type', true );
        if ( $type ) {
            $type_counts[$type] = ( $type_counts[$type] ?? 0 ) + 1;
        }
    }
    
    ?>
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(120px, 1fr)); gap: 15px; margin-bottom: 15px;">
        <div style="text-align: center; padding: 10px; background: #f0f6fc; border-radius: 4px;">
            <div style="font-size: 24px; font-weight: bold; color: #0073aa;"><?php echo count( $active ); ?></div>
            <div style="font-size: 12px; color: #666;">Active Methods</div>
        </div>
        <div style="text-align: center; padding: 10px; background: #f6f7f7; border-radius: 4px;">
            <div style="font-size: 24px; font-weight: bold; color: #666;"><?php echo $total->publish; ?></div>
            <div style="font-size: 12px; color: #666;">Total Methods</div>
        </div>
    </div>
    
    <?php if ( ! empty( $type_counts ) ) : ?>
        <div style="margin-bottom: 15px;">
            <strong>Payment Types:</strong>
            <ul style="margin: 5px 0 0 0; padding-left: 20px;">
                <?php foreach ( $type_counts as $type => $count ) : ?>
                    <li><?php echo esc_html( ucfirst( str_replace( '_', ' ', $type ) ) ); ?>: <?php echo $count; ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
    
    <div style="text-align: center;">
        <a href="<?php echo admin_url( 'edit.php?post_type=merii_bank_payment' ); ?>" class="button button-primary">
            Manage Payment Methods
        </a>
        <a href="<?php echo admin_url( 'post-new.php?post_type=merii_bank_payment' ); ?>" class="button">
            Add New Method
        </a>
    </div>
    <?php
}

/**
 * Export payment methods to JSON (for backup/import)
 */
function merii_bank_export_json() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( 'Insufficient permissions' );
    }
    
    $payments = get_posts([
        'post_type' => 'merii_bank_payment',
        'posts_per_page' => -1,
        'post_status' => 'any'
    ]);
    
    $export_data = [];
    foreach ( $payments as $payment ) {
        $export_data[] = [
            'title' => $payment->post_title,
            'content' => $payment->post_content,
            'meta' => get_post_meta( $payment->ID ),
            'featured_image_url' => get_the_post_thumbnail_url( $payment->ID, 'full' )
        ];
    }
    
    header( 'Content-Type: application/json' );
    header( 'Content-Disposition: attachment; filename="merii-bank-payment-methods-' . date( 'Y-m-d' ) . '.json"' );
    echo json_encode( $export_data, JSON_PRETTY_PRINT );
    exit;
}
add_action( 'admin_post_merii_bank_export', 'merii_bank_export_json' );

/**
 * Add export link to admin menu
 */
function merii_bank_add_export_link() {
    $hook = add_submenu_page(
        'edit.php?post_type=merii_bank_payment',
        'Export Payment Methods',
        'Export Methods',
        'manage_options',
        'admin-post.php?action=merii_bank_export',
        ''
    );
}
add_action( 'admin_menu', 'merii_bank_add_export_link' );

// End of Merii Bank System