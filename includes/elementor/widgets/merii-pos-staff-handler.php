<?php
/**
 * Merii POS Staff Handler - AJAX Version
 * Renders the UI and handles frontend JavaScript for staff management.
 *
 * @package Merii_RCM
 * @version 2.2.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Merii_POS_Staff_Handler {

    public function can_access_staff_management() {
        $user = wp_get_current_user();
        return in_array('administrator', $user->roles) || in_array('business_owner', $user->roles);
    }

    private function get_business_staff($business_id) {
        $staff_posts = get_posts(['post_type' => 'merii_staff', 'meta_key' => '_merii_staff_business_id', 'meta_value' => $business_id, 'numberposts' => -1]);
        $staff = [];
        foreach ($staff_posts as $post) {
            $staff[] = (object) [
                'staff_post_id' => $post->ID,
                'user_id' => get_post_meta($post->ID, '_merii_staff_user_id', true)
            ];
        }
        return $staff;
    }

    public function generate_staff_content( $user_business ) {
        if ( !$this->can_access_staff_management() ) {
            return '<div class="pos-section"><h2>Access Denied</h2><p>You do not have permission to manage staff.</p></div>';
        }

        $staff_members = $this->get_business_staff( $user_business->ID );
        ob_start();
        ?>
        <div class="pos-section merii-staff-management">
            <h2>My Staff</h2>
            <div id="staff-notice-area"></div>
            <button class="merii-btn merii-btn-primary" onclick="showModal('add-staff-modal')">Add New Staff</button>

            <table class="merii-staff-table">
                <thead><tr><th>Full Name</th><th>Phone (Username)</th><th>Actions</th></tr></thead>
                <tbody id="staff-table-body">
                    <?php foreach ($staff_members as $staff): $user = get_userdata($staff->user_id); if(!$user) continue; ?>
                    <tr id="staff-row-<?php echo esc_attr($staff->staff_post_id); ?>">
                        <td class="staff-name"><?php echo esc_html($user->display_name); ?></td>
                        <td class="staff-phone"><?php echo esc_html($user->user_login); ?></td>
                        <td>
                            <button class="meriiedit" onclick="showEditModal(<?php echo $staff->staff_post_id; ?>, <?php echo $user->ID; ?>, '<?php echo esc_js($user->display_name); ?>')">Edit</button>
                            <button class="meriiremove" onclick="deleteStaff(<?php echo $staff->staff_post_id; ?>)">Remove</button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Modals -->
        <div id="add-staff-modal" class="merii-popup" style="display:none;">
            <div class="merii-popup-overlay" onclick="closeModal('add-staff-modal')"></div>
            <div class="merii-popup-content mouhebpopup">
                <form id="add-staff-form">
                    <h3>Add Staff Member</h3>
                    <input type="text" name="full_name" placeholder="Full Name" required>
                    <input type="tel" name="phone" placeholder="Phone Number (will be username)" required>
                    <input type="password" name="password" placeholder="Password" required>
                    <input type="password" name="confirm_password" placeholder="Confirm Password" required>
                    <button type="submit" class="merii-btn-primary">Create Account</button>
                </form>
            </div>
        </div>

        <div id="edit-staff-modal" class="merii-popup" style="display:none;">
            <div class="merii-popup-overlay" onclick="closeModal('edit-staff-modal')"></div>
            <div class="merii-popup-content mouhebpopup">
                <form id="edit-staff-form">
                    <h3>Edit Staff Member</h3>
                    <input type="hidden" name="staff_post_id" id="edit-staff-post-id">
                    <input type="hidden" name="user_id" id="edit-user-id">
                    <input type="text" name="full_name" id="edit-full-name" required>
                    <input type="password" name="password" placeholder="New Password (leave blank to keep current)">
                    <button type="submit" class="merii-btn-primary">Update Details</button>
                </form>
            </div>
        </div>

        <script>
            function showModal(id) { document.getElementById(id).style.display = 'flex'; }
            function closeModal(id) { document.getElementById(id).style.display = 'none'; }
            
            function showEditModal(staffPostId, userId, fullName) {
                document.getElementById('edit-staff-post-id').value = staffPostId;
                document.getElementById('edit-user-id').value = userId;
                document.getElementById('edit-full-name').value = fullName;
                showModal('edit-staff-modal');
            }

            function showStaffNotice(message, isSuccess) {
                const noticeArea = jQuery('#staff-notice-area');
                const noticeClass = isSuccess ? 'merii-notice-success' : 'merii-notice-error';
                noticeArea.html(`<div class="merii-notice ${noticeClass}">${message}</div>`);
                setTimeout(() => noticeArea.html(''), 5000);
            }

            function deleteStaff(staffPostId) {
                if(confirm('Are you sure you want to remove this staff member? This will also delete their user account.')) {
                    jQuery.post(meriiPOSAjax.ajaxUrl, {
                        action: 'merii_staff_actions',
                        staff_action: 'delete',
                        staff_post_id: staffPostId,
                        security: meriiPOSAjax.nonce // This now sends the correct nonce
                    }, function(response) {
                        if(response.success) {
                            jQuery('#staff-row-' + staffPostId).remove();
                            showStaffNotice(response.data.message, true);
                        } else {
                            showStaffNotice(response.data.message, false);
                        }
                    });
                }
            }

            jQuery(document).ready(function($) {
                $('#add-staff-form').on('submit', function(e) {
                    e.preventDefault();
                    const form = $(this);
                    form.find('button[type=submit]').text('Creating...').prop('disabled', true);

                    $.post(meriiPOSAjax.ajaxUrl, {
                        action: 'merii_staff_actions',
                        staff_action: 'add',
                        business_id: <?php echo $user_business->ID; ?>,
                        full_name: form.find('[name=full_name]').val(),
                        phone: form.find('[name=phone]').val(),
                        password: form.find('[name=password]').val(),
                        confirm_password: form.find('[name=confirm_password]').val(),
                        security: meriiPOSAjax.nonce // This now sends the correct nonce
                    }, function(response) {
                        if(response.success) {
                            const newRow = `
                                <tr id="staff-row-${response.data.staff.staff_post_id}">
                                    <td class="staff-name">${response.data.staff.full_name}</td>
                                    <td class="staff-phone">${response.data.staff.phone}</td>
                                    <td>
                                        <button class="merii-btn-secondary" onclick="showEditModal(${response.data.staff.staff_post_id}, ${response.data.staff.user_id}, '${response.data.staff.full_name}')">Edit</button>
                                        <button class="merii-btn-danger" onclick="deleteStaff(${response.data.staff.staff_post_id})">Remove</button>
                                    </td>
                                </tr>`;
                            $('#staff-table-body').append(newRow);
                            closeModal('add-staff-modal');
                            form[0].reset();
                            showStaffNotice(response.data.message, true);
                        } else {
                            showStaffNotice(response.data.message, false);
                        }
                        form.find('button[type=submit]').text('Create Account').prop('disabled', false);
                    });
                });

                $('#edit-staff-form').on('submit', function(e) {
                    e.preventDefault();
                    const form = $(this);
                    form.find('button[type=submit]').text('Updating...').prop('disabled', true);

                    $.post(meriiPOSAjax.ajaxUrl, {
                        action: 'merii_staff_actions',
                        staff_action: 'edit',
                        staff_post_id: form.find('[name=staff_post_id]').val(),
                        user_id: form.find('[name=user_id]').val(),
                        full_name: form.find('[name=full_name]').val(),
                        password: form.find('[name=password]').val(),
                        security: meriiPOSAjax.nonce // This now sends the correct nonce
                    }, function(response) {
                        if(response.success) {
                            $('#staff-row-' + response.data.staff.staff_post_id + ' .staff-name').text(response.data.staff.full_name);
                            closeModal('edit-staff-modal');
                            form[0].reset();
                            showStaffNotice(response.data.message, true);
                        } else {
                            showStaffNotice(response.data.message, false);
                        }
                        form.find('button[type=submit]').text('Update Details').prop('disabled', false);
                    });
                });
            });
        </script>
        <?php
        return ob_get_clean();
    }
}
