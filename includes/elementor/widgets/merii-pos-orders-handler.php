<?php
/**
 * Merii POS Orders Handler - FIXED Complete Orders Management v1.3.0
 * @package Merii_RCM
 * @version 1.3.0
 * @file merii-pos-orders-handler.php
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Merii_POS_Orders_Handler {

    /**
     * Constructor - FIXED with proper AJAX registration
     */
    public function __construct() {
        // Hook AJAX actions - FIXED
        add_action( 'wp_ajax_merii_pos_orders_ajax', array( $this, 'handle_ajax_requests' ) );
        add_action( 'wp_ajax_merii_get_orders_ajax', array( $this, 'handle_get_orders_ajax' ) );
        
        // NEW: Add AJAX action for updating payment method and note - FIXED
        add_action( 'wp_ajax_merii_update_order_details_ajax', array( $this, 'handle_update_order_details' ) );
        
        // NEW: Add AJAX action for printing orders - FIXED
        add_action( 'wp_ajax_merii_print_order_ajax', array( $this, 'handle_print_order' ) );
    }

    /**
     * Check if current user can access orders
     */
public function can_access_orders() {
    $current_user = wp_get_current_user();
    $allowed_roles = ['administrator', 'business_owner', 'editor', 'author', 'staff']; // Added 'staff'
    
    return array_intersect($allowed_roles, $current_user->roles) ? true : false;
}

    /**
     * Generate orders content HTML (server-side rendered) - UPDATED with Print button
     */
    public function generate_orders_content( $user_business, $settings ) {
        if ( ! $this->can_access_orders() ) {
            return $this->render_access_denied();
        }

        // Get initial orders data
        $orders = $this->get_business_orders( $user_business->ID );
        $tables = $this->get_business_tables( $user_business->ID );
        $products = $this->get_business_products( $user_business->ID );
        $currency_symbol = merii_rcm_get_currency_symbol( merii_rcm_get_business_currency( $user_business->ID ) );

        ob_start();
        ?>
        <div class="pos-section merii-orders-management">
            <h2>📋 Orders Management</h2>
            
            <!-- Action Buttons Row -->
            <div class="merii-orders-actions">
                <button type="button" class="merii-btn merii-btn-primary" id="merii-add-order-btn">
                    ➕ Add New Order
                </button>
                
                <div class="merii-orders-filters">
                    <button type="button" class="merii-filter-btn active" data-status="all">
                        All (<?php echo count($orders); ?>)
                    </button>
                    <button type="button" class="merii-filter-btn" data-status="in-progress">
                        In Progress (<?php echo $this->count_orders_by_status($orders, 'In Progress'); ?>)
                    </button>
                    <button type="button" class="merii-filter-btn" data-status="waiting-payment">
                        Waiting Payment (<?php echo $this->count_orders_by_status($orders, 'Waiting For Payment'); ?>)
                    </button>
                    <button type="button" class="merii-filter-btn" data-status="paid">
                        Paid (<?php echo $this->count_orders_by_status($orders, 'Paid'); ?>)
                    </button>
                    <button type="button" class="merii-filter-btn" data-status="rejected">
                        Rejected (<?php echo $this->count_orders_by_status($orders, 'Rejected'); ?>)
                    </button>
                </div>
            </div>

            <!-- Orders Table -->
            <div class="merii-orders-table-container">
                <div class="merii-orders-loading" id="merii-orders-loading" style="display: none;">
                    <div class="loading-spinner"></div>
                    <p>Loading orders...</p>
                </div>
                
                <div class="merii-orders-table-wrapper" id="merii-orders-table-wrapper">
                    <?php echo $this->render_orders_table( $orders, $currency_symbol ); ?>
                </div>
            </div>
        </div>

        <!-- Add Order Popup -->
        <div class="merii-popup" id="merii-add-order-popup" style="display: none;">
            <div class="merii-popup-overlay">
                <div class="merii-popup-content">
                    <div class="merii-popup-header">
                        <h3>➕ Add New Order</h3>
                        <button type="button" class="merii-popup-close">&times;</button>
                    </div>
                    
                    <form class="merii-order-form" id="merii-order-form">
                        <input type="hidden" name="merii_orders_action" value="add_order">
                        <input type="hidden" name="business_id" value="<?php echo esc_attr($user_business->ID); ?>">
                        
                        <div class="merii-form-row">
                            <div class="merii-form-group">
                                <label for="order_table_id">Select Table *</label>
                                <select name="order_table_id" id="order_table_id" required>
                                    <option value="">-- Select a Table --</option>
                                    <?php foreach ( $tables as $table ) : 
                                        $table_number = get_post_meta( $table->ID, '_merii_table_number', true );
                                        $table_name = get_post_meta( $table->ID, '_merii_table_name', true );
                                        if ( empty( $table_name ) ) {
                                            $table_name = 'Table ' . $table_number;
                                        }
                                    ?>
                                        <option value="<?php echo esc_attr( $table->ID ); ?>">
                                            <?php echo esc_html( $table_name ); ?> (#<?php echo esc_html( $table_number ); ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="merii-form-group">
                                <label for="order_status">Order Status</label>
                                <select name="order_status" id="order_status">
                                    <option value="In Progress">🔄 In Progress</option>
                                    <option value="Waiting For Payment">⏳ Waiting For Payment</option>
                                    <option value="Paid">✅ Paid</option>
                                    <option value="Rejected">❌ Rejected</option>
                                </select>
                            </div>
                        </div>

                        <!-- Payment Method Row -->
                        <div class="merii-form-row">
                            <div class="merii-form-group">
                                <label for="order_payment_method">Payment Method</label>
                                <select name="order_payment_method" id="order_payment_method">
                                    <option value="Cash">💵 Cash</option>
                                    <option value="TPE">💳 TPE</option>
                                    <option value="Ticket Restaurants">🎫 Ticket Restaurants</option>
                                    <option value="Cheque">📝 Chèque</option>
                                    <option value="Online">🌐 Online</option>
                                </select>
                            </div>
                            
                            <div class="merii-form-group">
                                <label for="order_customer_note">Customer Note</label>
                                <textarea name="order_customer_note" id="order_customer_note" rows="2" placeholder="Special requests, allergies, delivery instructions..."></textarea>
                            </div>
                        </div>

                        <!-- Products Section -->
                        <div class="merii-form-group">
                            <label>Order Items</label>
                            <div class="merii-order-items-builder">
                                <div class="merii-product-selector">
                                    <select id="product-select-popup">
                                        <option value="">-- Select a Product --</option>
                                        <?php foreach ( $products as $product ) : 
                                            $price = get_post_meta( $product->ID, '_merii_product_price', true );
                                            $sale_price = get_post_meta( $product->ID, '_merii_product_sale_price', true );
                                            $final_price = $sale_price ? $sale_price : $price;
                                            $stock = get_post_meta( $product->ID, '_merii_product_stock_status', true );
                                        ?>
                                            <option value="<?php echo esc_attr( $product->ID ); ?>" 
                                                    data-price="<?php echo esc_attr( $final_price ); ?>"
                                                    data-stock="<?php echo esc_attr( $stock ); ?>"
                                                    <?php echo $stock === 'out_of_stock' ? 'disabled' : ''; ?>>
                                                <?php echo esc_html( $product->post_title ); ?> - <?php echo esc_html( $currency_symbol . number_format( $final_price, 2 ) ); ?>
                                                <?php echo $stock === 'out_of_stock' ? ' (Out of Stock)' : ''; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    
                                    <input type="number" id="product-quantity-popup" min="1" max="99" value="1" placeholder="Qty">
                                    
                                    <button type="button" id="add-product-popup-btn" class="merii-btn merii-btn-secondary">
                                        Add Item
                                    </button>
                                </div>
                                
                                <div class="merii-order-items-list" id="merii-order-items-list">
                                    <div class="merii-no-items" id="merii-no-items">
                                        <p>No items added yet. Select products above to add to this order.</p>
                                    </div>
                                </div>
                                
                                <div class="merii-order-total" id="merii-order-total" style="display: none;">
                                    <strong>Total: <span id="total-amount"><?php echo $currency_symbol; ?>0.00</span></strong>
                                </div>
                            </div>
                        </div>

                        <div class="merii-popup-actions">
                            <button type="button" class="cancelmerii">Cancel</button>
                            <button type="submit" class="merii-btn merii-btn-primary">Create Order</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Order Items Detail Popup -->
        <div class="merii-popup" id="merii-order-items-popup" style="display: none;">
            <div class="merii-popup-overlay">
                <div class="merii-popup-content">
                    <div class="merii-popup-header">
                        <h3>📦 Order Items Details</h3>
                        <button type="button" class="merii-popup-close">&times;</button>
                    </div>
                    
                    <div class="merii-order-items-detail" id="merii-order-items-detail">
                        <!-- Content loaded dynamically -->
                    </div>
                </div>
            </div>
        </div>

        <!-- Edit Order Details Popup - FIXED -->
        <div class="merii-popup" id="merii-edit-order-popup" style="display: none;">
            <div class="merii-popup-overlay">
                <div class="merii-popup-content">
                    <div class="merii-popup-header">
                        <h3>✏️ Edit Payment Details</h3>
                        <button type="button" class="merii-popup-close">&times;</button>
                    </div>
                    
                    <form class="merii-edit-order-form" id="merii-edit-order-form">
                        <input type="hidden" name="order_id" id="edit_order_id">
                        
                        <div class="merii-form-row">
                            <div class="merii-form-group">
                                <label for="edit_payment_method">Payment Method</label>
                                <select name="payment_method" id="edit_payment_method">
                                    <option value="Cash">💵 Cash</option>
                                    <option value="TPE">💳 TPE</option>
                                    <option value="Ticket Restaurants">🎫 Ticket Restaurants</option>
                                    <option value="Cheque">📝 Chèque</option>
                                    <option value="Online">🌐 Online</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="merii-form-group">
                            <label for="edit_payment_note">Payment Note (for seller)</label>
                            <textarea name="payment_note" id="edit_payment_note" rows="3" placeholder="Add transaction details, references, or internal notes..."></textarea>
                        </div>
                        
                        <div class="merii-popup-actions">
                            <button type="button" class="cancelmerii">Cancel</button>
                            <button type="submit" class="merii-btn merii-btn-primary">Update Details</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <?php
        return ob_get_clean();
    }

    /**
     * Render access denied message
     */
    private function render_access_denied() {
        return '<div class="pos-section">
            <h2>📋 Orders Management</h2>
            <div style="padding: 30px; text-align: center; background: #f8d7da; color: #721c24; border-radius: 8px;">
                <h3>🚫 Access Restricted</h3>
                <p>You do not have permission to manage orders.</p>
                <p>This section is only available to Administrators, Business Owners, and Moderators.</p>
            </div>
        </div>';
    }

    /**
     * Handle AJAX requests for orders operations - FIXED
     */
    public function handle_ajax_requests() {
        // Verify nonce
        if ( ! wp_verify_nonce( $_POST['security'], 'merii_pos_ajax_nonce' ) ) {
            wp_send_json_error( array( 'message' => 'Security check failed.' ) );
        }

        // Check permissions
        if ( ! $this->can_access_orders() ) {
            wp_send_json_error( array( 'message' => 'You do not have permission to manage orders.' ) );
        }

        $action = sanitize_text_field( $_POST['orders_action'] ?? '' );
        $business_id = absint( $_POST['business_id'] ?? 0 );

        if ( ! $business_id ) {
            wp_send_json_error( array( 'message' => 'Invalid business ID.' ) );
        }

        switch ( $action ) {
            case 'add_order':
                $this->handle_add_order( $business_id );
                break;
            case 'update_status':
                $this->handle_update_status();
                break;
            case 'get_order_items':
                $this->handle_get_order_items();
                break;
            default:
                wp_send_json_error( array( 'message' => 'Invalid action.' ) );
        }
    }

    public function handle_update_order_details() {
        if ( ! wp_verify_nonce( $_POST['security'], 'merii_pos_ajax_nonce' ) ) {
            wp_send_json_error( array( 'message' => 'Security check failed.' ) );
        }

        if ( ! $this->can_access_orders() ) {
            wp_send_json_error( array( 'message' => 'You do not have permission to manage orders.' ) );
        }

        $order_id = absint( $_POST['order_id'] ?? 0 );
        $payment_method = sanitize_text_field( $_POST['payment_method'] ?? '' );
        $customer_note = sanitize_textarea_field( $_POST['customer_note'] ?? '' );

        if ( ! $order_id ) {
            wp_send_json_error( array( 'message' => 'Invalid order ID.' ) );
        }

        $order = get_post( $order_id );
        if ( ! $order || $order->post_type !== 'merii_order' ) {
            wp_send_json_error( array( 'message' => 'Order not found.' ) );
        }

        $allowed_payment_methods = [ 'Cash', 'TPE', 'Ticket Restaurants', 'Cheque', 'Online' ];
        if ( ! in_array( $payment_method, $allowed_payment_methods ) ) {
            $payment_method = 'Cash';
        }

        update_post_meta( $order_id, '_merii_order_payment_method', $payment_method );
        update_post_meta( $order_id, '_merii_order_customer_note', $customer_note );
        update_post_meta( $order_id, '_merii_order_last_updated_by', get_current_user_id() );

        wp_send_json_success( array(
            'message' => 'Order details updated successfully!',
            'order_id' => $order_id,
            'payment_method' => $payment_method,
            'customer_note' => $customer_note
        ) );
    }

    public function handle_print_order() {
        if ( ! wp_verify_nonce( $_POST['security'], 'merii_pos_ajax_nonce' ) ) {
            wp_send_json_error( array( 'message' => 'Security check failed.' ) );
        }

        if ( ! $this->can_access_orders() ) {
            wp_send_json_error( array( 'message' => 'You do not have permission to print orders.' ) );
        }

        $order_id = absint( $_POST['order_id'] ?? 0 );
        $business_id = absint( $_POST['business_id'] ?? 0 );

        if ( ! $order_id || ! $business_id ) {
            wp_send_json_error( array( 'message' => 'Invalid order or business ID.' ) );
        }

        $order = get_post( $order_id );
        if ( ! $order || $order->post_type !== 'merii_order' ) {
            wp_send_json_error( array( 'message' => 'Order not found.' ) );
        }

        $business = get_post( $business_id );
        if ( ! $business ) {
            wp_send_json_error( array( 'message' => 'Business not found.' ) );
        }

        $order_items = get_post_meta( $order_id, '_merii_order_items', true );
        $table_id = get_post_meta( $order_id, '_merii_order_table_id', true );
        $status = get_post_meta( $order_id, '_merii_order_status', true ) ?: 'In Progress';
        $payment_method = get_post_meta( $order_id, '_merii_order_payment_method', true ) ?: 'Cash';
        $customer_note = get_post_meta( $order_id, '_merii_order_customer_note', true );
        $currency_symbol = merii_rcm_get_currency_symbol( merii_rcm_get_business_currency( $business_id ) );

        $table_name = 'N/A';
        if ( $table_id ) {
            $table_number = get_post_meta( $table_id, '_merii_table_number', true );
            $table_name_meta = get_post_meta( $table_id, '_merii_table_name', true );
            $table_name = $table_name_meta ?: 'Table ' . $table_number;
        }

        $business_logo = get_the_post_thumbnail_url( $business_id, 'medium' );
        $order_number = str_replace( ['Order #', ' - ' . $table_name], '', $order->post_title );

        $total_amount = 0;
        $items_html = '';
        if ( is_array( $order_items ) ) {
            foreach ( $order_items as $item ) {
                $item_total = floatval( $item['total'] ?? 0 );
                $total_amount += $item_total;
                $items_html .= '<tr>
                    <td>' . esc_html( $item['name'] ?? 'Unknown' ) . '</td>
                    <td style="text-align: center;">' . intval( $item['quantity'] ?? 0 ) . '</td>
                    <td style="text-align: right;">' . $currency_symbol . number_format( floatval( $item['price'] ?? 0 ), 2 ) . '</td>
                    <td style="text-align: right;"><strong>' . $currency_symbol . number_format( $item_total, 2 ) . '</strong></td>
                </tr>';
            }
        }

        $payment_icons = [
            'Cash' => '💵',
            'TPE' => '💳',
            'Ticket Restaurants' => '🎫',
            'Cheque' => '📝',
            'Online' => '🌐'
        ];
        $payment_icon = $payment_icons[ $payment_method ] ?? '💵';

        $print_html = '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Order Receipt - #' . $order_number . '</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; padding: 20px; background: white; }
        .receipt { max-width: 300px; margin: 0 auto; }
        .header { text-align: center; margin-bottom: 20px; border-bottom: 2px solid #000; padding-bottom: 10px; }
        .logo { max-width: 80px; height: auto; margin-bottom: 10px; }
        .business-name { font-size: 18px; font-weight: bold; margin: 5px 0; }
        .order-info { margin: 15px 0; }
        .order-info div { margin: 3px 0; font-size: 14px; }
        .items-table { width: 100%; border-collapse: collapse; margin: 15px 0; }
        .items-table th, .items-table td { padding: 5px; border-bottom: 1px solid #ddd; font-size: 12px; }
        .items-table th { background: #f5f5f5; font-weight: bold; }
        .total-row { border-top: 2px solid #000; font-weight: bold; }
        .footer { text-align: center; margin-top: 20px; border-top: 1px solid #ddd; padding-top: 10px; }
        .payment-method { background: #f0f6fc; padding: 5px 10px; border-radius: 5px; display: inline-block; margin: 5px 0; }
        .note { background: #fff3cd; border: 1px solid #ffeaa7; padding: 8px; border-radius: 4px; margin: 10px 0; font-size: 12px; }
        @media print { body { margin: 0; padding: 10px; } }
    </style>
</head>
<body>
    <div class="receipt">
        <div class="header">
            ' . ( $business_logo ? '<img src="' . esc_url( $business_logo ) . '" alt="Logo" class="logo">' : '' ) . '
            <div class="business-name">' . esc_html( $business->post_title ) . '</div>
            <div style="font-size: 12px; color: #666;">Order Receipt</div>
        </div>
        
        <div class="order-info">
            <div><strong>Order #:</strong> ' . esc_html( $order_number ) . '</div>
            <div><strong>Table:</strong> ' . esc_html( $table_name ) . '</div>
            <div><strong>Date:</strong> ' . get_the_date( 'M j, Y g:i A', $order_id ) . '</div>
            <div><strong>Status:</strong> ' . esc_html( $status ) . '</div>
            <div class="payment-method"><strong>Payment:</strong> ' . $payment_icon . ' ' . esc_html( $payment_method ) . '</div>
        </div>

        <table class="items-table">
            <thead>
                <tr>
                    <th>Item</th>
                    <th>Qty</th>
                    <th>Price</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                ' . $items_html . '
                <tr class="total-row">
                    <td colspan="3"><strong>TOTAL</strong></td>
                    <td style="text-align: right;"><strong>' . $currency_symbol . number_format( $total_amount, 2 ) . '</strong></td>
                </tr>
            </tbody>
        </table>

        ' . ( $customer_note ? '<div class="note"><strong>Note:</strong> ' . esc_html( $customer_note ) . '</div>' : '' ) . '

        <div class="footer">
            <div style="font-size: 12px; color: #666;">Thank you for your business!</div>
            <div style="font-size: 10px; color: #999; margin-top: 5px;">Printed: ' . current_time( 'M j, Y g:i A' ) . '</div>
        </div>
    </div>
</body>
</html>';

        wp_send_json_success( array( 'html' => $print_html ) );
    }

    private function handle_add_order( $business_id ) {
        $table_id = absint( $_POST['order_table_id'] ?? 0 );
        $status = sanitize_text_field( $_POST['order_status'] ?? 'In Progress' );
        $note = sanitize_textarea_field( $_POST['order_customer_note'] ?? '' );
        $payment_method = sanitize_text_field( $_POST['order_payment_method'] ?? 'Cash' );
        $items_json = stripslashes( $_POST['order_items'] ?? '[]' );
        $items = json_decode( $items_json, true );

        if ( ! $table_id ) {
            wp_send_json_error( array( 'message' => 'Please select a table.' ) );
        }

        if ( empty( $items ) || ! is_array( $items ) ) {
            wp_send_json_error( array( 'message' => 'Please add at least one item to the order.' ) );
        }

        $allowed_payment_methods = [ 'Cash', 'TPE', 'Ticket Restaurants', 'Cheque', 'Online' ];
        if ( ! in_array( $payment_method, $allowed_payment_methods ) ) {
            $payment_method = 'Cash';
        }

        $table = get_post( $table_id );
        if ( ! $table ) {
            wp_send_json_error( array( 'message' => 'Selected table not found.' ) );
        }

        $table_number = get_post_meta( $table_id, '_merii_table_number', true );
        $table_name = get_post_meta( $table_id, '_merii_table_name', true );
        if ( empty( $table_name ) ) {
            $table_name = 'Table ' . $table_number;
        }

        $order_number = wp_rand( 100000000, 999999999 );
        $order_title = 'Order #' . $order_number . ' - ' . $table_name;

        $order_id = wp_insert_post( array(
            'post_title'   => $order_title,
            'post_type'    => 'merii_order',
            'post_status'  => 'publish'
        ), true );

        if ( is_wp_error( $order_id ) ) {
            wp_send_json_error( array( 'message' => 'Failed to create order.' ) );
        }

        update_post_meta( $order_id, '_merii_order_business_id', $business_id );
        update_post_meta( $order_id, '_merii_order_table_id', $table_id );
        update_post_meta( $order_id, '_merii_order_customer_note', $note );
        update_post_meta( $order_id, '_merii_order_status', $status );
        update_post_meta( $order_id, '_merii_order_payment_method', $payment_method );
        update_post_meta( $order_id, '_merii_order_items', $items );
        update_post_meta( $order_id, '_merii_order_last_updated_by', get_current_user_id() );

        $currency_symbol = merii_rcm_get_currency_symbol( merii_rcm_get_business_currency( $business_id ) );
        $total_amount = array_sum( array_column( $items, 'total' ) );
        $total_items = array_sum( array_column( $items, 'quantity' ) );

        wp_send_json_success( array(
            'message' => 'Order created successfully!',
            'order' => array(
                'id' => $order_id,
                'number' => $order_number,
                'title' => $order_title,
                'table_name' => $table_name,
                'status' => $status,
                'payment_method' => $payment_method,
                'total' => $currency_symbol . number_format( $total_amount, 2 ),
                'items_count' => $total_items,
                'created' => get_the_date( 'M j, Y g:i A', $order_id )
            )
        ) );
    }

    private function handle_update_status() {
        $order_id = absint( $_POST['order_id'] ?? 0 );
        $new_status = sanitize_text_field( $_POST['new_status'] ?? '' );

        if ( ! $order_id ) {
            wp_send_json_error( array( 'message' => 'Invalid order ID.' ) );
        }

        $allowed_statuses = [ 'In Progress', 'Waiting For Payment', 'Paid', 'Rejected' ];
        if ( ! in_array( $new_status, $allowed_statuses ) ) {
            wp_send_json_error( array( 'message' => 'Invalid status.' ) );
        }

        update_post_meta( $order_id, '_merii_order_status', $new_status );
        update_post_meta( $order_id, '_merii_order_last_updated_by', get_current_user_id() );

        wp_send_json_success( array(
            'message' => 'Order status updated successfully!',
            'order_id' => $order_id,
            'new_status' => $new_status
        ) );
    }

    private function handle_get_order_items() {
        $order_id = absint( $_POST['order_id'] ?? 0 );

        if ( ! $order_id ) {
            wp_send_json_error( array( 'message' => 'Invalid order ID.' ) );
        }

        $order = get_post( $order_id );
        if ( ! $order ) {
            wp_send_json_error( array( 'message' => 'Order not found.' ) );
        }

        $order_items = get_post_meta( $order_id, '_merii_order_items', true );
        // NEW: Get the customer note
        $customer_note = get_post_meta( $order_id, '_merii_order_customer_note', true );
        $business_id = get_post_meta( $order_id, '_merii_order_business_id', true );
        $currency_symbol = merii_rcm_get_currency_symbol( merii_rcm_get_business_currency( $business_id ) );

        if ( empty( $order_items ) || ! is_array( $order_items ) ) {
            $html = '<p style="text-align: center; padding: 20px; color: #666;">No items found in this order.</p>';
            // Also display the note if there are no items
            if ( ! empty( $customer_note ) ) {
                 $html .= '<div class="merii-order-customer-note" style="margin: 15px; padding: 12px; background: #fff3cd; border-left: 4px solid #ffeeba; color: #856404; font-size: 13px;">';
                 $html .= '<strong>Customer Note:</strong><br>' . nl2br( esc_html( $customer_note ) );
                 $html .= '</div>';
            }
            wp_send_json_success( array('html' => $html) );
            return;
        }

        $html = '<div class="merii-order-items-details">';
        $total = 0;

        foreach ( $order_items as $item ) {
            $item_total = floatval( $item['total'] ?? 0 );
            $total += $item_total;

            $html .= '<div class="merii-order-item-detail">
                <div class="item-info">
                    <div class="item-name">' . esc_html( $item['name'] ?? 'Unknown Product' ) . '</div>
                    <div class="item-details">
                        Quantity: ' . esc_html( $item['quantity'] ?? 1 ) . ' × ' . 
                        $currency_symbol . number_format( floatval( $item['price'] ?? 0 ), 2 ) . '
                    </div>
                </div>
                <div class="item-total">' . $currency_symbol . number_format( $item_total, 2 ) . '</div>
            </div>';
        }

        // NEW: Display the customer note if it exists
        if ( ! empty( $customer_note ) ) {
            $html .= '<div class="merii-order-customer-note" style="margin-top: 15px; padding: 12px; background: #fff3cd; border-left: 4px solid #ffeeba; color: #856404; font-size: 13px;">';
            $html .= '<strong>Customer Note:</strong><br>' . nl2br( esc_html( $customer_note ) );
            $html .= '</div>';
        }

        $html .= '<div class="merii-order-items-total">
            <strong>Total: ' . $currency_symbol . number_format( $total, 2 ) . '</strong>
        </div>';
        $html .= '</div>';

        wp_send_json_success( array( 'html' => $html ) );
    }

    public function handle_get_orders_ajax() {
        if ( ! wp_verify_nonce( $_POST['security'], 'merii_pos_ajax_nonce' ) ) {
            wp_send_json_error( array( 'message' => 'Security check failed.' ) );
        }

        $business_id = absint( $_POST['business_id'] ?? 0 );
        $status_filter = sanitize_text_field( $_POST['status_filter'] ?? 'all' );

        if ( ! $business_id ) {
            wp_send_json_error( array( 'message' => 'Invalid business ID.' ) );
        }

        $orders = $this->get_business_orders( $business_id, $status_filter );
        $currency_symbol = merii_rcm_get_currency_symbol( merii_rcm_get_business_currency( $business_id ) );

        wp_send_json_success( array(
            'html' => $this->render_orders_table( $orders, $currency_symbol ),
            'count' => count( $orders )
        ) );
    }

    private function get_business_orders( $business_id, $status_filter = 'all' ) {
        $meta_query = array(
            array(
                'key' => '_merii_order_business_id',
                'value' => $business_id,
                'compare' => '='
            )
        );

        if ( $status_filter !== 'all' ) {
            $status_map = [
                'in-progress' => 'In Progress',
                'waiting-payment' => 'Waiting For Payment', 
                'paid' => 'Paid',
                'rejected' => 'Rejected'
            ];

            if ( isset( $status_map[ $status_filter ] ) ) {
                $meta_query[] = array(
                    'key' => '_merii_order_status',
                    'value' => $status_map[ $status_filter ],
                    'compare' => '='
                );
            }
        }

        return get_posts( array(
            'post_type' => 'merii_order',
            'meta_query' => $meta_query,
            'posts_per_page' => -1,
            'orderby' => 'date',
            'order' => 'DESC'
        ) );
    }

    private function get_business_tables( $business_id ) {
        return get_posts( array(
            'post_type' => 'merii_table',
            'meta_query' => array(
                array(
                    'key' => '_merii_table_business_id',
                    'value' => $business_id,
                    'compare' => '='
                )
            ),
            'posts_per_page' => -1,
            'orderby' => 'meta_value_num',
            'meta_key' => '_merii_table_number',
            'order' => 'ASC'
        ) );
    }

    private function get_business_products( $business_id ) {
        return get_posts( array(
            'post_type' => 'merii_product',
            'meta_query' => array(
                array(
                    'key' => '_merii_product_business_id',
                    'value' => $business_id,
                    'compare' => '='
                )
            ),
            'posts_per_page' => -1,
            'orderby' => 'title',
            'order' => 'ASC'
        ) );
    }

    private function count_orders_by_status( $orders, $status ) {
        $count = 0;
        foreach ( $orders as $order ) {
            $order_status = get_post_meta( $order->ID, '_merii_order_status', true );
            if ( $order_status === $status ) {
                $count++;
            }
        }
        return $count;
    }

    private function render_orders_table( $orders, $currency_symbol ) {
        if ( empty( $orders ) ) {
            return '<div class="merii-no-orders">
                <div style="text-align: center; padding: 40px;">
                    <div style="font-size: 48px; margin-bottom: 15px;">📋</div>
                    <h3>No Orders Found</h3>
                    <p>No orders match the current filter. Try creating a new order or changing the filter.</p></div>
            </div>';
        }

        $html = '<table class="merii-orders-table" id="merii-orders-table">
            <thead>
                <tr>
                    <th data-sort="number">Order #</th>
                    <th data-sort="table">Table</th>
                    <th data-sort="total">Total</th>
                    <th data-sort="items">Items</th>
                    <th data-sort="payment">Payment Method</th>
                    <th data-sort="note">Note</th>
                    <th data-sort="date">Created</th>
                    <th data-sort="status">Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>';

        foreach ( $orders as $order ) {
            $order_items = get_post_meta( $order->ID, '_merii_order_items', true );
            $table_id = get_post_meta( $order->ID, '_merii_order_table_id', true );
            $status = get_post_meta( $order->ID, '_merii_order_status', true ) ?: 'In Progress';
            $payment_method = get_post_meta( $order->ID, '_merii_order_payment_method', true ) ?: 'Cash';
            $customer_note = get_post_meta( $order->ID, '_merii_order_customer_note', true );

            $table_name = 'N/A';
            if ( $table_id ) {
                $table_number = get_post_meta( $table_id, '_merii_table_number', true );
                $table_name_meta = get_post_meta( $table_id, '_merii_table_name', true );
                $table_name = $table_name_meta ?: 'Table ' . $table_number;
            }

            $total_amount = 0;
            $total_items = 0;
            $items_display = '';

            if ( is_array( $order_items ) ) {
                foreach ( $order_items as $item ) {
                    $total_amount += floatval( $item['total'] ?? 0 );
                    $total_items += intval( $item['quantity'] ?? 0 );
                    
                    if ( $items_display ) $items_display .= ', ';
                    $items_display .= '<strong>' . intval( $item['quantity'] ?? 0 ) . '</strong>x ' . esc_html( $item['name'] ?? 'Unknown' );
                }
            }

            $status_colors = [
                'In Progress' => '#005fb8ff',
                'Waiting For Payment' => '#df8200ff',
                'Paid' => '#28a745',
                'Rejected' => '#dc3545'
            ];
            $status_color = $status_colors[ $status ] ?? '#666';

            $payment_icons = [
                'Cash' => '💵',
                'TPE' => '💳',
                'Ticket Restaurants' => '🎫',
                'Cheque' => '📝',
                'Online' => '🌐'
            ];
            $payment_icon = $payment_icons[ $payment_method ] ?? '💵';

            $order_number = str_replace( ['Order #', ' - ' . $table_name], '', $order->post_title );

            $note_display = !empty($customer_note) ? 
                (strlen($customer_note) > 30 ? substr($customer_note, 0, 30) . '...' : $customer_note) : 
                '<span style="color: #999;">No note</span>';

            $html .= '<tr data-order-id="' . $order->ID . '" data-status="' . esc_attr( strtolower( str_replace( ' ', '-', $status ) ) ) . '">
                <td data-sort-value="' . esc_attr( $order_number ) . '">' . esc_html( $order_number ) . '</td>
                <td data-sort-value="' . esc_attr( $table_name ) . '">' . esc_html( $table_name ) . '</td>
                <td data-sort-value="' . $total_amount . '"><strong>' . $currency_symbol . number_format( $total_amount, 2 ) . '</strong></td>
                <td data-sort-value="' . $total_items . '" class="merii-items-cell">
                    <span class="merii-items-summary" onclick="meriiShowOrderItems(' . $order->ID . ')" style="cursor: pointer; color: #0073aa;">
                        ' . $items_display . '
                    </span>
                </td>
                <td data-sort-value="' . esc_attr( $payment_method ) . '">
                    <span class="payment-method-display" style="padding: 4px 8px; border-radius: 12px; background: #f0f6fc; color: #0073aa; font-size: 12px; font-weight: 600;">
                        ' . $payment_icon . ' ' . esc_html( $payment_method ) . '
                    </span>
                </td>
                <td data-sort-value="' . esc_attr( $customer_note ) . '" class="merii-note-cell" title="' . esc_attr( $customer_note ) . '">
                    ' . $note_display . '
                </td>
                <td data-sort-value="' . strtotime( $order->post_date ) . '">' . get_the_date( 'M j, Y g:i A', $order->ID ) . '</td>
                <td data-sort-value="' . esc_attr( $status ) . '">
                    <select class="merii-status-dropdown" data-order-id="' . $order->ID . '" style="background-color: ' . $status_color . '; color: white; border: none; padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: 600;">
                        <option value="In Progress" ' . selected( $status, 'In Progress', false ) . '>🔄 In Progress</option>
                        <option value="Waiting For Payment" ' . selected( $status, 'Waiting For Payment', false ) . '>⏳ Waiting Payment</option>
                        <option value="Paid" ' . selected( $status, 'Paid', false ) . '>✅ Paid</option>
                        <option value="Rejected" ' . selected( $status, 'Rejected', false ) . '>❌ Rejected</option>
                    </select>
                </td>
                <td>
                    <button type="button" class="merii-edit-order-btn" data-order-id="' . $order->ID . '" 
                            data-payment-method="' . esc_attr( $payment_method ) . '"
                            data-customer-note="' . esc_attr( $customer_note ) . '"
                            style="background: #0073aa; color: white; border: none; padding: 4px 8px; border-radius: 4px; cursor: pointer; font-size: 11px; margin-right: 5px;">
                        ✏️ Edit
                    </button>
                    <button type="button" class="merii-print-order-btn" data-order-id="' . $order->ID . '"
                            style="background: #28a745; color: white; border: none; padding: 4px 8px; border-radius: 4px; cursor: pointer; font-size: 11px;">
                        🖨️ Print
                    </button>
                </td>
            </tr>';
        }

        $html .= '</tbody></table>';
        return $html;
    }
}

function merii_pos_orders_styles() {
    ?>
    <style>
        .merii-orders-management { padding: 20px; }
        .merii-orders-actions { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 15px; }
        .merii-orders-filters { display: flex; gap: 8px; flex-wrap: wrap; }
        .merii-filter-btn { padding: 8px 16px; border: 1px solid #ddd; background: white; border-radius: 20px; cursor: pointer; font-size: 13px; font-weight: 500; transition: all 0.3s ease; white-space: nowrap; color:black; }
        .merii-filter-btn:hover { border-color: #ff9d00ff; color: #000000ff; }
        .merii-filter-btn.active { background: #ff9100ff; color: black; border-color: #ff9307ff; }
        .merii-orders-table-container { margin-top: 20px; overflow-x: auto; }
        .merii-orders-loading { text-align: center; padding: 40px; color: #666; }
        .merii-orders-table { width: 100%; min-width: 1200px; border-collapse: collapse; background: white; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
        .merii-orders-table th { background: #f8f9fa; padding: 15px 12px; text-align: left; font-weight: 600; color: #333; border-bottom: 2px solid #dee2e6; cursor: pointer; position: relative; user-select: none; font-size: 13px; }
        .merii-orders-table th:hover { background: #e9ecef; }
        .merii-orders-table th[data-sort]:after { content: '↕️'; font-size: 12px; margin-left: 8px; opacity: 0.5; }
        .merii-orders-table th.sort-asc:after { content: '↑'; opacity: 1; }
        .merii-orders-table th.sort-desc:after { content: '↓'; opacity: 1; }
        .merii-orders-table td { padding: 12px; border-bottom: 1px solid #e9ecef; vertical-align: middle; font-size: 13px; }
        .merii-orders-table tr:hover { background: #f8f9fa; }
        .merii-items-cell { max-width: 200px; }
        .merii-items-summary { font-size: 13px; line-height: 1.4; }
        .merii-items-summary:hover { text-decoration: underline; }
        .merii-note-cell { max-width: 150px; font-size: 12px; color: #666; }
        .payment-method-display { white-space: nowrap; }
        .merii-status-dropdown { min-width: 140px; font-size: 12px !important; cursor: pointer; }
        .merii-edit-order-btn:hover { background: #fd7200ff !important; transform: translateY(-1px); }
        .merii-print-order-btn:hover { background: #1e7e34 !important; transform: translateY(-1px); }
        .merii-no-orders { background: white; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
        .merii-order-form { max-width: 600px; }
        .merii-form-row { display: flex; gap: 20px; margin-bottom: 20px; }
        .merii-form-group { flex: 1; margin-bottom: 20px; }
        .merii-form-group.full-width { flex: 0 0 100%; }
        .merii-form-group label { display: block; font-weight: 600; margin-bottom: 8px; color: #333; }
        .merii-form-group input, .merii-form-group select, .merii-form-group textarea { width: 100%; padding: 10px 12px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; transition: border-color 0.3s ease; box-sizing: border-box; }
        .merii-form-group input:focus, .merii-form-group select:focus, .merii-form-group textarea:focus { border-color: #ff9d00ff; box-shadow: 0 0 0 2px rgba(0, 124, 186, 0.1); outline: none; }
        .merii-order-items-builder { border: 1px solid #ddd; border-radius: 8px; padding: 20px; background: #f8f9fa; }
        .merii-product-selector { display: flex; gap: 10px; margin-bottom: 20px; align-items: center; }
        .merii-product-selector select { flex: 2; }
        .merii-product-selector input[type="number"] { flex: 0 0 80px; }
        .merii-order-items-list { background: white; border-radius: 6px; min-height: 100px; max-height: 300px; overflow-y: auto; }
        .merii-no-items { padding: 30px; text-align: center; color: #666; font-style: italic; }
        .merii-order-item { display: flex; justify-content: space-between; align-items: center; padding: 12px 15px; border-bottom: 1px solid #eee; }
        .merii-order-item:last-child { border-bottom: none; }
        .merii-order-item-info { flex: 1; }
        .merii-order-item-name { font-weight: 600; color: #333; margin-bottom: 4px; }
        .merii-order-item-details { font-size: 13px; color: #666; }
        .merii-order-item-total { font-weight: 600; color: black; margin-right: 10px; }
        .merii-remove-item { background: #dc3545; color: white; border: none; padding: 4px 8px; border-radius: 4px; cursor: pointer; font-size: 12px; }
        .merii-remove-item:hover { background: #c82333; }
        .merii-order-total { background: #ff9d00ff; color: black; padding: 15px; border-radius: 6px; text-align: center; margin-top: 15px; font-size: 16px; }
        .merii-order-items-details { max-height: 400px; overflow-y: auto; }
        .merii-order-item-detail { display: flex; justify-content: space-between; align-items: center; padding: 12px 15px; border-bottom: 1px solid #eee; background: white; margin-bottom: 8px; border-radius: 6px; }
        .merii-order-item-detail .item-info { flex: 1; }
        .merii-order-item-detail .item-name { font-weight: 600; color: #333; margin-bottom: 4px; }
        .merii-order-item-detail .item-details { font-size: 13px; color: #666; }
        .merii-order-item-detail .item-total { font-weight: 600; color: #007cba; font-size: 16px; }
        .merii-order-items-total { background: #28a745; color: white; padding: 15px; border-radius: 6px; text-align: center; margin-top: 15px; font-size: 18px; }
        .merii-popup { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); z-index: 10000; display: flex; align-items: center; justify-content: center; }
        .merii-popup-overlay { position: absolute; top: 0; left: 0; width: 100%; height: 100%; }
 .merii-popup-content {
    background: white;
    border-radius: 8px;
    padding: 20px;
    width: 800px; /* Fixed width */
    max-width: 90%;
    max-height: 90vh;
    overflow-y: auto;

    position: fixed;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    z-index: 10001;
}

 .merii-popup-header { padding: 20px; border-bottom: 1px solid #eee; display: flex; justify-content: space-between; align-items: center; background: #f8f9fa; border-radius: 8px 8px 0 0; }
        .merii-popup-header h3 { margin: 0; color: #333; }
        .merii-popup-close { background: none; border: none; font-size: 24px; cursor: pointer; color: #999; padding: 0; width: 30px; height: 30px; display: flex; align-items: center; justify-content: center; }
        .merii-popup-close:hover { color: #333; }
        .merii-popup-actions { padding: 20px; border-top: 1px solid #eee; display: flex; gap: 10px; justify-content: flex-end; background: #f8f9fa; }
        .merii-btn { padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; font-weight: 600; text-decoration: none; display: inline-block; transition: all 0.3s ease; }
        .merii-btn-primary { background: #ffd693ff; color: black; }
        .merii-btn-primary:hover { background: #ffba4cff; }
        .cancelmerii {
    background: transparent !important;
    color: #333 !important;
    border: 2px solid #333 !important;
    padding: 10px 60px 25px 20px !important
    font-size: 14px !important;
    font-weight: 600 !important;
    border-radius: 6px !important;
    cursor: pointer !important;
    transition: all 0.3s ease !important;
    display: inline-block !important;
}

.merii-btn-secondary:hover {
    background: #333 !important;
    color: #fff !important;
    transform: translateY(-1px) !important;
}













.pagination-controls {
    display: flex;
    align-items: center;
    gap: 6px; /* small gap between buttons */
    justify-content: center;
    margin: 20px 0;
    padding-bottom: 30px;
}

.pagination-btn {
    background-color: #ffd693ff; /* your requested color */
    color: black;
    border: none;
    padding: 6px 12px;
    font-size: 14px;
    border-radius: 6px;
    cursor: pointer;
    transition: all 0.25s ease;
}

.pagination-btn:hover {
    background-color: #ffc85cff; /* slightly darker for hover effect */
}

.pagination-btn.active {
    background-color: #ffb63b; /* standout active page */
    font-weight: bold;
}

.pagination-ellipsis {
    color: black;
    font-weight: bold;
    padding: 0 6px;
}






















.merii-btn-secondary:active {
    transform: translateY(1px) !important;
    opacity: 0.9 !important;
}

        .merii-btn-secondary:hover { background: #545b62; }
        @media (max-width: 768px) {
            .merii-orders-actions { flex-direction: column; align-items: stretch; }
            .merii-orders-filters { justify-content: center; }
            .merii-orders-table { font-size: 12px; min-width: 1000px; }
            .merii-orders-table th, .merii-orders-table td { padding: 8px 6px; }
            .merii-form-row { flex-direction: column; gap: 0; }
            .merii-product-selector { flex-direction: column; align-items: stretch; }
            .merii-product-selector input[type="number"] { flex: 1; }
            .merii-popup-content { width: 95%; max-width: none; }
        }
    </style>
    <?php
}

function merii_pos_orders_scripts() {
    ?>
    <script>
    window.MeriiPOSOrders = {
        businessId: 0,
        orderItems: [],
        currentPage: 1,
        
    init: function(businessId) {
        this.businessId = businessId;
        this.currentPage = 1;  // Reset to page 1
        this.bindEvents();
        this.initTable();
    },
        
        bindEvents: function() {
            jQuery(document).on('click', '#merii-add-order-btn', this.showAddOrderPopup.bind(this));
        jQuery(document).on('click', '.merii-filter-btn', this.handleFilterClick.bind(this));
        jQuery(document).on('change', '.merii-status-dropdown', this.handleStatusChange.bind(this));
        jQuery(document).on('submit', '#merii-order-form', this.handleOrderSubmit.bind(this));
        jQuery(document).on('click', '.merii-edit-order-btn', this.showEditOrderPopup.bind(this));
        jQuery(document).on('submit', '#merii-edit-order-form', this.handleEditOrderSubmit.bind(this));
        jQuery(document).on('click', '.merii-print-order-btn', this.handlePrintOrder.bind(this));
        jQuery(document).on('click', '#add-product-popup-btn', this.addProductToOrder.bind(this));
        jQuery(document).on('click', '.merii-remove-item', this.removeItemFromOrder.bind(this));
        jQuery(document).on('click', '.merii-popup-overlay', this.handlePopupOverlay.bind(this));
        jQuery(document).on('click', '.merii-popup-close', this.closePopups.bind(this));
        
        // NEW: Pagination event handler
        jQuery(document).on('click', '.pagination-btn', this.handlePageChange.bind(this));
    },

    // NEW: Handle page change
    handlePageChange: function(e) {
        e.preventDefault();
        const button = jQuery(e.currentTarget);
        const page = parseInt(button.data('page'));
        
        if (page && page !== this.currentPage) {
            this.currentPage = page;
            const activeFilter = jQuery('.merii-filter-btn.active').data('status') || 'all';
            this.filterOrders(activeFilter, page);
        }
    },
    
    handleFilterClick: function(e) {
        const button = jQuery(e.target);
        const status = button.data('status');
        
        jQuery('.merii-filter-btn').removeClass('active');
        button.addClass('active');
        
        // Reset to page 1 when changing filters
        this.currentPage = 1;
        this.filterOrders(status, 1);
    },
        initTable: function() {
            jQuery('#merii-orders-table th[data-sort]').on('click', this.handleSort.bind(this));
        },
        
        showAddOrderPopup: function() {
            this.orderItems = [];
            this.updateOrderItemsDisplay();
            jQuery('#merii-add-order-popup').fadeIn(200);
            jQuery('body').css('overflow', 'hidden');
        },
        
        showEditOrderPopup: function(e) {
            const button = jQuery(e.target);
            const orderId = button.data('order-id');
            const paymentMethod = button.data('payment-method');
            const customerNote = button.data('customer-note');
            
            jQuery('#edit_order_id').val(orderId);
            jQuery('#edit_payment_method').val(paymentMethod);
            jQuery('#edit_customer_note').val(customerNote);
            
            jQuery('#merii-edit-order-popup').fadeIn(200);
            jQuery('body').css('overflow', 'hidden');
        },
        
        handleEditOrderSubmit: function(e) {
            e.preventDefault();
            
            const form = jQuery(e.target);
            const submitBtn = form.find('button[type="submit"]');
            const originalText = submitBtn.text();
            
            submitBtn.prop('disabled', true).text('Updating...');
            
            jQuery.ajax({
                url: meriiPOSAjax.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'merii_update_order_details_ajax',
                    security: meriiPOSAjax.nonce,
                    business_id: this.businessId,
                    order_id: jQuery('#edit_order_id').val(),
                    payment_method: jQuery('#edit_payment_method').val(),
                    customer_note: jQuery('#edit_customer_note').val()
                },
                success: function(response) {
                    submitBtn.prop('disabled', false).text(originalText);
                    
                    if (response.success) {
                        this.showNotification(response.data.message, 'success');
                        this.closePopups();
                        
                        const activeFilter = jQuery('.merii-filter-btn.active').data('status') || 'all';
                        this.filterOrders(activeFilter);
                    } else {
                        this.showNotification(response.data.message, 'error');
                    }
                }.bind(this),
                error: function() {
                    submitBtn.prop('disabled', false).text(originalText);
                    this.showNotification('Error updating order details. Please try again.', 'error');
                }.bind(this)
            });
        },
        

            updatePagination: function(paginationHtml, data) {
        // Remove existing pagination
        jQuery('.merii-orders-pagination').remove();
        
        // Add new pagination after the table
        if (paginationHtml) {
            jQuery('#merii-orders-table-wrapper').after(paginationHtml);
        }
        
        // Update filter button counts if needed
        this.updateFilterCounts(data);
    },
    
    // NEW: Update filter button counts
    updateFilterCounts: function(data) {
        // You can implement this to show total counts per filter
        // For now, we'll just show the current page info
        console.log(`Showing page ${data.current_page} of ${data.total_pages} (${data.total} total orders)`);
    },


        handlePrintOrder: function(e) {
            const button = jQuery(e.target);
            const orderId = button.data('order-id');
            
            if (typeof meriiPrintOrder === 'function') {
                meriiPrintOrder(orderId);
            } else {
                this.showNotification('Print function not available', 'error');
            }
        },
        
        handleFilterClick: function(e) {
            const button = jQuery(e.target);
            const status = button.data('status');
            
            jQuery('.merii-filter-btn').removeClass('active');
            button.addClass('active');
            
            this.filterOrders(status);
        },
        
        filterOrders: function(status, page = 1) {
        this.showLoading();
        this.currentPage = page;
        
        jQuery.ajax({
            url: meriiPOSAjax.ajaxUrl,
            type: 'POST',
            data: {
                action: 'merii_get_orders_ajax',
                security: meriiPOSAjax.nonce,
                business_id: this.businessId,
                status_filter: status,
                page: page  // NEW: Send page number
            },
            success: function(response) {
                this.hideLoading();
                if (response.success) {
                    // Update table
                    jQuery('#merii-orders-table-wrapper').html(response.data.html);
                    
                    // NEW: Update or add pagination
                    this.updatePagination(response.data.pagination, response.data);
                    
                    this.initTable();
                } else {
                    this.showNotification(response.data.message, 'error');
                }
            }.bind(this),
            error: function() {
                this.hideLoading();
                this.showNotification('Error loading orders. Please try again.', 'error');
            }.bind(this)
        });
    },
        
        handleStatusChange: function(e) {
            const dropdown = jQuery(e.target);
            const orderId = dropdown.data('order-id');
            const newStatus = dropdown.val();
            const oldColor = dropdown.css('background-color');
            
            const statusColors = {
                'In Progress': '#007cba',
                'Waiting For Payment': '#ffc107',
                'Paid': '#28a745',
                'Rejected': '#dc3545'
            };
            dropdown.css('background-color', statusColors[newStatus] || '#666');
            
            jQuery.ajax({
                url: meriiPOSAjax.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'merii_pos_orders_ajax',
                    security: meriiPOSAjax.nonce,
                    business_id: this.businessId,
                    orders_action: 'update_status',
                    order_id: orderId,
                    new_status: newStatus
                },
                success: function(response) {
                    if (response.success) {
                        dropdown.closest('tr').attr('data-status', newStatus.toLowerCase().replace(/\s+/g, '-'));
                        this.showNotification('Order status updated successfully!', 'success');
                        
                        setTimeout(() => {
                            if (window.meriiPosSystem && typeof window.meriiPosSystem.checkForNewOrders === 'function') {
                                window.meriiPosSystem.checkForNewOrders();
                            }
                        }, 1000);
                        
                    } else {
                        dropdown.css('background-color', oldColor);
                        this.showNotification(response.data.message, 'error');
                    }
                }.bind(this),
                error: function() {
                    dropdown.css('background-color', oldColor);
                    this.showNotification('Error updating status. Please try again.', 'error');
                }.bind(this)
            });
        },
        
        handleOrderSubmit: function(e) {
            e.preventDefault();
            
            const form = jQuery(e.target);
            const submitBtn = form.find('button[type="submit"]');
            const originalText = submitBtn.text();
            
            if (this.orderItems.length === 0) {
                this.showNotification('Please add at least one item to the order.', 'error');
                return;
            }
            
            submitBtn.prop('disabled', true).text('Creating Order...');
            
            const formData = {
                action: 'merii_pos_orders_ajax',
                security: meriiPOSAjax.nonce,
                business_id: this.businessId,
                orders_action: 'add_order',
                order_table_id: form.find('#order_table_id').val(),
                order_status: form.find('#order_status').val(),
                order_payment_method: form.find('#order_payment_method').val(),
                order_customer_note: form.find('#order_customer_note').val(),
                order_items: JSON.stringify(this.orderItems)
            };
            
            jQuery.ajax({
                url: meriiPOSAjax.ajaxUrl,
                type: 'POST',
                data: formData,
                success: function(response) {
                    submitBtn.prop('disabled', false).text(originalText);
                    
                    if (response.success) {
                        this.showNotification(response.data.message, 'success');
                        this.closePopups();
                        form[0].reset();
                        this.orderItems = [];
                        
                        const activeFilter = jQuery('.merii-filter-btn.active').data('status') || 'all';
                        this.filterOrders(activeFilter);
                        
                    } else {
                        this.showNotification(response.data.message, 'error');
                    }
                }.bind(this),
                error: function() {
                    submitBtn.prop('disabled', false).text(originalText);
                    this.showNotification('Error creating order. Please try again.', 'error');
                }.bind(this)
            });
        },
        
        addProductToOrder: function() {
            const productSelect = jQuery('#product-select-popup');
            const quantityInput = jQuery('#product-quantity-popup');
            const productId = productSelect.val();
            const quantity = parseInt(quantityInput.val()) || 1;
            
            if (!productId) {
                this.showNotification('Please select a product.', 'error');
                return;
            }
            
            const productOption = productSelect.find('option:selected');
            const productName = productOption.text().split(' - ')[0];
            const productPrice = parseFloat(productOption.data('price'));
            const productStock = productOption.data('stock');
            
            if (productStock === 'out_of_stock') {
                this.showNotification('This product is out of stock.', 'error');
                return;
            }
            
            const existingIndex = this.orderItems.findIndex(item => item.product_id == productId);
            
            if (existingIndex !== -1) {
                this.orderItems[existingIndex].quantity += quantity;
                this.orderItems[existingIndex].total = this.orderItems[existingIndex].quantity * this.orderItems[existingIndex].price;
            } else {
                this.orderItems.push({
                    product_id: productId,
                    name: productName,
                    price: productPrice,
                    quantity: quantity,
                    total: productPrice * quantity
                });
            }
            
            productSelect.val('');
            quantityInput.val(1);
            
            this.updateOrderItemsDisplay();
            
            this.showNotification('Product added to order!', 'success');
        },
        
        removeItemFromOrder: function(e) {
            const index = jQuery(e.target).data('index');
            this.orderItems.splice(index, 1);
            this.updateOrderItemsDisplay();
            this.showNotification('Item removed from order.', 'success');
        },
        
        updateOrderItemsDisplay: function() {
            const container = jQuery('#merii-order-items-list');
            const totalContainer = jQuery('#merii-order-total');
            const totalAmount = jQuery('#total-amount');
            const noItemsMsg = jQuery('#merii-no-items');
            
            if (this.orderItems.length === 0) {
                noItemsMsg.show();
                totalContainer.hide();
                return;
            }
            
            noItemsMsg.hide();
            totalContainer.show();
            
            let html = '';
            let total = 0;
            
            this.orderItems.forEach((item, index) => {
                total += item.total;
                html += `
                    <div class="merii-order-item">
                        <div class="merii-order-item-info">
                            <div class="merii-order-item-name">${item.name}</div>
                            <div class="merii-order-item-details">
                                Quantity: ${item.quantity} × ${window.meriiCurrencySymbol || '$'}${item.price.toFixed(2)}
                            </div>
                        </div>
                        <div class="merii-order-item-total">${window.meriiCurrencySymbol || '$'}${item.total.toFixed(2)}</div>
                        <button type="button" class="merii-remove-item" data-index="${index}">×</button>
                    </div>
                `;
            });
            
            container.html(html);
            totalAmount.text((window.meriiCurrencySymbol || '$') + total.toFixed(2));
        },
        
        handleSort: function(e) {
            const th = jQuery(e.target);
            const table = jQuery('#merii-orders-table');
            const tbody = table.find('tbody');
            const rows = tbody.find('tr').toArray();
            
            const isAsc = th.hasClass('sort-asc');
            table.find('th').removeClass('sort-asc sort-desc');
            th.addClass(isAsc ? 'sort-desc' : 'sort-asc');
            
            rows.sort((a, b) => {
                const aVal = this.getSortValue(jQuery(a).find(`td[data-sort-value]`).eq(th.index()));
                const bVal = this.getSortValue(jQuery(b).find(`td[data-sort-value]`).eq(th.index()));
                
                if (typeof aVal === 'number' && typeof bVal === 'number') {
                    return isAsc ? bVal - aVal : aVal - bVal;
                } else {
                    const result = aVal.toString().localeCompare(bVal.toString());
                    return isAsc ? -result : result;
                }
            });
            
            tbody.empty().append(rows);
        },
        
        getSortValue: function(cell) {
            const sortValue = cell.attr('data-sort-value');
            if (sortValue !== undefined) {
                const numValue = parseFloat(sortValue);
                return isNaN(numValue) ? sortValue : numValue;
            }
            return cell.text().trim();
        },
        
        handlePopupOverlay: function(e) {
            if (jQuery(e.target).hasClass('merii-popup-overlay')) {
                this.closePopups();
            }
        },
        
        closePopups: function() {
            jQuery('.merii-popup').fadeOut(200);
            jQuery('body').css('overflow', 'auto');
        },
        
        showLoading: function() {
            jQuery('#merii-orders-loading').show();
            jQuery('#merii-orders-table-wrapper').hide();
        },
        
        hideLoading: function() {
            jQuery('#merii-orders-loading').hide();
            jQuery('#merii-orders-table-wrapper').show();
        },
        
        showNotification: function(message, type = 'info') {
            jQuery('.merii-notification').remove();
            
            const notification = jQuery(`
                <div class="merii-notification merii-notification-${type}" style="
                    position: fixed;
                    top: 20px;
                    right: 20px;
                    z-index: 1000000;
                    background: ${type === 'success' ? '#d4edda' : type === 'error' ? '#f8d7da' : '#d1ecf1'};
                    color: ${type === 'success' ? '#155724' : type === 'error' ? '#721c24' : '#0c5460'};
                    border: 1px solid ${type === 'success' ? '#c3e6cb' : type === 'error' ? '#f5c6cb' : '#bee5eb'};
                    border-radius: 6px;
                    padding: 15px 20px;
                    max-width: 400px;
                    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
                    font-weight: 500;
                    opacity: 0;
                    transform: translateY(-20px);
                    transition: all 0.3s ease;
                ">
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <span style="font-size: 18px;">
                            ${type === 'success' ? '✅' : type === 'error' ? '❌' : 'ℹ️'}
                        </span>
                        <span>${message}</span>
                        <button onclick="jQuery(this).closest('.merii-notification').fadeOut(200)" style="
                            background: none;
                            border: none;
                            font-size: 18px;
                            cursor: pointer;
                            opacity: 0.7;
                            margin-left: auto;
                            padding: 0 5px;
                        ">&times;</button>
                    </div>
                </div>
            `);
            
            jQuery('body').append(notification);
            
            setTimeout(() => {
                notification.css({
                    opacity: 1,
                    transform: 'translateY(0)'
                });
            }, 10);
            
            setTimeout(() => {
                notification.fadeOut(300, function() {
                    jQuery(this).remove();
                });
            }, 5000);
        }
    };
    
    window.meriiShowOrderItems = function(orderId) {
        jQuery.ajax({
            url: meriiPOSAjax.ajaxUrl,
            type: 'POST',
            data: {
                action: 'merii_pos_orders_ajax',
                security: meriiPOSAjax.nonce,
                business_id: MeriiPOSOrders.businessId,
                orders_action: 'get_order_items',
                order_id: orderId
            },
            success: function(response) {
                if (response.success) {
                    jQuery('#merii-order-items-detail').html(response.data.html);
                    jQuery('#merii-order-items-popup').fadeIn(200);
                    jQuery('body').css('overflow', 'hidden');
                } else {
                    MeriiPOSOrders.showNotification(response.data.message, 'error');
                }
            },
            error: function() {
                MeriiPOSOrders.showNotification('Error loading order items.', 'error');
            }
        });
    };
    </script>
    <?php
}

add_action('wp_head', 'merii_pos_orders_styles');
add_action('wp_footer', 'merii_pos_orders_scripts');

?>