<?php
/**
 * Merii POS Tables Handler - Standalone Server-Side Management (FIXED)
 * Renders and processes the entire tables management interface for the POS widget.
 * This version contains self-contained, non-destructive logic to work around
 * the destructive functions in the original tables-cpt.php file.
 *
 * @package         Merii_RCM
 * @version         3.0.0
 * @author          Mouheb Merii
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Merii_POS_Tables_Handler {

    /**
     * Checks if the current user has the appropriate role to manage tables.
     */
    public function can_access_tables() {
        $current_user = wp_get_current_user();
        $allowed_roles = ['administrator', 'business_owner'];
        return !empty(array_intersect($allowed_roles, $current_user->roles));
    }

    /**
     * Main entry point to generate the complete HTML content for the tables section.
     */
    public function generate_tables_content($user_business, $settings) {
        if (!$this->can_access_tables()) {
            return '<div class="pos-section"><h2>🚫 Access Denied</h2><p>You do not have the required permissions to manage tables.</p></div>';
        }

        ob_start();

        // The handler's own submission logic is now the single source of truth.
        $this->handle_form_submission($user_business);

        // Fetch data after potential updates.
        $tables_number = get_post_meta($user_business->ID, '_merii_rcm_tables_number', true);
        $business_tables = $this->get_sorted_business_tables($user_business->ID);

        $this->render_page_styles();
        ?>
        <div class="pos-section merii-tables-management">
            <div class="merii-tables-header">
                <h2>🪑 Tables & QR Codes Management</h2>
                <p>Manage your business's tables, edit their names, and generate QR codes for digital menus.</p>
            </div>

            <div class="merii-card">
                <form method="post" class="merii-tables-form">
                    <?php wp_nonce_field('merii_tables_action_v3', 'merii_tables_nonce'); ?>
                    <input type="hidden" name="business_id" value="<?php echo esc_attr($user_business->ID); ?>">
                    
                    <h3 class="merii-card-header">Table Configuration</h3>
                    <div class="merii-card-body">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="tables_number">Number of Tables</label>
                                <input type="number" id="tables_number" name="tables_number" class="form-input" min="0" max="200" value="<?php echo esc_attr($tables_number); ?>" placeholder="e.g., 15">
                                <p class="description">Set the total number of tables. New tables will be generated, or excess tables will be removed.</p>
                            </div>
                             <div class="form-group">
                                 <label>Elementor Template ID</label>
                                 <input type="text" class="form-input" value="345 (Default)" readonly>
                                 <p class="description">The template for the QR code landing page is set to 345 by default.</p>
                             </div>
                        </div>
                    </div>
                    <div class="merii-card-footer">
                        <button type="submit" name="action" value="update_table_count" class="merii-btn merii-btn-primary">
                            <span class="icon">💾</span> Save & Generate Tables
                        </button>
                        <button type="submit" name="action" value="regenerate_all_qrs" class="merii-btn merii-btn-secondary" onclick="return confirm('Are you sure you want to regenerate all QR codes? This will not affect table names.');">
                            <span class="icon">🔄</span> Regenerate All QR Codes
                        </button>
                    </div>
                </form>
            </div>

            <div class="merii-tables-grid-container">
                <h3>Your Tables (<?php echo count($business_tables); ?>)</h3>
                <?php if (!empty($business_tables)) : ?>
                    <div class="merii-tables-grid">
                        <?php foreach ($business_tables as $table) :
                            $this->render_table_card($table, $user_business->ID);
                        endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="merii-empty-state">
                        <div class="icon">🍽️</div>
                        <h4>No Tables Found</h4>
                        <p>Set the number of tables above and click "Save & Generate" to create them.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <?php
        $this->render_page_script();
        return ob_get_clean();
    }
    
    /**
     * Renders a single table card.
     */
    private function render_table_card($table, $business_id) {
        $table_id = $table->ID;
        $table_number = get_post_meta($table_id, '_merii_table_number', true);
        $table_name = get_post_meta($table_id, '_merii_table_name', true) ?: 'Table ' . $table_number;
        $qr_url = get_post_meta($table_id, '_merii_table_qr_url', true);
        
        $qr_file_path = !empty($qr_url) ? str_replace(wp_get_upload_dir()['baseurl'], wp_get_upload_dir()['basedir'], $qr_url) : '';
        $qr_exists = !empty($qr_file_path) && file_exists($qr_file_path);

        $page_url = function_exists('merii_rcm_get_table_product_page_url') ? merii_rcm_get_table_product_page_url($business_id, $table_number) : '#';
        ?>
        <div class="merii-card merii-table-card">
            <div class="merii-card-header">
                <div class="table-name-display" id="display-<?php echo esc_attr($table_id); ?>">
                    <strong title="<?php echo esc_attr($table_name); ?>"><?php echo esc_html($table_name); ?></strong>
                    <span class="table-number">#<?php echo esc_html($table_number); ?></span>
                    <button class="icon-btn edit-name-btn" title="Edit Name" onclick="toggleEditName(<?php echo esc_attr($table_id); ?>, true)">✏️</button>
                </div>
                <form method="post" class="table-name-edit" id="edit-<?php echo esc_attr($table_id); ?>" style="display:none;">
                    <?php wp_nonce_field('merii_tables_action_v3', 'merii_tables_nonce'); ?>
                    <input type="hidden" name="action" value="update_table_name">
                    <input type="hidden" name="table_id" value="<?php echo esc_attr($table_id); ?>">
                    <input type="hidden" name="business_id" value="<?php echo esc_attr($business_id); ?>">
                    <input type="text" name="table_name" class="form-input" value="<?php echo esc_attr($table_name); ?>" required>
                    <button type="submit" class="icon-btn" title="Save">✔️</button>
                    <button type="button" class="icon-btn" title="Cancel" onclick="toggleEditName(<?php echo esc_attr($table_id); ?>, false)">❌</button>
                </form>
            </div>
            <div class="merii-card-body">
                <div class="qr-code-wrapper">
                    <?php if ($qr_exists) : ?>
                        <img src="<?php echo esc_url($qr_url); ?>?t=<?php echo time(); ?>" alt="QR Code for <?php echo esc_attr($table_name); ?>">
                    <?php else : ?>
                        <div class="qr-placeholder"><span>QR Missing</span><small>Regenerate to create</small></div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="merii-card-footer table-actions">
                <form method="post" class="table-action-form">
                    <?php wp_nonce_field('merii_tables_action_v3', 'merii_tables_nonce'); ?>
                    <input type="hidden" name="table_id" value="<?php echo esc_attr($table_id); ?>">
                    <input type="hidden" name="business_id" value="<?php echo esc_attr($business_id); ?>">
                    <a href="<?php echo esc_url($page_url); ?>" target="_blank" class="merii-btn-small" title="Preview Menu"><span class="icon">👁️</span> Preview</a>
                    <?php if ($qr_exists): ?>
                    <a href="<?php echo esc_url($qr_url); ?>" download="business-<?php echo esc_attr($business_id); ?>-table-<?php echo esc_attr($table_number); ?>.png" class="merii-btn-small" title="Download QR"><span class="icon">💾</span> Download</a>
                    <?php endif; ?>
                    <button type="submit" name="action" value="regenerate_single_qr" class="merii-btn-small" title="Regenerate QR"><span class="icon">🔄</span> Regenerate</button>
                    <button type="submit" name="action" value="delete_single_table" class="merii-btn-small merii-btn-danger" title="Delete Table" onclick="return confirm('Are you sure you want to delete \'<?php echo esc_js($table_name); ?>\'? This action cannot be undone.');"><span class="icon">🗑️</span> Delete</button>
                </form>
            </div>
        </div>
        <?php
    }

    /**
     * Handles all form submissions by calling safe, non-destructive methods.
     */
    private function handle_form_submission($user_business) {
        if (!isset($_POST['merii_tables_nonce']) || !wp_verify_nonce($_POST['merii_tables_nonce'], 'merii_tables_action_v3')) {
            return;
        }

        $action = sanitize_text_field($_POST['action'] ?? '');
        $business_id = absint($_POST['business_id'] ?? 0);
        $table_id = absint($_POST['table_id'] ?? 0);

        if ($business_id !== $user_business->ID) {
            echo '<div class="merii-notice merii-notice-error">Error: Invalid business specified.</div>';
            return;
        }

        switch ($action) {
            case 'update_table_count':
                $this->handle_update_table_count_safely($business_id);
                break;
            case 'update_table_name':
                $new_name = sanitize_text_field($_POST['table_name'] ?? '');
                if ($table_id && !empty($new_name)) {
                    update_post_meta($table_id, '_merii_table_name', $new_name);
                    echo '<div class="merii-notice merii-notice-success">Table name updated.</div>';
                }
                break;
            case 'regenerate_all_qrs':
                $this->handle_regenerate_all_qrs_safely($business_id);
                break;
            case 'regenerate_single_qr':
                if ($table_id && function_exists('merii_rcm_generate_qr_code')) {
                    $table_number = get_post_meta($table_id, '_merii_table_number', true);
                    $qr_url = merii_rcm_generate_qr_code($business_id, $table_number, 345);
                    if ($qr_url) {
                        update_post_meta($table_id, '_merii_table_qr_url', $qr_url);
                        echo '<div class="merii-notice merii-notice-success">QR code has been regenerated.</div>';
                    }
                }
                break;
            case 'delete_single_table':
                if ($table_id && function_exists('merii_rcm_delete_single_table')) {
                    merii_rcm_delete_single_table($table_id); // This function is safe to use.
                    $current_count = (int) get_post_meta($business_id, '_merii_rcm_tables_number', true);
                    update_post_meta($business_id, '_merii_rcm_tables_number', max(0, $current_count - 1));
                    echo '<div class="merii-notice merii-notice-success">Table has been deleted.</div>';
                }
                break;
        }
    }

    /**
     * [SAFE WORKAROUND] Non-destructively generates or updates tables.
     */
    private function handle_update_table_count_safely($business_id) {
        $new_total_tables = absint($_POST['tables_number'] ?? 0);
        update_post_meta($business_id, '_merii_rcm_tables_number', $new_total_tables);
        update_post_meta($business_id, '_merii_rcm_tables_template', 345);

        $existing_tables_raw = $this->get_sorted_business_tables($business_id);
        $tables_by_number = [];
        foreach ($existing_tables_raw as $table_post) {
            $table_num = get_post_meta($table_post->ID, '_merii_table_number', true);
            if ($table_num) $tables_by_number[$table_num] = $table_post;
        }

        // Create missing tables
        if ($new_total_tables > 0) {
            for ($i = 1; $i <= $new_total_tables; $i++) {
                if (!isset($tables_by_number[$i])) {
                    $table_post_id = wp_insert_post([
                        'post_title'  => get_the_title($business_id) . ' - Table ' . $i,
                        'post_type'   => 'merii_table',
                        'post_status' => 'publish',
                        'post_author' => get_post_field('post_author', $business_id),
                    ]);
                    if ($table_post_id && !is_wp_error($table_post_id)) {
                        update_post_meta($table_post_id, '_merii_table_business_id', $business_id);
                        update_post_meta($table_post_id, '_merii_table_number', $i);
                        update_post_meta($table_post_id, '_merii_table_name', 'Table ' . $i);
                        if(function_exists('merii_rcm_generate_qr_code')) {
                            $qr_url = merii_rcm_generate_qr_code($business_id, $i, 345);
                            if ($qr_url) update_post_meta($table_post_id, '_merii_table_qr_url', $qr_url);
                        }
                    }
                }
            }
        }

        // Delete surplus tables
        foreach ($tables_by_number as $num => $table_post) {
            if ($num > $new_total_tables) {
                if (function_exists('merii_rcm_delete_single_table')) {
                    merii_rcm_delete_single_table($table_post->ID);
                } else {
                    wp_delete_post($table_post->ID, true);
                }
            }
        }
        echo '<div class="merii-notice merii-notice-success">Tables have been successfully updated!</div>';
    }

    /**
     * [SAFE WORKAROUND] Non-destructively regenerates all QR codes.
     */
    private function handle_regenerate_all_qrs_safely($business_id) {
        if (!function_exists('merii_rcm_generate_qr_code')) {
            echo '<div class="merii-notice merii-notice-error">Error: Core QR generating function is missing.</div>';
            return;
        }

        $tables = $this->get_sorted_business_tables($business_id);
        foreach ($tables as $table) {
            $table_number = get_post_meta($table->ID, '_merii_table_number', true);
            $qr_url = merii_rcm_generate_qr_code($business_id, $table_number, 345);
            if ($qr_url) {
                update_post_meta($table->ID, '_merii_table_qr_url', $qr_url);
            }
        }
        echo '<div class="merii-notice merii-notice-success">All QR codes have been regenerated.</div>';
    }
    
    /**
     * Retrieves and sorts tables by their table number.
     */
    private function get_sorted_business_tables($business_id) {
        $tables = get_posts([
            'post_type' => 'merii_table','posts_per_page' => -1,
            'meta_key' => '_merii_table_business_id','meta_value' => $business_id,
        ]);
        usort($tables, function($a, $b) {
            return (int)get_post_meta($a->ID, '_merii_table_number', true) <=> (int)get_post_meta($b->ID, '_merii_table_number', true);
        });
        return $tables;
    }

    /**
     * Renders the specific CSS styles for the page.
     */
    private function render_page_styles() {
        ?>
        <style>
            .merii-tables-management { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; }
            .merii-tables-header { margin-bottom: 25px; }
            .merii-tables-header h2 { font-size: 24px; color: #1e293b; margin: 0 0 5px 0; }
            .merii-tables-header p { font-size: 14px; color: #64748b; margin: 0; }
            .merii-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 8px; box-shadow: 0 1px 2px rgba(0,0,0,0.05); margin-bottom: 25px; }
            .merii-card-header { padding: 16px; border-bottom: 1px solid #e2e8f0; font-size: 16px; font-weight: 600; color: #334155; }
            .merii-card-body { padding: 16px; }
            .merii-card-footer { padding: 12px 16px; border-top: 1px solid #e2e8f0; background: #f8fafc; display: flex; gap: 10px; justify-content: flex-end; }
            .form-row { display: flex; gap: 20px; flex-wrap: wrap; }
            .form-group { flex: 1; min-width: 250px; }
            .form-group label { display: block; font-weight: 500; margin-bottom: 6px; font-size: 14px; color: #334155;}
            .form-input { width: 100%; padding: 10px; border: 1px solid #cbd5e1; border-radius: 6px; box-sizing: border-box; transition: border-color 0.2s, box-shadow 0.2s; }
            .form-input:focus { border-color: #2563eb; box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.25); outline: none; }
            .form-input[readonly] { background: #f1f5f9; cursor: not-allowed; }
            .description { font-size: 12px; color: #64748b; margin-top: 5px; }
            .merii-btn { display: inline-flex; align-items: center; gap: 8px; padding: 10px 15px; border-radius: 6px; cursor: pointer; border: 1px solid transparent; font-weight: 600; text-align: center; transition: background-color 0.2s, box-shadow 0.2s; }
            .merii-btn-primary { background-color: #2563eb; color: white; }
            .merii-btn-primary:hover { background-color: #1d4ed8; }
            .merii-btn-secondary { background-color: #fff; color: #334155; border-color: #cbd5e1; }
            .merii-btn-secondary:hover { background-color: #f8fafc; }
            .merii-tables-grid-container h3 { font-size: 20px; color: #1e293b; margin-bottom: 15px; }
            .merii-tables-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 20px; }
            .merii-table-card { display: flex; flex-direction: column; }
            .merii-table-card .merii-card-body { flex-grow: 1; }
            .table-name-display, .table-name-edit { display: flex; align-items: center; gap: 10px; }
            .table-name-display strong { flex-grow: 1; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
            .table-name-edit input { flex-grow: 1; }
            .table-number { font-size: 12px; background: #e2e8f0; color: #475569; padding: 2px 6px; border-radius: 4px; }
            .icon-btn { background: none; border: none; cursor: pointer; font-size: 16px; padding: 5px; border-radius: 50%; width: 30px; height: 30px; display:inline-flex; align-items:center; justify-content:center; }
            .icon-btn:hover { background-color: #f1f5f9; }
            .qr-code-wrapper { text-align: center; margin-bottom: 15px; }
            .qr-code-wrapper img { width: 180px; height: 180px; border: 1px solid #e2e8f0; border-radius: 6px; padding: 5px; background: white; }
            .qr-placeholder { width: 180px; height: 180px; margin: 0 auto; background: #f8fafc; color: #94a3b8; border: 2px dashed #e2e8f0; border-radius: 6px; display: flex; flex-direction: column; align-items: center; justify-content: center; }
            .qr-placeholder span { font-weight: 600; }
            .qr-placeholder small { font-size: 11px; }
            .table-actions { justify-content: center; }
            .table-action-form { display: flex; flex-wrap: wrap; gap: 8px; justify-content: center; }
            .merii-btn-small { padding: 6px 12px; font-size: 12px; text-decoration: none; border: 1px solid #cbd5e1; background: #fff; color: #334155; }
            .merii-btn-small:hover { background: #f8fafc; }
            .merii-btn-danger { background-color: #fee2e2; color: #b91c1c; border-color: #fecaca; }
            .merii-btn-danger:hover { background-color: #fca5a5; color: #7f1d1d; }
            .merii-notice { padding: 15px; border-radius: 6px; margin: 0 0 20px 0; font-weight: 500; }
            .merii-notice-success { background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }
            .merii-notice-error { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }
            .merii-empty-state { padding: 40px; background: #f8fafc; text-align: center; color: #64748b; border: 2px dashed #e2e8f0; border-radius: 8px; margin-top: 20px; }
            .merii-empty-state .icon { font-size: 48px; margin-bottom: 10px; }
        </style>
        <?php
    }

    /**
     * Renders the self-contained JavaScript for the page.
     */
    private function render_page_script() {
        ?>
        <script>
            function toggleEditName(tableId, showEdit) {
                const displayDiv = document.getElementById('display-' + tableId);
                const editForm = document.getElementById('edit-' + tableId);
                if (showEdit) {
                    displayDiv.style.display = 'none';
                    editForm.style.display = 'flex';
                    const input = editForm.querySelector('input[name="table_name"]');
                    input.focus();
                    input.select();
                } else {
                    displayDiv.style.display = 'flex';
                    editForm.style.display = 'none';
                }
            }
        </script>
        <?php
    }
}
