<?php
/**
 * Merii RCM - Staff Member CPT with AJAX Handlers & Admin Enhancements
 *
 * @package Merii_RCM
 * @version 2.3.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Registers the 'Staff Member' Custom Post Type.
 */
function merii_rcm_register_staff_cpt() {
    $labels = [
        'name' => _x( 'Staff Members', 'Post Type General Name', 'merii-rcm' ),
        'singular_name' => _x( 'Staff Member', 'Post Type Singular Name', 'merii-rcm' ),
        'menu_name' => __( 'My Staff', 'merii-rcm' ),
    ];
    $args = [
        'label' => __( 'Staff Members', 'merii-rcm' ),
        'labels' => $labels,
        'supports' => [ 'title' ],
        'public' => false,
        'show_ui' => true,
        'show_in_menu' => 'edit.php?post_type=merii_rcm_restaurant',
        'capability_type' => 'post',
    ];
    register_post_type( 'merii_staff', $args );
}
add_action( 'init', 'merii_rcm_register_staff_cpt', 0 );

/**
 * Adds meta boxes for staff details.
 */
function merii_rcm_add_staff_meta_boxes() {
    add_meta_box(
        'merii_rcm_staff_details_meta_box',
        'Staff Details',
        'merii_rcm_render_staff_details_meta_box',
        'merii_staff',
        'normal',
        'high'
    );
}
add_action( 'add_meta_boxes', 'merii_rcm_add_staff_meta_boxes' );

/**
 * Renders the meta box for staff details.
 */
function merii_rcm_render_staff_details_meta_box( $post ) {
    wp_nonce_field( 'merii_rcm_save_staff_meta', 'merii_rcm_staff_nonce' );
    $user_id = get_post_meta( $post->ID, '_merii_staff_user_id', true );
    $business_id = get_post_meta( $post->ID, '_merii_staff_business_id', true );
    $users = get_users( [ 'role__in' => [ 'subscriber', 'contributor', 'author', 'editor', 'staff' ] ] );
    $businesses = get_posts( [ 'post_type' => 'merii_rcm_restaurant', 'numberposts' => -1 ] );
    ?>
    <p>
        <label for="staff_user_id"><strong>User:</strong></label><br>
        <select name="staff_user_id" id="staff_user_id" style="width:100%;">
            <option value="">Select a user...</option>
            <?php foreach ($users as $user): ?>
                <option value="<?php echo $user->ID; ?>" <?php selected($user_id, $user->ID); ?>>
                    <?php echo esc_html($user->display_name); ?> (<?php echo esc_html($user->user_email); ?>)
                </option>
            <?php endforeach; ?>
        </select>
    </p>
    <p>
        <label for="staff_business_id"><strong>Business:</strong></label><br>
        <select name="staff_business_id" id="staff_business_id" style="width:100%;">
            <option value="">Select a business...</option>
            <?php foreach ($businesses as $business): ?>
                <option value="<?php echo $business->ID; ?>" <?php selected($business_id, $business->ID); ?>>
                    <?php echo esc_html($business->post_title); ?>
                </option>
            <?php endforeach; ?>
        </select>
    </p>
    <?php
}

/**
 * Saves staff meta data and updates user role.
 */
function merii_rcm_save_staff_meta( $post_id ) {
    if ( !isset($_POST['merii_rcm_staff_nonce']) || !wp_verify_nonce($_POST['merii_rcm_staff_nonce'], 'merii_rcm_save_staff_meta') ) return;
    if ( defined('DOING_AUTOSAVE') && DOING_AUTOSAVE ) return;
    if ( !current_user_can('edit_post', $post_id) ) return;

    if ( isset($_POST['staff_user_id']) ) {
        $user_id = absint($_POST['staff_user_id']);
        update_post_meta($post_id, '_merii_staff_user_id', $user_id);
        $user = new WP_User( $user_id );
        if ( !in_array( 'staff', $user->roles ) ) {
            $user->set_role( 'staff' );
        }
    }
    if ( isset($_POST['staff_business_id']) ) {
        update_post_meta($post_id, '_merii_staff_business_id', absint($_POST['staff_business_id']));
    }
}
add_action( 'save_post_merii_staff', 'merii_rcm_save_staff_meta' );


/**
 * ===================================================================
 * ADMIN LIST VIEW ENHANCEMENTS
 * ===================================================================
 */

/**
 * Add custom columns to the staff list view.
 */
function merii_rcm_add_staff_columns( $columns ) {
    $columns['phone'] = __( 'Phone (Username)', 'merii-rcm' );
    $columns['business'] = __( 'Linked Business', 'merii-rcm' );
    return $columns;
}
add_filter( 'manage_merii_staff_posts_columns', 'merii_rcm_add_staff_columns' );

/**
 * Populate custom columns with data.
 */
function merii_rcm_render_staff_columns( $column, $post_id ) {
    switch ( $column ) {
        case 'phone':
            $user_id = get_post_meta( $post_id, '_merii_staff_user_id', true );
            if ( $user_id ) {
                $user = get_userdata( $user_id );
                echo $user ? esc_html( $user->user_login ) : 'N/A';
            }
            break;
        case 'business':
            $business_id = get_post_meta( $post_id, '_merii_staff_business_id', true );
            if ( $business_id ) {
                echo '<a href="' . get_edit_post_link($business_id) . '">' . esc_html( get_the_title( $business_id ) ) . '</a>';
            } else {
                echo 'N/A';
            }
            break;
    }
}
add_action( 'manage_merii_staff_posts_custom_column', 'merii_rcm_render_staff_columns', 10, 2 );

/**
 * Add a filter dropdown for businesses to the staff list page.
 */
function merii_rcm_add_staff_business_filter() {
    global $typenow;
    if ($typenow == 'merii_staff') {
        $businesses = get_posts(['post_type' => 'merii_rcm_restaurant', 'numberposts' => -1]);
        $current_filter = isset($_GET['business_filter']) ? $_GET['business_filter'] : '';
        
        echo '<select name="business_filter">';
        echo '<option value="">All Businesses</option>';
        foreach ($businesses as $business) {
            printf(
                '<option value="%s"%s>%s</option>',
                esc_attr($business->ID),
                selected($current_filter, $business->ID, false),
                esc_html($business->post_title)
            );
        }
        echo '</select>';
    }
}
add_action('restrict_manage_posts', 'merii_rcm_add_staff_business_filter');

/**
 * Modify the main query to handle the business filter.
 */
function merii_rcm_filter_staff_by_business($query) {
    global $pagenow;
    if (is_admin() && $pagenow == 'edit.php' && isset($_GET['post_type']) && $_GET['post_type'] == 'merii_staff' && isset($_GET['business_filter']) && !empty($_GET['business_filter'])) {
        $query->set('meta_key', '_merii_staff_business_id');
        $query->set('meta_value', absint($_GET['business_filter']));
    }
}
add_filter('pre_get_posts', 'merii_rcm_filter_staff_by_business');


/**
 * ===================================================================
 * AJAX HANDLERS FOR POS STAFF MANAGEMENT
 * ===================================================================
 */

/**
 * Main dispatcher for all staff-related AJAX actions from the POS.
 */
function merii_rcm_staff_ajax_handler() {
    check_ajax_referer('merii_pos_ajax_nonce', 'security');

    if ( !current_user_can('edit_posts') ) {
        wp_send_json_error(['message' => 'You do not have permission to manage staff.']);
    }

    $action = isset($_POST['staff_action']) ? sanitize_text_field($_POST['staff_action']) : '';

    switch ($action) {
        case 'add':
            merii_rcm_ajax_add_staff();
            break;
        case 'edit':
            merii_rcm_ajax_edit_staff();
            break;
        case 'delete':
            merii_rcm_ajax_delete_staff();
            break;
        default:
            wp_send_json_error(['message' => 'Invalid staff action.']);
    }
}
add_action('wp_ajax_merii_staff_actions', 'merii_rcm_staff_ajax_handler');

/**
 * AJAX action to add a new staff member.
 */
function merii_rcm_ajax_add_staff() {
    $business_id = isset($_POST['business_id']) ? absint($_POST['business_id']) : 0;
    $phone = isset($_POST['phone']) ? sanitize_text_field($_POST['phone']) : '';
    $full_name = isset($_POST['full_name']) ? sanitize_text_field($_POST['full_name']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    $confirm_password = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';

    if (empty($phone) || empty($full_name) || empty($password)) {
        wp_send_json_error(['message' => 'All fields are required.']);
    }
    if ($password !== $confirm_password) {
        wp_send_json_error(['message' => 'Passwords do not match.']);
    }
    if (username_exists($phone)) {
        wp_send_json_error(['message' => 'This phone number is already registered as a username.']);
    }
    
    $email = $phone . '@' . sanitize_title($full_name) . '.local'; // Dummy email
    if (email_exists($email)) {
        wp_send_json_error(['message' => 'A user with a similar identifier already exists.']);
    }

    $user_id = wp_create_user($phone, $password, $email);
    if (is_wp_error($user_id)) {
        wp_send_json_error(['message' => $user_id->get_error_message()]);
    }

    $name_parts = explode(' ', $full_name, 2);
    wp_update_user([
        'ID' => $user_id,
        'first_name' => $name_parts[0],
        'last_name' => $name_parts[1] ?? '',
        'display_name' => $full_name,
        'role' => 'staff'
    ]);

    $staff_post_id = wp_insert_post([
        'post_type' => 'merii_staff',
        'post_title' => $full_name,
        'post_status' => 'publish'
    ]);
    
    update_post_meta($staff_post_id, '_merii_staff_user_id', $user_id);
    update_post_meta($staff_post_id, '_merii_staff_business_id', $business_id);
    update_user_meta($user_id, 'phone_number', $phone);

    wp_send_json_success([
        'message' => 'Staff member created successfully.',
        'staff' => [
            'staff_post_id' => $staff_post_id,
            'user_id' => $user_id,
            'full_name' => $full_name,
            'phone' => $phone
        ]
    ]);
}

/**
 * AJAX action to edit an existing staff member.
 */
function merii_rcm_ajax_edit_staff() {
    $user_id = isset($_POST['user_id']) ? absint($_POST['user_id']) : 0;
    $staff_post_id = isset($_POST['staff_post_id']) ? absint($_POST['staff_post_id']) : 0;
    $full_name = isset($_POST['full_name']) ? sanitize_text_field($_POST['full_name']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';

    if (empty($user_id) || empty($staff_post_id) || empty($full_name)) {
        wp_send_json_error(['message' => 'Missing required information.']);
    }

    $name_parts = explode(' ', $full_name, 2);
    wp_update_user([
        'ID' => $user_id,
        'first_name' => $name_parts[0],
        'last_name' => $name_parts[1] ?? '',
        'display_name' => $full_name
    ]);

    if (!empty($password)) {
        wp_set_password($password, $user_id);
    }

    wp_update_post(['ID' => $staff_post_id, 'post_title' => $full_name]);

    wp_send_json_success([
        'message' => 'Staff details updated.',
        'staff' => [
            'staff_post_id' => $staff_post_id,
            'user_id' => $user_id,
            'full_name' => $full_name,
        ]
    ]);
}

/**
 * AJAX action to delete a staff member.
 */
function merii_rcm_ajax_delete_staff() {
    $staff_post_id = isset($_POST['staff_post_id']) ? absint($_POST['staff_post_id']) : 0;
    if (empty($staff_post_id)) {
        wp_send_json_error(['message' => 'Invalid staff ID.']);
    }

    $user_id = get_post_meta($staff_post_id, '_merii_staff_user_id', true);

    wp_delete_post($staff_post_id, true);
    if ($user_id) {
        require_once(ABSPATH.'wp-admin/includes/user.php');
        wp_delete_user($user_id);
    }
    
    wp_send_json_success(['message' => 'Staff member has been removed.']);
}
