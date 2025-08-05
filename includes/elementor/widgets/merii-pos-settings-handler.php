<?php
/**
 * Merii POS Settings Handler - Separate File
 * Server-side settings processing for the POS widget
 * 
 * @package Merii_RCM
 * @version 3.0.0
 * @file merii-pos-settings-handler.php
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Merii_POS_Settings_Handler {

    /**
     * Initialize the settings handler
     */
    public function __construct() {
        // No hooks needed - this is called by the main widget
    }

    /**
     * Check if user can access Settings feature
     */
    public function can_access_settings() {
        $current_user = wp_get_current_user();
        $allowed_roles = ['administrator', 'business_owner', 'moderator'];
        
        return array_intersect($allowed_roles, $current_user->roles) ? true : false;
    }

    /**
     * Handle settings form submission - Server-side processing
     */
    public function handle_settings_form_submission( $user_business ) {
        // Check user permissions
        if ( ! $this->can_access_settings() ) {
            return [
                'success' => false,
                'message' => __( 'You do not have permission to update business settings.', 'merii-rcm' )
            ];
        }

        // Check ownership
        $current_user_id = get_current_user_id();
        if ( $user_business->post_author != $current_user_id && ! current_user_can( 'administrator' ) ) {
            return [
                'success' => false,
                'message' => __( 'You can only edit your own business settings.', 'merii-rcm' )
            ];
        }

        // Validate required fields
        $errors = [];

        $business_title = isset( $_POST['business_title'] ) ? sanitize_text_field( $_POST['business_title'] ) : '';
        if ( empty( $business_title ) ) {
            $errors[] = __( 'Business name is required.', 'merii-rcm' );
        }

        if ( ! empty( $errors ) ) {
            return [
                'success' => false,
                'message' => implode( '<br>', $errors )
            ];
        }

        // Process form data
        $business_content = isset( $_POST['business_content'] ) ? sanitize_textarea_field( $_POST['business_content'] ) : '';
        $business_phone = isset( $_POST['business_phone'] ) ? sanitize_text_field( $_POST['business_phone'] ) : '';
        $business_address = isset( $_POST['business_address'] ) ? sanitize_text_field( $_POST['business_address'] ) : '';

        // Handle logo upload
        $logo_uploaded = false;
        if ( isset( $_FILES['business_logo'] ) && $_FILES['business_logo']['error'] === UPLOAD_ERR_OK ) {
            $logo_result = $this->handle_logo_upload();
            if ( $logo_result['success'] ) {
                set_post_thumbnail( $user_business->ID, $logo_result['attachment_id'] );
                $logo_uploaded = true;
            } else {
                return [
                    'success' => false,
                    'message' => $logo_result['message']
                ];
            }
        }

        // Update the business post
        $updated_post = wp_update_post( [
            'ID' => $user_business->ID,
            'post_title' => $business_title,
            'post_content' => $business_content,
        ], true );

        if ( is_wp_error( $updated_post ) ) {
            return [
                'success' => false,
                'message' => __( 'Failed to update business information. Please try again.', 'merii-rcm' )
            ];
        }

        // Update meta fields
        update_post_meta( $user_business->ID, '_merii_rcm_phone', $business_phone );
        update_post_meta( $user_business->ID, '_merii_rcm_address', $business_address );

        // Handle custom fields
        $this->handle_custom_fields_update( $user_business->ID );

        return [
            'success' => true,
            'message' => __( 'Business settings updated successfully!', 'merii-rcm' ),
            'logo_uploaded' => $logo_uploaded
        ];
    }

    /**
     * Handle logo upload
     */
    private function handle_logo_upload() {
        if ( ! function_exists( 'wp_handle_upload' ) ) {
            require_once( ABSPATH . 'wp-admin/includes/file.php' );
        }

        $uploadedfile = $_FILES['business_logo'];
        $upload_overrides = array( 'test_form' => false );
        $movefile = wp_handle_upload( $uploadedfile, $upload_overrides );

        if ( $movefile && ! isset( $movefile['error'] ) ) {
            $attachment = array(
                'post_mime_type' => $movefile['type'],
                'post_title'     => sanitize_file_name( $uploadedfile['name'] ),
                'post_content'   => '',
                'post_author'    => get_current_user_id(),
                'post_status'    => 'inherit'
            );

            $attachment_id = wp_insert_attachment( $attachment, $movefile['file'] );

            if ( $attachment_id && ! is_wp_error( $attachment_id ) ) {
                if ( ! function_exists( 'wp_generate_attachment_metadata' ) ) {
                    require_once( ABSPATH . 'wp-admin/includes/image.php' );
                }

                $attach_data = wp_generate_attachment_metadata( $attachment_id, $movefile['file'] );
                wp_update_attachment_metadata( $attachment_id, $attach_data );

                return [
                    'success' => true,
                    'attachment_id' => $attachment_id
                ];
            }
        }

        return [
            'success' => false,
            'message' => __( 'Failed to upload logo. Please try again.', 'merii-rcm' )
        ];
    }

    /**
     * Handle custom fields update
     */
    private function handle_custom_fields_update( $business_id ) {
        $custom_fields = get_option( 'merii_rcm_custom_fields', [] );
        
        if ( is_array( $custom_fields ) ) {
            foreach ( $custom_fields as $field ) {
                if ( isset( $field['status'] ) && $field['status'] === 'enabled' && 
                     isset( $field['name'] ) && isset( $_POST[ $field['name'] ] ) ) {
                    
                    $value_to_save = '';
                    
                    switch ( $field['type'] ) {
                        case 'textarea':
                            $value_to_save = sanitize_textarea_field( $_POST[ $field['name'] ] );
                            break;
                        case 'email':
                            $value_to_save = sanitize_email( $_POST[ $field['name'] ] );
                            break;
                        case 'url':
                            $value_to_save = esc_url_raw( $_POST[ $field['name'] ] );
                            break;
                        case 'number':
                            $value_to_save = floatval( $_POST[ $field['name'] ] );
                            break;
                        default:
                            $value_to_save = sanitize_text_field( $_POST[ $field['name'] ] );
                            break;
                    }
                    
                    if ( ! empty( $value_to_save ) ) {
                        update_post_meta( $business_id, $field['name'], $value_to_save );
                    } else {
                        delete_post_meta( $business_id, $field['name'] );
                    }
                }
            }
        }
    }

    /**
     * Generate settings form content
     */
public function generate_settings_content( $user_business, $settings ) {
    $business_data = $this->get_business_data_for_settings( $user_business );
    
    ob_start();
    ?>
    <div class="pos-section merii-settings-management">
        <h2>⚙️ Business Settings</h2>
        <div id="settings-notice-area"></div>
        
        <!-- AJAX Settings Form -->
        <form id="settings-form" class="merii-settings-form">
            <!-- Basic Business Information -->
            <div class="form-row">
                <div class="form-group">
                    <label class="field-label">Business Name *</label>
                    <input type="text" name="business_title" class="form-input" value="<?php echo esc_attr( $business_data['title'] ); ?>" required>
                </div>
                <div class="form-group">
                    <label class="field-label">Phone Number</label>
                    <input type="tel" name="business_phone" class="form-input" value="<?php echo esc_attr( $business_data['phone'] ); ?>">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group full-width">
                    <label class="field-label">Address</label>
                    <input type="text" name="business_address" class="form-input" value="<?php echo esc_attr( $business_data['address'] ); ?>">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group full-width">
                    <label class="field-label">Description</label>
                    <textarea name="business_content" class="form-input" rows="4"><?php echo esc_textarea( $business_data['content'] ); ?></textarea>
                </div>
            </div>
            
            <?php
            // Render custom fields
            $custom_fields = get_option( 'merii_rcm_custom_fields', [] );
            $enabled_fields = array_filter( $custom_fields, function( $field ) {
                return $field['status'] === 'enabled';
            });
            
            foreach ( $enabled_fields as $field ) :
                $field_key = str_replace( '_merii_rcm_', '', $field['name'] );
                $field_value = isset( $business_data['custom_fields'][$field_key]['value'] ) ? $business_data['custom_fields'][$field_key]['value'] : '';
                ?>
                <div class="form-row">
                    <div class="form-group full-width">
                        <label class="field-label"><?php echo esc_html( $field['label'] ); ?></label>
                        <?php $this->render_settings_custom_field( $field, $field_value ); ?>
                    </div>
                </div>
                <?php
            endforeach;
            ?>
            
            <button type="submit" class="merii-settings-submit">
                💾 Save Business Settings
            </button>
        </form>
        
        <!-- Logo Upload Section -->
        <div class="logo-upload-section" style="margin-top: 30px; padding-top: 30px; border-top: 1px solid #eee;">
            <h3>Business Logo</h3>
            <div class="media-upload-wrapper">
                <div class="media-preview" id="logo-preview">
                    <?php if ( $business_data['featured_image_url'] ) : ?>
                        <img src="<?php echo esc_url( $business_data['featured_image_url'] ); ?>" alt="Business Logo" style="max-width: 100%; height: auto;">
                    <?php else : ?>
                        <span style="color: #999;">No logo uploaded</span>
                    <?php endif; ?>
                </div>
                <div class="media-buttons">
                    <form id="logo-upload-form" enctype="multipart/form-data">
                        <input type="file" name="business_logo" id="logo-file-input" accept="image/*" style="margin-bottom: 10px;">
                        <button type="submit" class="merii-btn merii-btn-primary">Upload New Logo</button>
                    </form>
                    <small style="color: #666; margin-top: 5px; display: block;">Upload a new logo to replace the current one</small>
                </div>
            </div>
        </div>
        
        <!-- Additional Settings Template -->
        <?php 
        $settings_template_id = isset( $settings['settings_template_id'] ) ? intval( $settings['settings_template_id'] ) : 130;
        if ( $settings_template_id ) {
            $template_content = do_shortcode( '[elementor-template id="' . $settings_template_id . '"]' );
            if ( $template_content && strlen( $template_content ) > 50 ) {
                echo '<div style="margin-top: 30px; border-top: 1px solid #eee; padding-top: 30px;">';
                echo '<h3>Additional Settings</h3>';
                echo '<div class="settings-template-wrapper">' . $template_content . '</div>';
                echo '</div>';
            }
        }
        ?>
    </div>

    <script>
        function showSettingsNotice(message, isSuccess) {
            const noticeArea = jQuery('#settings-notice-area');
            const noticeClass = isSuccess ? 'merii-notice-success' : 'merii-notice-error';
            noticeArea.html(`<div class="merii-notice ${noticeClass}">${message}</div>`);
            setTimeout(() => noticeArea.html(''), 5000);
        }

        jQuery(document).ready(function($) {
            // Handle settings form submission
            $('#settings-form').on('submit', function(e) {
                e.preventDefault();
                const form = $(this);
                const submitBtn = form.find('button[type=submit]');
                const originalText = submitBtn.text();
                
                submitBtn.text('Saving...').prop('disabled', true);

                const formData = {
                    action: 'merii_settings_actions',
                    settings_action: 'update_business',
                    business_id: <?php echo $user_business->ID; ?>,
                    business_title: form.find('[name=business_title]').val(),
                    business_phone: form.find('[name=business_phone]').val(),
                    business_address: form.find('[name=business_address]').val(),
                    business_content: form.find('[name=business_content]').val(),
                    security: meriiPOSAjax.nonce
                };

                // Add custom fields
                <?php foreach ($enabled_fields as $field) : ?>
                formData['<?php echo esc_js($field['name']); ?>'] = form.find('[name="<?php echo esc_js($field['name']); ?>"]').val();
                <?php endforeach; ?>

                $.post(meriiPOSAjax.ajaxUrl, formData, function(response) {
                    if (response.success) {
                        showSettingsNotice(response.data.message, true);
                    } else {
                        showSettingsNotice(response.data.message, false);
                    }
                    submitBtn.text(originalText).prop('disabled', false);
                }).fail(function() {
                    showSettingsNotice('Network error. Please try again.', false);
                    submitBtn.text(originalText).prop('disabled', false);
                });
            });

            // Handle logo upload
            $('#logo-upload-form').on('submit', function(e) {
                e.preventDefault();
                const form = $(this);
                const submitBtn = form.find('button[type=submit]');
                const originalText = submitBtn.text();
                const fileInput = $('#logo-file-input')[0];
                
                if (!fileInput.files || !fileInput.files[0]) {
                    showSettingsNotice('Please select a file to upload.', false);
                    return;
                }

                submitBtn.text('Uploading...').prop('disabled', true);

                const formData = new FormData();
                formData.append('action', 'merii_settings_actions');
                formData.append('settings_action', 'upload_logo');
                formData.append('business_id', <?php echo $user_business->ID; ?>);
                formData.append('business_logo', fileInput.files[0]);
                formData.append('security', meriiPOSAjax.nonce);

                $.ajax({
                    url: meriiPOSAjax.ajaxUrl,
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        if (response.success) {
                            $('#logo-preview').html(`<img src="${response.data.logo_url}" alt="Business Logo" style="max-width: 100%; height: auto;">`);
                            $('#logo-file-input').val('');
                            showSettingsNotice(response.data.message, true);
                        } else {
                            showSettingsNotice(response.data.message, false);
                        }
                        submitBtn.text(originalText).prop('disabled', false);
                    },
                    error: function() {
                        showSettingsNotice('Network error. Please try again.', false);
                        submitBtn.text(originalText).prop('disabled', false);
                    }
                });
            });
        });
    </script>
    <?php
    return ob_get_clean();
}

    /**
     * Render custom field for settings form
     */
    private function render_settings_custom_field( $field, $value ) {
        switch( $field['type'] ) {
            case 'textarea':
                echo '<textarea name="' . esc_attr( $field['name'] ) . '" class="form-input" rows="3">' . esc_textarea( $value ) . '</textarea>';
                break;
            
            case 'select':
                echo '<select name="' . esc_attr( $field['name'] ) . '" class="form-input">';
                echo '<option value="">-- Select --</option>';
                $choices = explode( "\n", $field['choices'] );
                foreach ( $choices as $choice ) {
                    $choice_parts = array_map( 'trim', explode( ':', $choice ) );
                    $choice_value = $choice_parts[0];
                    $choice_label = isset( $choice_parts[1] ) ? $choice_parts[1] : $choice_parts[0];
                    $selected = ( $value === $choice_value ) ? 'selected' : '';
                    echo '<option value="' . esc_attr( $choice_value ) . '" ' . $selected . '>' . esc_html( $choice_label ) . '</option>';
                }
                echo '</select>';
                break;
            
            case 'radio':
                echo '<div class="radio-group">';
                $choices = explode( "\n", $field['choices'] );
                foreach ( $choices as $choice ) {
                    $choice_parts = array_map( 'trim', explode( ':', $choice ) );
                    $choice_value = $choice_parts[0];
                    $choice_label = isset( $choice_parts[1] ) ? $choice_parts[1] : $choice_parts[0];
                    $checked = ( $value === $choice_value ) ? 'checked' : '';
                    echo '<label class="radio-label">';
                    echo '<input type="radio" name="' . esc_attr( $field['name'] ) . '" value="' . esc_attr( $choice_value ) . '" ' . $checked . '>';
                    echo '<span>' . esc_html( $choice_label ) . '</span>';
                    echo '</label>';
                }
                echo '</div>';
                break;
            
            case 'email':
                echo '<input type="email" name="' . esc_attr( $field['name'] ) . '" class="form-input" value="' . esc_attr( $value ) . '">';
                break;
            
            case 'url':
                echo '<input type="url" name="' . esc_attr( $field['name'] ) . '" class="form-input" value="' . esc_attr( $value ) . '">';
                break;
            
            case 'number':
                echo '<input type="number" name="' . esc_attr( $field['name'] ) . '" class="form-input" value="' . esc_attr( $value ) . '">';
                break;
            
            default: // text
                echo '<input type="text" name="' . esc_attr( $field['name'] ) . '" class="form-input" value="' . esc_attr( $value ) . '">';
                break;
        }
    }

    /**
     * Get business data for Settings form
     */
    public function get_business_data_for_settings( $user_business ) {
        $business_data = [
            'id' => $user_business->ID,
            'title' => $user_business->post_title,
            'content' => $user_business->post_content,
            'featured_image_id' => get_post_thumbnail_id( $user_business->ID ),
            'featured_image_url' => get_the_post_thumbnail_url( $user_business->ID, 'medium' ),
            'phone' => get_post_meta( $user_business->ID, '_merii_rcm_phone', true ),
            'address' => get_post_meta( $user_business->ID, '_merii_rcm_address', true ),
            'owner_id' => get_post_meta( $user_business->ID, '_merii_rcm_owner_id', true ),
        ];

        // Get custom fields
        $custom_fields = get_option( 'merii_rcm_custom_fields', [] );
        foreach ( $custom_fields as $field ) {
            if ( $field['status'] === 'enabled' ) {
                $field_key = str_replace( '_merii_rcm_', '', $field['name'] );
                $business_data['custom_fields'][$field_key] = [
                    'label' => $field['label'],
                    'type' => $field['type'],
                    'value' => get_post_meta( $user_business->ID, $field['name'], true ),
                    'choices' => isset( $field['choices'] ) ? $field['choices'] : '',
                    'field_name' => $field['name']
                ];
            }
        }

        return $business_data;
    }

    /**
     * Render success message
     */
    public function render_success_message( $message ) {
        return '<div class="merii-pos-success" style="padding: 15px; background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; border-radius: 4px; margin-bottom: 20px;">' . esc_html( $message ) . '</div>';
    }

    /**
     * Render error message
     */
    public function render_error_message( $message ) {
        return '<div class="merii-pos-error" style="padding: 15px; background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; border-radius: 4px; margin-bottom: 20px;">' . esc_html( $message ) . '</div>';
    }
}