<?php
// If this file is called directly, abort.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Registers the 'Pending Subscription' Custom Post Type.
 */
function merii_rcm_register_pending_sub_cpt() {
    $labels = [
        'name'               => _x( 'Pending Subscriptions', 'Post Type General Name', 'merii-rcm' ),
        'singular_name'      => _x( 'Pending Subscription', 'Post Type Singular Name', 'merii-rcm' ),
        'menu_name'          => __( 'Pending Subs', 'merii-rcm' ),
        'all_items'          => __( 'All Pending Subs', 'merii-rcm' ),
        'add_new_item'       => __( 'Add New Order', 'merii-rcm' ),
        'add_new'            => __( 'Add New Order', 'merii-rcm' ),
        'edit_item'          => __( 'Edit Order', 'merii-rcm' ),
    ];
    $args = [
        'label'               => __( 'Pending Subscriptions', 'merii-rcm' ),
        'description'         => __( 'Incoming subscription orders from businesses.', 'merii-rcm' ),
        'labels'              => $labels,
        'supports'            => [ 'title' ],
        'hierarchical'        => false,
        'public'              => false,
        'show_ui'             => true,
        'show_in_menu'        => 'edit.php?post_type=merii_rcm_restaurant',
        'capability_type'     => 'post',
        'has_archive'         => false,
        'exclude_from_search' => true,
        'publicly_queryable'  => false,
        'show_in_rest'        => true,
    ];
    register_post_type( 'rcm_pending_sub', $args );
}
add_action( 'init', 'merii_rcm_register_pending_sub_cpt', 0 );

/**
 * Adds the meta boxes for the Pending Subscription CPT.
 */
function merii_rcm_pending_sub_add_meta_boxes() {
    add_meta_box(
        'merii_rcm_pending_sub_details',
        'Order Details',
        'merii_rcm_render_pending_sub_details_mb',
        'rcm_pending_sub', 'normal', 'high'
    );
    add_meta_box(
        'merii_rcm_pending_sub_status',
        'Order Status',
        'merii_rcm_render_pending_sub_status_mb',
        'rcm_pending_sub', 'side', 'high'
    );
}
add_action( 'add_meta_boxes', 'merii_rcm_pending_sub_add_meta_boxes' );

/**
 * Renders the main details meta box with a modern design.
 */
function merii_rcm_render_pending_sub_details_mb( $post ) {
    wp_nonce_field( 'merii_rcm_pending_sub_save', 'merii_rcm_pending_sub_nonce' );
    wp_enqueue_media();

    $phone = get_post_meta( $post->ID, '_rcm_pending_phone', true );
    $plan_id = get_post_meta( $post->ID, '_rcm_pending_plan_id', true );
    $note = get_post_meta( $post->ID, '_rcm_pending_note', true );
    $image_id = get_post_meta( $post->ID, '_rcm_pending_screenshot_id', true );
    $image_src = $image_id ? wp_get_attachment_image_src( $image_id, 'medium' ) : false;
    $full_image_url = $image_id ? wp_get_attachment_url( $image_id ) : false;
    ?>
    <style>
        /* Reusing the modern UI styles for consistency */
        :root {
            --rcm-primary-border: #ccd0d4;
            --rcm-secondary-border: #e2e4e7;
            --rcm-bg-color: #f6f7f7;
            --rcm-label-color: #222;
            --rcm-focus-ring: #2271b1;
            --rcm-card-bg: #fff;
        }
        .merii-rcm-fields-container { display: flex; flex-direction: column; gap: 16px; }
        .merii-rcm-field-group { background: var(--rcm-card-bg); border: 1px solid var(--rcm-primary-border); border-radius: 4px; padding: 16px; box-shadow: 0 1px 1px rgba(0,0,0,.04); }
        .merii-rcm-field-group label { display: block; font-weight: 600; margin-bottom: 8px; color: var(--rcm-label-color); font-size: 14px; }
        .merii-rcm-field-group input[type="text"], .merii-rcm-field-group select, .merii-rcm-field-group textarea { width: 100%; max-width: 500px; padding: 8px 12px; border: 1px solid var(--rcm-primary-border); border-radius: 4px; background-color: #fff; box-shadow: inset 0 1px 2px rgba(0,0,0,.07); transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out; }
        .merii-rcm-field-group input:focus, .merii-rcm-field-group select:focus, .merii-rcm-field-group textarea:focus { border-color: var(--rcm-focus-ring); box-shadow: 0 0 0 1px var(--rcm-focus-ring); outline: 2px solid transparent; }
        .merii-rcm-media-field-wrapper { display: flex; align-items: flex-start; gap: 15px; }
        .merii-rcm-media-preview { flex-shrink: 0; width: 150px; height: 150px; background: var(--rcm-bg-color); border: 2px dashed var(--rcm-secondary-border); border-radius: 4px; display: flex; align-items: center; justify-content: center; overflow: hidden; }
        .merii-rcm-media-preview img { max-width: 100%; height: auto; display: block; }
        .merii-rcm-media-buttons { display: flex; flex-direction: column; gap: 8px; }
    </style>
    <div class="merii-rcm-fields-container">
        <div class="merii-rcm-field-group">
            <label for="rcm_pending_phone">Business Phone Number</label>
            <input type="text" id="rcm_pending_phone" name="rcm_pending_phone" value="<?php echo esc_attr( $phone ); ?>" placeholder="Phone number used for payment">
        </div>
        <div class="merii-rcm-field-group">
            <label for="rcm_pending_plan_id">Requested Plan</label>
            <select id="rcm_pending_plan_id" name="rcm_pending_plan_id">
                <option value="">-- Select a Plan --</option>
                <?php
                $subscriptions = get_posts(['post_type' => 'merii_rcm_sub', 'numberposts' => -1]);
                foreach ($subscriptions as $sub) {
                    printf('<option value="%s"%s>%s</option>', esc_attr($sub->ID), selected($plan_id, $sub->ID, false), esc_html($sub->post_title));
                }
                ?>
            </select>
        </div>
        <div class="merii-rcm-field-group">
            <label for="rcm_pending_note">Note</label>
            <textarea id="rcm_pending_note" name="rcm_pending_note" rows="4"><?php echo esc_textarea( $note ); ?></textarea>
        </div>
        <div class="merii-rcm-field-group">
            <label>Payment Screenshot</label>
            <div class="merii-rcm-media-field-wrapper">
                <div class="merii-rcm-media-preview">
                    <?php if ($image_src): ?>
                        <img src="<?php echo esc_url($image_src[0]); ?>" />
                    <?php endif; ?>
                </div>
                <div class="merii-rcm-media-buttons">
                    <input type="hidden" class="merii-rcm-media-input" name="rcm_pending_screenshot_id" value="<?php echo esc_attr($image_id); ?>">
                    <button type="button" class="button merii-rcm-upload-button">Upload Screenshot</button>
                    <?php if ($full_image_url): ?>
                        <a href="<?php echo esc_url($full_image_url); ?>" download class="button">Download</a>
                    <?php endif; ?>
                    <button type="button" class="button merii-rcm-remove-button" style="<?php echo $image_id ? '' : 'display:none;'; ?>">Remove</button>
                </div>
            </div>
        </div>
    </div>
    <script>
    jQuery(document).ready(function($){
        var mediaUploader;
        $(document).on('click', '.merii-rcm-upload-button', function(e) { e.preventDefault(); var button = $(this); var wrapper = button.closest('.merii-rcm-media-field-wrapper'); if (mediaUploader) { mediaUploader.open(); return; } mediaUploader = wp.media.frames.file_frame = wp.media({ title: 'Choose Screenshot', button: { text: 'Choose Image' }, multiple: false, library: { type: 'image' } }); mediaUploader.on('select', function() { var attachment = mediaUploader.state().get('selection').first().toJSON(); var input = wrapper.find('.merii-rcm-media-input'); var preview = wrapper.find('.merii-rcm-media-preview'); var removeButton = wrapper.find('.merii-rcm-remove-button'); var downloadLink = wrapper.find('a[download]'); input.val(attachment.id); removeButton.show(); var imgUrl = attachment.sizes.medium ? attachment.sizes.medium.url : attachment.url; preview.html('<img src="' + imgUrl + '">'); if(downloadLink.length) { downloadLink.attr('href', attachment.url); } else { $(button).after(' <a href="' + attachment.url + '" download class="button">Download</a>'); } }); mediaUploader.open(); });
        $(document).on('click', '.merii-rcm-remove-button', function(e) { e.preventDefault(); var button = $(this); var wrapper = button.closest('.merii-rcm-media-field-wrapper'); wrapper.find('.merii-rcm-media-input').val(''); wrapper.find('.merii-rcm-media-preview').html(''); wrapper.find('a[download]').remove(); button.hide(); });
    });
    </script>
    <?php
}

/**
 * Renders the status meta box.
 */
function merii_rcm_render_pending_sub_status_mb( $post ) {
    $current_status = get_post_meta( $post->ID, '_rcm_pending_status', true );
    ?>
    <select name="rcm_pending_status" style="width:100%;">
        <?php
        $statuses = ['pending' => 'Pending', 'reviewing' => 'Reviewing', 'completed' => 'Completed', 'declined' => 'Declined'];
        foreach ($statuses as $key => $label) {
            printf('<option value="%s"%s>%s</option>', esc_attr($key), selected($current_status, $key, false), esc_html($label));
        }
        ?>
    </select>
    <?php
}

/**
 * Saves all meta data for the Pending Subscription CPT.
 */
function merii_rcm_pending_sub_save_meta_data( $post_id ) {
    // --- Security and permission checks ---
    if ( ! isset( $_POST['merii_rcm_pending_sub_nonce'] ) || ! wp_verify_nonce( $_POST['merii_rcm_pending_sub_nonce'], 'merii_rcm_pending_sub_save' ) ) return;
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
    if ( ! current_user_can( 'edit_post', $post_id ) ) return;

    // --- Save each field with correct $_POST key and sanitation ---

    if (isset($_POST['rcm_pending_phone'])) {
        update_post_meta($post_id, '_rcm_pending_phone', sanitize_text_field($_POST['rcm_pending_phone']));
    }
    if (isset($_POST['rcm_pending_plan_id'])) {
        update_post_meta($post_id, '_rcm_pending_plan_id', absint($_POST['rcm_pending_plan_id']));
    }
    if (isset($_POST['rcm_pending_note'])) {
        update_post_meta($post_id, '_rcm_pending_note', sanitize_textarea_field($_POST['rcm_pending_note']));
    }
    if (isset($_POST['rcm_pending_screenshot_id'])) {
        update_post_meta($post_id, '_rcm_pending_screenshot_id', absint($_POST['rcm_pending_screenshot_id']));
    }
    if (isset($_POST['rcm_pending_status'])) {
        update_post_meta($post_id, '_rcm_pending_status', sanitize_text_field($_POST['rcm_pending_status']));
    }
}
add_action( 'save_post', 'merii_rcm_pending_sub_save_meta_data' );

/**
 * Sets the default status to "Pending" when a new order is created.
 */
function merii_rcm_set_default_pending_status( $post_id, $post, $update ) {
    if ( $post->post_type === 'rcm_pending_sub' && !$update ) {
        update_post_meta( $post_id, '_rcm_pending_status', 'pending' );
    }
}
add_action( 'wp_insert_post', 'merii_rcm_set_default_pending_status', 10, 3 );

/**
 * Adds custom columns to the Pending Subs list view.
 */
function merii_rcm_add_pending_sub_columns( $columns ) {
    $new_columns['cb'] = $columns['cb'];
    $new_columns['title'] = $columns['title'];
    $new_columns['phone_number'] = 'Phone Number';
    $new_columns['selected_plan'] = 'Selected Plan';
    $new_columns['status'] = 'Status';
    $new_columns['date'] = $columns['date'];
    return $new_columns;
}
add_filter( 'manage_rcm_pending_sub_posts_columns', 'merii_rcm_add_pending_sub_columns' );

/**
 * Renders the content for the custom columns.
 */
function merii_rcm_render_pending_sub_columns( $column, $post_id ) {
    switch ( $column ) {
        case 'phone_number':
            echo esc_html( get_post_meta( $post_id, '_rcm_pending_phone', true ) );
            break;
        case 'selected_plan':
            $plan_id = get_post_meta( $post_id, '_rcm_pending_plan_id', true );
            echo $plan_id ? esc_html( get_the_title( $plan_id ) ) : 'N/A';
            break;
        case 'status':
            $status = get_post_meta( $post_id, '_rcm_pending_status', true );
            echo '<strong>' . esc_html( ucfirst( $status ) ) . '</strong>';
            break;
    }
}
add_action( 'manage_rcm_pending_sub_posts_custom_column', 'merii_rcm_render_pending_sub_columns', 10, 2 );
