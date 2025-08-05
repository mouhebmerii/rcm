<?php
// If this file is called directly, abort.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Adds a submenu page under the CPT menu.
 */
function merii_rcm_add_admin_menu() {
    add_submenu_page(
        'edit.php?post_type=merii_rcm_restaurant',
        'Manage Custom Fields',
        'The Fields',
        'manage_options',
        'merii-rcm-fields',
        'merii_rcm_fields_page_html'
    );
}
add_action( 'admin_menu', 'merii_rcm_add_admin_menu' );

/**
 * Handles the logic and renders the HTML for the "The Fields" admin page.
 */
function merii_rcm_fields_page_html() {
    // Check user capabilities
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    // --- INITIALIZE VARIABLES ---
    $custom_fields = get_option( 'merii_rcm_custom_fields', [] );
    $editing_field = null;
    $action = 'add_field';
    $form_title = 'Add New Field';
    $button_text = 'Add New Field';

    // --- FORM HANDLING ---
    // (The PHP logic remains the same as before)
    if ( isset( $_GET['action'] ) && $_GET['action'] === 'edit' && isset( $_GET['field_name'] ) ) {
        $field_name_to_edit = sanitize_text_field( $_GET['field_name'] );
        foreach ( $custom_fields as $field ) { if ( $field['name'] === $field_name_to_edit ) { $editing_field = $field; $action = 'update_field'; $form_title = 'Editing Field'; $button_text = 'Update Field'; break; } }
    }
    if ( isset( $_POST['action'] ) && check_admin_referer( 'merii_rcm_manage_field_nonce' ) ) {
        if ( $_POST['action'] === 'update_field' && isset( $_POST['original_field_name'] ) ) {
            $original_name = sanitize_text_field( $_POST['original_field_name'] );
            foreach ( $custom_fields as &$field ) { if ( $field['name'] === $original_name ) { $field['label'] = sanitize_text_field( $_POST['field_label'] ); $field['type'] = sanitize_text_field( $_POST['field_type'] ); $field['choices'] = sanitize_textarea_field( $_POST['field_choices'] ); break; } }
            update_option( 'merii_rcm_custom_fields', $custom_fields );
            echo '<div class="notice notice-success is-dismissible"><p>Field updated successfully!</p></div>';
        } elseif ( $_POST['action'] === 'add_field' ) {
            $field_label = sanitize_text_field( $_POST['field_label'] ); $field_type = sanitize_text_field( $_POST['field_type'] ); $field_choices = sanitize_textarea_field( $_POST['field_choices'] );
            if ( ! empty( $field_label ) && ! empty( $field_type ) ) {
                $field_name = '_merii_rcm_' . sanitize_title_with_dashes( $field_label ); $field_exists = false;
                foreach ($custom_fields as $field) { if ($field['name'] === $field_name) { $field_exists = true; break; } }
                if (!$field_exists) {
                    $custom_fields[] = [ 'label' => $field_label, 'name' => $field_name, 'type' => $field_type, 'choices' => $field_choices, 'status' => 'enabled' ];
                    update_option( 'merii_rcm_custom_fields', $custom_fields );
                    echo '<div class="notice notice-success is-dismissible"><p>Field added successfully!</p></div>';
                } else { echo '<div class="notice notice-error is-dismissible"><p>Error: A field with this name already exists.</p></div>'; }
            }
        }
    }
    if ( isset( $_GET['action'] ) && isset( $_GET['field_name'] ) && isset( $_GET['_wpnonce'] ) ) {
        $field_name = sanitize_text_field( $_GET['field_name'] ); $action_from_url = sanitize_key( $_GET['action'] );
        if ( $action_from_url === 'toggle_status' && wp_verify_nonce( $_GET['_wpnonce'], 'toggle_status_' . $field_name ) ) {
            foreach ( $custom_fields as &$field ) { if ( $field['name'] === $field_name ) { $field['status'] = ( $field['status'] === 'enabled' ) ? 'disabled' : 'enabled'; break; } }
            update_option( 'merii_rcm_custom_fields', $custom_fields );
            echo '<div class="notice notice-success is-dismissible"><p>Field status updated!</p></div>';
        } elseif ( $action_from_url === 'delete' && wp_verify_nonce( $_GET['_wpnonce'], 'delete_' . $field_name ) ) {
            $custom_fields = array_values(array_filter( $custom_fields, function( $field ) use ( $field_name ) { return $field['name'] !== $field_name; } ));
            update_option( 'merii_rcm_custom_fields', $custom_fields );
            echo '<div class="notice notice-success is-dismissible"><p>Field deleted!</p></div>';
        }
    }

    ?>
    <style>
        /* Modern UI Style for Merii RCM Admin Page v2 */
        :root {
            --rcm-primary-border: #dcdcde;
            --rcm-secondary-border: #e9e9ea;
            --rcm-bg-color: #f0f0f1;
            --rcm-label-color: #1d2327;
            --rcm-focus-ring: #007cba;
            --rcm-card-bg: #ffffff;
            --rcm-blue-start: #0073aa;
            --rcm-blue-end: #006799;
            --rcm-blue-hover-start: #007cba;
            --rcm-blue-hover-end: #0073aa;
            --rcm-green: #00a32a;
            --rcm-red: #d63638;
            --rcm-gray: #50575e;
            --rcm-text-light: #787c82;
        }
        .merii-rcm-wrap .form-wrap {
            background: var(--rcm-card-bg);
            border: 1px solid var(--rcm-primary-border);
            border-radius: 8px;
            padding: 0;
            box-shadow: 0 4px 10px rgba(0,0,0,.06);
            overflow: hidden;
        }
        .merii-rcm-wrap h2 {
            margin: 0;
            padding: 20px 25px;
            font-size: 18px;
            font-weight: 600;
            background-color: #fafafa;
            border-bottom: 1px solid var(--rcm-primary-border);
            color: #1d2327;
        }
        .merii-rcm-wrap form {
            padding: 25px;
        }
        .merii-rcm-wrap .form-field {
            margin-bottom: 20px;
        }
        .merii-rcm-wrap .form-field label {
            font-weight: 600;
            font-size: 14px;
            color: var(--rcm-label-color);
            display: block;
            margin-bottom: 8px;
        }
        .merii-rcm-wrap .form-field input[type="text"],
        .merii-rcm-wrap .form-field select,
        .merii-rcm-wrap .form-field textarea {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid var(--rcm-primary-border);
            border-radius: 4px;
            box-shadow: none;
            transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
        }
        .merii-rcm-wrap .form-field input:focus,
        .merii-rcm-wrap .form-field select:focus,
        .merii-rcm-wrap .form-field textarea:focus {
            border-color: var(--rcm-focus-ring);
            box-shadow: 0 0 0 1px var(--rcm-focus-ring);
            outline: none;
        }
        .merii-rcm-wrap .form-field p {
            color: var(--rcm-text-light);
            font-style: italic;
            font-size: 13px;
            margin-top: 8px;
        }
        .merii-rcm-wrap .submit .button-primary {
            width: 100%;
            padding: 12px;
            height: auto;
            font-size: 15px;
            font-weight: 600;
            color: #fff;
            background: linear-gradient(to bottom, var(--rcm-blue-start), var(--rcm-blue-end));
            border: 1px solid var(--rcm-blue-end);
            border-radius: 5px;
            transition: all 0.2s ease-in-out;
            box-shadow: 0 1px 1px rgba(0,0,0,.1);
            cursor: pointer;
            text-shadow: 0 -1px 1px #005684, 1px 0 1px #005684, 0 1px 1px #005684, -1px 0 1px #005684;
        }
        .merii-rcm-wrap .submit .button-primary:hover {
            background: linear-gradient(to bottom, var(--rcm-blue-hover-start), var(--rcm-blue-hover-end));
            border-color: var(--rcm-blue-end);
            transform: translateY(-1px);
            box-shadow: 0 3px 6px rgba(0,0,0,.1);
        }
        .merii-rcm-wrap .submit .button-primary:active {
            transform: translateY(0);
            background: var(--rcm-blue-end);
            box-shadow: inset 0 2px 4px rgba(0,0,0,.15);
        }
        .merii-rcm-wrap .cancel-edit-link {
            display: block;
            text-align: center;
            margin-top: 15px;
            text-decoration: none;
            color: var(--rcm-gray);
            font-weight: 500;
        }
        .merii-rcm-status-badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
            line-height: 1.2;
            color: #fff;
            text-transform: uppercase;
        }
        .merii-rcm-status-badge.enabled { background-color: var(--rcm-green); }
        .merii-rcm-status-badge.disabled { background-color: var(--rcm-gray); }
        .wp-list-table .row-actions a.delete { color: var(--rcm-red) !important; }
    </style>
    <div class="wrap merii-rcm-wrap">
        <h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
        <p>Add or edit dynamic custom fields that will appear on the "Restaurant" editor screen.</p>

        <div id="col-container">
            <div id="col-left" style="width: 30%; float: left; margin-right: 2%;">
                <div class="col-wrap form-wrap">
                    <h2><?php echo esc_html( $form_title ); ?></h2>
                    <form method="post" action="<?php echo esc_url(admin_url('edit.php?post_type=merii_rcm_restaurant&page=merii-rcm-fields')); ?>">
                        <input type="hidden" name="action" value="<?php echo esc_attr( $action ); ?>">
                        <?php if ( $editing_field ) : ?><input type="hidden" name="original_field_name" value="<?php echo esc_attr( $editing_field['name'] ); ?>"><?php endif; ?>
                        <?php wp_nonce_field( 'merii_rcm_manage_field_nonce' ); ?>

                        <div class="form-field term-name-wrap">
                            <label for="field_label">Field Label</label>
                            <input type="text" name="field_label" id="field_label" value="<?php echo esc_attr( $editing_field['label'] ?? '' ); ?>" required />
                            <p>The name shown to users (e.g., "Website Address").</p>
                        </div>
                        <div class="form-field term-parent-wrap">
                            <label for="field_type">Field Type</label>
                            <select name="field_type" id="field_type">
                                <?php
                                $field_types = [ 'text' => 'Text', 'textarea' => 'Textarea', 'select' => 'Select', 'radio' => 'Radio', 'email' => 'Email', 'url' => 'URL', 'number' => 'Number', 'image' => 'Image', 'file' => 'File', 'user_select_multi' => 'User Select (Multi)' ];
                                foreach ($field_types as $val => $label) { echo '<option value="' . esc_attr($val) . '" ' . selected($editing_field['type'] ?? '', $val, false) . '>' . esc_html($label) . '</option>'; }
                                ?>
                            </select>
                        </div>
                        <div class="form-field" id="field-choices-wrapper" style="display:none;">
                            <label for="field_choices">Choices</label>
                            <textarea name="field_choices" id="field_choices" rows="4"><?php echo esc_textarea( $editing_field['choices'] ?? '' ); ?></textarea>
                            <p>Enter each choice on a new line. Format: <code>value : Label</code></p>
                        </div>
                        <div class="submit"><?php submit_button( $button_text ); ?></div>
                        <?php if ( $editing_field ) : ?><a href="<?php echo esc_url(admin_url('edit.php?post_type=merii_rcm_restaurant&page=merii-rcm-fields')); ?>" class="cancel-edit-link">Cancel Edit</a><?php endif; ?>
                    </form>
                </div>
            </div>
            <div id="col-right" style="width: 68%; float: left;">
                <table class="wp-list-table widefat fixed striped">
                    <thead><tr><th scope="col">Field Label</th><th scope="col">Field Key</th><th scope="col">Type</th><th scope="col">Status</th></tr></thead>
                    <tbody>
                        <?php if ( ! empty( $custom_fields ) ) : ?>
                            <?php foreach ( $custom_fields as $field ) : ?>
                                <tr>
                                    <td class="title column-title has-row-actions">
                                        <strong><?php echo esc_html( $field['label'] ); ?></strong>
                                        <div class="row-actions">
                                            <?php
                                            $edit_url = admin_url( 'edit.php?post_type=merii_rcm_restaurant&page=merii-rcm-fields&action=edit&field_name=' . $field['name'] );
                                            $toggle_text = ( $field['status'] === 'enabled' ) ? 'Disable' : 'Enable';
                                            $toggle_url = wp_nonce_url( admin_url( 'edit.php?post_type=merii_rcm_restaurant&page=merii-rcm-fields&action=toggle_status&field_name=' . $field['name'] ), 'toggle_status_' . $field['name'] );
                                            $delete_url = wp_nonce_url( admin_url( 'edit.php?post_type=merii_rcm_restaurant&page=merii-rcm-fields&action=delete&field_name=' . $field['name'] ), 'delete_' . $field['name'] );
                                            ?>
                                            <span class="edit"><a href="<?php echo esc_url( $edit_url ); ?>">Edit</a> | </span>
                                            <span class="disable"><a href="<?php echo esc_url( $toggle_url ); ?>"><?php echo esc_html( $toggle_text ); ?></a> | </span>
                                            <span class="delete"><a href="<?php echo esc_url( $delete_url ); ?>" class="delete" onclick="return confirm('Are you sure you want to delete this field? This cannot be undone.');">Delete</a></span>
                                        </div>
                                    </td>
                                    <td><code><?php echo esc_html( $field['name'] ); ?></code></td>
                                    <td><?php echo esc_html( ucfirst(str_replace('_', ' ', $field['type']))); ?></td>
                                    <td>
                                        <span class="merii-rcm-status-badge <?php echo esc_attr($field['status']); ?>">
                                            <?php echo esc_html( $field['status'] ); ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else : ?>
                            <tr><td colspan="4">No custom fields found. Add one using the form on the left.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const fieldType = document.getElementById('field_type');
            const choicesWrapper = document.getElementById('field-choices-wrapper');
            function toggleChoices() {
                if (fieldType.value === 'select' || fieldType.value === 'radio') {
                    choicesWrapper.style.display = 'block';
                } else {
                    choicesWrapper.style.display = 'none';
                }
            }
            fieldType.addEventListener('change', toggleChoices);
            toggleChoices();
        });
    </script>
    <?php
}
