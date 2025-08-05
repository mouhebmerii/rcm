<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function merii_rcm_register_order_cpt() {
    $labels = [
        'name'                  => _x( 'Orders', 'Post Type General Name', 'merii-rcm' ),
        'singular_name'         => _x( 'Order', 'Post Type Singular Name', 'merii-rcm' ),
        'menu_name'             => __( 'Orders', 'merii-rcm' ),
        'name_admin_bar'        => __( 'Order', 'merii-rcm' ),
        'archives'              => __( 'Order Archives', 'merii-rcm' ),
        'attributes'            => __( 'Order Attributes', 'merii-rcm' ),
        'parent_item_colon'     => __( 'Parent Order:', 'merii-rcm' ),
        'all_items'             => __( 'All Orders', 'merii-rcm' ),
        'add_new_item'          => __( 'Add New Order', 'merii-rcm' ),
        'add_new'               => __( 'Add New', 'merii-rcm' ),
        'new_item'              => __( 'New Order', 'merii-rcm' ),
        'edit_item'             => __( 'Edit Order', 'merii-rcm' ),
        'update_item'           => __( 'Update Order', 'merii-rcm' ),
        'view_item'             => __( 'View Order', 'merii-rcm' ),
        'view_items'            => __( 'View Orders', 'merii-rcm' ),
        'search_items'          => __( 'Search Orders', 'merii-rcm' ),
        'not_found'             => __( 'Not found', 'merii-rcm' ),
        'not_found_in_trash'    => __( 'Not found in Trash', 'merii-rcm' ),
    ];

    $args = [
        'label'               => __( 'Orders', 'merii-rcm' ),
        'description'         => __( 'Order management system linked to businesses, products, and tables.', 'merii-rcm' ),
        'labels'              => $labels,
        'supports'            => [ 'title', 'custom-fields' ],
        'hierarchical'        => false,
        'public'              => true,
        'show_ui'             => true,
        'show_in_menu'        => false,
        'menu_position'       => 25,
        'show_in_admin_bar'   => true,
        'show_in_nav_menus'   => false,
        'can_export'          => true,
        'has_archive'         => false,
        'exclude_from_search' => true,
        'publicly_queryable'  => false,
        'capability_type'     => 'post',
        'show_in_rest'        => true,
        'rewrite'             => false,
        'map_meta_cap'        => true,
        'query_var'           => false,
    ];

    register_post_type( 'merii_order', $args );
}
add_action( 'init', 'merii_rcm_register_order_cpt', 0 );

function merii_rcm_add_orders_menu() {
    add_submenu_page(
        'edit.php?post_type=merii_rcm_restaurant',
        'Orders',
        'Orders', 
        'edit_posts',
        'edit.php?post_type=merii_order'
    );
}
add_action( 'admin_menu', 'merii_rcm_add_orders_menu', 30 );

function merii_rcm_add_order_meta_boxes() {
    add_meta_box(
        'merii_rcm_order_details',
        'Order Details',
        'merii_rcm_render_order_details_meta_box',
        'merii_order',
        'normal',
        'high'
    );
    
    add_meta_box(
        'merii_rcm_order_summary',
        'Order Summary',
        'merii_rcm_render_order_summary_meta_box',
        'merii_order',
        'side',
        'high'
    );
}
add_action( 'add_meta_boxes', 'merii_rcm_add_order_meta_boxes' );

function merii_rcm_render_order_details_meta_box( $post ) {
    wp_nonce_field( 'merii_rcm_order_save', 'merii_rcm_order_nonce' );

    $business_id = get_post_meta( $post->ID, '_merii_order_business_id', true );
    $table_id = get_post_meta( $post->ID, '_merii_order_table_id', true );
    $customer_note = get_post_meta( $post->ID, '_merii_order_customer_note', true );
    $status = get_post_meta( $post->ID, '_merii_order_status', true );
    $order_items = get_post_meta( $post->ID, '_merii_order_items', true );
    $payment_method = get_post_meta( $post->ID, '_merii_order_payment_method', true );
    $payment_details = get_post_meta( $post->ID, '_merii_order_payment_details', true );
    
    if ( ! is_array( $order_items ) ) {
        $order_items = [];
    }
    
    $businesses = get_posts([
        'post_type' => 'merii_rcm_restaurant',
        'posts_per_page' => -1,
        'post_status' => 'publish',
        'orderby' => 'title',
        'order' => 'ASC'
    ]);
    
    $tables = [];
    if ( $business_id ) {
        $tables = get_posts([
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
    
    $products = [];
    if ( $business_id ) {
        $products = get_posts([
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
    ?>
    
    <style>
        .merii-order-field-group {
            background: #fff;
            border: 1px solid #ccd0d4;
            border-radius: 6px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 1px 3px rgba(0,0,0,.1);
        }
        .merii-order-field-group h3 {
            margin: 0 0 15px 0;
            color: #0073aa;
            font-size: 16px;
            border-bottom: 2px solid #0073aa;
            padding-bottom: 8px;
        }
        .merii-order-field-group label {
            display: block;
            font-weight: 600;
            margin-bottom: 8px;
            color: #222;
            font-size: 14px;
        }
        .merii-order-field-group input[type="text"],
        .merii-order-field-group input[type="number"],
        .merii-order-field-group select,
        .merii-order-field-group textarea {
            width: 100%;
            max-width: 400px;
            padding: 10px 12px;
            border: 1px solid #ccd0d4;
            border-radius: 4px;
            background-color: #fff;
            box-shadow: inset 0 1px 2px rgba(0,0,0,.07);
            transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
        }
        .merii-order-field-group input:focus,
        .merii-order-field-group select:focus,
        .merii-order-field-group textarea:focus {
            border-color: #2271b1;
            box-shadow: 0 0 0 1px #2271b1;
            outline: 2px solid transparent;
        }
        .merii-order-field-group .description {
            font-style: italic;
            color: #646970;
            font-size: 13px;
            margin-top: 5px;
        }
        .merii-order-row {
            display: flex;
            gap: 20px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        .merii-order-col {
            flex: 1;
            min-width: 300px;
        }
        
        .product-selector {
            background: #f8f9fa;
            border: 2px dashed #dee2e6;
            border-radius: 8px;
            padding: 20px;
            margin: 15px 0;
            transition: all 0.3s ease;
        }
        .product-selector:hover {
            border-color: #0073aa;
            background: #f0f6fc;
        }
        .product-selector-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 15px;
        }
        .product-selector select {
            flex: 2;
            max-width: none;
        }
        .product-selector input[type="number"] {
            flex: 1;
            max-width: 100px;
        }
        .add-product-btn {
            background: #0073aa !important;
            color: white !important;
            border: none !important;
            padding: 12px 20px !important;
            border-radius: 6px !important;
            cursor: pointer !important;
            font-weight: 600 !important;
            transition: all 0.2s ease !important;
        }
        .add-product-btn:hover {
            background: #005a87 !important;
            transform: translateY(-1px);
        }
        .add-product-btn:disabled {
            background: #ccc !important;
            cursor: not-allowed !important;
            transform: none !important;
        }
        
        .order-items-container {
            margin-top: 20px;
        }
        .order-item {
            background: white;
            border: 1px solid #e1e5e9;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 12px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: all 0.2s ease;
            box-shadow: 0 2px 4px rgba(0,0,0,.05);
        }
        .order-item:hover {
            border-color: #0073aa;
            box-shadow: 0 4px 8px rgba(0,0,0,.1);
        }
        .order-item-info {
            flex: 1;
        }
        .order-item-name {
            font-weight: 600;
            color: #333;
            font-size: 16px;
            margin-bottom: 5px;
        }
        .order-item-details {
            color: #666;
            font-size: 13px;
        }
        .order-item-price {
            font-weight: 700;
            color: #0073aa;
            font-size: 16px;
            margin-right: 15px;
        }
        .remove-item-btn {
            background: #dc3545 !important;
            color: white !important;
            border: none !important;
            padding: 6px 12px !important;
            border-radius: 4px !important;
            cursor: pointer !important;
            font-size: 12px !important;
            transition: all 0.2s ease !important;
        }
        .remove-item-btn:hover {
            background: #c82333 !important;
            transform: scale(1.05);
        }
        
        .order-total {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
            padding: 15px 20px;
            border-radius: 8px;
            text-align: center;
            font-size: 18px;
            font-weight: 700;
            margin: 20px 0;
            box-shadow: 0 3px 6px rgba(40,167,69,.3);
        }
        
        .status-field select {
            background-color: #fff;
            font-weight: 600;
        }
        .status-in-progress { border-left: 4px solid #007cba; }
        .status-rejected { border-left: 4px solid #dc3545; }
        .status-waiting-payment { border-left: 4px solid #ffc107; }
        .status-paid { border-left: 4px solid #28a745; }
        
        .loading-products {
            text-align: center;
            padding: 20px;
            color: #666;
            font-style: italic;
        }
        
        .no-items-message {
            text-align: center;
            padding: 30px;
            color: #999;
            background: #f8f9fa;
            border-radius: 8px;
            margin: 20px 0;
        }
        
        @media (max-width: 768px) {
            .merii-order-row {
                flex-direction: column;
            }
            .merii-order-col {
                min-width: auto;
            }
            .product-selector-header {
                flex-direction: column;
                align-items: stretch;
            }
            .order-item {
                flex-direction: column;
                align-items: stretch;
                text-align: center;
            }
            .order-item-price {
                margin: 10px 0;
            }
        }
    </style>
    
    <div class="merii-order-fields-container">
        
        <div class="merii-order-field-group">
            <h3>🏢 Business & Location</h3>
            <div class="merii-order-row">
                <div class="merii-order-col">
                    <label for="merii_order_business_id">Select Business *</label>
                    <select name="merii_order_business_id" id="merii_order_business_id" required>
                        <option value="">-- Select a Business --</option>
                        <?php foreach ( $businesses as $business ) : 
                            $business_currency = merii_rcm_get_business_currency( $business->ID );
                        ?>
                            <option value="<?php echo esc_attr( $business->ID ); ?>" <?php selected( $business_id, $business->ID ); ?>>
                                <?php echo esc_html( $business->post_title ); ?> (<?php echo esc_html( $business_currency ); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <p class="description">Select the business for this order</p>
                </div>
                
                <div class="merii-order-col">
                    <label for="merii_order_table_id">Select Table</label>
                    <select name="merii_order_table_id" id="merii_order_table_id">
                        <option value="">-- Select a Table --</option>
                        <?php foreach ( $tables as $table ) : 
                            $table_number = get_post_meta( $table->ID, '_merii_table_number', true );
                            $table_name = get_post_meta( $table->ID, '_merii_table_name', true );
                            if ( empty( $table_name ) ) {
                                $table_name = 'Table ' . $table_number;
                            }
                        ?>
                            <option value="<?php echo esc_attr( $table->ID ); ?>" <?php selected( $table_id, $table->ID ); ?>>
                                <?php echo esc_html( $table_name ); ?> (#<?php echo esc_html( $table_number ); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <p class="description">Optional: Select table for this order</p>
                </div>
            </div>
        </div>

        <div class="merii-order-field-group">
            <h3>🛒 Order Items</h3>
            
            <div class="product-selector" id="product-selector" style="<?php echo empty( $business_id ) ? 'display: none;' : ''; ?>">
                <div class="product-selector-header">
                    <select id="product-select">
                        <option value="">-- Select a Product --</option>
                        <?php foreach ( $products as $product ) : 
                            $price = get_post_meta( $product->ID, '_merii_product_price', true );
                            $sale_price = get_post_meta( $product->ID, '_merii_product_sale_price', true );
                            $final_price = $sale_price ? $sale_price : $price;
                            $currency_code = merii_rcm_get_product_currency( $product->ID );
                            $currency_symbol = merii_rcm_get_currency_symbol( $currency_code );
                            $stock = get_post_meta( $product->ID, '_merii_product_stock_status', true );
                        ?>
                            <option value="<?php echo esc_attr( $product->ID ); ?>" 
                                    data-price="<?php echo esc_attr( $final_price ); ?>"
                                    data-currency="<?php echo esc_attr( $currency_symbol ); ?>"
                                    data-stock="<?php echo esc_attr( $stock ); ?>"
                                    <?php echo $stock === 'out_of_stock' ? 'disabled' : ''; ?>>
                                <?php echo esc_html( $product->post_title ); ?> - <?php echo esc_html( $currency_symbol . number_format( $final_price, 2 ) ); ?>
                                <?php echo $stock === 'out_of_stock' ? ' (Out of Stock)' : ''; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    
                    <input type="number" id="product-quantity" min="1" max="99" value="1" placeholder="Qty">
                    
                    <button type="button" id="add-product-btn" class="add-product-btn">
                        ➕ Add to Order
                    </button>
                </div>
                
                <p class="description">Select a product and quantity, then click "Add to Order"</p>
            </div>
            
            <div class="loading-products" id="loading-products" style="display: none;">
                🔄 Loading products for selected business...
            </div>
            
            <div class="no-business-selected" id="no-business-selected" style="<?php echo $business_id ? 'display: none;' : ''; ?>">
                <div class="no-items-message">
                    <div style="font-size: 48px; margin-bottom: 15px;">🏢</div>
                    <h4>Select a Business First</h4>
                    <p>Please select a business above to load available products</p>
                </div>
            </div>
            
            <div class="order-items-container">
                <div id="order-items-list">
                    <?php if ( empty( $order_items ) ) : ?>
                        <div class="no-items-message" id="no-items-message">
                            <div style="font-size: 48px; margin-bottom: 15px;">🛒</div>
                            <h4>No Items Added Yet</h4>
                            <p>Use the product selector above to add items to this order</p>
                        </div>
                    <?php else : ?>
                        <?php foreach ( $order_items as $index => $item ) : ?>
                            <div class="order-item" data-index="<?php echo $index; ?>">
                                <div class="order-item-info">
                                    <div class="order-item-name"><?php echo esc_html( $item['name'] ); ?></div>
                                    <div class="order-item-details">
                                        Quantity: <?php echo esc_html( $item['quantity'] ); ?> × 
                                        <?php echo esc_html( $item['currency'] . number_format( floatval( $item['price'] ), 2 ) ); ?>
                                    </div>
                                </div>
                                <div class="order-item-price">
                                    <?php echo esc_html( $item['currency'] . number_format( floatval( $item['total'] ), 2 ) ); ?>
                                </div>
                                <button type="button" class="remove-item-btn" data-index="<?php echo $index; ?>">
                                    🗑️ Remove
                                </button>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                
                <div class="order-total" id="order-total" style="<?php echo empty( $order_items ) ? 'display: none;' : ''; ?>">
                    💰 Total: <span id="total-amount"><?php echo merii_rcm_calculate_order_total_display( $order_items ); ?></span>
                </div>
            </div>
            
            <div id="order-items-hidden-fields">
                <?php foreach ( $order_items as $index => $item ) : ?>
                    <input type="hidden" name="order_items[<?php echo $index; ?>][product_id]" value="<?php echo esc_attr( $item['product_id'] ); ?>">
                    <input type="hidden" name="order_items[<?php echo $index; ?>][name]" value="<?php echo esc_attr( $item['name'] ); ?>">
                    <input type="hidden" name="order_items[<?php echo $index; ?>][price]" value="<?php echo esc_attr( $item['price'] ); ?>">
                    <input type="hidden" name="order_items[<?php echo $index; ?>][currency]" value="<?php echo esc_attr( $item['currency'] ); ?>">
                    <input type="hidden" name="order_items[<?php echo $index; ?>][quantity]" value="<?php echo esc_attr( $item['quantity'] ); ?>">
                    <input type="hidden" name="order_items[<?php echo $index; ?>][total]" value="<?php echo esc_attr( $item['total'] ); ?>">
                <?php endforeach; ?>
            </div>
        </div>

        <div class="merii-order-field-group status-<?php echo esc_attr( str_replace( ' ', '-', strtolower( $status ) ) ); ?>">
            <h3>📝 Additional Information</h3>
            <div class="merii-order-row">
                <div class="merii-order-col">
                    <label for="merii_order_customer_note">Customer Note</label>
                    <textarea name="merii_order_customer_note" id="merii_order_customer_note" rows="4" placeholder="Special requests, allergies, delivery instructions..."><?php echo esc_textarea( $customer_note ); ?></textarea>
                    <p class="description">Any special instructions or notes from the customer</p>
                </div>
                
                <div class="merii-order-col status-field">
                    <label for="merii_order_status">Order Status</label>
                    <select name="merii_order_status" id="merii_order_status">
                        <option value="In Progress" <?php selected( $status, 'In Progress' ); ?>>🔄 In Progress</option>
                        <option value="Waiting For Payment" <?php selected( $status, 'Waiting For Payment' ); ?>>⏳ Waiting For Payment</option>
                        <option value="Paid" <?php selected( $status, 'Paid' ); ?>>✅ Paid</option>
                        <option value="Rejected" <?php selected( $status, 'Rejected' ); ?>>❌ Rejected</option>
                    </select>
                    <p class="description">Current status of this order</p>
                </div>
            </div>
             <div class="merii-order-row">
                <div class="merii-order-col">
                    <label for="merii_order_payment_method">Payment Method</label>
                    <select name="merii_order_payment_method" id="merii_order_payment_method">
                        <option value="Cash" <?php selected( $payment_method, 'Cash' ); ?>>Cash</option>
                        <option value="TPE" <?php selected( $payment_method, 'TPE' ); ?>>TPE</option>
                        <option value="Ticket Restaurants" <?php selected( $payment_method, 'Ticket Restaurants' ); ?>>Ticket Restaurants</option>
                        <option value="Cheque" <?php selected( $payment_method, 'Cheque' ); ?>>Chèque</option>
                        <option value="Online" <?php selected( $payment_method, 'Online' ); ?>>Online</option>
                    </select>
                </div>
                <div class="merii-order-col">
                    <label for="merii_order_payment_details">Payment Details</label>
                    <textarea name="merii_order_payment_details" id="merii_order_payment_details" rows="2"><?php echo esc_textarea( $payment_details ); ?></textarea>
                </div>
            </div>
        </div>
    </div>

    <script>
    jQuery(document).ready(function($) {
        let orderItems = <?php echo json_encode( $order_items ); ?>;
        
        if (orderItems && orderItems.length > 0) {
            $('#no-items-message').hide();
            $('#order-total').show();
        } else {
            orderItems = [];
        }
        
        $('#merii_order_business_id').on('change', function() {
            const businessId = $(this).val();
            
            if (businessId) {
                loadBusinessData(businessId);
            } else {
                $('#product-selector').hide();
                $('#no-business-selected').show();
                $('#merii_order_table_id').html('<option value="">-- Select a Table --</option>');
                $('#product-select').html('<option value="">-- Select a Product --</option>');
            }
        });
        
        $('#add-product-btn').on('click', function() {
            const productId = $('#product-select').val();
            const quantity = parseInt($('#product-quantity').val()) || 1;
            
            if (!productId) {
                alert('Please select a product');
                return;
            }
            
            const productOption = $('#product-select option:selected');
            const productName = productOption.text().split(' - ')[0];
            const productPrice = parseFloat(productOption.data('price'));
            const productCurrency = productOption.data('currency');
            const productStock = productOption.data('stock');
            
            if (productStock === 'out_of_stock') {
                alert('This product is out of stock');
                return;
            }
            
            const existingIndex = orderItems.findIndex(item => item.product_id == productId);
            
            if (existingIndex !== -1) {
                orderItems[existingIndex].quantity += quantity;
                orderItems[existingIndex].total = orderItems[existingIndex].quantity * orderItems[existingIndex].price;
            } else {
                const newItem = {
                    product_id: productId,
                    name: productName,
                    price: productPrice,
                    currency: productCurrency,
                    quantity: quantity,
                    total: productPrice * quantity
                };
                orderItems.push(newItem);
            }
            
            updateOrderDisplay();
            
            $('#product-select').val('');
            $('#product-quantity').val(1);
        });
        
        $(document).on('click', '.remove-item-btn', function() {
            const index = $(this).data('index');
            orderItems.splice(index, 1);
            updateOrderDisplay();
        });
        
        function loadBusinessData(businessId) {
            $('#loading-products').show();
            $('#product-selector').hide();
            $('#no-business-selected').hide();
            
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'merii_load_business_data',
                    business_id: businessId,
                    nonce: '<?php echo wp_create_nonce( "merii_business_data_nonce" ); ?>'
                },
                success: function(response) {
                    if (response.success) {
                        let tablesHtml = '<option value="">-- Select a Table --</option>';
                        response.data.tables.forEach(function(table) {
                            const tableName = table.table_name || ('Table ' + table.table_number);
                            tablesHtml += `<option value="${table.ID}">${tableName} (#${table.table_number})</option>`;
                        });
                        $('#merii_order_table_id').html(tablesHtml);
                        
                        let productsHtml = '<option value="">-- Select a Product --</option>';
                        response.data.products.forEach(function(product) {
                            const disabled = product.stock_status === 'out_of_stock' ? 'disabled' : '';
                            const stockText = product.stock_status === 'out_of_stock' ? ' (Out of Stock)' : '';
                            productsHtml += `<option value="${product.ID}" data-price="${product.final_price}" data-currency="${product.currency_symbol}" data-stock="${product.stock_status}" ${disabled}>
                                ${product.post_title} - ${product.currency_symbol}${parseFloat(product.final_price).toFixed(2)}${stockText}
                            </option>`;
                        });
                        $('#product-select').html(productsHtml);
                        
                        $('#loading-products').hide();
                        $('#product-selector').show();
                    } else {
                        $('#loading-products').hide();
                        alert('Error loading business data: ' + response.data);
                    }
                },
                error: function() {
                    $('#loading-products').hide();
                    alert('Error loading business data');
                }
            });
        }
        
        function updateOrderDisplay() {
            let itemsHtml = '';
            let totalAmount = 0;
            
            $('#order-items-hidden-fields').empty();
            
            if (orderItems.length === 0) {
                $('#no-items-message').show();
                $('#order-total').hide();
            } else {
                $('#no-items-message').hide();
                $('#order-total').show();
                
                orderItems.forEach(function(item, index) {
                    totalAmount += item.total;
                    itemsHtml += `
                        <div class="order-item" data-index="${index}">
                            <div class="order-item-info">
                                <div class="order-item-name">${item.name}</div>
                                <div class="order-item-details">
                                    Quantity: ${item.quantity} × ${item.currency}${parseFloat(item.price).toFixed(2)}
                                </div>
                            </div>
                            <div class="order-item-price">
                                ${item.currency}${parseFloat(item.total).toFixed(2)}
                            </div>
                            <button type="button" class="remove-item-btn" data-index="${index}">🗑️ Remove
                            </button>
                        </div>
                    `;
                    
                    $('#order-items-hidden-fields').append(`
                        <input type="hidden" name="order_items[${index}][product_id]" value="${item.product_id}">
                        <input type="hidden" name="order_items[${index}][name]" value="${item.name}">
                        <input type="hidden" name="order_items[${index}][price]" value="${item.price}">
                        <input type="hidden" name="order_items[${index}][currency]" value="${item.currency}">
                        <input type="hidden" name="order_items[${index}][quantity]" value="${item.quantity}">
                        <input type="hidden" name="order_items[${index}][total]" value="${item.total}">
                    `);
                });
                
                const currencyTotals = {};
                orderItems.forEach(function(item) {
                    const currency = item.currency || '';
                    const total = parseFloat(item.total) || 0;
                    
                    if (!currencyTotals[currency]) {
                        currencyTotals[currency] = 0;
                    }
                    currencyTotals[currency] += total;
                });
                
                let totalDisplay = '';
                Object.keys(currencyTotals).forEach(function(currency) {
                    totalDisplay += `${currency}${currencyTotals[currency].toFixed(2)} `;
                });
                
                $('#total-amount').text(totalDisplay.trim());
            }
            
            $('#order-items-list').html(itemsHtml);
        }
        
        $('#merii_order_status').on('change', function() {
            const status = $(this).val().toLowerCase().replace(/\s+/g, '-');
            const $container = $(this).closest('.merii-order-field-group');
            
            $container.removeClass('status-in-progress status-rejected status-waiting-for-payment status-paid');
            
            $container.addClass('status-' + status);
        });
        
        const initialBusinessId = $('#merii_order_business_id').val();
        if (initialBusinessId && <?php echo empty( $products ) ? 'true' : 'false'; ?>) {
            loadBusinessData(initialBusinessId);
        }
    });
    </script>
    <?php
}

function merii_rcm_render_order_summary_meta_box( $post ) {
    $business_id = get_post_meta( $post->ID, '_merii_order_business_id', true );
    $table_id = get_post_meta( $post->ID, '_merii_order_table_id', true );
    $status = get_post_meta( $post->ID, '_merii_order_status', true );
    $order_items = get_post_meta( $post->ID, '_merii_order_items', true );
    $last_updated_by_id = get_post_meta( $post->ID, '_merii_order_last_updated_by', true );
    $total_display = merii_rcm_calculate_order_total_display( $order_items );
    
    $business = $business_id ? get_post( $business_id ) : null;
    $business_currency = $business_id ? merii_rcm_get_business_currency( $business_id ) : '';
    
    $table_info = '';
    if ( $table_id ) {
        $table = get_post( $table_id );
        if ( $table ) {
            $table_number = get_post_meta( $table_id, '_merii_table_number', true );
            $table_name = get_post_meta( $table_id, '_merii_table_name', true );
            if ( empty( $table_name ) ) {
                $table_name = 'Table ' . $table_number;
            }
            $table_info = $table_name . ' (#' . $table_number . ')';
        }
    }
    
    $status_colors = [
        'In Progress' => '#007cba',
        'Waiting For Payment' => '#ffc107',
        'Paid' => '#28a745',
        'Rejected' => '#dc3545'
    ];
    $status_color = $status_colors[ $status ] ?? '#666';
    ?>
    
    <style>
        .order-summary-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid #eee;
            font-size: 14px;
        }
        .order-summary-item:last-child {
            border-bottom: none;
        }
        .order-summary-label {
            font-weight: 600;
            color: #333;
        }
        .order-summary-value {
            color: #666;
            text-align: right;
            flex: 1;
            margin-left: 10px;
        }
        .order-summary-total {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
            padding: 15px;
            border-radius: 6px;
            text-align: center;
            font-weight: 700;
            font-size: 16px;
            margin: 15px 0;
        }
        .order-summary-status {
            padding: 8px 12px;
            border-radius: 20px;
            color: white;
            font-weight: 600;
            font-size: 12px;
            text-align: center;
            text-transform: uppercase;
        }
        .summary-section {
            margin: 20px 0;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 6px;
            border-left: 4px solid #0073aa;
        }
        .summary-section h4 {
            margin: 0 0 10px 0;
            color: #0073aa;
            font-size: 14px;
        }
        .items-count {
            font-size: 12px;
            color: #666;
            margin-top: 5px;
        }
    </style>
    
    <div class="order-summary-container">
        
        <div class="order-summary-item">
            <span class="order-summary-label">📅 Created:</span>
            <span class="order-summary-value"><?php echo get_the_date( 'M j, Y g:i A', $post->ID ); ?></span>
        </div>
        
        <?php if ( $business ) : ?>
            <div class="order-summary-item">
                <span class="order-summary-label">🏢 Business:</span>
                <span class="order-summary-value">
                    <a href="<?php echo get_edit_post_link( $business_id ); ?>" style="text-decoration: none;">
                        <?php echo esc_html( $business->post_title ); ?>
                    </a>
                    <br><small><?php echo esc_html( $business_currency ); ?></small>
                </span>
            </div>
        <?php endif; ?>
        
        <?php if ( $table_info ) : ?>
            <div class="order-summary-item">
                <span class="order-summary-label">🪑 Table:</span>
                <span class="order-summary-value"><?php echo esc_html( $table_info ); ?></span>
            </div>
        <?php endif; ?>
        
        <div class="order-summary-item">
            <span class="order-summary-label">📊 Status:</span>
            <span class="order-summary-value">
                <div class="order-summary-status" style="background-color: <?php echo esc_attr( $status_color ); ?>;">
                    <?php echo esc_html( $status ?: 'In Progress' ); ?>
                </div>
            </span>
        </div>
        
        <?php if ( $last_updated_by_id ) : 
            $user_info = get_userdata($last_updated_by_id);
        ?>
        <div class="order-summary-item">
            <span class="order-summary-label">✏️ Updated By:</span>
            <span class="order-summary-value"><?php echo esc_html( $user_info->display_name ); ?></span>
        </div>
        <?php endif; ?>

        <?php if ( ! empty( $order_items ) ) : ?>
            <div class="order-summary-total">
                💰 Total: <?php echo esc_html( $total_display ); ?>
                <div class="items-count">
                    <?php echo count( $order_items ); ?> item<?php echo count( $order_items ) !== 1 ? 's' : ''; ?>
                </div>
            </div>
        <?php endif; ?>
        
        <div class="summary-section">
            <h4>⚡ Quick Actions</h4>
            <div style="display: flex; flex-direction: column; gap: 8px;">
                <?php if ( $business_id ) : ?>
                    <a href="<?php echo get_edit_post_link( $business_id ); ?>" class="button button-small" style="text-align: center;">
                        🏢 View Business
                    </a>
                <?php endif; ?>
                
                <?php if ( $table_id ) : ?>
                    <a href="<?php echo admin_url( 'edit.php?post_type=merii_rcm_restaurant&page=merii-tables-management' ); ?>" class="button button-small" style="text-align: center;">
                        🪑 Manage Tables
                    </a>
                <?php endif; ?>
                
                <a href="<?php echo admin_url( 'edit.php?post_type=merii_order' ); ?>" class="button button-small" style="text-align: center;">
                    📋 All Orders
                </a>
            </div>
        </div>
        
        <?php if ( ! empty( $order_items ) ) : ?>
            <div class="summary-section">
                <h4>📦 Items Summary</h4>
                <?php foreach ( $order_items as $item ) : ?>
                    <div style="display: flex; justify-content: space-between; align-items: center; padding: 5px 0; font-size: 12px;">
                        <div>
                            <strong><?php echo esc_html( $item['name'] ); ?></strong><br>
                            <span style="color: #666;">Qty: <?php echo esc_html( $item['quantity'] ); ?></span>
                        </div>
                        <div style="text-align: right; color: #0073aa; font-weight: 600;">
                            <?php echo esc_html( $item['currency'] . number_format( $item['total'], 2 ) ); ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        
    </div>
    <?php
}

function merii_rcm_ajax_load_business_data() {
    if ( ! wp_verify_nonce( $_POST['nonce'], 'merii_business_data_nonce' ) ) {
        wp_send_json_error( 'Security check failed' );
    }
    
    $business_id = absint( $_POST['business_id'] );
    
    if ( ! $business_id ) {
        wp_send_json_error( 'Invalid business ID' );
    }
    
    $tables = get_posts([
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
    
    $tables_data = [];
    foreach ( $tables as $table ) {
        $table_number = get_post_meta( $table->ID, '_merii_table_number', true );
        $table_name = get_post_meta( $table->ID, '_merii_table_name', true );
        
        $tables_data[] = [
            'ID' => $table->ID,
            'table_number' => $table_number,
            'table_name' => $table_name
        ];
    }
    
    $products = get_posts([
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
    
    $products_data = [];
    foreach ( $products as $product ) {
        $price = get_post_meta( $product->ID, '_merii_product_price', true );
        $sale_price = get_post_meta( $product->ID, '_merii_product_sale_price', true );
        $final_price = $sale_price ? $sale_price : $price;
        $currency_code = merii_rcm_get_product_currency( $product->ID );
        $currency_symbol = merii_rcm_get_currency_symbol( $currency_code );
        $stock_status = get_post_meta( $product->ID, '_merii_product_stock_status', true );
        
        $products_data[] = [
            'ID' => $product->ID,
            'post_title' => $product->post_title,
            'price' => $price,
            'sale_price' => $sale_price,
            'final_price' => $final_price,
            'currency_code' => $currency_code,
            'currency_symbol' => $currency_symbol,
            'stock_status' => $stock_status ?: 'in_stock'
        ];
    }
    
    wp_send_json_success([
        'tables' => $tables_data,
        'products' => $products_data
    ]);
}
add_action( 'wp_ajax_merii_load_business_data', 'merii_rcm_ajax_load_business_data' );

function merii_rcm_save_order_meta_data( $post_id ) {
    if ( ! isset( $_POST['merii_rcm_order_nonce'] ) || ! wp_verify_nonce( $_POST['merii_rcm_order_nonce'], 'merii_rcm_order_save' ) ) {
        return;
    }

    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
        return;
    }

    if ( ! current_user_can( 'edit_post', $post_id ) ) {
        return;
    }

    if ( ! isset( $_POST['post_type'] ) || $_POST['post_type'] !== 'merii_order' ) {
        return;
    }

    if ( isset( $_POST['merii_order_business_id'] ) ) {
        $business_id = absint( $_POST['merii_order_business_id'] );
        if ( $business_id > 0 ) {
            update_post_meta( $post_id, '_merii_order_business_id', $business_id );
        } else {
            delete_post_meta( $post_id, '_merii_order_business_id' );
        }
    }

    if ( isset( $_POST['merii_order_table_id'] ) ) {
        $table_id = absint( $_POST['merii_order_table_id'] );
        if ( $table_id > 0 ) {
            update_post_meta( $post_id, '_merii_order_table_id', $table_id );
        } else {
            delete_post_meta( $post_id, '_merii_order_table_id' );
        }
    }

    if ( isset( $_POST['merii_order_customer_note'] ) ) {
        update_post_meta( $post_id, '_merii_order_customer_note', sanitize_textarea_field( $_POST['merii_order_customer_note'] ) );
    }

    if ( isset( $_POST['merii_order_status'] ) ) {
        $allowed_statuses = [ 'In Progress', 'Waiting For Payment', 'Paid', 'Rejected' ];
        $status = sanitize_text_field( $_POST['merii_order_status'] );
        if ( in_array( $status, $allowed_statuses ) ) {
            update_post_meta( $post_id, '_merii_order_status', $status );
            update_post_meta( $post_id, '_merii_order_last_updated_by', get_current_user_id() );
        }
    }
    
    if ( isset( $_POST['merii_order_payment_method'] ) ) {
        update_post_meta( $post_id, '_merii_order_payment_method', sanitize_text_field( $_POST['merii_order_payment_method'] ) );
    }
    
    if ( isset( $_POST['merii_order_payment_details'] ) ) {
        update_post_meta( $post_id, '_merii_order_payment_details', sanitize_textarea_field( $_POST['merii_order_payment_details'] ) );
    }

    if ( isset( $_POST['order_items'] ) && is_array( $_POST['order_items'] ) ) {
        $validated_items = [];
        
        foreach ( $_POST['order_items'] as $item_data ) {
            if ( isset( $item_data['product_id'], $item_data['name'], $item_data['price'], $item_data['currency'], $item_data['quantity'], $item_data['total'] ) ) {
                $validated_items[] = [
                    'product_id' => absint( $item_data['product_id'] ),
                    'name' => sanitize_text_field( $item_data['name'] ),
                    'price' => floatval( $item_data['price'] ),
                    'currency' => sanitize_text_field( $item_data['currency'] ),
                    'quantity' => max( 1, absint( $item_data['quantity'] ) ),
                    'total' => floatval( $item_data['total'] )
                ];
            }
        }
        
        update_post_meta( $post_id, '_merii_order_items', $validated_items );
    } else {
        update_post_meta( $post_id, '_merii_order_items', [] );
    }
}
add_action( 'save_post', 'merii_rcm_save_order_meta_data' );

function merii_rcm_calculate_order_total_display( $order_items ) {
    if ( empty( $order_items ) || ! is_array( $order_items ) ) {
        return '';
    }
    
    $currency_totals = [];
    
    foreach ( $order_items as $item ) {
        $currency = $item['currency'] ?? '';
        $total = floatval( $item['total'] ?? 0 );
        
        if ( ! isset( $currency_totals[ $currency ] ) ) {
            $currency_totals[ $currency ] = 0;
        }
        $currency_totals[ $currency ] += $total;
    }
    
    $display_parts = [];
    foreach ( $currency_totals as $currency => $total ) {
        $display_parts[] = $currency . number_format( $total, 2 );
    }
    
    return implode( ' + ', $display_parts );
}

function merii_rcm_set_order_defaults( $post_id, $post, $update ) {
    // CRITICAL FIX: Only run this for admin-created posts, not front-end submissions.
    if ( ! is_admin() || (defined('DOING_AJAX') && DOING_AJAX) ) {
        return;
    }
    
    if ( $post->post_type === 'merii_order' && ! $update ) {
        update_post_meta( $post_id, '_merii_order_status', 'In Progress' );
        update_post_meta( $post_id, '_merii_order_items', [] );
        update_post_meta( $post_id, '_merii_order_payment_method', 'Cash' );
    }
}
add_action( 'wp_insert_post', 'merii_rcm_set_order_defaults', 10, 3 );

function merii_rcm_add_order_columns( $columns ) {
    $new_columns = [];
    foreach ( $columns as $key => $title ) {
        $new_columns[$key] = $title;
        if ( $key === 'title' ) {
            $new_columns['business'] = __( 'Business', 'merii-rcm' );
            $new_columns['table'] = __( 'Table', 'merii-rcm' );
            $new_columns['total'] = __( 'Total', 'merii-rcm' );
            $new_columns['status'] = __( 'Status', 'merii-rcm' );
            $new_columns['items_count'] = __( 'Items', 'merii-rcm' );
            $new_columns['payment_method'] = __( 'Payment Method', 'merii-rcm' );
            $new_columns['last_updated_by'] = __( 'Last Updated By', 'merii-rcm' );
        }
    }
    return $new_columns;
}
add_filter( 'manage_merii_order_posts_columns', 'merii_rcm_add_order_columns' );

function merii_rcm_render_order_columns( $column, $post_id ) {
    switch ( $column ) {
        case 'business':
            $business_id = get_post_meta( $post_id, '_merii_order_business_id', true );
            if ( $business_id ) {
                $business = get_post( $business_id );
                if ( $business ) {
                    echo '<a href="' . get_edit_post_link( $business_id ) . '">';
                    echo '<strong>' . esc_html( $business->post_title ) . '</strong>';
                    echo '</a>';
                    
                    $currency = merii_rcm_get_business_currency( $business_id );
                    echo '<br><small style="color: #666;">' . esc_html( $currency ) . '</small>';
                } else {
                    echo '<span style="color: #d63638;">❌ Business Deleted</span>';
                }
            } else {
                echo '<span style="color: #999;">⚠️ No Business</span>';
            }
            break;
            
        case 'table':
            $table_id = get_post_meta( $post_id, '_merii_order_table_id', true );
            if ( $table_id ) {
                $table = get_post( $table_id );
                if ( $table ) {
                    $table_number = get_post_meta( $table_id, '_merii_table_number', true );
                    $table_name = get_post_meta( $table_id, '_merii_table_name', true );
                    if ( empty( $table_name ) ) {
                        $table_name = 'Table ' . $table_number;
                    }
                    echo '<strong>' . esc_html( $table_name ) . '</strong>';
                    echo '<br><small style="color: #666;">#' . esc_html( $table_number ) . '</small>';
                } else {
                    echo '<span style="color: #d63638;">❌ Table Deleted</span>';
                }
            } else {
                echo '<span style="color: #999;">—</span>';
            }
            break;
            
        case 'total':
            $order_items = get_post_meta( $post_id, '_merii_order_items', true );
            $total_display = merii_rcm_calculate_order_total_display( $order_items );
            
            if ( $total_display ) {
                echo '<strong style="color: #0073aa; font-size: 14px;">' . esc_html( $total_display ) . '</strong>';
            } else {
                echo '<span style="color: #999;">No items</span>';
            }
            break;
            
        case 'status':
            $status = get_post_meta( $post_id, '_merii_order_status', true );
            $status = $status ?: 'In Progress';
            
            $status_colors = [
                'In Progress' => '#007cba',
                'Waiting For Payment' => '#ffc107',
                'Paid' => '#28a745',
                'Rejected' => '#dc3545'
            ];
            
            $status_icons = [
                'In Progress' => '🔄',
                'Waiting For Payment' => '⏳',
                'Paid' => '✅',
                'Rejected' => '❌'
            ];
            
            $color = $status_colors[ $status ] ?? '#666';
            $icon = $status_icons[ $status ] ?? '📋';
            
            echo '<span style="display:inline-block;padding:4px 8px;border-radius:12px;color:white;background-color:' . esc_attr( $color ) . ';font-size:11px;font-weight:600;">';
            echo esc_html( $icon . ' ' . $status );
            echo '</span>';
            break;
            
        case 'items_count':
            $order_items = get_post_meta( $post_id, '_merii_order_items', true );
            $count = is_array( $order_items ) ? count( $order_items ) : 0;
            
            if ( $count > 0 ) {
                echo '<span style="background: #f0f6fc; color: #0073aa; padding: 4px 8px; border-radius: 10px; font-size: 12px; font-weight: 600;">';
                echo esc_html( $count . ' item' . ( $count !== 1 ? 's' : '' ) );
                echo '</span>';
            } else {
                echo '<span style="color: #999;">0 items</span>';
            }
            break;
        case 'payment_method':
            echo esc_html( get_post_meta( $post_id, '_merii_order_payment_method', true ) );
            break;

        case 'last_updated_by':
            $user_id = get_post_meta( $post_id, '_merii_order_last_updated_by', true );
            if ( $user_id ) {
                $user_info = get_userdata($user_id);
                echo esc_html( $user_info->display_name );
            } else {
                echo 'N/A';
            }
            break;
    }
}
add_action( 'manage_merii_order_posts_custom_column', 'merii_rcm_render_order_columns', 10, 2 );

function merii_rcm_debug_order_save() {
    if ( isset( $_POST['order_items'] ) ) {
        error_log( 'Order Items POST Data: ' . print_r( $_POST['order_items'], true ) );
    }
}
add_action( 'save_post', 'merii_rcm_debug_order_save', 5 );

// ===================================================================
// EXISTING: AJAX HANDLER FOR FRONT-END ORDER SUBMISSION
// ===================================================================

/**
 * AJAX handler for creating an order from the front-end menu.
 * This allows non-logged-in users to securely submit orders.
 */
function merii_rcm_handle_frontend_order_submission() {
    // 1. Security Check: Verify the AJAX nonce
    check_ajax_referer('merii_order_nonce_ajax', 'security');

    // 2. Sanitize and retrieve POST data
    $business_id = isset($_POST['business_id']) ? absint($_POST['business_id']) : 0;
    $table_number = isset($_POST['table_number']) ? absint($_POST['table_number']) : 0;
    $cart_items_json = isset($_POST['cart_items']) ? stripslashes($_POST['cart_items']) : '[]';
    $cart_items = json_decode($cart_items_json, true);
    $note = isset($_POST['order_note']) ? sanitize_textarea_field($_POST['order_note']) : '';

    // 3. Validation
    if (!$business_id || !$table_number || empty($cart_items) || !is_array($cart_items)) {
        wp_send_json_error(['message' => 'Missing or invalid order information.']);
        return;
    }

    $business = get_post($business_id);
    if (!$business) {
        wp_send_json_error(['message' => 'Business not found.']);
        return;
    }

    $tables = get_posts([
        'post_type' =>'merii_table',
        'meta_query' => [
            ['key' => '_merii_table_business_id', 'value' => $business_id],
            ['key' => '_merii_table_number', 'value' => $table_number]
        ],
        'posts_per_page' => 1
    ]);
    
    $table_id = !empty($tables) ? $tables[0]->ID : 0;
    $table_name = $table_id ? (get_post_meta($table_id, '_merii_table_name', true) ?: 'Table ' . $table_number) : 'Table ' . $table_number;

    // 4. Build the order_items array
    $order_items_meta = [];
    $currency_totals = [];
    
    foreach ($cart_items as $item) {
        if (!isset($item['id'], $item['title'], $item['price'], $item['quantity'])) continue;

        $product_id = absint($item['id']);
        $quantity = absint($item['quantity']);
        $price = floatval($item['price']);
        
        $currency_code = merii_rcm_get_product_currency($product_id);
        $currency_symbol = merii_rcm_get_currency_symbol($currency_code);
        
        $item_total = $price * $quantity;
        
        if (!isset($currency_totals[$currency_symbol])) {
            $currency_totals[$currency_symbol] = 0;
        }
        $currency_totals[$currency_symbol] += $item_total;
        
        $order_items_meta[] = [
            'product_id' => $product_id, 'name' => sanitize_text_field($item['title']),
            'price' => $price, 'currency' => $currency_symbol,
            'quantity' => $quantity, 'total' => $item_total
        ];
    }
    
    if (empty($order_items_meta)) {
        wp_send_json_error(['message' => 'No valid items in the cart.']);
        return;
    }

    // 5. Create the Order Post
    $order_number = wp_rand(100000000, 999999999);
    $order_title = 'Order #' . $order_number . ' - ' . $table_name;
    
    $order_id = wp_insert_post([
        'post_title'   => $order_title,
        'post_type'    => 'merii_order',
        'post_status'  => 'publish'
    ], true);

    if (is_wp_error($order_id)) {
        wp_send_json_error(['message' => 'Failed to create order post.']);
        return;
    }

    // 6. Save Meta Data
    update_post_meta($order_id, '_merii_order_business_id', $business_id);
    update_post_meta($order_id, '_merii_order_table_id', $table_id);
    update_post_meta($order_id, '_merii_order_customer_note', $note);
    update_post_meta($order_id, '_merii_order_status', 'In Progress');
    update_post_meta($order_id, '_merii_order_items', $order_items_meta);
    update_post_meta( $order_id, '_merii_order_payment_method', 'Cash' );

    // 7. Prepare Success Response
    $total_items = array_sum(array_column($order_items_meta, 'quantity'));
    $total_display = '';
    foreach ($currency_totals as $currency => $amount) {
        $total_display .= $currency . number_format($amount, 2) . ' ';
    }

    // Get current WordPress time, formatted according to site settings
    $order_time = date_i18n( get_option('date_format') . ' ' . get_option('time_format'), current_time('timestamp') );

    $success_data = [
        'order_number'  => $order_number,
        'table_name'    => $table_name,
        'total_items'   => $total_items,
        'total_amount'  => trim($total_display),
        'business_name' => $business->post_title,
        'order_items'   => $order_items_meta, // Pass the full items array
        'order_time'    => $order_time,       // Pass the formatted time
    ];
    
    // 8. Send success JSON response
    wp_send_json_success($success_data);
}
add_action('wp_ajax_merii_place_order', 'merii_rcm_handle_frontend_order_submission');
add_action('wp_ajax_nopriv_merii_place_order', 'merii_rcm_handle_frontend_order_submission');

// ===================================================================
// NEW: POS AJAX HANDLERS FOR ORDERS MANAGEMENT - COMPLETE SET
// ===================================================================

/**
 * Handle POS Orders AJAX requests - MAIN DISPATCHER
 */
function merii_rcm_handle_pos_orders_ajax() {
    // Verify nonce
    if ( ! wp_verify_nonce( $_POST['security'], 'merii_pos_ajax_nonce' ) ) {
        wp_send_json_error( array( 'message' => 'Security check failed.' ) );
    }

    // Check permissions
 if ( ! merii_rcm_can_access_orders() ) {
    wp_send_json_error( array( 'message' => 'You do not have permission to manage orders.' ) );
}

    $action = sanitize_text_field( $_POST['orders_action'] ?? '' );
    $business_id = absint( $_POST['business_id'] ?? 0 );

    if ( ! $business_id ) {
        wp_send_json_error( array( 'message' => 'Invalid business ID.' ) );
    }

    switch ( $action ) {
        case 'add_order':
            merii_rcm_pos_add_order( $business_id );
            break;
        case 'update_status':
            merii_rcm_pos_update_order_status();
            break;
        case 'get_order_items':
            merii_rcm_pos_get_order_items();
            break;
        default:
            wp_send_json_error( array( 'message' => 'Invalid action.' ) );
    }
}
add_action( 'wp_ajax_merii_pos_orders_ajax', 'merii_rcm_handle_pos_orders_ajax' );

/**
 * NEW: Handle Update Order Details AJAX - MISSING HANDLER ADDED
 */
function merii_rcm_handle_update_order_details_ajax() {
    // Verify nonce
    if ( ! wp_verify_nonce( $_POST['security'], 'merii_pos_ajax_nonce' ) ) {
        wp_send_json_error( array( 'message' => 'Security check failed.' ) );
    }

    // UPDATED: Check permissions (including staff)
    if ( ! merii_rcm_can_access_orders() ) {
        wp_send_json_error( array( 'message' => 'You do not have permission to update orders.' ) );
    }

    $order_id = absint( $_POST['order_id'] ?? 0 );
    $payment_method = sanitize_text_field( $_POST['payment_method'] ?? '' );
    $customer_note = sanitize_textarea_field( $_POST['customer_note'] ?? '' );

    if ( ! $order_id ) {
        wp_send_json_error( array( 'message' => 'Invalid order ID.' ) );
    }

    // Verify order exists
    $order = get_post( $order_id );
    if ( ! $order || $order->post_type !== 'merii_order' ) {
        wp_send_json_error( array( 'message' => 'Order not found.' ) );
    }

    // Validate payment method
    $allowed_payment_methods = [ 'Cash', 'TPE', 'Ticket Restaurants', 'Cheque', 'Online' ];
    if ( ! in_array( $payment_method, $allowed_payment_methods ) ) {
        $payment_method = 'Cash';
    }

    // Update order details
    $payment_updated = update_post_meta( $order_id, '_merii_order_payment_method', $payment_method );
    $note_updated = update_post_meta( $order_id, '_merii_order_customer_note', $customer_note );
    update_post_meta( $order_id, '_merii_order_last_updated_by', get_current_user_id() );

    wp_send_json_success( array(
        'message' => 'Order details updated successfully!',
        'order_id' => $order_id,
        'payment_method' => $payment_method,
        'customer_note' => $customer_note
    ) );
}
add_action( 'wp_ajax_merii_update_order_details_ajax', 'merii_rcm_handle_update_order_details_ajax' );
function merii_rcm_render_pagination_html( $result ) {
    if ( $result['total_pages'] <= 1 ) {
        return ''; // No pagination needed
    }

    $current_page = $result['current_page'];
    $total_pages = $result['total_pages'];
    $total = $result['total'];
    $per_page = $result['per_page'];

    $start_item = ( ( $current_page - 1 ) * $per_page ) + 1;
    $end_item = min( $current_page * $per_page, $total );

    $html = '<div class="merii-orders-pagination">
        <div class="pagination-info">
            <span>Showing ' . $start_item . '-' . $end_item . ' of ' . $total . ' orders</span>
        </div>
        <div class="pagination-controls">';

    // Previous button
    if ( $current_page > 1 ) {
        $html .= '<button type="button" class="pagination-btn" data-page="' . ( $current_page - 1 ) . '" title="Previous Page">
            <i class="eicon-angle-left"></i> Previous
        </button>';
    }

    // Page numbers
    $start_page = max( 1, $current_page - 2 );
    $end_page = min( $total_pages, $current_page + 2 );

    if ( $start_page > 1 ) {
        $html .= '<button type="button" class="pagination-btn" data-page="1">1</button>';
        if ( $start_page > 2 ) {
            $html .= '<span class="pagination-ellipsis">...</span>';
        }
    }

    for ( $i = $start_page; $i <= $end_page; $i++ ) {
        $active_class = ( $i === $current_page ) ? ' active' : '';
        $html .= '<button type="button" class="pagination-btn' . $active_class . '" data-page="' . $i . '">' . $i . '</button>';
    }

    if ( $end_page < $total_pages ) {
        if ( $end_page < $total_pages - 1 ) {
            $html .= '<span class="pagination-ellipsis">...</span>';
        }
        $html .= '<button type="button" class="pagination-btn" data-page="' . $total_pages . '">' . $total_pages . '</button>';
    }

    // Next button
    if ( $current_page < $total_pages ) {
        $html .= '<button type="button" class="pagination-btn" data-page="' . ( $current_page + 1 ) . '" title="Next Page">
            Next <i class="eicon-angle-right"></i>
        </button>';
    }

    $html .= '</div></div>';

    return $html;
}
/**
 * NEW: Handle Print Order AJAX - MISSING HANDLER ADDED
 */
function merii_rcm_handle_print_order_ajax() {
    // Verify nonce
    if ( ! wp_verify_nonce( $_POST['security'], 'merii_pos_ajax_nonce' ) ) {
        wp_send_json_error( array( 'message' => 'Security check failed.' ) );
    }

    // Check permissions
    if ( ! merii_rcm_can_access_orders() ) {
        wp_send_json_error( array( 'message' => 'You do not have permission to print orders.' ) );
    }

    $order_id = absint( $_POST['order_id'] ?? 0 );
    $business_id = absint( $_POST['business_id'] ?? 0 );

    if ( ! $order_id || ! $business_id ) {
        wp_send_json_error( array( 'message' => 'Invalid order or business ID.' ) );
    }

    // Get order data
    $order = get_post( $order_id );
    if ( ! $order || $order->post_type !== 'merii_order' ) {
        wp_send_json_error( array( 'message' => 'Order not found.' ) );
    }

    $business = get_post( $business_id );
    if ( ! $business ) {
        wp_send_json_error( array( 'message' => 'Business not found.' ) );
    }

    // Get order details
    $order_items = get_post_meta( $order_id, '_merii_order_items', true );
    $table_id = get_post_meta( $order_id, '_merii_order_table_id', true );
    $status = get_post_meta( $order_id, '_merii_order_status', true ) ?: 'In Progress';
    $payment_method = get_post_meta( $order_id, '_merii_order_payment_method', true ) ?: 'Cash';
    $customer_note = get_post_meta( $order_id, '_merii_order_customer_note', true );
    $currency_symbol = merii_rcm_get_currency_symbol( merii_rcm_get_business_currency( $business_id ) );

    // Get table info
    $table_name = 'N/A';
    if ( $table_id ) {
        $table_number = get_post_meta( $table_id, '_merii_table_number', true );
        $table_name_meta = get_post_meta( $table_id, '_merii_table_name', true );
        $table_name = $table_name_meta ?: 'Table ' . $table_number;
    }

    // Get business logo
    $business_logo = get_the_post_thumbnail_url( $business_id, 'medium' );
    
    // Extract order number from title
    $order_number = str_replace( ['Order #', ' - ' . $table_name], '', $order->post_title );

    // Build items HTML and calculate total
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

    // Payment method icons
    $payment_icons = [
        'Cash' => '💵',
        'TPE' => '💳',
        'Ticket Restaurants' => '🎫',
        'Cheque' => '📝',
        'Online' => '🌐'
    ];
    $payment_icon = $payment_icons[ $payment_method ] ?? '💵';

    // Generate print HTML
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
add_action( 'wp_ajax_merii_print_order_ajax', 'merii_rcm_handle_print_order_ajax' );

/**
 * Handle POS Get Orders AJAX requests
 */
function merii_rcm_handle_pos_get_orders_ajax() {
    // Verify nonce
    if ( ! wp_verify_nonce( $_POST['security'], 'merii_pos_ajax_nonce' ) ) {
        wp_send_json_error( array( 'message' => 'Security check failed.' ) );
    }

    $business_id = absint( $_POST['business_id'] ?? 0 );
    $status_filter = sanitize_text_field( $_POST['status_filter'] ?? 'all' );
    $page = absint( $_POST['page'] ?? 1 );  // NEW: Get page number
    $per_page = 100;  // Fixed at 100 orders per page

    if ( ! $business_id ) {
        wp_send_json_error( array( 'message' => 'Invalid business ID.' ) );
    }

    $result = merii_rcm_get_business_orders_filtered( $business_id, $status_filter, $page, $per_page );
    $currency_symbol = merii_rcm_get_currency_symbol( merii_rcm_get_business_currency( $business_id ) );

    wp_send_json_success( array(
        'html' => merii_rcm_render_orders_table_html( $result['orders'], $currency_symbol ),
        'pagination' => merii_rcm_render_pagination_html( $result ),  // NEW: Pagination HTML
        'count' => count( $result['orders'] ),
        'total' => $result['total'],
        'current_page' => $result['current_page'],
        'total_pages' => $result['total_pages']
    ) );
}
add_action( 'wp_ajax_merii_get_orders_ajax', 'merii_rcm_handle_pos_get_orders_ajax' );

/**
 * Add new order via POS
 */
function merii_rcm_pos_add_order( $business_id ) {
    $table_id = absint( $_POST['order_table_id'] ?? 0 );
    $status = sanitize_text_field( $_POST['order_status'] ?? 'In Progress' );
    $note = sanitize_textarea_field( $_POST['order_customer_note'] ?? '' );
    $payment_method = sanitize_text_field( $_POST['order_payment_method'] ?? 'Cash' );
    $items_json = stripslashes( $_POST['order_items'] ?? '[]' );
    $items = json_decode( $items_json, true );

    // Validation
    if ( ! $table_id ) {
        wp_send_json_error( array( 'message' => 'Please select a table.' ) );
    }

    if ( empty( $items ) || ! is_array( $items ) ) {
        wp_send_json_error( array( 'message' => 'Please add at least one item to the order.' ) );
    }

    // Validate status and payment method
    $allowed_statuses = [ 'In Progress', 'Waiting For Payment', 'Paid', 'Rejected' ];
    if ( ! in_array( $status, $allowed_statuses ) ) {
        $status = 'In Progress';
    }

    $allowed_payment_methods = [ 'Cash', 'TPE', 'Ticket Restaurants', 'Cheque', 'Online' ];
    if ( ! in_array( $payment_method, $allowed_payment_methods ) ) {
        $payment_method = 'Cash';
    }

    // Get table info
    $table = get_post( $table_id );
    if ( ! $table ) {
        wp_send_json_error( array( 'message' => 'Selected table not found.' ) );
    }

    // Verify table belongs to business
    $table_business_id = get_post_meta( $table_id, '_merii_table_business_id', true );
    if ( $table_business_id != $business_id ) {
        wp_send_json_error( array( 'message' => 'Invalid table selection.' ) );
    }

    $table_number = get_post_meta( $table_id, '_merii_table_number', true );
    $table_name = get_post_meta( $table_id, '_merii_table_name', true );
    if ( empty( $table_name ) ) {
        $table_name = 'Table ' . $table_number;
    }

    // Validate and process items
    $validated_items = array();
    $total_amount = 0;
    $total_items = 0;

    foreach ( $items as $item ) {
    if ( ! isset( $item['product_id'], $item['name'], $item['price'], $item['quantity'], $item['total'] ) ) {
        continue;
    }

    $product_id = absint( $item['product_id'] );
    $quantity = absint( $item['quantity'] );
    $price = floatval( $item['price'] );
    $total = floatval( $item['total'] );

    // FIXED: Handle custom items (discounts/additions) with product_id = 0
    if ( $product_id === 0 ) {
        // This is a custom item (discount/addition from calculator)
        // Validate that it has required fields and reasonable values
        if ( empty( trim( $item['name'] ) ) ) {
            continue; // Skip if no name
        }
        
        // Allow negative prices for discounts, but validate they're not extreme
        if ( abs( $price ) > 10000 ) {
            continue; // Skip unreasonable amounts
        }

        // Get currency for custom items from business
        $currency_code = merii_rcm_get_business_currency( $business_id );
        $currency_symbol = merii_rcm_get_currency_symbol( $currency_code );

        $validated_items[] = array(
            'product_id' => 0, // Custom item
            'name' => sanitize_text_field( $item['name'] ),
            'price' => $price,
            'currency' => $currency_symbol,
            'quantity' => $quantity,
            'total' => $total
        );

        $total_amount += $total;
        $total_items += $quantity;
        
        continue; // Skip the regular product validation below
    }

    // Regular product validation (existing code)
    $product = get_post( $product_id );
    if ( ! $product || $product->post_type !== 'merii_product' ) {
        continue;
    }

    $product_business_id = get_post_meta( $product_id, '_merii_product_business_id', true );
    if ( $product_business_id != $business_id ) {
        continue;
    }

    // Get currency
    $currency_code = merii_rcm_get_product_currency( $product_id );
    $currency_symbol = merii_rcm_get_currency_symbol( $currency_code );

    $validated_items[] = array(
        'product_id' => $product_id,
        'name' => sanitize_text_field( $item['name'] ),
        'price' => $price,
        'currency' => $currency_symbol,
        'quantity' => $quantity,
        'total' => $total
    );

    $total_amount += $total;
    $total_items += $quantity;
}

    if ( empty( $validated_items ) ) {
        wp_send_json_error( array( 'message' => 'No valid items found in the order.' ) );
    }

    // Create order
    $order_number = wp_rand( 100000000, 999999999 );
    $order_title = 'Order #' . $order_number . ' - ' . $table_name;

    $order_id = wp_insert_post( array(
        'post_title'   => $order_title,
        'post_type'    => 'merii_order',
        'post_status'  => 'publish',
        'post_author'  => get_current_user_id()
    ), true );

    if ( is_wp_error( $order_id ) ) {
        wp_send_json_error( array( 'message' => 'Failed to create order. Please try again.' ) );
    }

    // Save order meta
    update_post_meta( $order_id, '_merii_order_business_id', $business_id );
    update_post_meta( $order_id, '_merii_order_table_id', $table_id );
    update_post_meta( $order_id, '_merii_order_customer_note', $note );
    update_post_meta( $order_id, '_merii_order_status', $status );
    update_post_meta( $order_id, '_merii_order_items', $validated_items );
    update_post_meta( $order_id, '_merii_order_payment_method', $payment_method );
    update_post_meta( $order_id, '_merii_order_last_updated_by', get_current_user_id() );

    // Prepare success response
    $currency_main = merii_rcm_get_currency_symbol( merii_rcm_get_business_currency( $business_id ) );

    wp_send_json_success( array(
        'message' => 'Order created successfully!',
        'order' => array(
            'id' => $order_id,
            'number' => $order_number,
            'title' => $order_title,
            'table_name' => $table_name,
            'status' => $status,
            'payment_method' => $payment_method,
            'total' => $currency_main . number_format( $total_amount, 2 ),
            'items_count' => $total_items,
            'created' => get_the_date( 'M j, Y g:i A', $order_id )
        )
    ) );
}

/**
 * Update order status via POS
 */
function merii_rcm_pos_update_order_status() {
    $order_id = absint( $_POST['order_id'] ?? 0 );
    $new_status = sanitize_text_field( $_POST['new_status'] ?? '' );

    if ( ! $order_id ) {
        wp_send_json_error( array( 'message' => 'Invalid order ID.' ) );
    }

    // Verify order exists
    $order = get_post( $order_id );
    if ( ! $order || $order->post_type !== 'merii_order' ) {
        wp_send_json_error( array( 'message' => 'Order not found.' ) );
    }

    // Validate status
    $allowed_statuses = [ 'In Progress', 'Waiting For Payment', 'Paid', 'Rejected' ];
    if ( ! in_array( $new_status, $allowed_statuses ) ) {
        wp_send_json_error( array( 'message' => 'Invalid status.' ) );
    }

    // Update status
    $updated = update_post_meta( $order_id, '_merii_order_status', $new_status );
    update_post_meta( $order_id, '_merii_order_last_updated_by', get_current_user_id() );

    if ( $updated !== false ) {
        wp_send_json_success( array(
            'message' => 'Order status updated successfully!',
            'order_id' => $order_id,
            'new_status' => $new_status
        ) );
    } else {
        wp_send_json_error( array( 'message' => 'Failed to update order status.' ) );
    }
}

/**
 * Get order items via POS
 */
function merii_rcm_pos_get_order_items() {
    $order_id = absint( $_POST['order_id'] ?? 0 );

    if ( ! $order_id ) {
        wp_send_json_error( array( 'message' => 'Invalid order ID.' ) );
    }

    $order = get_post( $order_id );
    if ( ! $order || $order->post_type !== 'merii_order' ) {
        wp_send_json_error( array( 'message' => 'Order not found.' ) );
    }

    $order_items = get_post_meta( $order_id, '_merii_order_items', true );
    $business_id = get_post_meta( $order_id, '_merii_order_business_id', true );
    $currency_symbol = merii_rcm_get_currency_symbol( merii_rcm_get_business_currency( $business_id ) );

    if ( empty( $order_items ) || ! is_array( $order_items ) ) {
        wp_send_json_success( array(
            'html' => '<p style="text-align: center; padding: 20px; color: #666;">No items found in this order.</p>'
        ) );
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
                    esc_html( ( $item['currency'] ?? $currency_symbol ) . number_format( floatval( $item['price'] ?? 0 ), 2 ) ) . '
                </div>
            </div>
            <div class="item-total">' . esc_html( ( $item['currency'] ?? $currency_symbol ) . number_format( $item_total, 2 ) ) . '</div>
        </div>';
    }

    $html .= '<div class="merii-order-items-total">
        <strong>Total: ' . esc_html( $currency_symbol . number_format( $total, 2 ) ) . '</strong>
    </div>';
    $html .= '</div>';

    wp_send_json_success( array( 'html' => $html ) );
}

/**
 * Get business orders with status filter
 */
function merii_rcm_get_business_orders_filtered( $business_id, $status_filter = 'all', $page = 1, $per_page = 100 ) {
    $meta_query = array(
        array(
            'key' => '_merii_order_business_id',
            'value' => $business_id,
            'compare' => '='
        )
    );

    // Add status filter if not 'all'
    if ( $status_filter !== 'all' ) {
        $status_map = array(
            'in-progress' => 'In Progress',
            'waiting-payment' => 'Waiting For Payment', 
            'paid' => 'Paid',
            'rejected' => 'Rejected'
        );

        if ( isset( $status_map[ $status_filter ] ) ) {
            $meta_query[] = array(
                'key' => '_merii_order_status',
                'value' => $status_map[ $status_filter ],
                'compare' => '='
            );
        }
    }

    // Calculate offset for pagination
    $offset = ( $page - 1 ) * $per_page;

    $orders = get_posts( array(
        'post_type' => 'merii_order',
        'meta_query' => $meta_query,
        'posts_per_page' => $per_page,  // LIMIT to 100 orders per page
        'offset' => $offset,           // NEW: Skip previous pages
        'orderby' => 'date',
        'order' => 'DESC'
    ) );

    // Get total count for pagination
    $total_orders = get_posts( array(
        'post_type' => 'merii_order',
        'meta_query' => $meta_query,
        'posts_per_page' => -1,
        'fields' => 'ids',  // Only get IDs for counting
        'orderby' => 'date',
        'order' => 'DESC'
    ) );

    return array(
        'orders' => $orders,
        'total' => count( $total_orders ),
        'current_page' => $page,
        'per_page' => $per_page,
        'total_pages' => ceil( count( $total_orders ) / $per_page )
    );
}

/**
 * Render orders table HTML for POS
 */
function merii_rcm_render_orders_table_html( $orders, $currency_symbol ) {
    if ( empty( $orders ) ) {
        return '<div class="merii-no-orders">
            <div style="text-align: center; padding: 40px;">
                <div style="font-size: 48px; margin-bottom: 15px;">📋</div>
                <h3>No Orders Found</h3>
                <p>No orders match the current filter. Try creating a new order or changing the filter.</p>
            </div>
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

        // Get table info
        $table_name = 'N/A';
        if ( $table_id ) {
            $table_number = get_post_meta( $table_id, '_merii_table_number', true );
            $table_name_meta = get_post_meta( $table_id, '_merii_table_name', true );
            $table_name = $table_name_meta ?: 'Table ' . $table_number;
        }

        // Calculate totals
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

        // Status styling
        $status_colors = array(
            'In Progress' => '#007cba',
            'Waiting For Payment' => '#ffc107',
            'Paid' => '#28a745',
            'Rejected' => '#dc3545'
        );
        $status_color = $status_colors[ $status ] ?? '#666';

        // Payment method styling
        $payment_icons = array(
            'Cash' => '💵',
            'TPE' => '💳',
            'Ticket Restaurants' => '🎫',
            'Cheque' => '📝',
            'Online' => '🌐'
        );
        $payment_icon = $payment_icons[ $payment_method ] ?? '💵';

        // Extract order number from title
        $order_number = str_replace( array( 'Order #', ' - ' . $table_name ), '', $order->post_title );

        // Format note display
        $note_display = !empty($customer_note) ? 
            (strlen($customer_note) > 30 ? substr($customer_note, 0, 30) . '...' : $customer_note) : 
            '<span style="color: #999;">No note</span>';

        $html .= '<tr data-order-id="' . esc_attr( $order->ID ) . '" data-status="' . esc_attr( strtolower( str_replace( ' ', '-', $status ) ) ) . '">
            <td data-sort-value="' . esc_attr( $order_number ) . '">' . esc_html( $order_number ) . '</td>
            <td data-sort-value="' . esc_attr( $table_name ) . '">' . esc_html( $table_name ) . '</td>
            <td data-sort-value="' . esc_attr( $total_amount ) . '"><strong>' . esc_html( $currency_symbol . number_format( $total_amount, 2 ) ) . '</strong></td>
            <td data-sort-value="' . esc_attr( $total_items ) . '" class="merii-items-cell">
                <span class="merii-items-summary" onclick="meriiShowOrderItems(' . esc_attr( $order->ID ) . ')" style="cursor: pointer; color: #0073aa;">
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
            <td data-sort-value="' . esc_attr( strtotime( $order->post_date ) ) . '">' . esc_html( get_the_date( 'M j, Y g:i A', $order->ID ) ) . '</td>
            <td data-sort-value="' . esc_attr( $status ) . '">
                <select class="merii-status-dropdown" data-order-id="' . esc_attr( $order->ID ) . '" style="background-color: ' . esc_attr( $status_color ) . '; color: white; border: none; padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: 600;">
                    <option value="In Progress" ' . selected( $status, 'In Progress', false ) . '>🔄 In Progress</option>
                    <option value="Waiting For Payment" ' . selected( $status, 'Waiting For Payment', false ) . '>⏳ Waiting Payment</option>
                    <option value="Paid" ' . selected( $status, 'Paid', false ) . '>✅ Paid</option>
                    <option value="Rejected" ' . selected( $status, 'Rejected', false ) . '>❌ Rejected</option>
                </select>
            </td>
            <td>
                <button type="button" class="merii-edit-order-btn" data-order-id="' . esc_attr( $order->ID ) . '" 
                        data-payment-method="' . esc_attr( $payment_method ) . '"
                        data-customer-note="' . esc_attr( $customer_note ) . '"
                        style="background: #0073aa; color: white; border: none; padding: 4px 8px; border-radius: 4px; cursor: pointer; font-size: 11px; margin-right: 5px;">
                    ✏️ Edit
                </button>
                <button type="button" class="merii-print-order-btn" data-order-id="' . esc_attr( $order->ID ) . '"
                        style="background: #28a745; color: white; border: none; padding: 4px 8px; border-radius: 4px; cursor: pointer; font-size: 11px;">
                    🖨️ Print
                </button>
            </td>
        </tr>';
    }

    $html .= '</tbody></table>';

    return $html;
}
function merii_rcm_can_access_orders() {
    $current_user = wp_get_current_user();
    $allowed_roles = ['administrator', 'business_owner', 'editor', 'author', 'staff']; // Added 'staff'
    
    return array_intersect($allowed_roles, $current_user->roles) ? true : false;
}
/**
 * NEW: Handle Bell Notifications AJAX - For POS Bell System
 */
function merii_rcm_handle_bell_notifications_ajax() {
    // Verify nonce
    if ( ! wp_verify_nonce( $_POST['security'], 'merii_pos_ajax_nonce' ) ) {
        wp_send_json_error( array( 'message' => 'Security check failed.' ) );
    }

    $business_id = absint( $_POST['business_id'] ?? 0 );
    $last_check = sanitize_text_field( $_POST['last_check'] ?? '' );

    if ( ! $business_id ) {
        wp_send_json_error( array( 'message' => 'Invalid business ID.' ) );
    }

    // Convert last_check to timestamp
    $last_check_timestamp = $last_check ? strtotime( $last_check ) : time() - 3600;

    // Get new orders since last check
    $new_orders = get_posts( array(
        'post_type' => 'merii_order',
        'meta_query' => array(
            array(
                'key' => '_merii_order_business_id',
                'value' => $business_id,
                'compare' => '='
            )
        ),
        'date_query' => array(
            array(
                'after' => date( 'Y-m-d H:i:s', $last_check_timestamp ),
                'inclusive' => false,
            ),
        ),
        'posts_per_page' => -1,
        'orderby' => 'date',
        'order' => 'DESC'
    ) );

    // Get total pending orders count (In Progress + Waiting For Payment)
    $pending_orders = get_posts( array(
        'post_type' => 'merii_order',
        'meta_query' => array(
            array(
                'key' => '_merii_order_business_id',
                'value' => $business_id,
                'compare' => '='
            ),
            array(
                'key' => '_merii_order_status',
                'value' => array( 'In Progress', 'Waiting For Payment' ),
                'compare' => 'IN'
            )
        ),
        'posts_per_page' => -1
    ) );

    wp_send_json_success( array(
        'new_orders_count' => count( $new_orders ),
        'total_pending_count' => count( $pending_orders ),
        'has_new_orders' => count( $new_orders ) > 0,
        'last_check' => current_time( 'Y-m-d H:i:s' ),
        'new_orders' => array_map( function( $order ) {
            return array(
                'id' => $order->ID,
                'title' => $order->post_title,
                'date' => get_the_date( 'M j, g:i A', $order->ID ),
                'payment_method' => get_post_meta( $order->ID, '_merii_order_payment_method', true ) ?: 'Cash'
            );
        }, $new_orders )
    ) );
}
add_action( 'wp_ajax_merii_bell_notifications_ajax', 'merii_rcm_handle_bell_notifications_ajax' );

/**
 * Enqueue POS Orders AJAX script data
 */
function merii_rcm_enqueue_pos_orders_ajax_data() {
    if ( is_admin() ) return;
    
    wp_localize_script( 'jquery', 'meriiPOSAjax', array(
        'ajaxUrl' => admin_url( 'admin-ajax.php' ),
        'nonce' => wp_create_nonce( 'merii_pos_ajax_nonce' ),
        'businessId' => 0 // This will be set dynamically in the POS widget
    ) );
}
add_action( 'wp_enqueue_scripts', 'merii_rcm_enqueue_pos_orders_ajax_data' );

/**
 * Add AJAX nonce for non-logged in users too (for order placement)
 */
add_action( 'wp_enqueue_scripts', function() {
    if ( ! wp_script_is( 'jquery', 'enqueued' ) ) {
        wp_enqueue_script( 'jquery' );
    }
    
    wp_localize_script( 'jquery', 'meriiOrderAjax', array(
        'ajaxUrl' => admin_url( 'admin-ajax.php' ),
        'nonce' => wp_create_nonce( 'merii_order_nonce_ajax' ),
    ) );
}, 20 );

/**
 * Helper functions for currency and product data
 */
if ( ! function_exists( 'merii_rcm_get_product_currency' ) ) {
    function merii_rcm_get_product_currency( $product_id ) {
        $currency = get_post_meta( $product_id, '_merii_product_currency', true );
        if ( empty( $currency ) ) {
            // Fallback to business currency
            $business_id = get_post_meta( $product_id, '_merii_product_business_id', true );
            if ( $business_id ) {
                $currency = merii_rcm_get_business_currency( $business_id );
            }
        }
        return $currency ?: 'USD';
    }
}

if ( ! function_exists( 'merii_rcm_get_business_currency' ) ) {
    function merii_rcm_get_business_currency( $business_id ) {
        $currency = get_post_meta( $business_id, '_merii_rcm_currency', true );
        return $currency ?: 'USD';
    }
}

if ( ! function_exists( 'merii_rcm_get_currency_symbol' ) ) {
    function merii_rcm_get_currency_symbol( $code ) {
        $symbols = array(
            'USD' => '$', 'EUR' => '€', 'GBP' => '£', 'JPY' => '¥',
            'CNY' => '¥', 'INR' => '₹', 'BRL' => 'R$', 'CAD' => 'C$',
            'AUD' => 'A$', 'CHF' => 'CHF', 'SEK' => 'kr', 'NOK' => 'kr',
            'DKK' => 'kr', 'PLN' => 'zł', 'CZK' => 'Kč', 'HUF' => 'Ft',
            'RUB' => '₽', 'TRY' => '₺', 'ZAR' => 'R', 'MXN' => '$',
            'SGD' => 'S$', 'HKD' => 'HK$', 'NZD' => 'NZ$', 'KRW' => '₩',
            'THB' => '฿', 'MYR' => 'RM', 'PHP' => '₱', 'IDR' => 'Rp',
            'VND' => '₫', 'AED' => 'د.إ', 'SAR' => '﷼', 'EGP' => '£',
            'NGN' => '₦', 'KES' => 'KSh', 'GHS' => '₵', 'UGX' => 'USh',
            'TZS' => 'TSh', 'ZMW' => 'ZK', 'BWP' => 'P', 'MAD' => 'د.م.',
            'TND' => 'د.ت', 'DZD' => 'د.ج', 'LYD' => 'ل.د', 'ETB' => 'Br'
        );
        
        return isset( $symbols[ $code ] ) ? $symbols[ $code ] : $code;
    }
}

/**
 * SUMMARY OF ADDED AJAX HANDLERS:
 * 
 * ✅ merii_rcm_handle_pos_orders_ajax() - Main dispatcher for POS orders
 * ✅ merii_rcm_handle_update_order_details_ajax() - NEW: Edit payment method & note
 * ✅ merii_rcm_handle_print_order_ajax() - NEW: Print order receipts  
 * ✅ merii_rcm_handle_pos_get_orders_ajax() - Get filtered orders
 * ✅ merii_rcm_handle_bell_notifications_ajax() - NEW: Bell notification system
 * ✅ merii_rcm_pos_add_order() - Add new orders
 * ✅ merii_rcm_pos_update_order_status() - Update order status
 * ✅ merii_rcm_pos_get_order_items() - Get order items details
 * 
 * ALL AJAX HANDLERS ARE NOW PROPERLY REGISTERED AND SHOULD WORK WITH THE POS SYSTEM!
 */

?>