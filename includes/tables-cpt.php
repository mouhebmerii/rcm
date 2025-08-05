<?php
/**
 * Merii RCM - Tables Management System - With Custom Table Names
 * Added ability to change table names with inline editing
 * 
 * @package Merii_RCM
 * @version 1.5.0 - Custom Table Names Feature
 * @file includes/tables-cpt.php
 */

// If this file is called directly, abort.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Registers the 'Table' Custom Post Type
 */
function merii_rcm_register_table_cpt() {
    $labels = [
        'name'                  => _x( 'Tables', 'Post Type General Name', 'merii-rcm' ),
        'singular_name'         => _x( 'Table', 'Post Type Singular Name', 'merii-rcm' ),
        'menu_name'             => __( 'Tables', 'merii-rcm' ),
        'name_admin_bar'        => __( 'Table', 'merii-rcm' ),
        'archives'              => __( 'Table Archives', 'merii-rcm' ),
        'attributes'            => __( 'Table Attributes', 'merii-rcm' ),
        'all_items'             => __( 'All Tables', 'merii-rcm' ),
        'add_new_item'          => __( 'Add New Table', 'merii-rcm' ),
        'add_new'               => __( 'Add New', 'merii-rcm' ),
        'new_item'              => __( 'New Table', 'merii-rcm' ),
        'edit_item'             => __( 'Edit Table', 'merii-rcm' ),
        'update_item'           => __( 'Update Table', 'merii-rcm' ),
        'view_item'             => __( 'View Table', 'merii-rcm' ),
        'search_items'          => __( 'Search Tables', 'merii-rcm' ),
        'not_found'             => __( 'Not found', 'merii-rcm' ),
        'not_found_in_trash'    => __( 'Not found in Trash', 'merii-rcm' ),
    ];

    $args = [
        'label'               => __( 'Tables', 'merii-rcm' ),
        'description'         => __( 'Restaurant tables with QR codes', 'merii-rcm' ),
        'labels'              => $labels,
        'supports'            => [ 'title' ],
        'hierarchical'        => false,
        'public'              => true,
        'show_ui'             => true,
        'show_in_menu'        => false,
        'menu_position'       => 25,
        'show_in_admin_bar'   => false,
        'show_in_nav_menus'   => false,
        'can_export'          => true,
        'has_archive'         => false,
        'exclude_from_search' => true,
        'publicly_queryable'  => true,
        'capability_type'     => 'post',
        'show_in_rest'        => true,
    ];

    register_post_type( 'merii_table', $args );
}
add_action( 'init', 'merii_rcm_register_table_cpt', 0 );

/**
 * Add Tables submenu under Merii RCM menu
 */
function merii_rcm_add_tables_menu() {
    add_submenu_page(
        'edit.php?post_type=merii_rcm_restaurant',
        'Tables Management',
        'Tables QR Codes', 
        'edit_posts',
        'merii-tables-management',
        'merii_rcm_tables_management_page'
    );
}
add_action( 'admin_menu', 'merii_rcm_add_tables_menu', 25 );

/**
 * Check if user can manage specific business
 */
function merii_rcm_user_can_manage_business( $business_id ) {
    if ( current_user_can( 'manage_options' ) ) {
        return true;
    }
    
    $business = get_post( $business_id );
    if ( ! $business ) {
        return false;
    }
    
    $current_user_id = get_current_user_id();
    
    if ( $business->post_author == $current_user_id ) {
        return true;
    }
    
    $business_owner_id = get_post_meta( $business_id, '_merii_rcm_owner_id', true );
    if ( $business_owner_id == $current_user_id ) {
        return true;
    }
    
    return false;
}

/**
 * NEW: Individual Tables Management Page with Custom Names
 */
function merii_rcm_tables_management_page() {
    if ( ! current_user_can( 'edit_posts' ) ) {
        wp_die( __( 'You do not have sufficient permissions to access this page.' ) );
    }

    // Handle individual table actions including name changes
    if ( isset( $_POST['action'] ) && wp_verify_nonce( $_POST['merii_tables_nonce'], 'merii_tables_action' ) ) {
        $action = sanitize_text_field( $_POST['action'] );
        $table_id = isset( $_POST['table_id'] ) ? intval( $_POST['table_id'] ) : 0;
        $business_id = isset( $_POST['business_id'] ) ? intval( $_POST['business_id'] ) : 0;
        
        if ( $business_id && ! merii_rcm_user_can_manage_business( $business_id ) ) {
            echo '<div class="notice notice-error is-dismissible"><p>❌ You do not have permission to manage this business.</p></div>';
        } else {
            switch ( $action ) {
                case 'update_table_name':
                    $new_name = isset( $_POST['table_name'] ) ? sanitize_text_field( $_POST['table_name'] ) : '';
                    if ( $table_id && $new_name && merii_rcm_update_table_name( $table_id, $new_name ) ) {
                        echo '<div class="notice notice-success is-dismissible"><p>✅ Table name updated successfully!</p></div>';
                    } else {
                        echo '<div class="notice notice-error is-dismissible"><p>❌ Failed to update table name.</p></div>';
                    }
                    break;
                    
                case 'regenerate_single_qr':
                    if ( $table_id && merii_rcm_regenerate_single_table_qr( $table_id ) ) {
                        echo '<div class="notice notice-success is-dismissible"><p>✅ QR code regenerated successfully!</p></div>';
                    } else {
                        echo '<div class="notice notice-error is-dismissible"><p>❌ Failed to regenerate QR code.</p></div>';
                    }
                    break;
                    
                case 'delete_single_qr':
                    if ( $table_id && merii_rcm_delete_single_qr_code( $table_id ) ) {
                        echo '<div class="notice notice-success is-dismissible"><p>✅ QR code deleted successfully!</p></div>';
                    } else {
                        echo '<div class="notice notice-error is-dismissible"><p>❌ Failed to delete QR code.</p></div>';
                    }
                    break;
                    
                case 'delete_single_table':
                    if ( $table_id && merii_rcm_delete_single_table( $table_id ) ) {
                        echo '<div class="notice notice-success is-dismissible"><p>✅ Table deleted successfully!</p></div>';
                    } else {
                        echo '<div class="notice notice-error is-dismissible"><p>❌ Failed to delete table.</p></div>';
                    }
                    break;
                    
                case 'regenerate_business_qr':
                    if ( $business_id && merii_rcm_regenerate_business_qr_codes( $business_id ) ) {
                        echo '<div class="notice notice-success is-dismissible"><p>✅ All QR codes regenerated for business!</p></div>';
                    } else {
                        echo '<div class="notice notice-error is-dismissible"><p>❌ Failed to regenerate business QR codes.</p></div>';
                    }
                    break;
                    
                case 'delete_all_business_tables':
                    if ( $business_id && merii_rcm_delete_all_business_tables( $business_id ) ) {
                        echo '<div class="notice notice-success is-dismissible"><p>✅ All tables deleted for business!</p></div>';
                    } else {
                        echo '<div class="notice notice-error is-dismissible"><p>❌ Failed to delete business tables.</p></div>';
                    }
                    break;
            }
        }
    }

    // Get all accessible businesses and their tables
    $accessible_business_ids = merii_rcm_get_accessible_business_ids();
    
    if ( empty( $accessible_business_ids ) ) {
        echo '<div class="wrap"><h1>🪑 All Tables Management</h1>';
        echo '<div class="notice notice-error"><p>No businesses found. Please create a business first.</p></div>';
        echo '</div>';
        return;
    }

    // Get all tables from accessible businesses, grouped by business
    $businesses_with_tables = [];
    
    foreach ( $accessible_business_ids as $business_id ) {
        $business = get_post( $business_id );
        if ( ! $business ) continue;
        
        $business_tables = merii_rcm_get_business_tables( $business_id );
        if ( ! empty( $business_tables ) ) {
            $businesses_with_tables[] = [
                'business' => $business,
                'tables' => $business_tables,
                'can_manage' => merii_rcm_user_can_manage_business( $business_id )
            ];
        }
    }

    ?>
    <div class="wrap">
        <h1>🪑 All Tables Management - Individual Table View</h1>
        
        <!-- Overall Statistics -->
        <div class="merii-stats-bar" style="background: #f8f9fa; padding: 15px; border-radius: 8px; margin: 20px 0; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 20px;">
            <?php 
            $total_businesses = count( $businesses_with_tables );
            $total_tables = 0;
            $total_qr_codes = 0;
            
            foreach ( $businesses_with_tables as $biz_data ) {
                $total_tables += count( $biz_data['tables'] );
                foreach ( $biz_data['tables'] as $table ) {
                    $qr_url = get_post_meta( $table->ID, '_merii_table_qr_url', true );
                    if ( $qr_url && file_exists( str_replace( wp_upload_dir()['baseurl'], wp_upload_dir()['basedir'], $qr_url ) ) ) {
                        $total_qr_codes++;
                    }
                }
            }
            ?>
            
            <div style="display: flex; gap: 30px; flex-wrap: wrap;">
                <div style="text-align: center;">
                    <div style="font-size: 24px; font-weight: bold; color: #0073aa;"><?php echo $total_businesses; ?></div>
                    <div style="font-size: 12px; color: #666;">Businesses</div>
                </div>
                <div style="text-align: center;">
                    <div style="font-size: 24px; font-weight: bold; color: #0073aa;"><?php echo $total_tables; ?></div>
                    <div style="font-size: 12px; color: #666;">Total Tables</div>
                </div>
                <div style="text-align: center;">
                    <div style="font-size: 24px; font-weight: bold; color: #00a32a;"><?php echo $total_qr_codes; ?></div>
                    <div style="font-size: 12px; color: #666;">QR Codes</div>
                </div>
                <div style="text-align: center;">
                    <div style="font-size: 24px; font-weight: bold; color: <?php echo $total_tables > 0 ? '#856404' : '#999'; ?>">
                        <?php echo $total_tables > 0 ? round(($total_qr_codes / $total_tables) * 100) : 0; ?>%
                    </div>
                    <div style="font-size: 12px; color: #666;">QR Coverage</div>
                </div>
            </div>
            
            <div>
                <a href="<?php echo admin_url( 'edit.php?post_type=merii_rcm_restaurant' ); ?>" class="button button-secondary">
                    🏢 Manage Businesses
                </a>
                <a href="<?php echo admin_url( 'post-new.php?post_type=merii_rcm_restaurant' ); ?>" class="button button-primary">
                    ➕ Add New Business
                </a>
            </div>
        </div>

        <?php if ( ! empty( $businesses_with_tables ) ) : ?>
            
            <!-- Tables by Business -->
            <?php foreach ( $businesses_with_tables as $biz_data ) : 
                $business = $biz_data['business'];
                $tables = $biz_data['tables'];
                $can_manage = $biz_data['can_manage'];
                $business_id = $business->ID;
                
                // Count QR codes for this business
                $business_qr_count = 0;
                foreach ( $tables as $table ) {
                    $qr_url = get_post_meta( $table->ID, '_merii_table_qr_url', true );
                    if ( $qr_url && file_exists( str_replace( wp_upload_dir()['baseurl'], wp_upload_dir()['basedir'], $qr_url ) ) ) {
                        $business_qr_count++;
                    }
                }
            ?>
                
                <!-- Business Header with Actions -->
                <div class="business-section" style="margin: 40px 0; background: white; border-radius: 12px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
                    
                    <!-- Business Header -->
                    <div class="business-header" style="background: linear-gradient(135deg, #0073aa 0%, #005a87 100%); color: white; padding: 20px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
                        <div>
                            <h2 style="margin: 0; color: white; font-size: 20px; display: flex; align-items: center; gap: 10px;">
                                🏢 <?php echo esc_html( $business->post_title ); ?>
                                <?php if ( ! $can_manage ) : ?>
                                    <span style="font-size: 12px; background: rgba(255,255,255,0.2); padding: 4px 8px; border-radius: 4px;">👁️ View Only</span>
                                <?php endif; ?>
                            </h2>
                            <div style="margin-top: 8px; font-size: 14px; opacity: 0.9;">
                                <?php echo count( $tables ); ?> tables • <?php echo $business_qr_count; ?> QR codes • 
                                <?php echo count( $tables ) > 0 ? round(($business_qr_count / count( $tables )) * 100) : 0; ?>% coverage
                            </div>
                        </div>
                        
                        <?php if ( $can_manage ) : ?>
                            <div class="business-actions" style="display: flex; gap: 10px; flex-wrap: wrap;">
                                <!-- Regenerate All QR Codes -->
                                <form method="POST" style="display: inline;">
                                    <?php wp_nonce_field( 'merii_tables_action', 'merii_tables_nonce' ); ?>
                                    <input type="hidden" name="action" value="regenerate_business_qr">
                                    <input type="hidden" name="business_id" value="<?php echo esc_attr( $business_id ); ?>">
                                    <button type="submit" class="button" style="background: rgba(255,255,255,0.2); color: white; border: 1px solid rgba(255,255,255,0.3);" onclick="return confirm('Regenerate all QR codes for <?php echo esc_js( $business->post_title ); ?>?');">
                                        🔄 Regenerate All QR
                                    </button>
                                </form>
                                
                                <!-- Manage Business -->
                                <a href="<?php echo get_edit_post_link( $business_id ); ?>" class="button" style="background: rgba(255,255,255,0.2); color: white; border: 1px solid rgba(255,255,255,0.3);">
                                    ⚙️ Manage Business
                                </a>
                                
                                <!-- Delete All Tables -->
                                <form method="POST" style="display: inline;">
                                    <?php wp_nonce_field( 'merii_tables_action', 'merii_tables_nonce' ); ?>
                                    <input type="hidden" name="action" value="delete_all_business_tables">
                                    <input type="hidden" name="business_id" value="<?php echo esc_attr( $business_id ); ?>">
                                    <button type="submit" class="button" style="background: rgba(220,53,69,0.2); color: white; border: 1px solid rgba(220,53,69,0.5);" onclick="return confirm('⚠️ WARNING: Delete ALL tables for <?php echo esc_js( $business->post_title ); ?>? This cannot be undone!');">
                                        🗑️ Delete All Tables
                                    </button>
                                </form>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Tables Grid -->
                    <div class="tables-grid" style="padding: 25px; display: grid; grid-template-columns: repeat(auto-fill, minmax(350px, 1fr)); gap: 20px;">
                        
                        <?php foreach ( $tables as $table ) : 
                            $table_number = get_post_meta( $table->ID, '_merii_table_number', true );
                            $table_name = get_post_meta( $table->ID, '_merii_table_name', true );
                            // If no custom name, fallback to "Table X"
                            if ( empty( $table_name ) ) {
                                $table_name = 'Table ' . $table_number;
                            }
                            $qr_url = get_post_meta( $table->ID, '_merii_table_qr_url', true );
                            $has_qr = $qr_url && file_exists( str_replace( wp_upload_dir()['baseurl'], wp_upload_dir()['basedir'], $qr_url ) );
                            $product_page_url = merii_rcm_get_table_product_page_url( $business_id, $table_number );
                        ?>
                            
                            <div class="table-card" style="background: #f8f9fa; border: 1px solid #e9ecef; border-radius: 8px; padding: 20px; transition: all 0.3s ease; position: relative;">
                                
                                <!-- Table Header with Editable Name -->
                                <div class="table-header" style="margin-bottom: 15px; padding-bottom: 15px; border-bottom: 1px solid #dee2e6;">
                                    <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 10px;">
                                        <div style="flex: 1;">
                                            <?php if ( $can_manage ) : ?>
                                                <!-- Editable Table Name -->
                                                <div class="table-name-section">
                                                    <div class="table-name-display" style="cursor: pointer; padding: 5px; border-radius: 4px; transition: background 0.2s;">
                                                        <h3 style="margin: 0; color: #333; font-size: 18px; display: flex; align-items: center; gap: 8px;">
                                                            🪑 <span class="table-name-text"><?php echo esc_html( $table_name ); ?></span>
                                                            <span style="font-size: 12px; color: #999; cursor: pointer;" title="Click to edit">✏️</span>
                                                        </h3>
                                                        <div style="font-size: 12px; color: #666; margin-top: 2px;">
                                                            #<?php echo esc_html( $table_number ); ?> • Click name to edit
                                                        </div>
                                                    </div>
                                                    
                                                    <!-- Hidden Edit Form -->
                                                    <form method="POST" class="table-name-edit-form" style="display: none;">
                                                        <?php wp_nonce_field( 'merii_tables_action', 'merii_tables_nonce' ); ?>
                                                        <input type="hidden" name="action" value="update_table_name">
                                                        <input type="hidden" name="table_id" value="<?php echo esc_attr( $table->ID ); ?>">
                                                        <input type="hidden" name="business_id" value="<?php echo esc_attr( $business_id ); ?>">
                                                        
                                                        <div style="display: flex; gap: 5px; align-items: center;">
                                                            <span style="font-size: 18px;">🪑</span>
                                                            <input type="text" 
                                                                   name="table_name" 
                                                                   value="<?php echo esc_attr( $table_name ); ?>" 
                                                                   style="flex: 1; padding: 5px 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 16px; font-weight: bold;"
                                                                   maxlength="50"
                                                                   required>
                                                        </div>
                                                        
                                                        <div style="margin-top: 8px; display: flex; gap: 5px;">
                                                            <button type="submit" class="button button-primary button-small" style="font-size: 11px;">
                                                                ✅ Save
                                                            </button>
                                                            <button type="button" class="button button-secondary button-small cancel-edit" style="font-size: 11px;">
                                                                ❌ Cancel
                                                            </button>
                                                        </div>
                                                        
                                                        <div style="font-size: 11px; color: #666; margin-top: 5px;">
                                                            Examples: "VIP Table", "Window Seat", "Booth A1", "Terrace 3"
                                                        </div>
                                                    </form>
                                                </div>
                                            <?php else : ?>
                                                <!-- Read-only Table Name -->
                                                <h3 style="margin: 0; color: #333; font-size: 18px;">
                                                    🪑 <?php echo esc_html( $table_name ); ?>
                                                </h3>
                                                <div style="font-size: 12px; color: #666; margin-top: 2px;">
                                                    #<?php echo esc_html( $table_number ); ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <div class="qr-status" style="font-size: 20px;">
                                            <?php echo $has_qr ? '✅' : '❌'; ?>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- QR Code Display -->
                                <div class="qr-display" style="text-align: center; margin: 20px 0; min-height: 200px; display: flex; align-items: center; justify-content: center; background: white; border-radius: 6px; padding: 15px;">
                                    <?php if ( $has_qr ) : ?>
                                        <div>
                                            <img src="<?php echo esc_url( $qr_url ); ?>" 
                                                 alt="QR Code <?php echo esc_attr( $table_name ); ?>" 
                                                 style="max-width: 180px; border: 1px solid #ddd; border-radius: 4px; background: white;"
                                                 onclick="window.open('<?php echo esc_url( $qr_url ); ?>', '_blank');" 
                                                 title="Click to view full size">
                                            <p style="margin: 10px 0 0 0; font-size: 12px; color: #666;">
                                                Click QR to view full size
                                            </p>
                                        </div>
                                    <?php else : ?>
                                        <div style="text-align: center; color: #999;">
                                            <div style="font-size: 48px; margin-bottom: 10px;">📱</div>
                                            <p style="margin: 0; font-size: 14px;">No QR Code</p>
                                            <p style="margin: 5px 0 0 0; font-size: 12px;">Generate or regenerate below</p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <!-- Table Info -->
                                <div class="table-info" style="background: white; padding: 10px; border-radius: 4px; margin: 15px 0; font-size: 12px; color: #666;">
                                    <p style="margin: 0 0 5px 0; word-break: break-all;">
                                        <strong>URL:</strong> 
                                        <a href="<?php echo esc_url( $product_page_url ); ?>" target="_blank" style="color: #0073aa;">
                                            <?php echo esc_html( $product_page_url ); ?>
                                        </a>
                                    </p>
                                    <p style="margin: 0;">
                                        <strong>Status:</strong> 
                                        <?php if ( $has_qr ) : ?>
                                            <span style="color: #00a32a;">✅ QR Code Generated</span>
                                        <?php else : ?>
                                            <span style="color: #d63638;">❌ QR Code Missing</span>
                                        <?php endif; ?>
                                    </p>
                                </div>
                                
                                <!-- Table Actions -->
                                <?php if ( $can_manage ) : ?>
                                    <div class="table-actions" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(120px, 1fr)); gap: 8px; margin-top: 15px;">
                                        
                                        <!-- Preview Page -->
                                        <a href="<?php echo esc_url( $product_page_url ); ?>" target="_blank" class="button button-secondary button-small" style="font-size: 11px; text-align: center;">
                                            👁️ Preview
                                        </a>
                                        
                                        <?php if ( $has_qr ) : ?>
                                            <!-- Download QR -->
                                            <a href="<?php echo esc_url( $qr_url ); ?>" download="<?php echo esc_attr( sanitize_file_name( $table_name ) ); ?>-qr.png" class="button button-primary button-small" style="font-size: 11px; text-align: center;">
                                                💾 Download
                                            </a>
                                            
                                            <!-- Print QR -->
                                            <button onclick="merii_print_qr('<?php echo esc_url( $qr_url ); ?>', '<?php echo esc_js( $business->post_title ); ?>', '<?php echo esc_js( $table_name ); ?>')" class="button button-secondary button-small" style="font-size: 11px;">
                                                🖨️ Print
                                            </button>
                                        <?php endif; ?>
                                        
                                        <!-- Regenerate QR -->
                                        <form method="POST" style="display: contents;">
                                            <?php wp_nonce_field( 'merii_tables_action', 'merii_tables_nonce' ); ?>
                                            <input type="hidden" name="action" value="regenerate_single_qr">
                                            <input type="hidden" name="table_id" value="<?php echo esc_attr( $table->ID ); ?>">
                                            <input type="hidden" name="business_id" value="<?php echo esc_attr( $business_id ); ?>">
                                            <button type="submit" class="button button-secondary button-small" style="font-size: 11px;">
                                                🔄 <?php echo $has_qr ? 'Regenerate' : 'Generate'; ?>
                                            </button>
                                        </form>
                                        
                                        <?php if ( $has_qr ) : ?>
                                            <!-- Delete QR -->
                                            <form method="POST" style="display: contents;">
                                                <?php wp_nonce_field( 'merii_tables_action', 'merii_tables_nonce' ); ?>
                                                <input type="hidden" name="action" value="delete_single_qr">
                                                <input type="hidden" name="table_id" value="<?php echo esc_attr( $table->ID ); ?>">
                                                <input type="hidden" name="business_id" value="<?php echo esc_attr( $business_id ); ?>">
                                                <button type="submit" class="button button-secondary button-small" style="font-size: 11px; color: #ff8800;" onclick="return confirm('Delete QR code for <?php echo esc_js( $table_name ); ?>?');">
                                                    🗑️ Delete QR</button>
                                            </form>
                                        <?php endif; ?>
                                        
                                        <!-- Delete Table -->
                                        <form method="POST" style="display: contents;">
                                            <?php wp_nonce_field( 'merii_tables_action', 'merii_tables_nonce' ); ?>
                                            <input type="hidden" name="action" value="delete_single_table">
                                            <input type="hidden" name="table_id" value="<?php echo esc_attr( $table->ID ); ?>">
                                            <input type="hidden" name="business_id" value="<?php echo esc_attr( $business_id ); ?>">
                                            <button type="submit" class="button button-small" style="font-size: 11px; background: #d63638; color: white; border-color: #d63638;" onclick="return confirm('⚠️ Delete <?php echo esc_js( $table_name ); ?> permanently?');">
                                                ❌ Delete Table
                                            </button>
                                        </form>
                                        
                                    </div>
                                <?php else : ?>
                                    <div class="table-actions" style="text-align: center; margin-top: 15px; padding: 10px; background: #fff3cd; border-radius: 4px;">
                                        <span style="font-size: 12px; color: #856404;">👁️ View Only - No Edit Permissions</span>
                                    </div>
                                <?php endif; ?>
                                
                            </div>
                            
                        <?php endforeach; ?>
                        
                    </div>
                </div>
                
            <?php endforeach; ?>
            
        <?php else : ?>
            
            <!-- No Tables Message -->
            <div class="no-tables" style="text-align: center; padding: 60px 20px; background: white; border-radius: 12px; margin: 30px 0; border: 1px solid #ddd;">
                <div style="font-size: 64px; margin-bottom: 20px;">📋</div>
                <h3 style="color: #666; margin-bottom: 15px;">No Tables Found</h3>
                <p style="color: #999; margin-bottom: 30px;">
                    No businesses have generated tables yet. Create businesses and configure their table settings to start managing tables.
                </p>
                <a href="<?php echo admin_url( 'post-new.php?post_type=merii_rcm_restaurant' ); ?>" class="button button-primary button-large">
                    🏢 Create First Business
                </a>
            </div>
            
        <?php endif; ?>

        <!-- Instructions -->
        <div class="merii-instructions" style="background: #e7f3ff; padding: 25px; border-radius: 8px; margin: 30px 0; border-left: 4px solid #0073aa;">
            <h3 style="margin-top: 0;">📋 Individual Tables Management Guide</h3>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px;">
                <div>
                    <h4 style="color: #0073aa; margin: 0 0 10px 0;">🏷️ Table Names</h4>
                    <ul style="margin: 0; padding-left: 20px; font-size: 14px;">
                        <li><strong>✏️ Click to Edit:</strong> Click on any table name to change it</li>
                        <li><strong>💡 Examples:</strong> "VIP Table", "Window Seat", "Booth A1"</li>
                        <li><strong>📱 QR Downloads:</strong> Use custom name in filename</li>
                        <li><strong>🖨️ Print Labels:</strong> Custom names show on printed QR</li>
                        <li><strong>🔢 Table Numbers:</strong> Keep original numbering for system</li>
                    </ul>
                </div>
                
                <div>
                    <h4 style="color: #0073aa; margin: 0 0 10px 0;">🪑 Per-Table Actions</h4>
                    <ul style="margin: 0; padding-left: 20px; font-size: 14px;">
                        <li><strong>👁️ Preview:</strong> See customer view of table menu</li>
                        <li><strong>💾 Download:</strong> Get QR code PNG with custom name</li>
                        <li><strong>🖨️ Print:</strong> Direct print QR with custom table name</li>
                        <li><strong>🔄 Regenerate:</strong> Create fresh QR code</li>
                        <li><strong>🗑️ Delete QR:</strong> Remove QR but keep table</li>
                        <li><strong>❌ Delete Table:</strong> Remove table completely</li>
                    </ul>
                </div>
                
                <div>
                    <h4 style="color: #0073aa; margin: 0 0 10px 0;">🏢 Per-Business Actions</h4>
                    <ul style="margin: 0; padding-left: 20px; font-size: 14px;">
                        <li><strong>🔄 Regenerate All QR:</strong> Refresh all QR codes</li>
                        <li><strong>⚙️ Manage Business:</strong> Edit business settings</li>
                        <li><strong>🗑️ Delete All Tables:</strong> Remove all tables</li>
                        <li>Business header shows total coverage statistics</li>
                    </ul>
                </div>
                
                <div>
                    <h4 style="color: #0073aa; margin: 0 0 10px 0;">🔍 Visual Indicators</h4>
                    <ul style="margin: 0; padding-left: 20px; font-size: 14px;">
                        <li><strong>✅ Green Check:</strong> QR code exists and file is valid</li>
                        <li><strong>❌ Red X:</strong> No QR code or file missing</li>
                        <li><strong>✏️ Edit Icon:</strong> Click table name to edit</li>
                        <li><strong>👁️ View Only:</strong> No management permissions</li>
                        <li><strong>Click QR:</strong> View full-size QR code image</li>
                    </ul>
                </div>
            </div>
            
            <div style="margin-top: 25px; padding: 20px; background: rgba(0,115,170,0.1); border-radius: 6px;">
                <h4 style="margin: 0 0 15px 0; color: #0073aa; text-align: center;">💡 Table Naming Best Practices</h4>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px; font-size: 14px;">
                    <div>
                        <strong>🏷️ Descriptive Names:</strong> Use location-based names like "Window Table" or "Corner Booth"
                    </div>
                    <div>
                        <strong>🔢 Consistent System:</strong> Consider numbering schemes like "T01", "T02" or "A1", "A2"
                    </div>
                    <div>
                        <strong>🎯 Customer-Friendly:</strong> Names that help customers identify their table easily
                    </div>
                    <div>
                        <strong>📏 Keep Short:</strong> Shorter names work better on printed QR labels
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- JavaScript for Inline Table Name Editing -->
    <script>
    jQuery(document).ready(function($) {
        // Handle table name editing
        $('.table-name-display').on('click', function() {
            var $display = $(this);
            var $editForm = $display.siblings('.table-name-edit-form');
            
            // Hide display, show edit form
            $display.hide();
            $editForm.show();
            
            // Focus on input field
            $editForm.find('input[name="table_name"]').focus().select();
        });
        
        // Handle cancel edit
        $('.cancel-edit').on('click', function() {
            var $editForm = $(this).closest('.table-name-edit-form');
            var $display = $editForm.siblings('.table-name-display');
            
            // Reset form and hide
            $editForm.hide();
            $display.show();
            
            // Reset input to original value
            var originalText = $display.find('.table-name-text').text();
            $editForm.find('input[name="table_name"]').val(originalText);
        });
        
        // Handle Enter key to submit, Escape key to cancel
        $('input[name="table_name"]').on('keydown', function(e) {
            if (e.key === 'Enter') {
                $(this).closest('form').submit();
            } else if (e.key === 'Escape') {
                $(this).closest('.table-name-edit-form').find('.cancel-edit').click();
            }
        });
        
        // Prevent form submission if name is empty or too long
        $('.table-name-edit-form').on('submit', function(e) {
            var tableName = $(this).find('input[name="table_name"]').val().trim();
            
            if (tableName === '') {
                alert('❌ Table name cannot be empty');
                e.preventDefault();
                return false;
            }
            
            if (tableName.length > 50) {
                alert('❌ Table name is too long (max 50 characters)');
                e.preventDefault();
                return false;
            }
            
            // Add loading state
            var $submitBtn = $(this).find('button[type="submit"]');
            $submitBtn.prop('disabled', true).html('💾 Saving...');
        });
        
        // Add hover effect to editable table names
        $('.table-name-display').hover(
            function() {
                $(this).css('background-color', '#f0f6fc');
            },
            function() {
                $(this).css('background-color', 'transparent');
            }
        );
        
        // Auto-save indication
        if (window.location.search.includes('action=update_table_name')) {
            // Add visual feedback for name updates
            $('.table-name-display').addClass('just-updated');
            setTimeout(function() {
                $('.table-name-display').removeClass('just-updated');
            }, 2000);
        }
    });
    </script>

    <!-- Print QR Code JavaScript with Custom Names -->
    <script>
    function merii_print_qr(qr_url, business_name, table_name) {
        // Create a new window for printing
        var printWindow = window.open('', '_blank', 'width=600,height=800');
        
        var printContent = `
            <!DOCTYPE html>
            <html>
            <head>
                <title>QR Code - ${business_name} - ${table_name}</title>
                <style>
                    body {
                        font-family: Arial, sans-serif;
                        text-align: center;
                        padding: 40px;
                        margin: 0;
                    }
                    .qr-container {
                        max-width: 400px;
                        margin: 0 auto;
                        border: 2px solid #333;
                        border-radius: 10px;
                        padding: 30px;
                        background: white;
                    }
                    .business-name {
                        font-size: 24px;
                        font-weight: bold;
                        margin-bottom: 10px;
                        color: #333;
                    }
                    .table-name {
                        font-size: 32px;
                        font-weight: bold;
                        color: #0073aa;
                        margin-bottom: 20px;
                    }
                    .qr-image {
                        max-width: 250px;
                        border: 1px solid #ddd;
                        border-radius: 8px;
                        margin: 20px 0;
                    }
                    .instructions {
                        font-size: 16px;
                        color: #666;
                        margin-top: 20px;
                        line-height: 1.4;
                    }
                    .footer {
                        font-size: 12px;
                        color: #999;
                        margin-top: 30px;
                        border-top: 1px solid #eee;
                        padding-top: 15px;
                    }
                    @media print {
                        body { padding: 20px; }
                        .qr-container { border: 2px solid #000; }
                    }
                </style>
            </head>
            <body>
                <div class="qr-container">
                    <div class="business-name">${business_name}</div>
                    <div class="table-name">🪑 ${table_name}</div>
                    <img src="${qr_url}" alt="QR Code" class="qr-image" />
                    <div class="instructions">
                        📱 Scan this QR code with your phone camera<br>
                        to view our digital menu
                    </div>
                    <div class="footer">
                        Generated by Merii RCM System<br>
                        ${new Date().toLocaleDateString()}
                    </div>
                </div>
                <script>
                    window.onload = function() {
                        setTimeout(function() {
                            window.print();
                            window.close();
                        }, 1000);
                    };
                </script>
            </body>
            </html>
        `;
        
        printWindow.document.write(printContent);
        printWindow.document.close();
    }
    </script>

    <style>
    .table-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0,0,0,0.15) !important;
        border-color: #0073aa !important;
    }
    
    .table-card img {
        cursor: pointer;
        transition: transform 0.2s ease;
    }
    
    .table-card img:hover {
        transform: scale(1.05);
    }
    
    .table-actions .button {
        transition: all 0.2s ease;
    }
    
    .table-actions .button:hover {
        transform: translateY(-1px);
    }
    
    .business-header {
        background: linear-gradient(135deg, #0073aa 0%, #005a87 100%);
    }
    
    .qr-display {
        transition: background-color 0.2s ease;
    }
    
    .table-card:hover .qr-display {
        background-color: #f8f9ff !important;
    }
    
    /* Table name editing styles */
    .table-name-display {
        transition: all 0.2s ease;
        border-radius: 4px;
    }
    
    .table-name-display:hover {
        background-color: #f0f6fc !important;
        cursor: pointer;
    }
    
    .table-name-edit-form input[name="table_name"] {
        transition: border-color 0.2s ease;
    }
    
    .table-name-edit-form input[name="table_name"]:focus {
        border-color: #0073aa;
        box-shadow: 0 0 5px rgba(0,115,170,0.3);
        outline: none;
    }
    
    .just-updated {
        background-color: #d1edcc !important;
        animation: highlight-fade 2s ease-out;
    }
    
    @keyframes highlight-fade {
        0% { background-color: #d1edcc; }
        100% { background-color: transparent; }
    }
    
    /* Enhanced mobile responsiveness */
    @media (max-width: 768px) {
        .business-header {
            flex-direction: column !important;
            align-items: stretch !important;
            text-align: center;
        }
        
        .business-actions {
            justify-content: center !important;
            width: 100%;
        }
        
        .business-actions form {
            flex: 1;
        }
        
        .business-actions .button {
            width: 100% !important;
            margin: 2px 0;
        }
        
        .tables-grid {
            grid-template-columns: 1fr !important;
            padding: 15px !important;
        }
        
        .table-actions {
            grid-template-columns: repeat(2, 1fr) !important;
        }
        
        .merii-stats-bar {
            flex-direction: column !important;
            text-align: center;
        }
        
        .merii-stats-bar > div:first-child {
            order: 2;
        }
        
        .merii-stats-bar > div:last-child {
            order: 1;
            margin-bottom: 15px;
        }
        
        .table-name-edit-form {
            padding: 10px;
            background: #f8f9fa;
            border-radius: 6px;
        }
    }
    
    @media (max-width: 480px) {
        .table-actions {
            grid-template-columns: 1fr !important;
        }
        
        .table-actions .button {
            width: 100% !important;
        }
        
        .qr-display {
            min-height: 150px !important;
        }
        
        .qr-display img {
            max-width: 120px !important;
        }
        
        .business-header h2 {
            font-size: 18px !important;
        }
        
        .table-name-display h3 {
            font-size: 16px !important;
        }
        
        .table-name-edit-form input[name="table_name"] {
            font-size: 14px !important;
        }
    }
    
    /* Print styles */
    @media print {
        .table-card {
            break-inside: avoid;
            page-break-inside: avoid;
        }
        
        .business-actions,
        .table-actions,
        .merii-stats-bar,
        .table-name-edit-form {
            display: none !important;
        }
        
        .qr-display img {
            max-width: 150px !important;
        }
    }
    </style>
    <?php
}

/**
 * NEW: Update table name function
 */
function merii_rcm_update_table_name( $table_id, $new_name ) {
    $table = get_post( $table_id );
    if ( ! $table || $table->post_type !== 'merii_table' ) {
        return false;
    }
    
    $business_id = get_post_meta( $table_id, '_merii_table_business_id', true );
    
    if ( ! merii_rcm_user_can_manage_business( $business_id ) ) {
        return false;
    }
    
    // Sanitize the name
    $new_name = sanitize_text_field( trim( $new_name ) );
    
    if ( empty( $new_name ) || strlen( $new_name ) > 50 ) {
        return false;
    }
    
    // Update the table name
    update_post_meta( $table_id, '_merii_table_name', $new_name );
    
    // Also update the post title for admin consistency
    wp_update_post([
        'ID' => $table_id,
        'post_title' => $new_name . ' - Business ' . $business_id
    ]);
    
    return true;
}

/**
 * Get accessible business IDs for current user
 */
function merii_rcm_get_accessible_business_ids() {
    if ( current_user_can( 'manage_options' ) ) {
        return get_posts([
            'post_type' => 'merii_rcm_restaurant',
            'posts_per_page' => -1,
            'post_status' => 'publish',
            'fields' => 'ids'
        ]);
    } else {
        $current_user_id = get_current_user_id();
        
        $authored_businesses = get_posts([
            'post_type' => 'merii_rcm_restaurant',
            'author' => $current_user_id,
            'posts_per_page' => -1,
            'post_status' => 'publish',
            'fields' => 'ids'
        ]);
        
        $owned_businesses = get_posts([
            'post_type' => 'merii_rcm_restaurant',
            'meta_query' => [
                [
                    'key' => '_merii_rcm_owner_id',
                    'value' => $current_user_id,
                    'compare' => '='
                ]
            ],
            'posts_per_page' => -1,
            'post_status' => 'publish',
            'fields' => 'ids'
        ]);
        
        return array_unique( array_merge( $authored_businesses, $owned_businesses ) );
    }
}

/**
 * Get business tables
 */
function merii_rcm_get_business_tables( $business_id ) {
    return get_posts([
        'post_type' => 'merii_table',
        'meta_query' => [
            [
                'key' => '_merii_table_business_id',
                'value' => $business_id,
                'compare' => '='
            ]
        ],
        'posts_per_page' => -1,
        'orderby' => 'meta_value_num',
        'meta_key' => '_merii_table_number',
        'order' => 'ASC'
    ]);
}

/**
 * Regenerate QR code for single table
 */
function merii_rcm_regenerate_single_table_qr( $table_id ) {
    $table = get_post( $table_id );
    if ( ! $table || $table->post_type !== 'merii_table' ) {
        return false;
    }
    
    $business_id = get_post_meta( $table_id, '_merii_table_business_id', true );
    $table_number = get_post_meta( $table_id, '_merii_table_number', true );
    
    if ( ! merii_rcm_user_can_manage_business( $business_id ) ) {
        return false;
    }
    
    $product_page_url = merii_rcm_get_table_product_page_url( $business_id, $table_number );
    $qr_code_url = merii_rcm_generate_qr_code( $product_page_url, "table-{$business_id}-{$table_number}", true );
    
    if ( $qr_code_url ) {
        update_post_meta( $table_id, '_merii_table_qr_url', $qr_code_url );
        return true;
    }
    
    return false;
}

/**
 * Delete single table completely
 */
function merii_rcm_delete_single_table( $table_id ) {
    $table = get_post( $table_id );
    if ( ! $table || $table->post_type !== 'merii_table' ) {
        return false;
    }
    
    $business_id = get_post_meta( $table_id, '_merii_table_business_id', true );
    
    if ( ! merii_rcm_user_can_manage_business( $business_id ) ) {
        return false;
    }
    
    // Delete QR code file first
    $qr_url = get_post_meta( $table_id, '_merii_table_qr_url', true );
    if ( $qr_url ) {
        $upload_dir = wp_upload_dir();
        $qr_file_path = str_replace( $upload_dir['baseurl'], $upload_dir['basedir'], $qr_url );
        if ( file_exists( $qr_file_path ) ) {
            wp_delete_file( $qr_file_path );
        }
    }
    
    // Delete the table post
    return wp_delete_post( $table_id, true ) !== false;
}

/**
 * Regenerate QR codes for all tables in a business
 */
function merii_rcm_regenerate_business_qr_codes( $business_id ) {
    if ( ! merii_rcm_user_can_manage_business( $business_id ) ) {
        return false;
    }
    
    $tables = merii_rcm_get_business_tables( $business_id );
    
    if ( empty( $tables ) ) {
        return false;
    }
    
    $success_count = 0;
    
    foreach ( $tables as $table ) {
        if ( merii_rcm_regenerate_single_table_qr( $table->ID ) ) {
            $success_count++;
        }
    }
    
    return $success_count > 0;
}

/**
 * Delete QR codes for business tables (keeps tables, removes QR files)
 */
function merii_rcm_delete_business_qr_codes( $business_id ) {
    if ( ! merii_rcm_user_can_manage_business( $business_id ) ) {
        return false;
    }
    
    $tables = merii_rcm_get_business_tables( $business_id );
    
    if ( empty( $tables ) ) {
        return false;
    }
    
    $success_count = 0;
    
    foreach ( $tables as $table ) {
        if ( merii_rcm_delete_single_qr_code( $table->ID ) ) {
            $success_count++;
        }
    }
    
    return $success_count > 0;
}

/**
 * Delete all tables and QR codes for a business
 */
function merii_rcm_delete_all_business_tables( $business_id ) {
    if ( ! merii_rcm_user_can_manage_business( $business_id ) ) {
        return false;
    }
    
    $tables = merii_rcm_get_business_tables( $business_id );
    
    if ( empty( $tables ) ) {
        return true;
    }
    
    $success_count = 0;
    
    foreach ( $tables as $table ) {
        if ( merii_rcm_delete_single_table( $table->ID ) ) {
            $success_count++;
        }
    }
    
    return $success_count > 0;
}

/**
 * Delete single QR code
 */
function merii_rcm_delete_single_qr_code( $table_id ) {
    $table = get_post( $table_id );
    if ( ! $table || $table->post_type !== 'merii_table' ) {
        return false;
    }
    
    $business_id = get_post_meta( $table_id, '_merii_table_business_id', true );
    
    if ( ! merii_rcm_user_can_manage_business( $business_id ) ) {
        return false;
    }
    
    $qr_url = get_post_meta( $table_id, '_merii_table_qr_url', true );
    
    if ( $qr_url ) {
        $upload_dir = wp_upload_dir();
        $qr_file_path = str_replace( $upload_dir['baseurl'], $upload_dir['basedir'], $qr_url );
        
        if ( file_exists( $qr_file_path ) ) {
            wp_delete_file( $qr_file_path );
        }
        
        delete_post_meta( $table_id, '_merii_table_qr_url' );
        return true;
    }
    
    return false;
}

/**
 * Get table product page URL
 */
function merii_rcm_get_table_product_page_url( $business_id, $table_number ) {
    return add_query_arg([
        'business' => $business_id,
        'table' => $table_number
    ], home_url( '/table-menu/' ));
}

/**
 * Generate QR code using QR Server API
 */
function merii_rcm_generate_qr_code( $url, $filename, $force_regenerate = false ) {
    $upload_dir = wp_upload_dir();
    $qr_dir = $upload_dir['basedir'] . '/merii-qr-codes/';
    $qr_url_dir = $upload_dir['baseurl'] . '/merii-qr-codes/';
    
    if ( ! file_exists( $qr_dir ) ) {
        wp_mkdir_p( $qr_dir );
        
        $htaccess_content = "Options -Indexes\n<Files *.png>\n    Order allow,deny\n    Allow from all\n</Files>";
        file_put_contents( $qr_dir . '.htaccess', $htaccess_content );
    }

    $qr_file_path = $qr_dir . $filename . '.png';
    $qr_file_url = $qr_url_dir . $filename . '.png';

    if ( ! $force_regenerate && file_exists( $qr_file_path ) ) {
        return $qr_file_url;
    }

    $qr_api_url = 'https://api.qrserver.com/v1/create-qr-code/?' . http_build_query([
        'size' => '300x300',
        'data' => $url,
        'format' => 'png',
        'margin' => '10',
        'qzone' => '1',
        'color' => '000000',
        'bgcolor' => 'ffffff'
    ]);
    
    $response = wp_remote_get( $qr_api_url, array(
        'timeout' => 30,
        'headers' => array(
            'User-Agent' => 'Merii-RCM-Plugin/1.0 WordPress/' . get_bloginfo( 'version' )
        ),
        'sslverify' => true,
        'redirection' => 3
    ));
    
    if ( is_wp_error( $response ) ) {
        error_log( 'Merii RCM QR Code Error: ' . $response->get_error_message() );
        return false;
    }

    $response_code = wp_remote_retrieve_response_code( $response );
    if ( $response_code !== 200 ) {
        error_log( 'Merii RCM QR Code Error: HTTP ' . $response_code );
        return false;
    }

    $image_content = wp_remote_retrieve_body( $response );
    
    if ( empty( $image_content ) ) {
        error_log( 'Merii RCM QR Code Error: Empty response body' );
        return false;
    }
    
    if ( substr( $image_content, 0, 8 ) !== "\x89PNG\x0D\x0A\x1A\x0A" ) {
        error_log( 'Merii RCM QR Code Error: Invalid PNG data' );
        return false;
    }
    
    if ( file_put_contents( $qr_file_path, $image_content ) ) {
        if ( file_exists( $qr_file_path ) && filesize( $qr_file_path ) > 0 ) {
            return $qr_file_url;
        }
    }

    error_log( 'Merii RCM QR Code Error: Failed to write file to ' . $qr_file_path );
    return false;
}

/**
 * UPDATED: Generate tables and QR codes for a business with custom names
 */
function merii_rcm_generate_business_tables( $business_id, $tables_number, $template_id ) {
    if ( ! $tables_number || ! $template_id || $tables_number <= 0 ) {
        return false;
    }

    if ( $tables_number > 100 ) {
        return false;
    }

    $existing_tables = merii_rcm_get_business_tables( $business_id );
    foreach ( $existing_tables as $table ) {
        wp_delete_post( $table->ID, true );
    }

    $success_count = 0;

    for ( $i = 1; $i <= $tables_number; $i++ ) {
        $default_table_name = 'Table ' . $i;
        
        $table_id = wp_insert_post([
            'post_title' => $default_table_name . ' - Business ' . $business_id,
            'post_type' => 'merii_table',
            'post_status' => 'publish',
            'post_author' => get_current_user_id(),
            'post_content' => $default_table_name . ' for business ID ' . $business_id
        ]);

        if ( $table_id && ! is_wp_error( $table_id ) ) {
            // Save table meta
            update_post_meta( $table_id, '_merii_table_business_id', $business_id );
            update_post_meta( $table_id, '_merii_table_number', $i );
            update_post_meta( $table_id, '_merii_table_name', $default_table_name ); // Default name
            
            $product_page_url = merii_rcm_get_table_product_page_url( $business_id, $i );
            $qr_code_url = merii_rcm_generate_qr_code( $product_page_url, "table-{$business_id}-{$i}" );
            
            if ( $qr_code_url ) {
                update_post_meta( $table_id, '_merii_table_qr_url', $qr_code_url );
                $success_count++;
            }
        }
    }

    return $success_count > 0;
}

/**
 * Hook into business save to generate tables and QR codes
 */
function merii_rcm_handle_business_tables_on_save( $post_id, $post, $update ) {
    if ( $post->post_type !== 'merii_rcm_restaurant' ) {
        return;
    }

    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
        return;
    }

    if ( wp_is_post_revision( $post_id ) ) {
        return;
    }

    if ( ! $update ) {
        return;
    }

    $tables_number = get_post_meta( $post_id, '_merii_rcm_tables_number', true );
    $template_id = get_post_meta( $post_id, '_merii_rcm_tables_template', true );

    if ( $tables_number && $template_id && $tables_number > 0 ) {
        $result = merii_rcm_generate_business_tables( $post_id, intval( $tables_number ), $template_id );
        
        if ( $result ) {
            set_transient( 'merii_tables_generated_' . $post_id, true, 60 );
        }
    }
}
add_action( 'wp_after_insert_post', 'merii_rcm_handle_business_tables_on_save', 10, 3 );

/**
 * Show admin notices
 */
function merii_rcm_show_tables_generated_notice() {
    if ( isset( $_GET['post'] ) && get_transient( 'merii_tables_generated_' . $_GET['post'] ) ) {
        delete_transient( 'merii_tables_generated_' . $_GET['post'] );
        ?>
        <div class="notice notice-success is-dismissible">
            <p><strong>✅ Tables & QR Codes Generated Successfully!</strong> 
            <a href="<?php echo admin_url( 'edit.php?post_type=merii_rcm_restaurant&page=merii-tables-management' ); ?>">View Tables Management</a>
            </p>
        </div>
        <?php
    }
}
add_action( 'admin_notices', 'merii_rcm_show_tables_generated_notice' );

/**
 * Clean up tables when business is deleted
 */
function merii_rcm_cleanup_business_tables( $post_id ) {
    $post = get_post( $post_id );
    if ( $post && $post->post_type === 'merii_rcm_restaurant' ) {
        $tables = merii_rcm_get_business_tables( $post_id );
        foreach ( $tables as $table ) {
            $qr_url = get_post_meta( $table->ID, '_merii_table_qr_url', true );
            if ( $qr_url ) {
                $qr_file_path = str_replace( wp_upload_dir()['baseurl'], wp_upload_dir()['basedir'], $qr_url );
                if ( file_exists( $qr_file_path ) ) {
                    wp_delete_file( $qr_file_path );
                }
            }
            
            wp_delete_post( $table->ID, true );
        }
    }
}
add_action( 'before_delete_post', 'merii_rcm_cleanup_business_tables' );

/**
 * UPDATED: Add admin columns for tables with custom names
 */
function merii_rcm_add_table_columns( $columns ) {
    $new_columns = [];
    foreach ( $columns as $key => $title ) {
        $new_columns[$key] = $title;
        if ( $key === 'title' ) {
            $new_columns['business'] = __( 'Business', 'merii-rcm' );
            $new_columns['table_name'] = __( 'Table Name', 'merii-rcm' );
            $new_columns['table_number'] = __( 'Table #', 'merii-rcm' );
            $new_columns['qr_status'] = __( 'QR Code', 'merii-rcm' );
            $new_columns['page_url'] = __( 'Page URL', 'merii-rcm' );
        }
    }
    return $new_columns;
}
add_filter( 'manage_merii_table_posts_columns', 'merii_rcm_add_table_columns' );

/**
 * UPDATED: Populate custom columns with data including custom names
 */
function merii_rcm_render_table_columns( $column, $post_id ) {
    switch ( $column ) {
        case 'business':
            $business_id = get_post_meta( $post_id, '_merii_table_business_id', true );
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
            
        case 'table_name':
            $table_name = get_post_meta( $post_id, '_merii_table_name', true );
            $table_number = get_post_meta( $post_id, '_merii_table_number', true );
            
            if ( empty( $table_name ) ) {
                $table_name = 'Table ' . $table_number;
            }
            
            echo '<strong style="font-size: 14px; color: #0073aa;">' . esc_html( $table_name ) . '</strong>';
            break;
            
        case 'table_number':
            $table_number = get_post_meta( $post_id, '_merii_table_number', true );
            echo $table_number ? '<strong style="font-size: 16px; color: #666;">#' . esc_html( $table_number ) . '</strong>' : '—';
            break;
            
        case 'qr_status':
            $qr_url = get_post_meta( $post_id, '_merii_table_qr_url', true );
            if ( $qr_url ) {
                $qr_file_path = str_replace( wp_upload_dir()['baseurl'], wp_upload_dir()['basedir'], $qr_url );
                if ( file_exists( $qr_file_path ) ) {
                    echo '<span style="color: #00a32a;">✅ Generated</span><br>';
                    echo '<a href="' . esc_url( $qr_url ) . '" target="_blank" style="font-size: 11px;">View QR</a>';
                } else {
                    echo '<span style="color: #d63638;">❌ File Missing</span>';
                }
            } else {
                echo '<span style="color: #999;">⚠️ Not Generated</span>';
            }
            break;
            
        case 'page_url':
            $business_id = get_post_meta( $post_id, '_merii_table_business_id', true );
            $table_number = get_post_meta( $post_id, '_merii_table_number', true );
            if ( $business_id && $table_number ) {
                $page_url = merii_rcm_get_table_product_page_url( $business_id, $table_number );
                echo '<a href="' . esc_url( $page_url ) . '" target="_blank" style="font-size: 11px; word-break: break-all;">';
                echo esc_html( $page_url );
                echo '</a>';
            } else {
                echo '—';
            }
            break;
    }
}
add_action( 'manage_merii_table_posts_custom_column', 'merii_rcm_render_table_columns', 10, 2 );

/**
 * UPDATED: Add table admin styles with custom name support
 */
function merii_rcm_table_admin_styles() {
    $screen = get_current_screen();
    if ( $screen && $screen->post_type === 'merii_table' ) {
        ?>
        <style>
            .post-type-merii_table .wrap h1::before {
                content: "🪑";
                margin-right: 10px;
            }
            
            .fixed .column-business { width: 180px; }
            .fixed .column-table_name { width: 150px; }
            .fixed .column-table_number { width: 70px; text-align: center; }
            .fixed .column-qr_status { width: 120px; }
            .fixed .column-page_url { width: 280px; }
        </style>
        <?php
    }
    
    // Add styles for tables management page
    if ( $screen && $screen->id === 'merii_rcm_restaurant_page_merii-tables-management' ) {
        ?>
        <style>
        .merii-table-name-editor {
            background: #f9f9f9;
            border: 1px solid #ddd;
            border-radius: 4px;
            padding: 8px;
            margin: 5px 0;
        }
        
        .merii-table-name-editor input {
            width: 100%;
            padding: 4px 8px;
            border: 1px solid #ccc;
            border-radius: 3px;
            font-size: 14px;
        }
        
        .merii-table-name-editor .actions {
            margin-top: 5px;
            display: flex;
            gap: 5px;
        }
        
        .merii-table-name-editor .button {
            font-size: 11px;
            padding: 4px 8px;
            height: auto;
        }
        </style>
        <?php
    }
}
add_action( 'admin_head', 'merii_rcm_table_admin_styles' );

/**
 * Add AJAX handler for live table name updates
 */
function merii_rcm_ajax_update_table_name() {
    if ( ! wp_verify_nonce( $_POST['nonce'], 'merii_table_name_nonce' ) ) {
        wp_send_json_error( 'Security check failed' );
    }
    
    $table_id = intval( $_POST['table_id'] );
    $new_name = sanitize_text_field( $_POST['table_name'] );
    
    if ( merii_rcm_update_table_name( $table_id, $new_name ) ) {
        wp_send_json_success([
            'message' => 'Table name updated successfully',
            'new_name' => $new_name
        ]);
    } else {
        wp_send_json_error( 'Failed to update table name' );
    }
}
add_action( 'wp_ajax_merii_update_table_name', 'merii_rcm_ajax_update_table_name' );

/**
 * Add dashboard widget for tables overview with custom names
 */
function merii_rcm_tables_dashboard_widget() {
    wp_add_dashboard_widget(
        'merii_rcm_tables_overview',
        '🪑 Merii Tables Overview',
        'merii_rcm_tables_dashboard_widget_content'
    );
}
add_action( 'wp_dashboard_setup', 'merii_rcm_tables_dashboard_widget' );

/**
 * Dashboard widget content for tables overview
 */
function merii_rcm_tables_dashboard_widget_content() {
    $accessible_business_ids = merii_rcm_get_accessible_business_ids();
    
    if ( empty( $accessible_business_ids ) ) {
        echo '<p>No businesses found. <a href="' . admin_url( 'post-new.php?post_type=merii_rcm_restaurant' ) . '">Create one now</a>.</p>';
        return;
    }
    
    $total_tables = 0;
    $total_qr_codes = 0;
    $recent_tables = [];
    
    foreach ( $accessible_business_ids as $business_id ) {
        $tables = merii_rcm_get_business_tables( $business_id );
        $total_tables += count( $tables );
        
        foreach ( $tables as $table ) {
            $qr_url = get_post_meta( $table->ID, '_merii_table_qr_url', true );
            if ( $qr_url && file_exists( str_replace( wp_upload_dir()['baseurl'], wp_upload_dir()['basedir'], $qr_url ) ) ) {
                $total_qr_codes++;
            }
            
            // Collect recent tables
            if ( count( $recent_tables ) < 5 ) {
                $table_name = get_post_meta( $table->ID, '_merii_table_name', true );
                $table_number = get_post_meta( $table->ID, '_merii_table_number', true );
                
                if ( empty( $table_name ) ) {
                    $table_name = 'Table ' . $table_number;
                }
                
                $business = get_post( $business_id );
                $recent_tables[] = [
                    'name' => $table_name,
                    'business' => $business ? $business->post_title : 'Unknown',
                    'has_qr' => ! empty( $qr_url )
                ];
            }
        }
    }
    
    ?>
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(100px, 1fr)); gap: 15px; margin-bottom: 15px;">
        <div style="text-align: center; padding: 10px; background: #f0f6fc; border-radius: 4px;">
            <div style="font-size: 24px; font-weight: bold; color: #0073aa;"><?php echo $total_tables; ?></div>
            <div style="font-size: 12px; color: #666;">Total Tables</div>
        </div>
        <div style="text-align: center; padding: 10px; background: #d1edcc; border-radius: 4px;">
            <div style="font-size: 24px; font-weight: bold; color: #00a32a;"><?php echo $total_qr_codes; ?></div>
            <div style="font-size: 12px; color: #666;">QR Codes</div>
        </div>
        <div style="text-align: center; padding: 10px; background: #fff3cd; border-radius: 4px;">
            <div style="font-size: 24px; font-weight: bold; color: #856404;">
                <?php echo $total_tables > 0 ? round(($total_qr_codes / $total_tables) * 100) : 0; ?>%
            </div>
            <div style="font-size: 12px; color: #666;">Coverage</div>
        </div>
    </div>
    
    <?php if ( ! empty( $recent_tables ) ) : ?>
        <div style="margin-top: 15px;">
            <h4 style="margin: 0 0 10px 0; font-size: 14px; color: #333;">Recent Tables</h4>
            <?php foreach ( $recent_tables as $table ) : ?>
                <div style="display: flex; justify-content: space-between; align-items: center; padding: 5px 0; border-bottom: 1px solid #eee; font-size: 12px;">
                    <div>
                        <strong><?php echo esc_html( $table['name'] ); ?></strong><br>
                        <span style="color: #666;"><?php echo esc_html( $table['business'] ); ?></span>
                    </div>
                    <div style="font-size: 16px;">
                        <?php echo $table['has_qr'] ? '✅' : '❌'; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    
    <div style="text-align: center; margin-top: 15px;">
        <a href="<?php echo admin_url( 'edit.php?post_type=merii_rcm_restaurant&page=merii-tables-management' ); ?>" class="button button-primary">
            Manage All Tables
        </a>
    </div>
    <?php
}

/**
 * Add help documentation for custom table names
 */
function merii_rcm_add_table_names_help() {
    $screen = get_current_screen();
    
    if ( $screen && $screen->id === 'merii_rcm_restaurant_page_merii-tables-management' ) {
        $screen->add_help_tab([
            'id' => 'merii_table_names_help',
            'title' => 'Custom Table Names',
            'content' => '
                <h3>Using Custom Table Names</h3>
                <p><strong>✏️ How to Edit Names:</strong></p>
                <ul>
                    <li>Click on any table name to edit it inline</li>
                    <li>Press Enter to save or Escape to cancel</li>
                    <li>Names can be up to 50 characters long</li>
                </ul>
                <p><strong>💡 Naming Examples:</strong></p>
                <ul>
                    <li><strong>Location-based:</strong> "Window Table", "Patio Corner", "Bar Stool 3"</li>
                    <li><strong>Zone-based:</strong> "VIP Area 1", "Main Floor A", "Terrace Table"</li>
                    <li><strong>Special names:</strong> "Couples Booth", "Family Table", "Business Corner"</li>
                    <li><strong>Systematic:</strong> "T01", "T02", "A1", "B2"</li>
                </ul>
                <p><strong>📱 Benefits:</strong></p>
                <ul>
                    <li>Custom names appear on printed QR codes</li>
                    <li>Download files use custom names</li>
                    <li>Easier for staff to identify tables</li>
                    <li>Better customer experience</li>
                </ul>
            '
        ]);
    }
}
add_action( 'load-merii_rcm_restaurant_page_merii-tables-management', 'merii_rcm_add_table_names_help' );

/**
 * Add shortcode to display table information
 */
function merii_rcm_table_info_shortcode( $atts ) {
    $atts = shortcode_atts([
        'business_id' => 0,
        'table_number' => 0,
        'show' => 'name' // name, qr, url
    ], $atts );
    
    if ( ! $atts['business_id'] || ! $atts['table_number'] ) {
        return '';
    }
    
    $tables = merii_rcm_get_business_tables( $atts['business_id'] );
    
    foreach ( $tables as $table ) {
        $table_number = get_post_meta( $table->ID, '_merii_table_number', true );
        
        if ( $table_number == $atts['table_number'] ) {
            switch ( $atts['show'] ) {
                case 'name':
                    $table_name = get_post_meta( $table->ID, '_merii_table_name', true );
                    return $table_name ? esc_html( $table_name ) : 'Table ' . $table_number;
                    
                case 'qr':
                    $qr_url = get_post_meta( $table->ID, '_merii_table_qr_url', true );
                    return $qr_url ? '<img src="' . esc_url( $qr_url ) . '" alt="QR Code" style="max-width: 200px;">' : '';
                    
                case 'url':
                    return esc_url( merii_rcm_get_table_product_page_url( $atts['business_id'], $table_number ) );
            }
        }
    }
    
    return '';
}
add_shortcode( 'merii_table_info', 'merii_rcm_table_info_shortcode' );

/**
 * Add REST API endpoint for table names
 */
function merii_rcm_register_table_api_routes() {
    register_rest_route( 'merii/v1', '/tables/(?P<id>\d+)/name', [
        'methods' => 'PUT',
        'callback' => 'merii_rcm_update_table_name_api',
        'permission_callback' => function( $request ) {
            $table_id = $request->get_param( 'id' );
            $business_id = get_post_meta( $table_id, '_merii_table_business_id', true );
            return merii_rcm_user_can_manage_business( $business_id );
        },
        'args' => [
            'id' => [
                'validate_callback' => function( $param ) {
                    return is_numeric( $param );
                }
            ],
            'name' => [
                'required' => true,
                'validate_callback' => function( $param ) {
                    return is_string( $param ) && strlen( trim( $param ) ) > 0 && strlen( trim( $param ) ) <= 50;
                }
            ]
        ]
    ]);
}
add_action( 'rest_api_init', 'merii_rcm_register_table_api_routes' );

/**
 * API callback for updating table names
 */
function merii_rcm_update_table_name_api( $request ) {
    $table_id = $request->get_param( 'id' );
    $new_name = sanitize_text_field( $request->get_param( 'name' ) );
    
    if ( merii_rcm_update_table_name( $table_id, $new_name ) ) {
        return new WP_REST_Response([
            'success' => true,
            'message' => 'Table name updated successfully',
            'table_id' => $table_id,
            'new_name' => $new_name
        ], 200 );
    } else {
        return new WP_Error( 'update_failed', 'Failed to update table name', [ 'status' => 500 ] );
    }
}

// End of Custom Table Names Management System
// This completes the updated system with:
// - Inline editing of table names with click-to-edit functionality
// - Custom names in QR code downloads and printing
// - Enhanced admin interface with name management
// - Dashboard widget showing recent tables with custom names
// - REST API support for table name updates
// - Shortcode for displaying table information
// - Comprehensive help documentation
// - Mobile-responsive design for name editing
// - Proper validation and sanitization
// - Integration with existing QR code and table management features

?>