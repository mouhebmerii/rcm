<?php
/**
 * Merii POS Home Handler - Complete Dynamic POS Interface v1.0.0
 * Handles the main POS home screen with products, cart, and order management
 * 
 * @package Merii_RCM
 * @version 1.0.0
 * @file merii-pos-home-handler.php
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Merii_POS_Home_Handler {

    /**
     * Constructor
     */
    public function __construct() {
        // Add AJAX handlers for dynamic POS operations
        add_action( 'wp_ajax_merii_pos_home_ajax', array( $this, 'handle_ajax_requests' ) );
        add_action( 'wp_ajax_merii_get_latest_order', array( $this, 'handle_get_latest_order' ) );
        add_action( 'wp_ajax_merii_place_pos_order', array( $this, 'handle_place_order' ) );
    }

    /**
     * Check if user can access POS Home
     */
private function can_access_pos_home() {
    $current_user = wp_get_current_user();
    $allowed_roles = ['administrator', 'business_owner', 'editor', 'author', 'staff']; // Added 'staff'
    
    return array_intersect($allowed_roles, $current_user->roles) ? true : false;
}

    /**
     * Generate POS Home content - Main Interface
     */
    public function generate_pos_home_content( $user_business, $settings ) {
        if ( ! $this->can_access_pos_home() ) {
            return $this->render_access_denied();
        }

        // Get business data
        $classifications = $this->get_business_classifications( $user_business->ID );
        $products = $this->get_business_products( $user_business->ID );
        $tables = $this->get_business_tables( $user_business->ID );
        $latest_order = $this->get_latest_order( $user_business->ID );
        $currency_symbol = $this->get_currency_symbol( $this->get_business_currency( $user_business->ID ) );

        ob_start();
        ?>
        <div class="merii-pos-home">
            <!-- Main POS Container -->
            <div class="merii-pos-container-home">
                
                <!-- Left Container (60% - Products & Classifications) -->
                <div class="merii-pos-left-container">
                    
                    <!-- Classifications Filter Row -->
                    <div class="merii-classifications-filter">
                        <div class="classification-tabs">
                            <button type="button" class="classification-tab active" data-classification-id="all">
                                🏷️ All Products
                            </button>
                            <?php foreach ( $classifications as $classification ) : ?>
                                <button type="button" class="classification-tab" data-classification-id="<?php echo esc_attr( $classification->ID ); ?>">
                                    📁 <?php echo esc_html( $classification->post_title ); ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Products Grid Container -->
                    <div class="merii-products-container">
                        <div class="merii-products-grid" id="merii-products-grid">
                            <?php $this->render_products_grid( $products, $currency_symbol ); ?>
                        </div>
                        
                        <!-- No Products Message -->
                        <div class="merii-no-products" id="merii-no-products" style="display: none;">
                            <div class="no-products-icon">📦</div>
                            <h3>No Products Found</h3>
                            <p>No products available in this category.</p>
                        </div>
                    </div>
                </div>

                <!-- Right Container (40% - Latest Order, Actions, Cart) -->
                <div class="merii-pos-right-container">
                    
                    <!-- Latest Order Row -->
                    <div class="merii-latest-order" id="merii-latest-order">
                        <?php $this->render_latest_order( $latest_order ); ?>
                    </div>

                    <!-- Action Icons Row -->
                    <div class="merii-pos-actions-row">
                        <button type="button" class="pos-action-btn" id="hold-orders-btn" title="View Waiting Orders">
                            <i class="eicon-pause"></i>
                            <span>Hold</span>
                        </button>
                        <button type="button" class="pos-action-btn" id="clear-cart-btn" title="Clear Cart">
                            <i class="eicon-trash"></i>
                            <span>Clear</span>
                        </button>
                        <button type="button" class="pos-action-btn" id="calculator-btn" title="Calculator">
                            <i class="eicon-plus-circle"></i>
                            <span>Calc</span>
                        </button>
                    </div>

                    <!-- Shopping Cart -->
                    <div class="merii-shopping-cart">
                        <div class="cart-header">
                            <h3>🛒 Current Order</h3>
                            <span class="cart-count" id="cart-count">0 items</span>
                        </div>
                        
                        <div class="cart-items" id="cart-items">
                            <div class="empty-cart" id="empty-cart">
                                <div class="empty-cart-icon">🛒</div>
                                <p>Your cart is empty</p>
                                <small>Click on products to add them to your order</small>
                            </div>
                        </div>
                        
                        <div class="cart-footer" id="cart-footer" style="display: none;">
                            <div class="cart-total">
                                <strong>Total: <span id="cart-total"><?php echo $currency_symbol; ?>0.00</span></strong>
                            </div>
                            
                           
                        <div class="order-options">
                            <div class="order-row">
                                <div class="table-selection">
                                    <label for="order-table-select">Select Table:</label>
                                    <select id="order-table-select" class="table-select">
                                        <option value="">-- Choose Table --</option>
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
                                
                                <button type="button" class="place-order-btn" id="place-order-btn">
                                    ✅ Place Order
                                </button>
                            </div>
                        </div>

                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Calculator Popup -->
        <div class="merii-calculator-popup" id="merii-calculator-popup" style="display: none;">
            <div class="calculator-overlay" onclick="meriiCloseCalculator()"></div>
            <div class="calculator-content">
                <div class="calculator-header">
                    <h3>🧮 Price Calculator</h3>
                    <button type="button" class="calculator-close" onclick="meriiCloseCalculator()">&times;</button>
                </div>
                <div class="calculator-body">
                    <div class="calculator-display">
                        <input type="text" id="calculator-display" readonly value="0">
                    </div>
                    <div class="calculator-buttons">
                        <button type="button" class="calc-btn calc-clear" onclick="meriiCalcClear()">C</button>
                        <button type="button" class="calc-btn calc-operator" onclick="meriiCalcInput('/')">/</button>
                        <button type="button" class="calc-btn calc-operator" onclick="meriiCalcInput('*')">×</button>
                        <button type="button" class="calc-btn calc-operator" onclick="meriiCalcInput('-')">-</button>
                        
                        <button type="button" class="calc-btn calc-number" onclick="meriiCalcInput('7')">7</button>
                        <button type="button" class="calc-btn calc-number" onclick="meriiCalcInput('8')">8</button>
                        <button type="button" class="calc-btn calc-number" onclick="meriiCalcInput('9')">9</button>
                        <button type="button" class="calc-btn calc-operator calc-plus" onclick="meriiCalcInput('+')">+</button>
                        
                        <button type="button" class="calc-btn calc-number" onclick="meriiCalcInput('4')">4</button>
                        <button type="button" class="calc-btn calc-number" onclick="meriiCalcInput('5')">5</button>
                        <button type="button" class="calc-btn calc-number" onclick="meriiCalcInput('6')">6</button>
                        
                        <button type="button" class="calc-btn calc-number" onclick="meriiCalcInput('1')">1</button>
                        <button type="button" class="calc-btn calc-number" onclick="meriiCalcInput('2')">2</button>
                        <button type="button" class="calc-btn calc-number" onclick="meriiCalcInput('3')">3</button>
                        <button type="button" class="calc-btn calc-equals" onclick="meriiCalcEquals()" rowspan="2">=</button>
                        
                        <button type="button" class="calc-btn calc-number calc-zero" onclick="meriiCalcInput('0')">0</button>
                        <button type="button" class="calc-btn calc-number" onclick="meriiCalcInput('.')">.</button>
                    </div>
                    <div class="calculator-actions">
                        <button type="button" class="calc-action-btn calc-add-to-total" onclick="meriiAddToCartTotal()">
                            ➕ Add to Total
                        </button>
                        <button type="button" class="calc-action-btn calc-subtract-from-total" onclick="meriiSubtractFromCartTotal()">
                            ➖ Subtract from Total
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Order Success Popup -->
        <div class="merii-success-popup" id="merii-success-popup" style="display: none;">
            <div class="success-overlay"></div>
            <div class="success-content">
                <div class="success-icon">✅</div>
                <h3>Order Placed Successfully!</h3>
                <p id="success-message">Your order has been created and sent to the kitchen.</p>
                <button type="button" class="success-close-btn" onclick="meriiCloseSuccessPopup()">Continue</button>
            </div>
        </div>

        <!-- Store business data for JavaScript -->
        <script>
        window.meriiPOSHomeData = {
            businessId: <?php echo $user_business->ID; ?>,
            currencySymbol: <?php echo json_encode( $currency_symbol ); ?>,
            ajaxUrl: '<?php echo admin_url( 'admin-ajax.php' ); ?>',
            nonce: '<?php echo wp_create_nonce( 'merii_pos_ajax_nonce' ); ?>',
            products: <?php echo json_encode( $this->prepare_products_data( $products ) ); ?>,
            cart: [],
            pinnedProducts: [],
            calculatorValue: '0',
            calculatorOperator: null,
            calculatorPrevious: null
        };
        </script>

        <?php
        $this->render_pos_home_styles();
        $this->render_pos_home_scripts();
        
        return ob_get_clean();
    }

    /**
     * Render products grid
     */
    private function render_products_grid( $products, $currency_symbol ) {
        foreach ( $products as $product ) {
            $price = get_post_meta( $product->ID, '_merii_product_price', true );
            $sale_price = get_post_meta( $product->ID, '_merii_product_sale_price', true );
            $stock = get_post_meta( $product->ID, '_merii_product_stock_status', true );
            $classification_id = get_post_meta( $product->ID, '_merii_product_classification_id', true );
            $product_image = get_the_post_thumbnail_url( $product->ID, 'medium' );
            
            $final_price = $sale_price && $sale_price > 0 ? $sale_price : $price;
            $is_out_of_stock = $stock === 'out_of_stock';
            
            ?>
            <div class="product-card" 
                 data-product-id="<?php echo esc_attr( $product->ID ); ?>"
                 data-classification-id="<?php echo esc_attr( $classification_id ); ?>"
                 data-price="<?php echo esc_attr( $final_price ); ?>"
                 data-stock="<?php echo esc_attr( $stock ); ?>"
                 <?php echo $is_out_of_stock ? 'data-out-of-stock="true"' : ''; ?>>
                
                <div class="product-image-container">
                    <?php if ( $product_image ) : ?>
                        <img src="<?php echo esc_url( $product_image ); ?>" alt="<?php echo esc_attr( $product->post_title ); ?>" class="product-image">
                    <?php else : ?>
                        <div class="product-no-image">📦</div>
                    <?php endif; ?>
                    
                    <!-- Pin Button -->
                    <button type="button" class="pin-btn" data-product-id="<?php echo esc_attr( $product->ID ); ?>" title="Pin Product">
                        📌
                    </button>
                    
                    <?php if ( $is_out_of_stock ) : ?>
                        <div class="out-of-stock-overlay">
                            <span>Out of Stock</span>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="product-info">
                    <h4 class="product-title"><?php echo esc_html( $product->post_title ); ?></h4>
                    <div class="product-price">
                        <?php if ( $sale_price && $sale_price > 0 ) : ?>
                            <span class="original-price"><?php echo $currency_symbol . number_format( $price, 2 ); ?></span>
                            <span class="sale-price"><?php echo $currency_symbol . number_format( $sale_price, 2 ); ?></span>
                        <?php else : ?>
                            <span class="current-price"><?php echo $currency_symbol . number_format( $price, 2 ); ?></span>
                        <?php endif; ?>
                    </div>
                </div>
                
                <?php if ( ! $is_out_of_stock ) : ?>
                    <div class="add-to-cart-overlay">
                        <button type="button" class="add-to-cart-btn" data-product-id="<?php echo esc_attr( $product->ID ); ?>">
                            ➕ Add to Cart
                        </button>
                    </div>
                <?php endif; ?>
            </div>
            <?php
        }
    }

    /**
     * Render latest order
     */
    private function render_latest_order( $latest_order ) {
    if ( $latest_order ) {
        $table_id = get_post_meta( $latest_order->ID, '_merii_order_table_id', true );
        $order_items = get_post_meta( $latest_order->ID, '_merii_order_items', true );
        $table_name = 'Unknown Table';
        
        if ( $table_id ) {
            $table_number = get_post_meta( $table_id, '_merii_table_number', true );
            $table_name_meta = get_post_meta( $table_id, '_merii_table_name', true );
            $table_name = $table_name_meta ?: 'Table ' . $table_number;
        }
        
        // FIXED: Show product names instead of just count
        $items_display = '';
        $items_count = 0;
        if ( is_array( $order_items ) && !empty( $order_items ) ) {
            $product_names = array();
            foreach ( $order_items as $item ) {
                $items_count += intval( $item['quantity'] ?? 0 );
                $product_names[] = esc_html( $item['name'] ?? 'Unknown Product' );
            }
            $items_display = implode( ', ', array_slice( $product_names, 0, 3 ) );
            if ( count( $product_names ) > 3 ) {
                $items_display .= '...';
            }
        } else {
            $items_display = 'No items';
        }
        
        $time_ago = human_time_diff( strtotime( $latest_order->post_date ), current_time( 'timestamp' ) ) . ' ago';
        
        ?>
        <div class="latest-order-card" onclick="meriiViewOrders()">
            <div class="latest-order-icon">🍽️</div>
            <div class="latest-order-info">
                <div class="latest-order-title">Latest Order</div>
                <div class="latest-order-details">
                    <strong><?php echo esc_html( $table_name ); ?></strong>
                </div>
                <div class="latest-order-items"><?php echo $items_display; ?></div>
                <div class="latest-order-time"><?php echo esc_html( $time_ago ); ?></div>
            </div>
            <div class="latest-order-arrow">▶</div>
        </div>
        <?php
    } else {
        ?>
        <div class="no-latest-order">
            <div class="no-order-icon">📋</div>
            <div class="no-order-text">
                <div>No recent orders</div>
                <small>Orders will appear here</small>
            </div>
        </div>
        <?php
    }
}

    /**
     * Get business classifications
     */
    private function get_business_classifications( $business_id ) {
        return get_posts([
            'post_type' => 'merii_product_class',
            'meta_query' => [
                [
                    'key' => '_merii_linked_business_id',
                    'value' => $business_id,
                    'compare' => '='
                ]
            ],
            'posts_per_page' => -1,
            'orderby' => 'title',
            'order' => 'ASC'
        ]);
    }

    /**
     * Get business products
     */
    private function get_business_products( $business_id ) {
        return get_posts([
            'post_type' => 'merii_product',
            'meta_query' => [
                [
                    'key' => '_merii_product_business_id',
                    'value' => $business_id,
                    'compare' => '='
                ]
            ],
            'posts_per_page' => -1,
            'orderby' => 'title',
            'order' => 'ASC'
        ]);
    }

    /**
     * Get business tables
     */
    private function get_business_tables( $business_id ) {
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
     * Get latest order
     */
    private function get_latest_order( $business_id ) {
        $orders = get_posts([
            'post_type' => 'merii_order',
            'meta_query' => [
                [
                    'key' => '_merii_order_business_id',
                    'value' => $business_id,
                    'compare' => '='
                ]
            ],
            'posts_per_page' => 1,
            'orderby' => 'date',
            'order' => 'DESC'
        ]);
        
        return !empty($orders) ? $orders[0] : null;
    }

    /**
     * Get business currency
     */
    private function get_business_currency( $business_id ) {
        $currency = get_post_meta( $business_id, '_merii_rcm_currency', true );
        return $currency ?: 'TND';
    }

    /**
     * Get currency symbol
     */
    private function get_currency_symbol( $currency_code ) {
        $symbols = [
            'TND' => 'TND',
            'USD' => '$',
            'EUR' => '€',
            'GBP' => '£',
            'JPY' => '¥',
        ];
        
        return $symbols[ $currency_code ] ?? $currency_code;
    }

    /**
     * Prepare products data for JavaScript
     */
    private function prepare_products_data( $products ) {
        $data = [];
        foreach ( $products as $product ) {
            $price = get_post_meta( $product->ID, '_merii_product_price', true );
            $sale_price = get_post_meta( $product->ID, '_merii_product_sale_price', true );
            $classification_id = get_post_meta( $product->ID, '_merii_product_classification_id', true );
            
            $data[] = [
                'id' => $product->ID,
                'title' => $product->post_title,
                'price' => $sale_price && $sale_price > 0 ? $sale_price : $price,
                'classification_id' => $classification_id
            ];
        }
        return $data;
    }

    /**
     * Handle AJAX requests
     */
    public function handle_ajax_requests() {
        // Verify nonce
        if ( ! wp_verify_nonce( $_POST['security'], 'merii_pos_ajax_nonce' ) ) {
            wp_send_json_error( array( 'message' => 'Security check failed.' ) );
        }

        $action = sanitize_text_field( $_POST['pos_action'] ?? '' );
        
        switch ( $action ) {
            case 'get_latest_order':
                $this->handle_get_latest_order();
                break;
            case 'place_order':
                $this->handle_place_order();
                break;
            default:
                wp_send_json_error( array( 'message' => 'Invalid action.' ) );
        }
    }

    /**
     * Handle get latest order AJAX
     */
    public function handle_get_latest_order() {
        $business_id = absint( $_POST['business_id'] ?? 0 );
        
        if ( ! $business_id ) {
            wp_send_json_error( array( 'message' => 'Invalid business ID.' ) );
        }

        $latest_order = $this->get_latest_order( $business_id );
        
        ob_start();
        $this->render_latest_order( $latest_order );
        $html = ob_get_clean();
        
        wp_send_json_success( array( 'html' => $html ) );
    }

    /**
     * Handle place order AJAX
     */
    public function handle_place_order() {
    // Verify nonce
    if ( ! wp_verify_nonce( $_POST['security'], 'merii_pos_ajax_nonce' ) ) {
        wp_send_json_error( array( 'message' => 'Security check failed.' ) );
    }

    // Check permissions
    if ( ! $this->can_access_pos_home() ) {
        wp_send_json_error( array( 'message' => 'You do not have permission to place orders.' ) );
    }

    $business_id = absint( $_POST['business_id'] ?? 0 );
    $table_id = absint( $_POST['table_id'] ?? 0 );
    $cart_items_json = stripslashes( $_POST['cart_items'] ?? '[]' );
    $cart_items = json_decode( $cart_items_json, true );

    if ( ! $business_id || ! $table_id || empty( $cart_items ) ) {
        wp_send_json_error( array( 'message' => 'Invalid order data. Please check table selection and cart items.' ) );
    }

    // Verify table exists and belongs to business
    $table = get_post( $table_id );
    if ( ! $table || $table->post_type !== 'merii_table' ) {
        wp_send_json_error( array( 'message' => 'Selected table not found.' ) );
    }

    $table_business_id = get_post_meta( $table_id, '_merii_table_business_id', true );
    if ( $table_business_id != $business_id ) {
        wp_send_json_error( array( 'message' => 'Table does not belong to this business.' ) );
    }

    // Get table info
    $table_number = get_post_meta( $table_id, '_merii_table_number', true );
    $table_name = get_post_meta( $table_id, '_merii_table_name', true );
    if ( empty( $table_name ) ) {
        $table_name = 'Table ' . $table_number;
    }

    // Generate order number and title
    $order_number = wp_rand( 100000000, 999999999 );
    $order_title = 'Order #' . $order_number . ' - ' . $table_name;

    // Create the order post
    $order_id = wp_insert_post([
        'post_title' => $order_title,
        'post_type' => 'merii_order',
        'post_status' => 'publish',
        'post_author' => get_current_user_id()
    ], true);

    if ( is_wp_error( $order_id ) ) {
        wp_send_json_error( array( 'message' => 'Failed to create order: ' . $order_id->get_error_message() ) );
    }

    // Save order metadata
    update_post_meta( $order_id, '_merii_order_business_id', $business_id );
    update_post_meta( $order_id, '_merii_order_table_id', $table_id );
    update_post_meta( $order_id, '_merii_order_status', 'In Progress' );
    update_post_meta( $order_id, '_merii_order_payment_method', 'Cash' );
    update_post_meta( $order_id, '_merii_order_items', $cart_items );
    update_post_meta( $order_id, '_merii_order_customer_note', '' );
    update_post_meta( $order_id, '_merii_order_last_updated_by', get_current_user_id() );

    wp_send_json_success([
        'message' => 'Order placed successfully!',
        'order_id' => $order_id,
        'order_number' => $order_number,
        'table_name' => $table_name
    ]);
}   

    /**
     * Render access denied message
     */
    private function render_access_denied() {
        return '<div class="pos-section">
            <h2>🏠 POS Home</h2>
            <div style="padding: 30px; text-align: center; background: #f8d7da; color: #721c24; border-radius: 8px;">
                <h3>🚫 Access Restricted</h3>
                <p>You do not have permission to access the POS system.</p>
            </div>
        </div>';
    }

    /**
     * Render POS Home Styles
     */
    private function render_pos_home_styles() {
        ?>
        <style>
            /* ===========================
               POS HOME MAIN LAYOUT
               =========================== */
            .merii-pos-home {
                padding: 0;
                margin: 0;
                height: 100%;
                font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            }

            .merii-pos-container-home {
                display: flex;
                gap: 10px;
                height: calc(100vh - 120px);
                overflow: hidden;
            }

            /* ===========================
               LEFT CONTAINER (60%)
               =========================== */
            .merii-pos-left-container {
                width: 60%;
                display: flex;
                flex-direction: column;
                gap: 10px;
                overflow: hidden;
            }

            /* Classifications Filter */
            .merii-classifications-filter {
                background: white;
                border-radius: 8px;
                padding: 15px;
                box-shadow: 0 2px 4px rgba(0,0,0,0.1);
                flex-shrink: 0;
            }

            .classification-tabs {
                display: flex;
                gap: 8px;
                flex-wrap: wrap;
            }

            .classification-tab {
                padding: 8px 16px;
                color:black;
                border: 2px solid #e0e0e0;
                background: white;
                border-radius: 20px;
                cursor: pointer;
                font-size: 13px;
                font-weight: 500;
                transition: all 0.2s ease;
                white-space: nowrap;
            }

            .classification-tab:hover {
                border-color: #ffd693;
                background: #fff8e6;
            }

            .classification-tab.active {
                background: #ffd693;
                border-color: #ffb347;
                color: #333;
            }

            /* Products Container */
            .merii-products-container {
                flex: 1;
                background: white;
                border-radius: 8px;
                padding: 15px;
                box-shadow: 0 2px 4px rgba(0,0,0,0.1);
                overflow: hidden;
                display: flex;
                flex-direction: column;
            }

            .merii-products-grid {
                display: grid;
                grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
                gap: 15px;
                overflow-y: auto;
                flex: 1;
                padding-right: 8px;
            }

            .merii-products-grid::-webkit-scrollbar {
                width: 6px;
            }

            .merii-products-grid::-webkit-scrollbar-track {
                background: #f1f1f1;
                border-radius: 3px;
            }

            .merii-products-grid::-webkit-scrollbar-thumb {
                background: #ccc;
                border-radius: 3px;
            }

            .merii-products-grid::-webkit-scrollbar-thumb:hover {
                background: #999;
            }

            /* Product Cards */
            .product-card {
                background: #f8f9fa;
                border: 2px solid #e9ecef;
                border-radius: 12px;
                overflow: hidden;
                cursor: pointer;
                transition: all 0.2s ease;
                position: relative;
                aspect-ratio: 1;
                display: flex;
                flex-direction: column;
            }

            .product-card:hover {
                transform: translateY(-2px);
                box-shadow: 0 4px 12px rgba(0,0,0,0.15);
                border-color: #ffd693;
            }

            .product-card.pinned {
                border-color: #ff6b6b;
                background: #fff5f5;
                box-shadow: 0 0 0 2px #ff6b6b;
                order: -1;
            }

            .product-card[data-out-of-stock="true"] {
                opacity: 0.6;
                cursor: not-allowed;
            }

            .product-card[data-out-of-stock="true"]:hover {
                transform: none;
                box-shadow: none;
            }

            .product-image-container {
                position: relative;
                height: 120px;
                overflow: hidden;
                background: #e9ecef;
                display: flex;
                align-items: center;
                justify-content: center;
            }

            .product-image {
                width: 100%;
                height: 100%;
                object-fit: cover;
            }

            .product-no-image {
                font-size: 32px;
                color: #666;
            }

            .pin-btn {
                position: absolute;
                top: 8px;
                left: 8px;
                background: rgba(255, 255, 255, 0.9);
                border: none;
                border-radius: 50%;
                width: 28px;
                height: 28px;
                padding: 10px;
                cursor: pointer;
                font-size: 12px;
                display: flex;
                align-items: center;
                justify-content: center;
                transition: all 0.2s ease;
                z-index: 10;
            }
            .order-row {
    display: flex;
    align-items: flex-end;
    gap: 15px;
}

.table-selection {
    flex: 1;
}

.table-selection label {
    display: block;
    font-size: 12px;
    font-weight: 600;
    color: #333;
    margin-bottom: 5px;
}

.table-select {
    width: 100%;
    padding: 8px 12px;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-size: 13px;
    background: white;
}

.place-order-btn {
    background: #28a745;
    color: white;
    border: none;
    padding: 8px 20px;
    border-radius: 6px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s ease;
    white-space: nowrap;
    height: fit-content;
}

.place-order-btn:hover {
    background: #218838;
    transform: translateY(-1px);
}

.place-order-btn:disabled {
    background: #ccc;
    cursor: not-allowed;
    transform: none;
}

/* Latest order items display */
.latest-order-items {
    font-size: 11px;
    color: #666;
    margin-bottom: 2px;
    font-style: italic;
}

/* Responsive fix for mobile */
@media (max-width: 768px) {
    .order-row {
        flex-direction: column;
        gap: 10px;
        align-items: stretch;
    }
    
    .place-order-btn {
        width: 100%;
        text-align: center;
    }
}
            .pin-btn:hover {
                background: #ff6b6b;
                color: white;
                transform: scale(1.1);
            }

            .pin-btn.pinned {
                background: #ff6b6b;
                color: white;
            }

            .out-of-stock-overlay {
                position: absolute;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                background: rgba(0, 0, 0, 0.7);
                display: flex;
                align-items: center;
                justify-content: center;
                color: white;
                font-weight: 600;
                font-size: 12px;
            }

            .product-info {
                padding: 10px;
                flex: 1;
                display: flex;
                flex-direction: column;
                justify-content: space-between;
            }

            .product-title {
                font-size: 13px;
                font-weight: 600;
                color: #333;
                margin: 0 0 8px 0;
                line-height: 1.2;
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
            }

            .product-price {
                font-weight: 600;
                font-size: 14px;
            }

            .original-price {
                text-decoration: line-through;
                color: #999;
                font-size: 12px;
                margin-right: 5px;
            }

            .sale-price {
                color: #e74c3c;
            }

            .current-price {
                color: #007cba;
            }

            .add-to-cart-overlay {
                position: absolute;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                background: rgba(255, 214, 147, 0.68);
                display: flex;
                align-items: center;
                justify-content: center;
                opacity: 0;
                transition: opacity 0.2s ease;
            }

            .product-card:hover .add-to-cart-overlay {
                opacity: 1;
            }

            .add-to-cart-btn {
                background: #333;
                color: white;
                border: none;
                padding: 10px 16px;
                border-radius: 6px;
                font-weight: 600;
                font-size: 12px;
                cursor: pointer;
                transition: all 0.2s ease;
            }

            .add-to-cart-btn:hover {
                background: #000;
                transform: scale(1.05);
            }

            /* No Products State */
            .merii-no-products {
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                height: 200px;
                color: #666;
                text-align: center;
            }

            .no-products-icon {
                font-size: 48px;
                margin-bottom: 15px;
            }

            .merii-no-products h3 {
                margin: 0 0 10px 0;
                color: #333;
            }

            /* ===========================
               RIGHT CONTAINER (40%)
               =========================== */
            .merii-pos-right-container {
                width: 40%;
                display: flex;
                flex-direction: column;
                gap: 10px;
            }

            /* Latest Order */
            .merii-latest-order {
                background: white;
                border-radius: 8px;
                box-shadow: 0 2px 4px rgba(0,0,0,0.1);
                flex-shrink: 0;
            }

            .latest-order-card {
                padding-top: 5px;
                padding-bottom: 5px;
                padding-left:15px;
                padding-right: 15px;
                display: flex;
                align-items: center;
                gap: 12px;
                cursor: pointer;
                transition: all 0.2s ease;
                border-radius: 8px;
            }

            .latest-order-card:hover {
                background: #f8f9fa;
            }

            .latest-order-icon {
                font-size: 24px;
                width: 40px;
                height: 40px;
                display: flex;
                align-items: center;
                justify-content: center;
                background: #e8f5e8;
                border-radius: 50%;
            }

            .latest-order-info {
                flex: 1;
            }

            .latest-order-title {
                font-size: 12px;
                color: #666;
                text-transform: uppercase;
                letter-spacing: 0.5px;
                margin-bottom: 2px;
            }

            .latest-order-details {
                font-size: 14px;
                font-weight: 600;
                color: #333;
                margin-bottom: 2px;
            }

            .latest-order-time {
                font-size: 11px;
                color: #999;
            }

            .latest-order-arrow {
                color: #007cba;
                font-size: 14px;
            }

            .no-latest-order {
                padding: 15px;
                display: flex;
                align-items: center;
                gap: 12px;
                color: #666;
            }

            .no-order-icon {
                font-size: 24px;
                opacity: 0.5;
            }

            .no-order-text div {
                font-size: 14px;
                font-weight: 500;
            }

            .no-order-text small {
                font-size: 11px;
                color: #999;
            }

            /* Actions Row */
            .merii-pos-actions-row {
                background: white;
                border-radius: 8px;
                padding: 15px;
                box-shadow: 0 2px 4px rgba(0,0,0,0.1);
                display: flex;
                gap: 10px;
                flex-shrink: 0;
            }

            .pos-action-btn {
                flex: 1;
                background: #f8f9fa;
                border: 2px solid #e9ecef;
                border-radius: 8px;
                padding: 12px 8px;
                cursor: pointer;
                transition: all 0.2s ease;
                display: flex;
                flex-direction: column;
                align-items: center;
                gap: 4px;
                font-size: 11px;
                font-weight: 500;
                color: #333;
            }

            .pos-action-btn i {
                font-size: 18px;
            }

            .pos-action-btn:hover {
                background: #e9ecef;
                border-color: #007cba;
                color: #007cba;
                transform: translateY(-1px);
            }

            .pos-action-btn#clear-cart-btn:hover {
                border-color: #dc3545;
                color: #dc3545;
            }

            /* Shopping Cart */
  .merii-shopping-cart {
    flex: 1;
    background: white;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    display: flex;
    flex-direction: column;

    max-height: 80vh;       /* Limit height to viewport */
    overflow-y: auto;       /* Enable vertical scrolling */
    overflow-x: hidden;     /* Hide horizontal scroll */
    
    scrollbar-width: thin;  /* Firefox */
    scrollbar-color: #888 #f1f1f1; 
    padding-bottom: 35px;
}





            .cart-header {
                padding: 15px;
                border-bottom: 1px solid #e9ecef;
                display: flex;
                justify-content: space-between;
                align-items: center;
                flex-shrink: 0;
            }

            .cart-header h3 {
                margin: 0;
                font-size: 16px;
                color: #333;
            }

            .cart-count {
                font-size: 12px;
                color: #666;
                background: #f8f9fa;
                padding: 4px 8px;
                border-radius: 12px;
            }

            .cart-items {
                flex: 1;
                overflow-y: auto;
                padding: 0 15px;
            }

            .empty-cart {
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                height: 200px;
                color: #666;
                text-align: center;
            }

            .empty-cart-icon {
                font-size: 48px;
                margin-bottom: 15px;
                opacity: 0.5;
            }

            .empty-cart p {
                margin: 0 0 5px 0;
                font-weight: 500;
            }

            .empty-cart small {
                color: #999;
            }

            .cart-item {
                display: flex;
                align-items: center;
                justify-content: space-between;
                padding: 12px 0;
                border-bottom: 1px solid #f0f0f0;
            }

            .cart-item:last-child {
                border-bottom: none;
            }

            .cart-item-info {
                flex: 1;
                margin-right: 10px;
            }

            .cart-item-name {
                font-size: 13px;
                font-weight: 600;
                color: #333;
                margin-bottom: 2px;
            }

            .cart-item-price {
                font-size: 12px;
                color: #666;
            }

            .cart-item-controls {
                display: flex;
                align-items: center;
                gap: 8px;
            }

            .quantity-btn {
                background: #ffe0bdff;
                color:black;
                border: 1px solid #ddd;
                border-radius: 4px;
                width: 24px;
                height: 24px;
                cursor: pointer;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 12px;
                font-weight: 600;
                transition: all 0.2s ease;
            }

            .quantity-btn:hover {
                background: #e9ecef;
            }

            .quantity-btn.decrease:hover {
                background: #dc3545;
                color: white;
                border-color: #dc3545;
            }

            .quantity-btn.increase:hover {
                background: #28a745;
                color: white;
                border-color: #28a745;
            }

            .cart-item-quantity {
                font-size: 13px;
                font-weight: 600;
                min-width: 20px;
                text-align: center;
            }

            .cart-item-total {
                font-size: 13px;
                font-weight: 600;
                color: #007cba;
                margin-left: 10px;
                min-width: 60px;
                text-align: right;
            }

            .cart-footer {
                padding: 15px;
                border-top: 1px solid #e9ecef;
                flex-shrink: 0;
            }

            .cart-total {
                margin-bottom: 15px;
                padding: 10px;
                background: #f8f9fa;
                border-radius: 6px;
                text-align: center;
                font-size: 16px;
            }

            .order-options {
                display: flex;
                flex-direction: column;
                gap: 10px;
            }

            .table-selection label {
                display: block;
                font-size: 12px;
                font-weight: 600;
                color: #333;
                margin-bottom: 5px;
            }

            .table-select {
                width: 100%;
                padding: 8px 12px;
                border: 1px solid #ddd;
                border-radius: 4px;
                font-size: 13px;
                background: white;
            }

            .place-order-btn {
                background: #28a745;
                color: white;
                border: none;
                padding: 12px 20px;
                border-radius: 6px;
                font-size: 14px;
                font-weight: 600;
                cursor: pointer;
                transition: all 0.2s ease;
            }

            .place-order-btn:hover {
                background: #218838;
                transform: translateY(-1px);
            }

            .place-order-btn:disabled {
                background: #ccc;
                cursor: not-allowed;
                transform: none;
            }

            /* ===========================
               CALCULATOR POPUP
               =========================== */
            .merii-calculator-popup {
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                z-index: 999999;
                display: flex;
                align-items: center;
                justify-content: center;
            }

            .calculator-overlay {
                position: absolute;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0, 0, 0, 0.5);
            }

            .calculator-content {
                position: relative;
                background: white;
                border-radius: 12px;
                box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
                overflow: hidden;
                width: 300px;
            }

            .calculator-header {
                padding: 15px 20px;
                background: #f8f9fa;
                border-bottom: 1px solid #e9ecef;
                display: flex;
                justify-content: space-between;
                align-items: center;
            }

            .calculator-header h3 {
                margin: 0;
                font-size: 16px;
                color: #333;
            }

            .calculator-close {
                background: none;
                border: none;
                font-size: 20px;
                cursor: pointer;
                color: #666;
                width: 24px;
                height: 24px;
                display: flex;
                align-items: center;
                justify-content: center;
            }

            .calculator-body {
                padding: 20px;
            }

            .calculator-display {
                margin-bottom: 15px;
            }

            .calculator-display input {
                width: 100%;
                padding: 15px;
                border: 2px solid #e9ecef;
                border-radius: 8px;
                font-size: 18px;
                font-weight: 600;
                text-align: right;
                background: #f8f9fa;
                color: #333;
            }

            .calculator-buttons {
                display: grid;
                grid-template-columns: repeat(4, 1fr);
                gap: 8px;
                margin-bottom: 15px;
            }

            .calc-btn {
                padding: 15px;
                border: none;
                border-radius: 6px;
                cursor: pointer;
                font-size: 16px;
                font-weight: 600;
                transition: all 0.2s ease;
                background: #f8f9fa;
                color: #333;
            }

            .calc-btn:hover {
                background: #e9ecef;
                transform: translateY(-1px);
            }

            .calc-btn.calc-number {
                background: white;
                border: 1px solid #e9ecef;
            }

            .calc-btn.calc-operator {
                background: #007cba;
                color: white;
            }

            .calc-btn.calc-equals {
                background: #28a745;
                color: white;
                grid-row: span 2;
            }

            .calc-btn.calc-clear {
                background: #dc3545;
                color: white;
            }

            .calc-btn.calc-zero {
                grid-column: span 2;
            }

            .calculator-actions {
                display: flex;
                gap: 8px;
            }

            .calc-action-btn {
                flex: 1;
                padding: 10px;
                border: none;
                border-radius: 6px;
                cursor: pointer;
                font-size: 12px;
                font-weight: 600;
                transition: all 0.2s ease;
            }

            .calc-add-to-total {
                background: #28a745;
                color: white;
            }

            .calc-subtract-from-total {
                background: #dc3545;
                color: white;
            }

            .calc-action-btn:hover {
                transform: translateY(-1px);
                opacity: 0.9;
            }

            /* ===========================
               SUCCESS POPUP
               =========================== */
            .merii-success-popup {
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                z-index: 999999;
                display: flex;
                align-items: center;
                justify-content: center;
            }

            .success-overlay {
                position: absolute;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0, 0, 0, 0.5);
            }

            .success-content {
                position: relative;
                background: white;
                border-radius: 12px;
                padding: 40px;
                text-align: center;
                box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
                max-width: 400px;
                width: 90%;
            }

            .success-icon {
                font-size: 64px;
                margin-bottom: 20px;
            }

            .success-content h3 {
                margin: 0 0 15px 0;
                color: #28a745;
                font-size: 20px;
            }

            .success-content p {
                margin: 0 0 25px 0;
                color: #666;
            }

            .success-close-btn {
                background: #28a745;
                color: white;
                border: none;
                padding: 12px 30px;
                border-radius: 6px;
                font-size: 14px;
                font-weight: 600;
                cursor: pointer;
                transition: all 0.2s ease;
            }

            .success-close-btn:hover {
                background: #218838;
                transform: translateY(-1px);
            }

            /* ===========================
               RESPONSIVE DESIGN
               =========================== */
            @media (max-width: 1024px) {
                .merii-pos-container-home {
                    flex-direction: column;
                    height: auto;
                    min-height: calc(100vh - 120px);
                }

                .merii-pos-left-container,
                .merii-pos-right-container {
                    width: 100%;
                }

                .merii-pos-left-container {
                    order: 2;
                }

                .merii-pos-right-container {
                    order: 1;
                }

                .merii-products-grid {
                    grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
                }
            }

            @media (max-width: 768px) {
                .merii-pos-container-home {
                    gap: 8px;
                    padding: 8px;
                }

                .classification-tabs {
                    flex-direction: column;
                    gap: 5px;
                }

                .classification-tab {
                    text-align: center;
                }

                .merii-products-grid {
                    grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
                    gap: 10px;
                }

                .product-card {
                    border-radius: 8px;
                }

                .product-image-container {
                    height: 100px;
                }

                .product-title {
                    font-size: 12px;
                }

                .merii-pos-actions-row {
                    padding: 10px;
                }

                .pos-action-btn {
                    padding: 8px 4px;
                    font-size: 10px;
                }

                .pos-action-btn i {
                    font-size: 16px;
                }

                .calculator-content {
                    width: 280px;
                }

                .calc-btn {
                    padding: 12px;
                    font-size: 14px;
                }
            }
        </style>
        <?php
    }

    /**
     * Render POS Home JavaScript
     */
    private function render_pos_home_scripts() {
        ?>
        <script>
        // POS Home System
        window.MeriiPOSHome = {
            data: window.meriiPOSHomeData || {},
            
            init: function() {
                this.bindEvents();
                this.updateCartDisplay();
                this.startLatestOrderRefresh();
            },
            
            bindEvents: function() {
                // Classification filter tabs
                jQuery(document).on('click', '.classification-tab', this.handleClassificationFilter.bind(this));
                
                // Product actions
                jQuery(document).on('click', '.pin-btn', this.handlePinProduct.bind(this));
                jQuery(document).on('click', '.add-to-cart-btn', this.handleAddToCart.bind(this));
                jQuery(document).on('click', '.product-card:not([data-out-of-stock="true"])', this.handleProductClick.bind(this));
                
                // Cart actions
                jQuery(document).on('click', '.quantity-btn.increase', this.handleIncreaseQuantity.bind(this));
                jQuery(document).on('click', '.quantity-btn.decrease', this.handleDecreaseQuantity.bind(this));
                
                // Action buttons
                jQuery('#hold-orders-btn').on('click', this.handleHoldOrders.bind(this));
                jQuery('#clear-cart-btn').on('click', this.handleClearCart.bind(this));
                jQuery('#calculator-btn').on('click', this.handleShowCalculator.bind(this));
                
                // Order placement
                jQuery('#place-order-btn').on('click', this.handlePlaceOrder.bind(this));
                
                // Latest order click
                jQuery(document).on('click', '.latest-order-card', this.handleLatestOrderClick.bind(this));
            },
            
            handleClassificationFilter: function(e) {
                e.preventDefault();
                const button = jQuery(e.currentTarget);
                const classificationId = button.data('classification-id');
                
                // Update active tab
                jQuery('.classification-tab').removeClass('active');
                button.addClass('active');
                
                // Filter products
                this.filterProducts(classificationId);
            },
            
            filterProducts: function(classificationId) {
                const products = jQuery('.product-card');
                let visibleCount = 0;
                
                products.each(function() {
                    const product = jQuery(this);
                    const productClassificationId = product.data('classification-id');
                    
                    if (classificationId === 'all' || productClassificationId == classificationId) {
                        product.show();
                        visibleCount++;
                    } else {
                        product.hide();
                    }
                });
                
                // Show/hide no products message
                if (visibleCount === 0) {
                    jQuery('#merii-no-products').show();
                } else {
                    jQuery('#merii-no-products').hide();
                }
            },
            
            handlePinProduct: function(e) {
                e.stopPropagation();
                const button = jQuery(e.currentTarget);
                const productId = button.data('product-id');
                const productCard = button.closest('.product-card');
                
                if (button.hasClass('pinned')) {
                    // Unpin
                    button.removeClass('pinned');
                    productCard.removeClass('pinned');
                    this.data.pinnedProducts = this.data.pinnedProducts.filter(id => id != productId);
                } else {
                    // Pin
                    button.addClass('pinned');
                    productCard.addClass('pinned');
                    this.data.pinnedProducts.push(productId);
                }
                
                this.updateProductsOrder();
            },
            
            updateProductsOrder: function() {
                const grid = jQuery('#merii-products-grid');
                const products = grid.find('.product-card').toArray();
                
                products.sort((a, b) => {
                    const aIsPinned = jQuery(a).hasClass('pinned');
                    const bIsPinned = jQuery(b).hasClass('pinned');
                    
                    if (aIsPinned && !bIsPinned) return -1;
                    if (!aIsPinned && bIsPinned) return 1;
                    return 0;
                });
                
                grid.empty().append(products);
            },
            
            handleProductClick: function(e) {
                if (jQuery(e.target).hasClass('pin-btn') || jQuery(e.target).hasClass('add-to-cart-btn')) {
                    return;
                }
                
                const productCard = jQuery(e.currentTarget);
                this.addProductToCart(productCard);
            },
            
            handleAddToCart: function(e) {
                e.stopPropagation();
                const button = jQuery(e.currentTarget);
                const productCard = button.closest('.product-card');
                this.addProductToCart(productCard);
            },
            
            addProductToCart: function(productCard) {
                const productId = productCard.data('product-id');
                const price = parseFloat(productCard.data('price'));
                const title = productCard.find('.product-title').text();
                
                // Find existing item or create new one
                const existingIndex = this.data.cart.findIndex(item => item.id == productId);
                
                if (existingIndex >= 0) {
                    this.data.cart[existingIndex].quantity++;
                    this.data.cart[existingIndex].total = this.data.cart[existingIndex].quantity * price;
                } else {
                    this.data.cart.push({
                        id: productId,
                        title: title,
                        price: price,
                        quantity: 1,
                        total: price
                    });
                }
                
                this.updateCartDisplay();
                this.showAddToCartFeedback(productCard);
            },
            
            showAddToCartFeedback: function(productCard) {
                productCard.addClass('added-to-cart');
                setTimeout(() => {
                    productCard.removeClass('added-to-cart');
                }, 300);
            },
            
            handleIncreaseQuantity: function(e) {
                const button = jQuery(e.currentTarget);
                const productId = button.data('product-id');
                const item = this.data.cart.find(item => item.id == productId);
                
                if (item) {
                    item.quantity++;
                    item.total = item.quantity * item.price;
                    this.updateCartDisplay();
                }
            },
            
            handleDecreaseQuantity: function(e) {
                const button = jQuery(e.currentTarget);
                const productId = button.data('product-id');
                const itemIndex = this.data.cart.findIndex(item => item.id == productId);
                
                if (itemIndex >= 0) {
                    if (this.data.cart[itemIndex].quantity > 1) {
                        this.data.cart[itemIndex].quantity--;
                        this.data.cart[itemIndex].total = this.data.cart[itemIndex].quantity * this.data.cart[itemIndex].price;
                    } else {
                        this.data.cart.splice(itemIndex, 1);
                    }
                    this.updateCartDisplay();
                }
            },
            
            updateCartDisplay: function() {
                const cartItems = jQuery('#cart-items');
                const cartCount = jQuery('#cart-count');
                const cartTotal = jQuery('#cart-total');
                const cartFooter = jQuery('#cart-footer');
                const emptyCart = jQuery('#empty-cart');
                
                if (this.data.cart.length === 0) {
                    emptyCart.show();
                    cartFooter.hide();
                    cartCount.text('0 items');
                    return;
                }
                
                emptyCart.hide();
                cartFooter.show();
                
                // Update count
                const totalItems = this.data.cart.reduce((sum, item) => sum + item.quantity, 0);
                cartCount.text(totalItems + ' item' + (totalItems !== 1 ? 's' : ''));
                
                // Update items
                let itemsHtml = '';
                let total = 0;
                
                this.data.cart.forEach(item => {
                    total += item.total;
                    itemsHtml += `
                        <div class="cart-item">
                            <div class="cart-item-info">
                                <div class="cart-item-name">${item.title}</div>
                                <div class="cart-item-price">${this.data.currencySymbol}${item.price.toFixed(2)} each</div>
                            </div>
                            <div class="cart-item-controls">
                                <button class="quantity-btn decrease" data-product-id="${item.id}">−</button>
                                <span class="cart-item-quantity">${item.quantity}</span>
                                <button class="quantity-btn increase" data-product-id="${item.id}">+</button>
                            </div>
                            <div class="cart-item-total">${this.data.currencySymbol}${item.total.toFixed(2)}</div>
                        </div>
                    `;
                });
                
                cartItems.html(itemsHtml);
                
                // Update total
                cartTotal.text(this.data.currencySymbol + total.toFixed(2));
            },
            
            handleHoldOrders: function() {
                // Navigate to orders and filter for waiting payment
                if (window.meriiPosSystem && typeof window.meriiPosSystem.handleSidebarClick === 'function') {
                    // Switch to orders section
                    jQuery('.sidebar-item[data-section="orders"]').click();
                    
                    // Wait a moment then filter for waiting payment orders
                    setTimeout(() => {
                        jQuery('.merii-filter-btn[data-status="waiting-payment"]').click();
                    }, 500);
                }
            },
            
handleClearCart: function() {
    if (this.data.cart.length === 0) {
        this.showNotification('Cart is already empty', 'info');
        return;
    }
    
    // REMOVED CONFIRMATION - Direct clear
    this.data.cart = [];
    this.updateCartDisplay();
    this.showNotification('Cart cleared successfully', 'success');
},
            
            handleShowCalculator: function() {
                jQuery('#merii-calculator-popup').show();
                document.body.style.overflow = 'hidden';
            },
            
            handlePlaceOrder: function() {
    const tableId = jQuery('#order-table-select').val();
    
    if (!tableId) {
        this.showNotification('Please select a table', 'error');
        return;
    }
    
    if (this.data.cart.length === 0) {
        this.showNotification('Cart is empty', 'error');
        return;
    }
    
    // Prepare order data - FIXED FORMAT
// FIXED: Properly handle custom items (discounts/additions)
   // FIXED: Properly handle custom items (discounts/additions)
    const orderItems = this.data.cart.map(item => {
        // Check if it's a custom/discount item
        const isCustomItem = item.id.toString().startsWith('custom_') || item.id.toString().startsWith('discount_');
        
        return {
            product_id: isCustomItem ? 0 : item.id,  // Set to 0 for custom items
            name: item.title,
            price: parseFloat(item.price),
            quantity: parseInt(item.quantity),
            total: parseFloat(item.total),
            // ADD: Flag to identify custom items for backend processing
            is_custom: isCustomItem
        };
    });
    
    // Show loading
     const button = jQuery('#place-order-btn');
    const originalText = button.text();
    button.prop('disabled', true).text('Placing Order...');
    
    // Send AJAX request
    jQuery.ajax({
        url: this.data.ajaxUrl,
        type: 'POST',
        data: {
            action: 'merii_pos_orders_ajax',
            orders_action: 'add_order',
            security: this.data.nonce,
            business_id: this.data.businessId,
            order_table_id: tableId,
            order_items: JSON.stringify(orderItems), // This now includes custom items properly
            order_status: 'In Progress',
            order_payment_method: 'Cash',
            order_customer_note: ''
        },
        success: function(response) {
            button.prop('disabled', false).text(originalText);
            
            if (response.success) {
    this.showSuccessPopup(response.data.message);
    this.data.cart = [];
    this.updateCartDisplay();
    jQuery('#order-table-select').val('');
    
    // SIMPLE: Just use the existing bell refresh that already works perfectly
    if (window.meriiPosSystem && typeof window.meriiPosSystem.checkForNewOrders === 'function') {
        setTimeout(() => {
            window.meriiPosSystem.checkForNewOrders();
        }, 1000);
    }
} else {
    this.showNotification(response.data.message, 'error');
}
        }.bind(this),
        error: function(xhr, status, error) {
            button.prop('disabled', false).text(originalText);
            console.error('AJAX Error:', xhr.responseText);
            this.showNotification('Network error. Please try again. Error: ' + error, 'error');
        }.bind(this)
    });
},
            
            handleLatestOrderClick: function() {
                // Navigate to orders section
                if (window.meriiPosSystem && typeof window.meriiPosSystem.handleSidebarClick === 'function') {
                    jQuery('.sidebar-item[data-section="orders"]').click();
                }
            },
            
            startLatestOrderRefresh: function() {
                // Refresh latest order every 30 seconds
             setInterval(() => {
        if (window.meriiPosSystem && typeof window.meriiPosSystem.checkForNewOrders === 'function') {
            window.meriiPosSystem.checkForNewOrders();
        }
    }, 30000);
},
            
            refreshLatestOrder: function() {
    // Use the same refresh mechanism that works for orders/bell notifications
    if (window.meriiPosSystem && typeof window.meriiPosSystem.checkForNewOrders === 'function') {
        window.meriiPosSystem.checkForNewOrders();
    }
},
            
            showSuccessPopup: function(message) {
                jQuery('#success-message').text(message);
                jQuery('#merii-success-popup').show();
                document.body.style.overflow = 'hidden';
            },
            
            showNotification: function(message, type = 'info') {
                // Remove existing notifications
                jQuery('.merii-pos-notification').remove();
                
                const notification = jQuery(`
                    <div class="merii-pos-notification merii-pos-notification-${type}" style="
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
                            <button onclick="jQuery(this).closest('.merii-pos-notification').fadeOut(200)" style="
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
        
        // Calculator Functions
        window.meriiCloseCalculator = function() {
            jQuery('#merii-calculator-popup').hide();
            document.body.style.overflow = 'auto';
            MeriiPOSHome.data.calculatorValue = '0';
            MeriiPOSHome.data.calculatorOperator = null;
            MeriiPOSHome.data.calculatorPrevious = null;
            jQuery('#calculator-display').val('0');
        };
        
        window.meriiCalcInput = function(value) {
            const display = jQuery('#calculator-display');
            let currentValue = display.val();
            
            if (['+', '-', '*', '/'].includes(value)) {
                // Operator
                if (MeriiPOSHome.data.calculatorOperator && MeriiPOSHome.data.calculatorPrevious !== null) {
                    meriiCalcEquals();
                    currentValue = display.val();
                }
                MeriiPOSHome.data.calculatorPrevious = parseFloat(currentValue);
                MeriiPOSHome.data.calculatorOperator = value;
                MeriiPOSHome.data.calculatorValue = '';
            } else {
                // Number or decimal
                if (currentValue === '0' && value !== '.') {
                    currentValue = value;
                } else if (value === '.' && currentValue.includes('.')) {
                    return; // Don't add multiple decimals
                } else {
                    currentValue += value;
                }
                MeriiPOSHome.data.calculatorValue = currentValue;
                display.val(currentValue);
            }
        };
        
        window.meriiCalcClear = function() {
            MeriiPOSHome.data.calculatorValue = '0';
            MeriiPOSHome.data.calculatorOperator = null;
            MeriiPOSHome.data.calculatorPrevious = null;
            jQuery('#calculator-display').val('0');
        };
        
        window.meriiCalcEquals = function() {
            if (MeriiPOSHome.data.calculatorOperator && MeriiPOSHome.data.calculatorPrevious !== null) {
                const current = parseFloat(MeriiPOSHome.data.calculatorValue || jQuery('#calculator-display').val());
                const previous = MeriiPOSHome.data.calculatorPrevious;
                let result;
                
                switch (MeriiPOSHome.data.calculatorOperator) {
                    case '+':
                        result = previous + current;
                        break;
                    case '-':
                        result = previous - current;
                        break;
                    case '*':
                        result = previous * current;
                        break;
                    case '/':
                        result = current !== 0 ? previous / current : 0;
                        break;
                    default:
                        result = current;
                }
                
                result = Math.round(result * 100) / 100; // Round to 2 decimal places
                MeriiPOSHome.data.calculatorValue = result.toString();
                jQuery('#calculator-display').val(result);
                MeriiPOSHome.data.calculatorOperator = null;
                MeriiPOSHome.data.calculatorPrevious = null;
            }
        };
        
        window.meriiAddToCartTotal = function() {
            const calculatorValue = parseFloat(jQuery('#calculator-display').val() || 0);
            
            if (calculatorValue <= 0) {
                MeriiPOSHome.showNotification('Please enter a positive amount', 'error');
                return;
            }
            
            // Add custom item to cart
            const customItem = {
                id: 'custom_' + Date.now(),
                title: 'Custom Amount',
                price: calculatorValue,
                quantity: 1,
                total: calculatorValue
            };
            
            MeriiPOSHome.data.cart.push(customItem);
            MeriiPOSHome.updateCartDisplay();
            MeriiPOSHome.showNotification(`Added ${MeriiPOSHome.data.currencySymbol}${calculatorValue.toFixed(2)} to cart`, 'success');
            meriiCloseCalculator();
        };
        
        window.meriiSubtractFromCartTotal = function() {
            const calculatorValue = parseFloat(jQuery('#calculator-display').val() || 0);
            
            if (calculatorValue <= 0) {
                MeriiPOSHome.showNotification('Please enter a positive amount', 'error');
                return;
            }
            
            // Add negative custom item to cart
            const customItem = {
                id: 'discount_' + Date.now(),
                title: 'Discount',
                price: -calculatorValue,
                quantity: 1,
                total: -calculatorValue
            };
            
            MeriiPOSHome.data.cart.push(customItem);
            MeriiPOSHome.updateCartDisplay();
            MeriiPOSHome.showNotification(`Subtracted ${MeriiPOSHome.data.currencySymbol}${calculatorValue.toFixed(2)} from cart`, 'success');
            meriiCloseCalculator();
        };
        
        window.meriiCloseSuccessPopup = function() {
    jQuery('#merii-success-popup').hide();
    document.body.style.overflow = 'auto';
    
    // NEW: Navigate to orders section after placing order
    if (window.meriiPosSystem && typeof window.meriiPosSystem.handleSidebarClick === 'function') {
        // Trigger click on orders sidebar item
        jQuery('.sidebar-item[data-section="orders"]').click();
    }
};
        
        // Additional CSS for cart animations and feedback
        jQuery(document).ready(function() {
            // Add CSS for cart feedback animation
            jQuery('<style>')
                .prop('type', 'text/css')
                .html(`
                    .product-card.added-to-cart {
                        transform: scale(0.95);
                        background: #e8f5e8 !important;
                        border-color: #28a745 !important;
                    }
                    
                    .product-card.added-to-cart .add-to-cart-overlay {
                        background: rgba(40, 167, 69, 0.9) !important;
                    }
                    
                    .product-card.added-to-cart .add-to-cart-btn {
                        background: #fff !important;
                        color: #28a745 !important;
                    }
                    
                    .cart-item {
                        animation: slideInCart 0.3s ease-out;
                    }
                    
                    @keyframes slideInCart {
                        from {
                            opacity: 0;
                            transform: translateX(20px);
                        }
                        to {
                            opacity: 1;
                            transform: translateX(0);
                        }
                    }
                `)
                .appendTo('head');
            
            // Initialize POS Home System
            if (typeof window.meriiPOSHomeData !== 'undefined') {
                MeriiPOSHome.init();
                console.log('🏠 Merii POS Home System initialized successfully!');
            }
            
            // Handle ESC key for popups
            jQuery(document).on('keydown', function(e) {
                if (e.key === 'Escape') {
                    if (jQuery('#merii-calculator-popup').is(':visible')) {
                        meriiCloseCalculator();
                    }
                    if (jQuery('#merii-success-popup').is(':visible')) {
                        meriiCloseSuccessPopup();
                    }
                }
            });
            
            // Handle click outside popup to close
            jQuery(document).on('click', '.calculator-overlay, .success-overlay', function(e) {
                if (e.target === this) {
                    if (jQuery(this).hasClass('calculator-overlay')) {
                        meriiCloseCalculator();
                    } else if (jQuery(this).hasClass('success-overlay')) {
                        meriiCloseSuccessPopup();
                    }
                }
            });
            
            // Auto-focus table select when cart has items
            jQuery(document).on('DOMSubtreeModified', '#cart-footer', function() {
                if (jQuery('#cart-footer').is(':visible') && jQuery('#order-table-select').val() === '') {
                    setTimeout(() => {
                        jQuery('#order-table-select').focus();
                    }, 100);
                }
            });
            
            // Keyboard shortcuts
            jQuery(document).on('keydown', function(e) {
                // Only when not in input fields
                if (jQuery(e.target).is('input, textarea, select')) {
                    return;
                }
                
                switch(e.key) {
                    case 'c':
                    case 'C':
                        if (e.ctrlKey || e.metaKey) return; // Don't interfere with copy
                        MeriiPOSHome.handleClearCart();
                        break;
                    case 'h':
                    case 'H':
                        MeriiPOSHome.handleHoldOrders();
                        break;
                    case '+':
                    case '=':
                        MeriiPOSHome.handleShowCalculator();
                        break;
                    case 'Enter':
                        if (jQuery('#cart-footer').is(':visible')) {
                            MeriiPOSHome.handlePlaceOrder();
                        }
                        break;
                }
            });
            
            // Touch/swipe support for mobile
            let touchStartX = 0;
            let touchStartY = 0;
            
            jQuery(document).on('touchstart', '.product-card', function(e) {
                touchStartX = e.originalEvent.touches[0].clientX;
                touchStartY = e.originalEvent.touches[0].clientY;
            });
            
            jQuery(document).on('touchend', '.product-card', function(e) {
                const touchEndX = e.originalEvent.changedTouches[0].clientX;
                const touchEndY = e.originalEvent.changedTouches[0].clientY;
                const deltaX = touchEndX - touchStartX;
                const deltaY = touchEndY - touchStartY;
                
                // Swipe right to add to cart
                if (deltaX > 50 && Math.abs(deltaY) < 50) {
                    e.preventDefault();
                    MeriiPOSHome.addProductToCart(jQuery(this));
                }
                // Swipe left to pin/unpin
                else if (deltaX < -50 && Math.abs(deltaY) < 50) {
                    e.preventDefault();
                    jQuery(this).find('.pin-btn').click();
                }
            });
            
            // Auto-refresh products order when pinned products change
            let lastPinnedCount = 0;
            setInterval(() => {
                const currentPinnedCount = jQuery('.product-card.pinned').length;
                if (currentPinnedCount !== lastPinnedCount) {
                    MeriiPOSHome.updateProductsOrder();
                    lastPinnedCount = currentPinnedCount;
                }
            }, 1000);
        });
        </script>
        <?php
    }
}

// Integration function to be called from main POS file
function merii_pos_generate_home_content( $user_business, $settings ) {
    $home_handler = new Merii_POS_Home_Handler();
    return $home_handler->generate_pos_home_content( $user_business, $settings );
}

/**
 * USAGE INSTRUCTIONS FOR MERII POS HOME HANDLER
 * 
 * 🏠 COMPLETE POS HOME INTERFACE FEATURES:
 * 
 * ✅ LEFT CONTAINER (60%):
 * - Dynamic classification filter tabs
 * - Responsive products grid with square cards
 * - Product pinning system (red pin icon)
 * - Hover effects and add to cart overlay
 * - Out of stock product handling
 * - Mobile-friendly touch gestures
 * 
 * ✅ RIGHT CONTAINER (40%):
 * - Latest order display with real-time updates
 * - Action buttons row (Hold, Clear, Calculator)
 * - Shopping cart with quantity controls
 * - Table selection and order placement
 * - Total calculation with currency formatting
 * 
 * ✅ ADVANCED FEATURES:
 * - Functional calculator popup
 * - Add/subtract custom amounts to cart
 * - Real-time cart updates
 * - Order success notifications
 * - Keyboard shortcuts support
 * - Mobile swipe gestures
 * - Auto-refresh latest orders
 * 
 * 🎯 KEY FUNCTIONALITIES:
 * 
 * 🏷️ Classification Filtering:
 * - Click tabs to filter products by category
 * - "All Products" shows everything
 * - Dynamic product count updates
 * 
 * 📌 Product Pinning:
 * - Click pin icon to pin products to top
 * - Pinned products stay at top of grid
 * - Visual feedback with red border
 * 
 * 🛒 Shopping Cart:
 * - Click products to add to cart
 * - Increase/decrease quantities
 * - Shows item count and total
 * - Table selection required for order
 * 
 * 🧮 Calculator Integration:
 * - Add custom amounts to cart
 * - Subtract discounts from total
 * - Full calculator functionality
 * 
 * 📱 Mobile Optimizations:
 * - Touch-friendly interface
 * - Swipe right to add to cart
 * - Swipe left to pin/unpin
 * - Responsive grid layout
 * 
 * ⌨️ Keyboard Shortcuts:
 * - 'C' = Clear cart
 * - 'H' = View hold orders
 * - '+' = Open calculator
 * - 'Enter' = Place order
 * 
 * 🔄 Real-time Updates:
 * - Latest order refreshes every 30s
 * - Cart updates immediately
 * - Visual feedback for all actions
 * 
 * 🎨 INTEGRATION:
 * 
 * To integrate with main POS system, add this to your main POS file:
 * 
 * 1. Include this handler file
 * 2. In the loadStaticContent function for 'home':
 *    Replace static content with:
 *    const homeContent = merii_pos_generate_home_content($user_business, $settings);
 * 
 * 3. Ensure AJAX handlers are registered in constructor
 * 4. Add required database tables for orders/products
 * 
 * 🚀 DEPLOYMENT:
 * 
 * 1. Save as merii-pos-home-handler.php
 * 2. Include in main POS widget file
 * 3. Test all functionalities
 * 4. Customize styles as needed
 * 
 * This creates a complete, production-ready POS home interface
 * with professional UX and comprehensive functionality!
 */
?>