<?php
// If this file is called directly, abort.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function merii_rcm_get_world_currencies() {
    return [
        'TND' => 'TND - Tunisian Dinar',
        'USD' => 'USD - US Dollar',
        'EUR' => 'EUR - Euro',
        'GBP' => 'GBP - British Pound',
        'JPY' => 'JPY - Japanese Yen',
        'AUD' => 'AUD - Australian Dollar',
        'CAD' => 'CAD - Canadian Dollar',
        'CHF' => 'CHF - Swiss Franc',
        'CNY' => 'CNY - Chinese Yuan',
        'SEK' => 'SEK - Swedish Krona',
        'NZD' => 'NZD - New Zealand Dollar',
        'MXN' => 'MXN - Mexican Peso',
        'SGD' => 'SGD - Singapore Dollar',
        'HKD' => 'HKD - Hong Kong Dollar',
        'NOK' => 'NOK - Norwegian Krone',
        'KRW' => 'KRW - South Korean Won',
        'TRY' => 'TRY - Turkish Lira',
        'RUB' => 'RUB - Russian Ruble',
        'INR' => 'INR - Indian Rupee',
        'BRL' => 'BRL - Brazilian Real',
        'ZAR' => 'ZAR - South African Rand',
        'DKK' => 'DKK - Danish Krone',
        'PLN' => 'PLN - Polish Złoty',
        'TWD' => 'TWD - Taiwan Dollar',
        'AED' => 'AED - UAE Dirham',
        'SAR' => 'SAR - Saudi Riyal',
        'QAR' => 'QAR - Qatari Riyal',
        'KWD' => 'KWD - Kuwaiti Dinar',
        'BHD' => 'BHD - Bahraini Dinar',
        'OMR' => 'OMR - Omani Rial',
        'JOD' => 'JOD - Jordanian Dinar',
        'LBP' => 'LBP - Lebanese Pound',
        'EGP' => 'EGP - Egyptian Pound',
        'MAD' => 'MAD - Moroccan Dirham',
        'DZD' => 'DZD - Algerian Dinar',
        'LYD' => 'LYD - Libyan Dinar',
        'NGN' => 'NGN - Nigerian Naira',
        'GHS' => 'GHS - Ghanaian Cedi',
        'PKR' => 'PKR - Pakistani Rupee',
        'BDT' => 'BDT - Bangladeshi Taka',
        'ARS' => 'ARS - Argentine Peso',
        'CLP' => 'CLP - Chilean Peso',
        'COP' => 'COP - Colombian Peso',
        'PEN' => 'PEN - Peruvian Sol',
        'PHP' => 'PHP - Philippine Peso',
        'THB' => 'THB - Thai Baht',
        'MYR' => 'MYR - Malaysian Ringgit',
        'IDR' => 'IDR - Indonesian Rupiah',
        'VND' => 'VND - Vietnamese Dong',
    ];
}


/**
 * Enqueue scripts and styles for the admin area.
 */
function merii_rcm_admin_enqueue_scripts($hook) {
    global $post;
    if ( 'post.php' != $hook && 'post-new.php' != $hook ) { return; }
    if ( !is_object($post) || 'merii_rcm_restaurant' !== $post->post_type ) { return; }
    wp_enqueue_media();
}
add_action( 'admin_enqueue_scripts', 'merii_rcm_admin_enqueue_scripts' );


/**
 * Adds all meta box containers.
 */
function merii_rcm_add_meta_boxes() {
    // Meta box for the main details form
    add_meta_box(
        'merii_rcm_details_meta_box',
        'Business Details', // Updated Title
        'merii_rcm_render_meta_box_content',
        'merii_rcm_restaurant',
        'normal',
        'high'
    );

    // Meta box for displaying subscription status in the sidebar
    add_meta_box(
        'merii_rcm_status_meta_box',
        'Subscription Overview',
        'merii_rcm_render_status_meta_box',
        'merii_rcm_restaurant',
        'side',
        'high'
    );

    // NEW: Meta box for Tables Management
    add_meta_box(
        'merii_rcm_tables_meta_box',
        'Tables & QR Codes Management',
        'merii_rcm_render_tables_meta_box',
        'merii_rcm_restaurant',
        'side',
        'default'
    );
}
add_action( 'add_meta_boxes', 'merii_rcm_add_meta_boxes' );

/**
 * NEW: Render Tables Management Meta Box
 */
function merii_rcm_render_tables_meta_box( $post ) {
    $tables_number = get_post_meta( $post->ID, '_merii_rcm_tables_number', true );
    $tables_template = get_post_meta( $post->ID, '_merii_rcm_tables_template', true );
    
    // Get existing tables count
    $existing_tables = get_posts([
        'post_type' => 'merii_table',
        'meta_query' => [
            [
                'key' => '_merii_table_business_id',
                'value' => $post->ID,
                'compare' => '='
            ]
        ],
        'posts_per_page' => -1
    ]);
    $existing_count = count($existing_tables);
    ?>
    <style>
        .merii-tables-meta {
            font-size: 14px;
        }
        .merii-tables-field {
            margin-bottom: 15px;
        }



        .merii-settings-management .logo-upload-section {
    background: white;
    border: 1px solid #e0e6ed;
    border-radius: 8px;
    padding: 20px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.05);
}

.merii-settings-management .media-upload-wrapper {
    display: flex;
    align-items: flex-start;
    gap: 20px;
    margin-top: 15px;
}

.merii-settings-management .media-preview {
    width: 150px;
    height: 150px;
    background: #f8f9fa;
    border: 2px dashed #ddd;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    flex-shrink: 0;
}

.merii-settings-management .media-buttons {
    flex: 1;
}

.merii-settings-management input[type="file"] {
    width: 100%;
    padding: 8px;
    border: 1px solid #ddd;
    border-radius: 4px;
    background: white;
}

/* Notice styles */
.merii-notice {
    padding: 12px 16px;
    margin: 10px 0;
    border-radius: 4px;
    font-weight: 500;
}

.merii-notice-success {
    background: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}

.merii-notice-error {
    background: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
}
        .merii-tables-field label {
            display: block;
            font-weight: 600;
            margin-bottom: 5px;
            color: #333;
        }
        .merii-tables-field input,
        .merii-tables-field select {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
        }
        .merii-tables-field small {
            display: block;
            margin-top: 5px;
            color: #666;
            font-style: italic;
        }
        .merii-tables-status {
            background: #f0f6fc;
            border: 1px solid #0073aa;
            border-radius: 4px;
            padding: 10px;
            margin: 15px 0;
        }
        .merii-tables-status strong {
            color: #0073aa;
        }
        .merii-tables-warning {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 4px;
            padding: 10px;
            margin: 15px 0;
            color: #856404;
        }
        .merii-tables-link {
            text-align: center;
            margin-top: 15px;
        }
        .merii-tables-link a {
            display: inline-block;
            padding: 8px 15px;
            background: #0073aa;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            font-size: 13px;
            font-weight: 600;
        }
        .merii-tables-link a:hover {
            background: #005a87;
            color: white;
        }
    </style>
    
    <div class="merii-tables-meta">
        <div class="merii-tables-field">
            <label for="merii_tables_number">Number of Tables</label>
            <input type="number" id="merii_tables_number" name="merii_tables_number" 
                   value="<?php echo esc_attr($tables_number); ?>" 
                   min="1" max="100" placeholder="e.g., 7">
            <small>Total number of tables in your restaurant</small>
        </div>

        <div class="merii-tables-field">
            <label for="merii_tables_template">Elementor Template ID</label>
            <input type="number" id="merii_tables_template" name="merii_tables_template" 
                   value="<?php echo esc_attr($tables_template); ?>" 
                   min="1" placeholder="e.g., 345">
            <small>Elementor template ID for displaying products</small>
        </div>

        <?php if ($existing_count > 0) : ?>
            <div class="merii-tables-status">
                <strong>📊 Current Status:</strong><br>
                • Generated Tables: <?php echo $existing_count; ?><br>
                • Configured Tables: <?php echo $tables_number ?: 'Not set'; ?><br>
                • Template ID: <?php echo $tables_template ?: 'Not set'; ?>
            </div>
        <?php endif; ?>

        <?php if ($tables_number && !$tables_template) : ?>
            <div class="merii-tables-warning">
                <strong>⚠️ Missing Template:</strong><br>
                Please set the Elementor template ID to generate QR codes.
            </div>
        <?php elseif (!$tables_number && $tables_template) : ?>
            <div class="merii-tables-warning">
                <strong>⚠️ Missing Table Count:</strong><br>
                Please set the number of tables to generate QR codes.
            </div>
        <?php elseif ($tables_number && $tables_template) : ?>
            <div class="merii-tables-status">
                <strong>✅ Ready to Generate!</strong><br>
                QR codes will be created when you save.
            </div>
        <?php endif; ?>

        <div style="font-size: 12px; color: #666; margin-top: 15px; padding-top: 15px; border-top: 1px solid #ddd;">
            <strong>💡 How it works:</strong><br>
            1. Set number of tables (e.g., 7)<br>
            2. Set Elementor template ID<br>
            3. Save business → QR codes auto-generate<br>
            4. Print QR codes once (permanent)<br>
            5. Customers scan → see your products
        </div>

        <?php if ($existing_count > 0) : ?>
            <div class="merii-tables-link">
                <a href="<?php echo admin_url('edit.php?post_type=merii_rcm_restaurant&page=merii-tables-management'); ?>">
                    🪑 Manage Tables & QR Codes
                </a>
            </div>
        <?php endif; ?>
    </div>
    <?php
}

/**
 * Renders the read-only subscription status meta box.
 * @param WP_Post $post The object for the current post.
 */
function merii_rcm_render_status_meta_box( $post ) {
    $status = get_post_meta( $post->ID, '_merii_rcm_status', true );
    $expire_date_str = get_post_meta( $post->ID, '_merii_rcm_expire_date', true );
    $plan_id = get_post_meta( $post->ID, '_merii_rcm_subscription_id', true );
    $status_details = merii_rcm_get_status_details( $status );
    $plan_title = $plan_id ? get_the_title( $plan_id ) : 'N/A';
    $expire_date_formatted = !empty($expire_date_str) ? date_format(date_create($expire_date_str), 'F j, Y') : 'N/A';
    ?>
    <style>
        .rcm-status-overview { display: flex; flex-direction: column; gap: 12px; }
        .rcm-status-overview .status-item { display: flex; justify-content: space-between; align-items: center; font-size: 14px; }
        .rcm-status-overview .status-item strong { color: #2c3338; }
        .rcm-status-overview .status-item .value { text-align: right; }.rcm-status-badge-side { display: inline-block; padding: 4px 10px; border-radius: 5px; font-size: 13px; font-weight: 600; color: #fff; line-height: 1.4; }
    </style>
    <div class="rcm-status-overview">
        <div class="status-item"><strong>Status:</strong><span class="value"><span class="rcm-status-badge-side" style="background-color: <?php echo esc_attr($status_details['color']); ?>;"><?php echo esc_html($status_details['label']); ?></span></span></div>
        <div class="status-item"><strong>Current Plan:</strong><span class="value"><?php echo esc_html($plan_title); ?></span></div>
        <div class="status-item"><strong>Expires On:</strong><span class="value"><?php echo esc_html($expire_date_formatted); ?></span></div>
    </div>
    <p style="text-align:center; margin-top: 15px; font-style: italic; color: #777;">To edit, please go to the <a href="<?php echo esc_url(admin_url('edit.php?post_type=merii_rcm_restaurant&page=merii-rcm-manage-bs')); ?>">Manage BS</a> page.</p>
    <?php
}


/**
 * Renders the HTML content of the main details meta box dynamically.
 */
function merii_rcm_render_meta_box_content( $post ) {
    wp_nonce_field( 'merii_rcm_save_meta_box_data', 'merii_rcm_meta_box_nonce' );
    ?>
    <style>
        :root { --rcm-primary-border: #ccd0d4; --rcm-secondary-border: #e2e4e7; --rcm-bg-color: #f6f7f7; --rcm-label-color: #222; --rcm-focus-ring: #2271b1; --rcm-card-bg: #fff; }
        .merii-rcm-fields-container { display: flex; flex-direction: column; gap: 16px; }
        .merii-rcm-field-group { background: var(--rcm-card-bg); border: 1px solid var(--rcm-primary-border); border-radius: 4px; padding: 16px; box-shadow: 0 1px 1px rgba(0,0,0,.04); }
        .merii-rcm-field-group label { display: block; font-weight: 600; margin-bottom: 8px; color: var(--rcm-label-color); font-size: 14px; }
        .merii-rcm-field-group input[type="text"], .merii-rcm-field-group input[type="email"], .merii-rcm-field-group input[type="url"], .merii-rcm-field-group input[type="number"], .merii-rcm-field-group select, .merii-rcm-field-group textarea { width: 100%; max-width: 500px; padding: 8px 12px; border: 1px solid var(--rcm-primary-border); border-radius: 4px; background-color: #fff; box-shadow: inset 0 1px 2px rgba(0,0,0,.07); transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out; }
        .merii-rcm-field-group input:focus, .merii-rcm-field-group select:focus, .merii-rcm-field-group textarea:focus { border-color: var(--rcm-focus-ring); box-shadow: 0 0 0 1px var(--rcm-focus-ring); outline: 2px solid transparent; }
        .merii-rcm-field-group select[multiple] { height: 160px; background-color: #fff; }
        .merii-rcm-field-group .radio-label { display: flex; align-items: center; margin-bottom: 8px; font-weight: normal; }
        .merii-rcm-field-group .radio-label input { margin-right: 8px; width: auto; }
        .merii-rcm-media-field-wrapper { display: flex; align-items: flex-start; gap: 15px; }
        .merii-rcm-media-preview { flex-shrink: 0; width: 150px; height: 150px; background: var(--rcm-bg-color); border: 2px dashed var(--rcm-secondary-border); border-radius: 4px; display: flex; align-items: center; justify-content: center; overflow: hidden; }
        .merii-rcm-media-preview img { max-width: 100%; height: auto; display: block; }
        .merii-rcm-media-preview .file-link { font-size: 13px; text-align: center; padding: 5px; word-break: break-all; }
        .merii-rcm-media-buttons { display: flex; flex-direction: column; gap: 8px; }
    </style>
    <div class="merii-rcm-fields-container">
    <?php
    $owner_id = get_post_meta( $post->ID, '_merii_rcm_owner_id', true );
    echo '<div class="merii-rcm-field-group"><label for="merii_rcm_owner_id">Owner</label><select name="merii_rcm_owner_id" id="merii_rcm_owner_id"><option value="">-- Select Owner --</option>';
    $users = get_users( [ 'role__in' => [ 'author', 'editor', 'administrator' ] ] );
    foreach ( $users as $user ) { echo '<option value="' . esc_attr( $user->ID ) . '" ' . selected( $owner_id, $user->ID, false ) . '>' . esc_html( $user->display_name ) . '</option>'; }
    echo '</select></div>';
    $address = get_post_meta( $post->ID, '_merii_rcm_address', true );
    echo '<div class="merii-rcm-field-group"><label for="merii_rcm_address">Address</label><input type="text" id="merii_rcm_address" name="merii_rcm_address" value="' . esc_attr( $address ) . '"></div>';
    $phone = get_post_meta( $post->ID, '_merii_rcm_phone', true );
    
    
    
    $currency = get_post_meta( $post->ID, '_merii_rcm_currency', true );
    if ( empty( $currency ) ) {
        $currency = 'TND'; // Default to TND
    }

    echo '<div class="merii-rcm-field-group">';
    echo '<label for="merii_rcm_currency">Business Currency</label>';
    echo '<select name="merii_rcm_currency" id="merii_rcm_currency">';

    $currencies = merii_rcm_get_world_currencies();
    foreach ( $currencies as $code => $name ) {
        $selected = selected( $currency, $code, false );
        echo '<option value="' . esc_attr( $code ) . '" ' . $selected . '>' . esc_html( $name ) . '</option>';
    }

    echo '</select>';
    echo '</div>';
    
    
    echo '<div class="merii-rcm-field-group"><label for="merii_rcm_phone">Phone Number</label><input type="text" id="merii_rcm_phone" name="merii_rcm_phone" value="' . esc_attr( $phone ) . '"></div>';
    $custom_fields = get_option( 'merii_rcm_custom_fields', [] );
    foreach ( $custom_fields as $field ) {
        if ( $field['status'] !== 'enabled' ) continue;
        $field_name = $field['name']; $field_label = $field['label']; $field_type = $field['type']; $value = get_post_meta( $post->ID, $field_name, true );
        echo '<div class="merii-rcm-field-group">';
        echo '<label for="' . esc_attr( $field_name ) . '">' . esc_html( $field_label ) . '</label>';
        switch ( $field_type ) {
            case 'user_select_multi': $all_users = get_users( [ 'fields' => ['ID', 'display_name'] ] ); $selected_users = is_array($value) ? $value : []; echo '<select name="' . esc_attr( $field_name ) . '[]" id="' . esc_attr( $field_name ) . '" multiple>'; foreach ($all_users as $user) { $is_selected = in_array($user->ID, $selected_users); echo '<option value="' . esc_attr($user->ID) . '" ' . selected($is_selected, true, false) . '>' . esc_html($user->display_name) . '</option>'; } echo '</select>'; break;
            case 'textarea': echo '<textarea name="' . esc_attr( $field_name ) . '" id="' . esc_attr( $field_name ) . '" rows="5">' . esc_textarea( $value ) . '</textarea>'; break;
            case 'select': $choices = explode( "\n", $field['choices'] ); echo '<select name="' . esc_attr( $field_name ) . '" id="' . esc_attr( $field_name ) . '"><option value="">-- Select --</option>'; foreach ( $choices as $choice ) { $choice_parts = array_map( 'trim', explode( ':', $choice ) ); $choice_value = $choice_parts[0]; $choice_label = isset( $choice_parts[1] ) ? $choice_parts[1] : $choice_parts[0]; echo '<option value="' . esc_attr( $choice_value ) . '" ' . selected( $value, $choice_value, false ) . '>' . esc_html( $choice_label ) . '</option>'; } echo '</select>'; break;
            case 'radio': $choices = explode( "\n", $field['choices'] ); foreach ( $choices as $choice ) { $choice_parts = array_map( 'trim', explode( ':', $choice ) ); $choice_value = $choice_parts[0]; $choice_label = isset( $choice_parts[1] ) ? $choice_parts[1] : $choice_parts[0]; echo '<label class="radio-label"><input type="radio" name="' . esc_attr( $field_name ) . '" value="' . esc_attr( $choice_value ) . '" ' . checked( $value, $choice_value, false ) . '> ' . esc_html( $choice_label ) . '</label>'; } break;
            case 'email': case 'url': case 'number': echo '<input type="' . esc_attr($field_type) . '" id="' . esc_attr( $field_name ) . '" name="' . esc_attr( $field_name ) . '" value="' . esc_attr( $value ) . '">'; break;
            case 'image': case 'file': $preview_html = ''; if ( ! empty( $value ) ) { if ( $field_type === 'image' && $img_src = wp_get_attachment_image_src( $value, 'medium' ) ) { $preview_html = '<img src="' . esc_url($img_src[0]) . '" />'; } elseif ($field_type === 'file') { $file_url = wp_get_attachment_url( $value ); $file_name = basename( get_attached_file( $value ) ); $preview_html = '<a href="' . esc_url( $file_url ) . '" target="_blank" class="file-link">' . esc_html( $file_name ) . '</a>'; } } echo '<div class="merii-rcm-media-field-wrapper" data-field-name="' . esc_attr($field_name) . '"><div class="merii-rcm-media-preview">' . $preview_html . '</div><div class="merii-rcm-media-buttons"><input type="hidden" class="merii-rcm-media-input" name="' . esc_attr( $field_name ) . '" value="' . esc_attr( $value ) . '"><button type="button" class="button merii-rcm-upload-button">Upload / Select</button><button type="button" class="button merii-rcm-remove-button" style="' . (empty($value) ? 'display:none;' : '') . '">Remove</button></div></div>'; break;
            case 'text': default: echo '<input type="text" id="' . esc_attr( $field_name ) . '" name="' . esc_attr( $field_name ) . '" value="' . esc_attr( $value ) . '">'; break;
        }
        echo '</div>';
    }
    ?>
    </div>
    <script>
    jQuery(document).ready(function($){
        var mediaUploader;
        $(document).on('click', '.merii-rcm-upload-button', function(e) { e.preventDefault(); var button = $(this); var wrapper = button.closest('.merii-rcm-media-field-wrapper'); if (mediaUploader) { mediaUploader.open(); return; } mediaUploader = wp.media.frames.file_frame = wp.media({ title: 'Choose Media', button: { text: 'Choose Media' }, multiple: false }); mediaUploader.on('select', function() { var attachment = mediaUploader.state().get('selection').first().toJSON(); var input = wrapper.find('.merii-rcm-media-input'); var preview = wrapper.find('.merii-rcm-media-preview'); var removeButton = wrapper.find('.merii-rcm-remove-button'); input.val(attachment.id); removeButton.show(); if (attachment.type === 'image') { var imgUrl = attachment.sizes.medium ? attachment.sizes.medium.url : attachment.url; preview.html('<img src="' + imgUrl + '">'); } else { preview.html('<a href="' . attachment.url + '" target="_blank" class="file-link">' + attachment.filename + '</a>'); } }); mediaUploader.open(); });
        $(document).on('click', '.merii-rcm-remove-button', function(e) { e.preventDefault(); var button = $(this); var wrapper = button.closest('.merii-rcm-media-field-wrapper'); wrapper.find('.merii-rcm-media-input').val(''); wrapper.find('.merii-rcm-media-preview').html(''); button.hide(); });
    });
    </script>
    <?php
}

/**
 * Saves the custom meta data when the post is saved.
 */
function merii_rcm_save_meta_box_data( $post_id ) {
    if ( ! isset( $_POST['merii_rcm_meta_box_nonce'] ) || ! wp_verify_nonce( $_POST['merii_rcm_meta_box_nonce'], 'merii_rcm_save_meta_box_data' ) ) return;
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
    if ( ! current_user_can( 'edit_post', $post_id ) ) return;
    if ( ! isset($_POST['post_type']) || 'merii_rcm_restaurant' !== $_POST['post_type'] ) return;
    
    if ( isset( $_POST['merii_rcm_owner_id'] ) ) { update_post_meta( $post_id, '_merii_rcm_owner_id', absint( $_POST['merii_rcm_owner_id'] ) ); }
    if ( isset( $_POST['merii_rcm_address'] ) ) { update_post_meta( $post_id, '_merii_rcm_address', sanitize_text_field( $_POST['merii_rcm_address'] ) ); }
    if ( isset( $_POST['merii_rcm_phone'] ) ) { update_post_meta( $post_id, '_merii_rcm_phone', sanitize_text_field( $_POST['merii_rcm_phone'] ) ); }
    
    // Save currency
    if ( isset( $_POST['merii_rcm_currency'] ) ) { 
        update_post_meta( $post_id, '_merii_rcm_currency', sanitize_text_field( $_POST['merii_rcm_currency'] ) ); 
    }
    
    // NEW: Save Tables fields
    if ( isset( $_POST['merii_tables_number'] ) ) {
        $tables_number = absint( $_POST['merii_tables_number'] );
        if ( $tables_number > 0 && $tables_number <= 100 ) {
            update_post_meta( $post_id, '_merii_rcm_tables_number', $tables_number );
        } else {
            delete_post_meta( $post_id, '_merii_rcm_tables_number' );
        }
    }
    
    if ( isset( $_POST['merii_tables_template'] ) ) {
        $template_id = absint( $_POST['merii_tables_template'] );
        if ( $template_id > 0 ) {
            update_post_meta( $post_id, '_merii_rcm_tables_template', $template_id );
        } else {
            delete_post_meta( $post_id, '_merii_rcm_tables_template' );
        }
    }
    
    $custom_fields = get_option( 'merii_rcm_custom_fields', [] );
    foreach ( $custom_fields as $field ) {
        if ( $field['status'] !== 'enabled' ) continue;
        $field_name = $field['name'];
        if ( isset( $_POST[ $field_name ] ) ) {
            $value_to_save = '';
            switch ($field['type']) {
                case 'user_select_multi': if (is_array($_POST[$field_name])) { $value_to_save = array_map('absint', $_POST[$field_name]); } break;
                case 'image': case 'file': $value_to_save = absint($_POST[$field_name]); break;
                case 'textarea': $value_to_save = sanitize_textarea_field($_POST[$field_name]); break;
                case 'email': $value_to_save = sanitize_email($_POST[$field_name]); break;
                case 'url': $value_to_save = esc_url_raw($_POST[$field_name]); break;
                default: $value_to_save = sanitize_text_field( $_POST[ $field_name ] ); break;
            }
            if (!empty($value_to_save)) {
                update_post_meta( $post_id, $field_name, $value_to_save );
            } else {
                delete_post_meta( $post_id, $field_name );
            }
        } else {
            delete_post_meta( $post_id, $field_name );
        }
    }
}

add_action( 'save_post', 'merii_rcm_save_meta_box_data' );


function merii_rcm_get_business_currency( $business_id ) {
    $currency = get_post_meta( $business_id, '_merii_rcm_currency', true );
    return $currency ?: 'TND'; // Default to TND if not set
}

function merii_rcm_get_currency_symbol( $currency_code ) {
    $symbols = [
        'TND' => 'TND',
        'USD' => '$',
        'EUR' => '€',
        'GBP' => '£',
        'JPY' => '¥',
        'AUD' => 'A$',
        'CAD' => 'C$',
        'CHF' => 'CHF',
        'CNY' => '¥',
        'SEK' => 'kr',
        'NZD' => 'NZ$',
        'MXN' => '$',
        'SGD' => 'S$',
        'HKD' => 'HK$',
        'NOK' => 'kr',
        'KRW' => '₩',
        'TRY' => '₺',
        'RUB' => '₽',
        'INR' => '₹',
        'BRL' => 'R$',
        'ZAR' => 'R',
        'DKK' => 'kr',
        'PLN' => 'zł',
        'AED' => 'د.إ',
        'SAR' => '﷼',
        'QAR' => '﷼',
        'KWD' => 'د.ك',
        'BHD' => '.د.ب',
        'OMR' => '﷼',
        'JOD' => 'د.ا',
        'EGP' => '£',
        'MAD' => 'د.م.',
        'DZD' => 'د.ج',
        'LYD' => 'ل.د',
        'NGN' => '₦',
        'PKR' => '₨',
        'BDT' => '৳',
        'ARS' => '$',
        'CLP' => '$',
        'COP' => '$',
        'PEN' => 'S/',
        'PHP' => '₱',
        'THB' => '฿',
        'MYR' => 'RM',
        'IDR' => 'Rp',
        'VND' => '₫',
    ];
    
    return $symbols[ $currency_code ] ?? $currency_code;
}

function merii_rcm_business_currency_symbol_shortcode( $atts ) {
    $atts = shortcode_atts( [
        'business_id' => 0,
    ], $atts );

    $business_id = $atts['business_id'];
    
    // If no business_id provided, try to get from current product
    if ( ! $business_id ) {
        $post_id = get_the_ID();
        if ( $post_id && get_post_type( $post_id ) === 'merii_product' ) {
            $business_id = get_post_meta( $post_id, '_merii_product_business_id', true );
        }
    }
    
    if ( ! $business_id ) {
        return 'TND'; // Default TND symbol
    }
    
    $currency_code = merii_rcm_get_business_currency( $business_id );
    return merii_rcm_get_currency_symbol( $currency_code );
}
add_shortcode( 'merii_business_currency_symbol', 'merii_rcm_business_currency_symbol_shortcode' );

function merii_rcm_business_currency_code_shortcode( $atts ) {
    $atts = shortcode_atts( [
        'business_id' => 0,
    ], $atts );

    $business_id = $atts['business_id'];
    
    // If no business_id provided, try to get from current product
    if ( ! $business_id ) {
        $post_id = get_the_ID();
        if ( $post_id && get_post_type( $post_id ) === 'merii_product' ) {
            $business_id = get_post_meta( $post_id, '_merii_product_business_id', true );
        }
    }
    
    if ( ! $business_id ) {
        return 'TND'; // Default
    }
    
    return merii_rcm_get_business_currency( $business_id );
}
add_shortcode( 'merii_business_currency_code', 'merii_rcm_business_currency_code_shortcode' );


function merii_rcm_settings_ajax_handler() {
    check_ajax_referer('merii_pos_ajax_nonce', 'security');

    if ( !current_user_can('edit_posts') ) {
        wp_send_json_error(['message' => 'You do not have permission to manage settings.']);
    }

    $action = isset($_POST['settings_action']) ? sanitize_text_field($_POST['settings_action']) : '';

    switch ($action) {
        case 'update_business':
            merii_rcm_ajax_update_business_settings();
            break;
        case 'upload_logo':
            merii_rcm_ajax_upload_business_logo();
            break;
        default:
            wp_send_json_error(['message' => 'Invalid settings action.']);
    }
}
add_action('wp_ajax_merii_settings_actions', 'merii_rcm_settings_ajax_handler');

/**
 * AJAX action to update business settings.
 */
function merii_rcm_ajax_update_business_settings() {
    $business_id = isset($_POST['business_id']) ? absint($_POST['business_id']) : 0;
    $business_title = isset($_POST['business_title']) ? sanitize_text_field($_POST['business_title']) : '';
    $business_content = isset($_POST['business_content']) ? sanitize_textarea_field($_POST['business_content']) : '';
    $business_phone = isset($_POST['business_phone']) ? sanitize_text_field($_POST['business_phone']) : '';
    $business_address = isset($_POST['business_address']) ? sanitize_text_field($_POST['business_address']) : '';

    if (empty($business_id) || empty($business_title)) {
        wp_send_json_error(['message' => 'Business ID and name are required.']);
    }

    // Check ownership
    $business_post = get_post($business_id);
    if (!$business_post || $business_post->post_type !== 'merii_rcm_restaurant') {
        wp_send_json_error(['message' => 'Invalid business.']);
    }

    $current_user_id = get_current_user_id();
    if ($business_post->post_author != $current_user_id && !current_user_can('administrator')) {
        wp_send_json_error(['message' => 'You can only edit your own business settings.']);
    }

    // Update the business post
    $updated_post = wp_update_post([
        'ID' => $business_id,
        'post_title' => $business_title,
        'post_content' => $business_content,
    ], true);

    if (is_wp_error($updated_post)) {
        wp_send_json_error(['message' => 'Failed to update business information.']);
    }

    // Update meta fields
    update_post_meta($business_id, '_merii_rcm_phone', $business_phone);
    update_post_meta($business_id, '_merii_rcm_address', $business_address);

    // Handle custom fields
    $custom_fields = get_option('merii_rcm_custom_fields', []);
    foreach ($custom_fields as $field) {
        if ($field['status'] === 'enabled' && isset($_POST[$field['name']])) {
            $value_to_save = '';
            switch ($field['type']) {
                case 'textarea':
                    $value_to_save = sanitize_textarea_field($_POST[$field['name']]);
                    break;
                case 'email':
                    $value_to_save = sanitize_email($_POST[$field['name']]);
                    break;
                case 'url':
                    $value_to_save = esc_url_raw($_POST[$field['name']]);
                    break;
                case 'number':
                    $value_to_save = floatval($_POST[$field['name']]);
                    break;
                default:
                    $value_to_save = sanitize_text_field($_POST[$field['name']]);
                    break;
            }
            
            if (!empty($value_to_save)) {
                update_post_meta($business_id, $field['name'], $value_to_save);
            } else {
                delete_post_meta($business_id, $field['name']);
            }
        }
    }

    wp_send_json_success([
        'message' => 'Business settings updated successfully!',
        'business' => [
            'id' => $business_id,
            'title' => $business_title,
            'phone' => $business_phone,
            'address' => $business_address
        ]
    ]);
}

/**
 * AJAX action to upload business logo.
 */
function merii_rcm_ajax_upload_business_logo() {
    if (!isset($_FILES['business_logo']) || $_FILES['business_logo']['error'] !== UPLOAD_ERR_OK) {
        wp_send_json_error(['message' => 'No file uploaded or upload error.']);
    }

    $business_id = isset($_POST['business_id']) ? absint($_POST['business_id']) : 0;
    if (empty($business_id)) {
        wp_send_json_error(['message' => 'Business ID is required.']);
    }

    // Check ownership
    $business_post = get_post($business_id);
    if (!$business_post || $business_post->post_type !== 'merii_rcm_restaurant') {
        wp_send_json_error(['message' => 'Invalid business.']);
    }

    $current_user_id = get_current_user_id();
    if ($business_post->post_author != $current_user_id && !current_user_can('administrator')) {
        wp_send_json_error(['message' => 'You can only edit your own business.']);
    }

    if (!function_exists('wp_handle_upload')) {
        require_once(ABSPATH . 'wp-admin/includes/file.php');
    }

    $uploadedfile = $_FILES['business_logo'];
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
            set_post_thumbnail($business_id, $attachment_id);

            $logo_url = wp_get_attachment_image_url($attachment_id, 'medium');

            wp_send_json_success([
                'message' => 'Logo uploaded successfully!',
                'logo_url' => $logo_url,
                'attachment_id' => $attachment_id
            ]);
        }
    }

    wp_send_json_error(['message' => 'Failed to upload logo. Please try again.']);
}

?>

