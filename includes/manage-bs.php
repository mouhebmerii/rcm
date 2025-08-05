<?php
// If this file is called directly, abort.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Adds the "Manage BS" admin page.
 */
function merii_rcm_add_manage_bs_page() {
    add_submenu_page(
        'edit.php?post_type=merii_rcm_restaurant',
        'Manage Business Subscriptions',
        'Manage BS',
        'manage_options',
        'merii-rcm-manage-bs',
        'merii_rcm_render_manage_bs_page'
    );
}
add_action( 'admin_menu', 'merii_rcm_add_manage_bs_page' );

/**
 * Add Product Categories submenu under Manage BS
 */


/**
 * Handles form submissions and renders the "Manage BS" page.
 */
function merii_rcm_render_manage_bs_page() {
    if ( ! current_user_can( 'manage_options' ) ) return;

    // --- FORM HANDLING ---
    if ( isset( $_POST['action'] ) && check_admin_referer( 'rcm_manage_bs_nonce' ) ) {
        $business_id = absint($_POST['business_id']);
        if ($_POST['action'] === 'update_subscription') {
            $plan_id = absint($_POST['subscription_plan']); $expire_date = sanitize_text_field($_POST['expire_date']); $new_status = sanitize_text_field($_POST['subscription_status']);
            if (empty($plan_id)) { $new_status = 'suspended'; $expire_date = ''; }
            update_post_meta($business_id, '_merii_rcm_subscription_id', $plan_id); update_post_meta($business_id, '_merii_rcm_expire_date', $expire_date); update_post_meta($business_id, '_merii_rcm_status', $new_status); 
            echo '<div class="notice notice-success is-dismissible"><p>Subscription updated successfully.</p></div>';
        } elseif ($_POST['action'] === 'renew_subscription') {
            $plan_id = get_post_meta($business_id, '_merii_rcm_subscription_id', true);
            if ($plan_id) {
                $duration = get_post_meta($plan_id, '_merii_rcm_sub_duration', true); $current_expire_str = get_post_meta($business_id, '_merii_rcm_expire_date', true);
                $start_date = !empty($current_expire_str) && (new DateTime() < new DateTime($current_expire_str)) ? new DateTime($current_expire_str) : new DateTime();
                $start_date->modify("+$duration days"); $new_expire_date = $start_date->format('Y-m-d');
                update_post_meta($business_id, '_merii_rcm_expire_date', $new_expire_date);
                $new_status = merii_rcm_calculate_business_status($business_id); update_post_meta($business_id, '_merii_rcm_status', $new_status);
                echo '<div class="notice notice-success is-dismissible"><p>Subscription renewed successfully.</p></div>';
            } else { echo '<div class="notice notice-error is-dismissible"><p>Cannot renew. No active plan assigned.</p></div>'; }
        } elseif ($_POST['action'] === 'suspend_subscription') {
            update_post_meta($business_id, '_merii_rcm_status', 'suspended');
            echo '<div class="notice notice-warning is-dismissible"><p>Subscription has been suspended.</p></div>';
        }
    }
    
    // --- QUERY & FILTERING LOGIC ---
    $plan_filter = $_GET['plan_filter'] ?? '';
    $status_filter = $_GET['status_filter'] ?? '';
    $search_term = $_GET['s'] ?? ''; // Get search term

    $args = [
        'post_type' => 'merii_rcm_restaurant',
        'numberposts' => -1,
        'post_status' => 'any',
        's' => $search_term, // Add search parameter to query args
    ];
    $meta_query = ['relation' => 'AND'];

    if ($plan_filter) { $meta_query[] = ['key' => '_merii_rcm_subscription_id', 'value' => absint($plan_filter)]; }
    if ($status_filter) { $meta_query[] = ['key' => '_merii_rcm_status', 'value' => sanitize_text_field($status_filter)]; }
    if (count($meta_query) > 1) { $args['meta_query'] = $meta_query; }
    
    $businesses = get_posts($args);
    $subscriptions = get_posts(['post_type' => 'merii_rcm_sub', 'numberposts' => -1]);
    
    // Get Product Categories count for info box

    ?>
    <style>
        .rcm-bs-filters { margin: 20px 0; display: flex; gap: 10px; align-items: center; }
        .rcm-bs-table { border-collapse: separate; border-spacing: 0 10px; }
        .rcm-bs-table th { text-align: left; padding: 10px 15px; }
        .rcm-bs-table td { background: #fff; padding: 15px; vertical-align: middle; }
        .rcm-bs-table tr.rcm-item-row td:first-child { border-top-left-radius: 8px; border-bottom-left-radius: 8px; }
        .rcm-bs-table tr.rcm-item-row td:last-child { border-top-right-radius: 8px; border-bottom-right-radius: 8px; }
        .rcm-bs-table select, .rcm-bs-table input[type="date"] { min-width: 180px; }
        
        /* Product Categories Info Box */
        .product-categories-info {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .product-categories-info h3 {
            margin: 0 0 15px 0;
            font-size: 18px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .product-categories-info p {
            margin: 0 0 15px 0;
            opacity: 0.9;
            line-height: 1.5;
        }
        .product-categories-buttons {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        .product-categories-buttons .button {
            background: rgba(255,255,255,0.2);
            color: white;
            border: 1px solid rgba(255,255,255,0.3);
            padding: 8px 16px;
            border-radius: 4px;
            text-decoration: none;
            transition: all 0.3s ease;
        }
        .product-categories-buttons .button:hover {
            background: rgba(255,255,255,0.3);
            border-color: rgba(255,255,255,0.5);
            color: white;
            transform: translateY(-1px);
        }
        .product-categories-buttons .button-primary {
            background: rgba(255,255,255,0.9);
            color: #667eea;
            font-weight: 600;
        }
        .product-categories-buttons .button-primary:hover {
            background: white;
            color: #667eea;
        }
        .categories-stats {
            display: inline-block;
            background: rgba(255,255,255,0.2);
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 600;
            margin-left: 10px;
        }
    </style>
    
    <div class="wrap">
        <h1>Manage Business Subscriptions</h1>
        
        <!-- Product Categories Info Box -->
        

        <form method="get" class="rcm-bs-filters">
            <input type="hidden" name="post_type" value="merii_rcm_restaurant">
            <input type="hidden" name="page" value="merii-rcm-manage-bs">
            <?php
            // Filter Dropdowns
            echo '<select name="plan_filter"><option value="">All Plans</option>';
            foreach ($subscriptions as $plan) { printf('<option value="%s"%s>%s</option>', esc_attr($plan->ID), selected($plan_filter, $plan->ID, false), esc_html($plan->post_title)); }
            echo '</select>';
            echo '<select name="status_filter"><option value="">All Statuses</option>';
            $all_statuses = ['demo', 'active', 'expiring_soon', 'on_hold', 'suspended', 'none'];
            foreach ($all_statuses as $status_key) { $details = merii_rcm_get_status_details($status_key); printf('<option value="%s"%s>%s</option>', esc_attr($status_key), selected($status_filter, $status_key, false), esc_html($details['label'])); }
            echo '</select>';
            ?>
            <input type="search" name="s" value="<?php echo esc_attr($search_term); ?>" placeholder="Search by Title...">
            <input type="submit" class="button" value="Filter">
        </form>

        <table class="widefat fixed rcm-bs-table">
            <thead><tr><th>Business</th><th>Current Plan</th><th>Status</th><th>Expires On</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if (!empty($businesses)) : ?>
                <?php foreach ($businesses as $business) : 
                    $current_plan_id = get_post_meta($business->ID, '_merii_rcm_subscription_id', true);
                    $current_status = get_post_meta($business->ID, '_merii_rcm_status', true);
                    $expire_date = get_post_meta($business->ID, '_merii_rcm_expire_date', true);
                ?>
                    <tr class="rcm-item-row">
                        <form method="POST" action="">
                            <input type="hidden" name="business_id" value="<?php echo $business->ID; ?>">
                            <?php wp_nonce_field( 'rcm_manage_bs_nonce' ); ?>
                            <td><strong><a href="<?php echo get_edit_post_link($business->ID); ?>"><?php echo esc_html($business->post_title); ?></a></strong></td>
                            <td>
                                <select name="subscription_plan" class="rcm-plan-select">
                                    <option value="">-- No Plan --</option>
                                    <?php foreach($subscriptions as $sub) : $duration = get_post_meta($sub->ID, '_merii_rcm_sub_duration', true); ?>
                                        <option value="<?php echo $sub->ID; ?>" data-duration="<?php echo $duration; ?>" <?php selected($current_plan_id, $sub->ID); ?>><?php echo esc_html($sub->post_title); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td>
                                <select name="subscription_status">
                                    <?php foreach ($all_statuses as $status_key) { $details = merii_rcm_get_status_details($status_key); printf('<option value="%s"%s>%s</option>', esc_attr($status_key), selected($current_status, $status_key, false), esc_html($details['label'])); } ?>
                                </select>
                            </td>
                            <td><input type="date" name="expire_date" value="<?php echo esc_attr($expire_date); ?>"></td>
                            <td>
                                <button type="submit" name="action" value="update_subscription" class="button button-primary">Update</button>
                                <button type="submit" name="action" value="renew_subscription" class="button">Renew</button>
                                <button type="submit" name="action" value="suspend_subscription" class="button button-link-delete">Suspend</button>
                            </td>
                        </form>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="5">No businesses found.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const table = document.querySelector('.rcm-bs-table');
        table.addEventListener('change', function(e) {
            if (e.target.classList.contains('rcm-plan-select')) {
                const row = e.target.closest('tr');
                const selectedOption = e.target.options[e.target.selectedIndex];
                const duration = selectedOption.dataset.duration;
                const dateInput = row.querySelector('input[name="expire_date"]');
                const statusSelect = row.querySelector('select[name="subscription_status"]');
                if (!duration) { dateInput.value = ''; statusSelect.value = 'suspended'; return; }
                statusSelect.value = 'active';
                const today = new Date();
                today.setDate(today.getDate() + parseInt(duration));
                dateInput.value = today.toISOString().split('T')[0];
            }
        });
    });
    </script>
    <?php
}   