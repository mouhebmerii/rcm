<?php
/**
 * Merii RCM - Products System with Business, Classification & Enhanced Currency System
 * Complete Custom Post Type for Products with Dynamic Classification & Editable Currency
 * 
 * @package Merii_RCM
 * @version 2.1.0 - Enhanced with Editable Currency Override System
 * @file includes/products-cpt.php
 */

// If this file is called directly, abort.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Registers the 'Product' Custom Post Type
 */
function merii_rcm_register_product_cpt() {
    $labels = [
        'name'                  => _x( 'Products', 'Post Type General Name', 'merii-rcm' ),
        'singular_name'         => _x( 'Product', 'Post Type Singular Name', 'merii-rcm' ),
        'menu_name'             => __( 'Products', 'merii-rcm' ),
        'name_admin_bar'        => __( 'Product', 'merii-rcm' ),
        'archives'              => __( 'Product Archives', 'merii-rcm' ),
        'attributes'            => __( 'Product Attributes', 'merii-rcm' ),
        'parent_item_colon'     => __( 'Parent Product:', 'merii-rcm' ),
        'all_items'             => __( 'All Products', 'merii-rcm' ),
        'add_new_item'          => __( 'Add New Product', 'merii-rcm' ),
        'add_new'               => __( 'Add New', 'merii-rcm' ),
        'new_item'              => __( 'New Product', 'merii-rcm' ),
        'edit_item'             => __( 'Edit Product', 'merii-rcm' ),
        'update_item'           => __( 'Update Product', 'merii-rcm' ),
        'view_item'             => __( 'View Product', 'merii-rcm' ),
        'view_items'            => __( 'View Products', 'merii-rcm' ),
        'search_items'          => __( 'Search Products', 'merii-rcm' ),
        'not_found'             => __( 'Not found', 'merii-rcm' ),
        'not_found_in_trash'    => __( 'Not found in Trash', 'merii-rcm' ),
        'featured_image'        => __( 'Product Image', 'merii-rcm' ),
        'set_featured_image'    => __( 'Set product image', 'merii-rcm' ),
        'remove_featured_image' => __( 'Remove product image', 'merii-rcm' ),
        'use_featured_image'    => __( 'Use as product image', 'merii-rcm' ),
    ];

    $args = [
        'label'               => __( 'Products', 'merii-rcm' ),
        'description'         => __( 'Product management system linked to businesses and classifications with enhanced currency support.', 'merii-rcm' ),
        'labels'              => $labels,
        'supports'            => [ 'title', 'editor', 'thumbnail', 'custom-fields' ],
        'hierarchical'        => false,
        'public'              => true,
        'show_ui'             => true,
        'show_in_menu'        => false, // We'll add it manually to the menu
        'menu_position'       => 25,
        'show_in_admin_bar'   => true,
        'show_in_nav_menus'   => true,
        'can_export'          => true,
        'has_archive'         => true,
        'exclude_from_search' => false,
        'publicly_queryable'  => true,
        'capability_type'     => 'post',
        'show_in_rest'        => true, // Important for Elementor compatibility
        'rewrite'             => ['slug' => 'products'],
        
        // Important for ACF and Elementor compatibility
        'map_meta_cap'        => true,
        'query_var'           => true,
    ];

    register_post_type( 'merii_product', $args );
}
add_action( 'init', 'merii_rcm_register_product_cpt', 0 );

/**
 * Add Products submenu under Merii RCM menu
 */
function merii_rcm_add_products_menu() {
    add_submenu_page(
        'edit.php?post_type=merii_rcm_restaurant',
        'Products',
        'Products', 
        'edit_posts',
        'edit.php?post_type=merii_product'
    );
}
add_action( 'admin_menu', 'merii_rcm_add_products_menu', 20 );

/**
 * Add meta boxes for product details
 */
function merii_rcm_add_product_meta_boxes() {
    add_meta_box(
        'merii_rcm_product_details',
        'Product Details',
        'merii_rcm_render_product_details_meta_box',
        'merii_product',
        'normal',
        'high'
    );
    
    add_meta_box(
        'merii_rcm_product_links',
        'Business, Classification & Currency',
        'merii_rcm_render_product_links_meta_box',
        'merii_product',
        'side',
        'high'
    );
}
add_action( 'add_meta_boxes', 'merii_rcm_add_product_meta_boxes' );

/**
 * Enhanced helper function to get product currency (with override support)
 */
function merii_rcm_get_product_currency( $product_id ) {
    // First check for product-specific currency override
    $product_currency = get_post_meta( $product_id, '_merii_product_currency', true );
    
    if ( ! empty( $product_currency ) ) {
        return $product_currency;
    }
    
    // Fallback to business currency
    $business_id = get_post_meta( $product_id, '_merii_product_business_id', true );
    
    if ( $business_id ) {
        return merii_rcm_get_business_currency( $business_id );
    }
    
    // Final fallback
    return 'TND';
}

/**
 * Enhanced render function for product details meta box with EDITABLE currency field
 */
function merii_rcm_render_product_details_meta_box( $post ) {
    wp_nonce_field( 'merii_rcm_product_save', 'merii_rcm_product_nonce' );

    // Get current values
    $price = get_post_meta( $post->ID, '_merii_product_price', true );
    $sale_price = get_post_meta( $post->ID, '_merii_product_sale_price', true );
    $sku = get_post_meta( $post->ID, '_merii_product_sku', true );
    $stock_status = get_post_meta( $post->ID, '_merii_product_stock_status', true );
    $featured = get_post_meta( $post->ID, '_merii_product_featured', true );
    
    // Get currency info - ENHANCED: Now editable
    $business_id = get_post_meta( $post->ID, '_merii_product_business_id', true );
    $product_currency = get_post_meta( $post->ID, '_merii_product_currency', true );
    
    // If no product-specific currency, use business currency as default
    $business_currency = '';
    if ( $business_id ) {
        $business_currency = merii_rcm_get_business_currency( $business_id );
        if ( empty( $product_currency ) ) {
            $product_currency = $business_currency;
        }
    }
    
    $currency_symbol = $product_currency ? merii_rcm_get_currency_symbol( $product_currency ) : '';
    ?>
    <style>
        .merii-product-field-group {
            background: #fff;
            border: 1px solid #ccd0d4;
            border-radius: 4px;
            padding: 16px;
            margin-bottom: 16px;
            box-shadow: 0 1px 1px rgba(0,0,0,.04);
        }
        .merii-product-field-group label {
            display: block;
            font-weight: 600;
            margin-bottom: 8px;
            color: #222;
            font-size: 14px;
        }
        .merii-product-field-group input[type="text"],
        .merii-product-field-group input[type="number"],
        .merii-product-field-group select {
            width: 100%;
            max-width: 300px;
            padding: 8px 12px;
            border: 1px solid #ccd0d4;
            border-radius: 4px;
            background-color: #fff;
            box-shadow: inset 0 1px 2px rgba(0,0,0,.07);
            transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
        }
        .merii-product-field-group input:focus,
        .merii-product-field-group select:focus {
            border-color: #2271b1;
            box-shadow: 0 0 0 1px #2271b1;
            outline: 2px solid transparent;
        }
        .merii-product-field-group .description {
            font-style: italic;
            color: #646970;
            font-size: 13px;
            margin-top: 5px;
        }
        .merii-product-row {
            display: flex;
            gap: 20px;
            margin-bottom: 16px;
        }
        .merii-product-col {
            flex: 1;
        }
        .merii-product-checkbox {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-top: 10px;
        }
        .merii-product-checkbox input[type="checkbox"] {
            width: auto;
        }
        .merii-currency-info {
            background: #e7f3ff;
            border: 1px solid #0073aa;
            border-radius: 4px;
            padding: 10px;
            margin-top: 10px;
            font-size: 13px;
        }
        .currency-override-notice {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 4px;
            padding: 10px;
            margin-top: 10px;
            font-size: 13px;
            color: #856404;
        }
        .currency-default-notice {
            background: #d1ecf1;
            border: 1px solid #bee5eb;
            border-radius: 4px;
            padding: 10px;
            margin-top: 10px;
            font-size: 13px;
            color: #0c5460;
        }
        .price-preview {
            margin-top: 10px;
            padding: 8px;
            background: #f0f6fc;
            border-radius: 4px;
            font-size: 13px;
        }
        .temp-notice {
            margin-bottom: 15px;
        }
    </style>
    
    <div class="merii-product-fields-container">
        <!-- ENHANCED: Editable Currency Field -->
        <div class="merii-product-field-group">
            <label for="merii_product_currency">Product Currency</label>
            <select name="merii_product_currency" id="merii_product_currency">
                <option value="">-- Use Business Currency --</option>
                <?php
                $currencies = merii_rcm_get_world_currencies();
                foreach ( $currencies as $code => $name ) {
                    $selected = selected( $product_currency, $code, false );
                    echo '<option value="' . esc_attr( $code ) . '" ' . $selected . '>' . esc_html( $name ) . '</option>';
                }
                ?>
            </select>
            <p class="description">Override the business currency for this specific product</p>
            
            <?php if ( $business_id && $business_currency ) : ?>
                <?php if ( empty( $product_currency ) || $product_currency === $business_currency ) : ?>
                    <div class="currency-default-notice">
                        <strong>📍 Using Business Currency:</strong> <?php echo esc_html( $business_currency ); ?> (<?php echo esc_html( merii_rcm_get_currency_symbol( $business_currency ) ); ?>)
                        <br><small>This product uses the default currency from its linked business</small>
                    </div>
                <?php else : ?>
                    <div class="currency-override-notice">
                        <strong>⚠️ Currency Override Active:</strong> Using <?php echo esc_html( $product_currency ); ?> instead of business default (<?php echo esc_html( $business_currency ); ?>)
                        <br><small>This product has a custom currency different from its business</small>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>

        <div class="merii-product-row">
            <div class="merii-product-col">
                <div class="merii-product-field-group">
                    <label for="merii_product_price">Regular Price * <?php echo $currency_symbol ? '(' . esc_html( $currency_symbol ) . ')' : ''; ?></label>
                    <input type="number" id="merii_product_price" name="merii_product_price" value="<?php echo esc_attr( $price ); ?>" step="0.01" min="0" placeholder="0.00">
                    <p class="description">Enter the regular price in <?php echo esc_html( $product_currency ?: 'selected currency' ); ?></p>
                </div>
            </div>
            <div class="merii-product-col">
                <div class="merii-product-field-group">
                    <label for="merii_product_sale_price">Sale Price <?php echo $currency_symbol ? '(' . esc_html( $currency_symbol ) . ')' : ''; ?></label>
                    <input type="number" id="merii_product_sale_price" name="merii_product_sale_price" value="<?php echo esc_attr( $sale_price ); ?>" step="0.01" min="0" placeholder="0.00">
                    <p class="description">Optional discounted price in <?php echo esc_html( $product_currency ?: 'selected currency' ); ?></p>
                </div>
            </div>
        </div>

        <div class="merii-product-row">
            <div class="merii-product-col">
                <div class="merii-product-field-group">
                    <label for="merii_product_sku">SKU (Product Code)</label>
                    <input type="text" id="merii_product_sku" name="merii_product_sku" value="<?php echo esc_attr( $sku ); ?>" placeholder="e.g., PROD-001">
                    <p class="description">Unique product identifier</p>
                </div>
            </div>
            <div class="merii-product-col">
                <div class="merii-product-field-group">
                    <label for="merii_product_stock_status">Stock Status</label>
                    <select name="merii_product_stock_status" id="merii_product_stock_status">
                        <option value="in_stock" <?php selected( $stock_status, 'in_stock' ); ?>>In Stock</option>
                        <option value="out_of_stock" <?php selected( $stock_status, 'out_of_stock' ); ?>>Out of Stock</option>
                        <option value="backorder" <?php selected( $stock_status, 'backorder' ); ?>>Backorder</option>
                    </select>
                    <p class="description">Current stock availability</p>
                </div>
            </div>
        </div>

        <div class="merii-product-field-group">
            <label class="merii-product-checkbox">
                <input type="checkbox" name="merii_product_featured" value="1" <?php checked( $featured, '1' ); ?>>
                <strong>Featured Product</strong>
            </label>
            <p class="description">Mark this product as featured for special promotion</p>
        </div>
    </div>

    <script>
    jQuery(document).ready(function($) {
        // Currency symbols mapping for real-time updates
        var currencySymbols = {
            'TND': 'TND',
            'USD': '$',
            'EUR': '€',
            'GBP': '£',
            'JPY': '¥',
            'AUD': 'A$',
            'CAD': 'C$',
            'CHF': 'CHF',
            'CNY': '¥',
            'SEK': 'kr',
            'NZD': 'NZ$',
            'MXN': '$',
            'SGD': 'S$',
            'HKD': 'HK$',
            'NOK': 'kr',
            'KRW': '₩',
            'TRY': '₺',
            'RUB': '₽',
            'INR': '₹',
            'BRL': 'R$',
            'ZAR': 'R',
            'DKK': 'kr',
            'PLN': 'zł',
            'AED': 'د.إ',
            'SAR': '﷼',
            'QAR': '﷼',
            'KWD': 'د.ك',
            'BHD': '.د.ب',
            'OMR': '﷼',
            'JOD': 'د.ا',
            'EGP': '£',
            'MAD': 'د.م.',
            'DZD': 'د.ج',
            'LYD': 'ل.د',
            'NGN': '₦',
            'PKR': '₨',
            'BDT': '৳',
            'ARS': '$',
            'CLP': '$',
            'COP': '$',
            'PEN': 'S/',
            'PHP': '₱',
            'THB': '฿',
            'MYR': 'RM',
            'IDR': 'Rp',
            'VND': '₫'
        };

        var businessCurrency = '<?php echo esc_js( $business_currency ); ?>';
        var initialProductCurrency = '<?php echo esc_js( $product_currency ); ?>';

        // Update currency display when currency dropdown changes
        $('#merii_product_currency').on('change', function() {
            var selectedCurrency = $(this).val();
            var effectiveCurrency = selectedCurrency || businessCurrency;
            
            // Update price field labels and descriptions
            updateCurrencyDisplay(effectiveCurrency);
            
            // Update currency notice
            updateCurrencyNotice(selectedCurrency, businessCurrency);
            
            // Update price field placeholders and descriptions
            updatePriceFields(effectiveCurrency);
        });

        // Update business currency when business selection changes (for linked business dropdown)
        $('#merii_product_business_id').on('change', function() {
            var businessId = $(this).val();
            
            if (businessId) {
                // Extract currency from the selected option text
                var selectedOption = $(this).find('option:selected');
                var businessName = selectedOption.text();
                
                // Extract currency from business name (assumes format: "Business Name (USD)")
                var currencyMatch = businessName.match(/\(([^)]+)\)$/);
                if (currencyMatch) {
                    var newBusinessCurrency = currencyMatch[1];
                    businessCurrency = newBusinessCurrency;
                    
                    // If no custom currency is selected, update display with new business currency
                    var selectedCurrency = $('#merii_product_currency').val();
                    if (!selectedCurrency) {
                        updateCurrencyDisplay(newBusinessCurrency);
                        updatePriceFields(newBusinessCurrency);
                    }
                    
                    // Update currency notice
                    updateCurrencyNotice(selectedCurrency, newBusinessCurrency);
                }
            } else {
                // No business selected
                businessCurrency = '';
                updateCurrencyNotice('', '');
            }
        });

        // Initialize currency display on page load
        var initialCurrency = initialProductCurrency || businessCurrency;
        if (initialCurrency) {
            updateCurrencyDisplay(initialCurrency);
            updatePriceFields(initialCurrency);
        }

        /**
         * Update currency symbols in price field labels
         */
        function updateCurrencyDisplay(currencyCode) {
            var symbol = currencySymbols[currencyCode] || currencyCode;
            
            // Update regular price label
            var regularPriceLabel = $('label[for="merii_product_price"]');
            var regularPriceLabelHtml = regularPriceLabel.html();
            var updatedRegularLabel = regularPriceLabelHtml.replace(/\([^)]*\)/, '(' + symbol + ')');
            if (!regularPriceLabelHtml.includes('(')) {
                updatedRegularLabel = regularPriceLabelHtml + ' (' + symbol + ')';
            }
            regularPriceLabel.html(updatedRegularLabel);
            
            // Update sale price label
            var salePriceLabel = $('label[for="merii_product_sale_price"]');
            var salePriceLabelHtml = salePriceLabel.html();
            var updatedSaleLabel = salePriceLabelHtml.replace(/\([^)]*\)/, '(' + symbol + ')');
            if (!salePriceLabelHtml.includes('(')) {
                updatedSaleLabel = salePriceLabelHtml + ' (' + symbol + ')';
            }
            salePriceLabel.html(updatedSaleLabel);
        }

        /**
         * Update price field descriptions with current currency
         */
        function updatePriceFields(currencyCode) {
            // Update regular price description
            $('#merii_product_price').next('.description').html(
                'Enter the regular price in ' + currencyCode
            );
            
            // Update sale price description
            $('#merii_product_sale_price').next('.description').html(
                'Optional discounted price in ' + currencyCode
            );
        }

        /**
         * Update currency notice based on selection
         */
        function updateCurrencyNotice(selectedCurrency, businessCurrency) {
            // Remove existing notices
            $('.currency-override-notice, .currency-default-notice').remove();
            
            if (!businessCurrency) {
                return;
            }
            
            var noticeHtml = '';
            var symbol = currencySymbols[businessCurrency] || businessCurrency;
            var selectedSymbol = selectedCurrency ? (currencySymbols[selectedCurrency] || selectedCurrency) : '';
            
            if (!selectedCurrency || selectedCurrency === businessCurrency) {
                // Using business default
                noticeHtml = '<div class="currency-default-notice">' +
                    '<strong>📍 Using Business Currency:</strong> ' + businessCurrency + ' (' + symbol + ')' +
                    '<br><small>This product uses the default currency from its linked business</small>' +
                    '</div>';
            } else {
                // Using currency override
                noticeHtml = '<div class="currency-override-notice">' +
                    '<strong>⚠️ Currency Override Active:</strong> Using ' + selectedCurrency + ' (' + selectedSymbol + ') instead of business default (' + businessCurrency + ')' +
                    '<br><small>This product has a custom currency different from its business</small>' +
                    '</div>';
            }
            
            // Insert notice after currency dropdown
            $('#merii_product_currency').closest('.merii-product-field-group').append(noticeHtml);
        }

        /**
         * Real-time price preview with currency formatting
         */
        $('#merii_product_price, #merii_product_sale_price').on('input', function() {
            updatePricePreview();
        });

        function updatePricePreview() {
            var regularPrice = parseFloat($('#merii_product_price').val()) || 0;
            var salePrice = parseFloat($('#merii_product_sale_price').val()) || 0;
            var currentCurrency = $('#merii_product_currency').val() || businessCurrency;
            var symbol = currencySymbols[currentCurrency] || currentCurrency;
            
            // Remove existing preview
            $('.price-preview').remove();
            
            if (regularPrice > 0) {
                var previewHtml = '<div class="price-preview">' +
                    '<strong>💰 Price Preview:</strong> ';
                
                if (salePrice > 0 && salePrice < regularPrice) {
                    previewHtml += '<del style="color: #999;">' + symbol + regularPrice.toFixed(2) + '</del> ' +
                        '<strong style="color: #d63638;">' + symbol + salePrice.toFixed(2) + '</strong>' +
                        ' <small style="color: #00a32a;">(' + Math.round(((regularPrice - salePrice) / regularPrice) * 100) + '% off)</small>';
                } else {
                    previewHtml += '<strong>' + symbol + regularPrice.toFixed(2) + '</strong>';
                }
                
                previewHtml += '</div>';
                
                $('#merii_product_sale_price').closest('.merii-product-field-group').append(previewHtml);
            }
        }

        /**
         * Form validation before submit
         */
        $('form#post').on('submit', function(e) {
            // Show saving indicator
            var savingNotice = '<div class="notice notice-info temp-notice">' +
                '<p><strong>💾 Saving product with currency settings...</strong></p>' +
                '</div>';
            $('.merii-product-fields-container').prepend(savingNotice);
        });

        /**
         * Initialize tooltips for currency information
         */
        $('#merii_product_currency').attr('title', 'Select a currency for this product. Leave empty to use business default currency.');
        $('#merii_product_price').attr('title', 'Enter the regular price in the selected currency');
        $('#merii_product_sale_price').attr('title', 'Enter the sale price (optional) in the selected currency');
    });
    </script>

    <div style="margin-top: 20px; padding: 15px; background: #e7f3ff; border-radius: 4px; border-left: 4px solid #0073aa;">
        <h4 style="margin: 0 0 10px 0; color: #0073aa;">🚀 Enhanced Currency System with Override!</h4>
        <p style="margin: 0; font-size: 14px;"><strong>Currency Features:</strong></p>
        <ul style="margin: 10px 0 0 20px; font-size: 14px;">
            <li><strong>Default:</strong> Products inherit currency from linked business</li>
            <li><strong>Override:</strong> Admins can set custom currency per product</li>
            <li><strong>Real-time Preview:</strong> See formatted prices with discounts</li>
            <li><strong>Visual Indicators:</strong> Clear notices show currency source</li>
            <li><strong>Shortcodes:</strong> All currency shortcodes work with overrides</li>
        </ul>
        
        <p style="margin: 10px 0 0 0; font-size: 14px;"><strong>Enhanced Shortcodes (all work with currency overrides):</strong></p>
        <div style="background: #f8f9fa; padding: 10px; border-radius: 4px; margin-top: 10px; font-family: monospace; font-size: 12px;">
            <strong>Currency-Aware Price Shortcodes:</strong><br>
            [merii_product_price] - Auto-formatted with product currency<br>
            [merii_product_final_price] - Final price with currency override<br>
            [merii_product_currency_code] - Shows actual product currency<br>
            [merii_product_currency_symbol] - Shows product currency symbol<br>
        </div>
    </div>
    <?php
}

/**
 * Render the business & classification links meta box with currency info
 */
function merii_rcm_render_product_links_meta_box( $post ) {
    // Get current values
    $linked_business_id = get_post_meta( $post->ID, '_merii_product_business_id', true );
    $linked_classification_id = get_post_meta( $post->ID, '_merii_product_classification_id', true );
    
    // Get all businesses
    $businesses = get_posts([
        'post_type' => 'merii_rcm_restaurant',
        'posts_per_page' => -1,
        'post_status' => 'publish',
        'orderby' => 'title',
        'order' => 'ASC'
    ]);
    
    // Get classifications for the current business
    $classifications = [];
    if ( $linked_business_id ) {
        $classifications = get_posts([
            'post_type' => 'merii_product_class',
            'meta_query' => [
                [
                    'key' => '_merii_linked_business_id',
                    'value' => $linked_business_id,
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
        .merii-linked-field {
            margin: 15px 0;
        }
        .merii-linked-field label {
            display: block;
            font-weight: 600;
            margin-bottom: 8px;
            color: #222;
            font-size: 14px;
        }
        .merii-linked-field select {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid #ccd0d4;
            border-radius: 4px;
            background-color: #fff;
            box-shadow: inset 0 1px 2px rgba(0,0,0,.07);
            transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
        }
        .merii-linked-field select:focus {
            border-color: #2271b1;
            box-shadow: 0 0 0 1px #2271b1;
            outline: 2px solid transparent;
        }
        .merii-linked-field .description {
            font-style: italic;
            color: #646970;
            font-size: 13px;
            margin-top: 5px;
        }
        .business-info, .classification-info, .currency-info {
            margin-top: 10px;
            padding: 10px;
            background: #f0f6fc;
            border-radius: 4px;
            border-left: 4px solid #0073aa;
        }
        .currency-info {
            background: #e7f3ff;
            border-left-color: #00a32a;
        }
        .no-classifications {
            padding: 10px;
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 4px;
            color: #856404;
            margin-top: 10px;
        }
    </style>
    
    <div class="merii-linked-field">
        <label for="merii_product_business_id">Linked Business *</label>
        <select name="merii_product_business_id" id="merii_product_business_id" required>
            <option value="">-- Select a Business --</option>
            <?php foreach ( $businesses as $business ) : 
                $business_currency = merii_rcm_get_business_currency( $business->ID );
                $currency_symbol = merii_rcm_get_currency_symbol( $business_currency );
            ?>
                <option value="<?php echo esc_attr( $business->ID ); ?>" <?php selected( $linked_business_id, $business->ID ); ?>>
                    <?php echo esc_html( $business->post_title ); ?> (<?php echo esc_html( $business_currency ); ?>)
                </option>
            <?php endforeach; ?>
        </select>
        <p class="description">Select which business this product belongs to (currency will be inherited)</p>
        
        <?php if ( $linked_business_id && $linked_business = get_post( $linked_business_id ) ) : 
            $business_currency = merii_rcm_get_business_currency( $linked_business_id );
            $currency_symbol = merii_rcm_get_currency_symbol( $business_currency );
        ?>
            <div class="business-info">
                <strong>🏢 Current Business:</strong><br>
                <strong><?php echo esc_html( $linked_business->post_title ); ?></strong><br>
                <small>ID: <?php echo $linked_business_id; ?></small>
            </div>
            <div class="currency-info">
                <strong>💰 Business Currency:</strong><br>
                <strong><?php echo esc_html( $business_currency ); ?> (<?php echo esc_html( $currency_symbol ); ?>)</strong><br>
                <small>Default currency for this business's products</small>
            </div>
        <?php endif; ?>
    </div>
    
    <div class="merii-linked-field">
        <label for="merii_product_classification_id">Product Classification</label>
        <select name="merii_product_classification_id" id="merii_product_classification_id">
            <option value="">-- Select Classification --</option>
            <?php foreach ( $classifications as $classification ) : ?>
                <option value="<?php echo esc_attr( $classification->ID ); ?>" <?php selected( $linked_classification_id, $classification->ID ); ?>>
                    <?php echo esc_html( $classification->post_title ); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <p class="description">Choose a classification for this product (filtered by business)</p>
        
        <?php if ( empty( $classifications ) && $linked_business_id ) : ?>
            <div class="no-classifications">
                <strong>⚠️ No Classifications Available</strong><br>
                This business has no classifications yet. 
                <a href="<?php echo admin_url( 'post-new.php?post_type=merii_product_class' ); ?>" target="_blank">Create one first</a>.
            </div>
        <?php elseif ( $linked_classification_id && $linked_classification = get_post( $linked_classification_id ) ) : ?>
            <div class="classification-info">
                <strong>🏷️ Current Classification:</strong><br>
                <strong><?php echo esc_html( $linked_classification->post_title ); ?></strong><br>
                <small>ID: <?php echo $linked_classification_id; ?></small>
            </div>
        <?php endif; ?>
    </div>
    
    <?php if ( empty( $businesses ) ) : ?>
        <div style="padding: 15px; background: #fff3cd; border: 1px solid #ffeaa7; border-radius: 4px; color: #856404;">
            <strong>⚠️ No Businesses Found</strong><br>
            You need to create at least one business before adding products.
            <br><br>
            <a href="<?php echo admin_url( 'post-new.php?post_type=merii_rcm_restaurant' ); ?>" class="button button-secondary">
                Add New Business
            </a>
        </div>
    <?php endif; ?>

    <script>
    jQuery(document).ready(function($) {
        // Dynamic classification loading based on business selection
        $('#merii_product_business_id').on('change', function() {
            var businessId = $(this).val();
            var classificationSelect = $('#merii_product_classification_id');
            
            // Clear current classifications
            classificationSelect.html('<option value="">-- Loading... --</option>');
            
            if (businessId) {
                // AJAX call to load classifications for the selected business
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'merii_get_business_classifications',
                        business_id: businessId,
                        nonce: '<?php echo wp_create_nonce( "merii_classifications_nonce" ); ?>'
                    },
                    success: function(response) {
                        if (response.success) {
                            classificationSelect.html('<option value="">-- Select Classification --</option>');
                            $.each(response.data, function(index, classification) {
                                classificationSelect.append('<option value="' + classification.ID + '">' + classification.post_title + '</option>');
                            });
                        } else {
                            classificationSelect.html('<option value="">-- No Classifications Found --</option>');
                        }
                    },
                    error: function() {
                        classificationSelect.html('<option value="">-- Error Loading --</option>');
                    }
                });

                // Update currency info display
                var selectedOption = $(this).find('option:selected');
                var businessName = selectedOption.text();
                
                // Extract currency from business name (assumes format: "Business Name (USD)")
                var currencyMatch = businessName.match(/\(([^)]+)\)$/);
                if (currencyMatch) {
                    // Find existing currency info or create it
                    var currencyInfo = $('.currency-info');
                    var businessInfo = $('.business-info');
                    
                    if (currencyInfo.length === 0 && businessInfo.length > 0) {
                        businessInfo.after('<div class="currency-info"><strong>💰 Business Currency:</strong><br><strong>' + currencyMatch[1] + '</strong><br><small>Default currency for this business\'s products</small></div>');
                    } else if (currencyInfo.length > 0) {
                        currencyInfo.find('strong').eq(1).text(currencyMatch[1]);
                    }
                }
            } else {
                classificationSelect.html('<option value="">-- Select Classification --</option>');
                $('.currency-info').remove();
            }
        });
    });
    </script>
    <?php
}

/**
 * AJAX handler to get classifications by business
 */
function merii_rcm_ajax_get_business_classifications() {
    // Verify nonce
    if ( ! wp_verify_nonce( $_POST['nonce'], 'merii_classifications_nonce' ) ) {
        wp_die( 'Security check failed' );
    }
    
    $business_id = absint( $_POST['business_id'] );
    
    if ( ! $business_id ) {
        wp_send_json_error( 'Invalid business ID' );
    }
    
    $classifications = get_posts([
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
    
    wp_send_json_success( $classifications );
}
add_action( 'wp_ajax_merii_get_business_classifications', 'merii_rcm_ajax_get_business_classifications' );

/**
 * Enhanced save function to handle currency overrides
 */
function merii_rcm_save_product_meta_data( $post_id ) {
    // Security checks
    if ( ! isset( $_POST['merii_rcm_product_nonce'] ) || ! wp_verify_nonce( $_POST['merii_rcm_product_nonce'], 'merii_rcm_product_save' ) ) {
        return;
    }

    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
        return;
    }

    if ( ! current_user_can( 'edit_post', $post_id ) ) {
        return;
    }

    if ( ! isset( $_POST['post_type'] ) || $_POST['post_type'] !== 'merii_product' ) {
        return;
    }

    // Save all the product fields
    $fields_map = [
        'merii_product_price' => '_merii_product_price',
        'merii_product_sale_price' => '_merii_product_sale_price',
        'merii_product_sku' => '_merii_product_sku',
        'merii_product_stock_status' => '_merii_product_stock_status',
        'merii_product_business_id' => '_merii_product_business_id',
        'merii_product_classification_id' => '_merii_product_classification_id',
    ];

    foreach ( $fields_map as $post_field => $meta_key ) {
        if ( isset( $_POST[ $post_field ] ) ) {
            $value = $_POST[ $post_field ];
            
            // Apply appropriate sanitization based on field type
            switch ( $meta_key ) {
                case '_merii_product_price':
                case '_merii_product_sale_price':
                    $value = floatval( $value );
                    break;
                case '_merii_product_business_id':
                case '_merii_product_classification_id':
                    $value = absint( $value );
                    break;
                default:
                    $value = sanitize_text_field( $value );
                    break;
            }
            
            // Save the meta field
            if ( ! empty( $value ) || $value === '0' || $value === 0 ) {
                update_post_meta( $post_id, $meta_key, $value );
            } else {
                delete_post_meta( $post_id, $meta_key );
            }
        }
    }

    // Handle featured checkbox
    $featured = isset( $_POST['merii_product_featured'] ) ? '1' : '0';
    update_post_meta( $post_id, '_merii_product_featured', $featured );

    // ENHANCED: Handle currency with override logic
    $business_id = isset( $_POST['merii_product_business_id'] ) ? absint( $_POST['merii_product_business_id'] ) : 0;
    $custom_currency = isset( $_POST['merii_product_currency'] ) ? sanitize_text_field( $_POST['merii_product_currency'] ) : '';
    
    if ( ! empty( $custom_currency ) ) {
        // Admin has set a custom currency - use it
        update_post_meta( $post_id, '_merii_product_currency', $custom_currency );
    } elseif ( $business_id ) {
        // No custom currency - use business currency as default
        $business_currency = merii_rcm_get_business_currency( $business_id );
        update_post_meta( $post_id, '_merii_product_currency', $business_currency );
    } else {
        // No business selected - remove currency
        delete_post_meta( $post_id, '_merii_product_currency' );
    }
}
add_action( 'save_post', 'merii_rcm_save_product_meta_data' );

/**
 * Add custom columns to the products list
 */
function merii_rcm_add_product_columns( $columns ) {
    $new_columns = [];
    foreach ( $columns as $key => $title ) {
        $new_columns[$key] = $title;
        if ( $key === 'title' ) {
            $new_columns['product_image'] = __( 'Image', 'merii-rcm' );
            $new_columns['price'] = __( 'Price', 'merii-rcm' );
            $new_columns['currency'] = __( 'Currency','merii-rcm' );
            $new_columns['stock_status'] = __( 'Stock', 'merii-rcm' );
            $new_columns['linked_business'] = __( 'Business', 'merii-rcm' );
            $new_columns['classification'] = __( 'Classification', 'merii-rcm' );
        }
    }
    return $new_columns;
}
add_filter( 'manage_merii_product_posts_columns', 'merii_rcm_add_product_columns' );

/**
 * Populate custom columns with data - Enhanced with currency override indicators
 */
function merii_rcm_render_product_columns( $column, $post_id ) {
    switch ( $column ) {
        case 'product_image':
            $thumbnail = get_the_post_thumbnail( $post_id, array( 50, 50 ) );
            echo $thumbnail ? $thumbnail : '<span style="color: #999;">No Image</span>';
            break;
            
        case 'price':
            $price = get_post_meta( $post_id, '_merii_product_price', true );
            $sale_price = get_post_meta( $post_id, '_merii_product_sale_price', true );
            $currency_code = merii_rcm_get_product_currency( $post_id );
            $currency_symbol = $currency_code ? merii_rcm_get_currency_symbol( $currency_code ) : '';
            
            if ( $sale_price ) {
                echo '<del>' . esc_html( $currency_symbol . number_format( $price, 2 ) ) . '</del><br>';
                echo '<strong style="color: #d63638;">' . esc_html( $currency_symbol . number_format( $sale_price, 2 ) ) . '</strong>';
            } else {
                echo $price ? '<strong>' . esc_html( $currency_symbol . number_format( $price, 2 ) ) . '</strong>' : '<span style="color: #999;">No price</span>';
            }
            break;

        case 'currency':
            $product_currency = get_post_meta( $post_id, '_merii_product_currency', true );
            $business_id = get_post_meta( $post_id, '_merii_product_business_id', true );
            $business_currency = $business_id ? merii_rcm_get_business_currency( $business_id ) : '';
            
            $currency_symbol = $product_currency ? merii_rcm_get_currency_symbol( $product_currency ) : '';
            
            if ( $product_currency ) {
                $is_override = ( $business_currency && $product_currency !== $business_currency );
                $badge_color = $is_override ? '#ff6b35' : '#28a745'; // Orange for override, Green for default
                $title_text = $is_override ? 'Currency Override (Business: ' . $business_currency . ')' : 'Using Business Currency';
                
                echo '<span style="background: ' . $badge_color . '; color: white; padding: 2px 6px; border-radius: 3px; font-size: 11px; font-weight: 600;" title="' . esc_attr( $title_text ) . '">' . esc_html( $product_currency ) . '</span>';
                
                if ( $currency_symbol && $currency_symbol !== $product_currency ) {
                    echo '<br><small>(' . esc_html( $currency_symbol ) . ')</small>';
                }
                
                if ( $is_override ) {
                    echo '<br><small style="color: #ff6b35;">⚠️ Override</small>';
                }
            } else {
                echo '<span style="color: #999;">No Currency</span>';
            }
            break;
            
        case 'stock_status':
            $stock = get_post_meta( $post_id, '_merii_product_stock_status', true );
            $colors = [
                'in_stock' => '#00a32a',
                'out_of_stock' => '#d63638',
                'backorder' => '#dba617'
            ];
            $labels = [
                'in_stock' => 'In Stock',
                'out_of_stock' => 'Out of Stock',
                'backorder' => 'Backorder'
            ];
            
            $color = $colors[ $stock ] ?? '#999';
            $label = $labels[ $stock ] ?? 'Unknown';
            
            echo '<span style="display:inline-block;padding:4px 8px;border-radius:12px;color:#fff;background-color:' . esc_attr( $color ) . ';font-size:11px;font-weight:600;">' . esc_html( $label ) . '</span>';
            break;
            
        case 'linked_business':
            $business_id = get_post_meta( $post_id, '_merii_product_business_id', true );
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
            
        case 'classification':
            $classification_id = get_post_meta( $post_id, '_merii_product_classification_id', true );
            if ( $classification_id ) {
                $classification = get_post( $classification_id );
                if ( $classification ) {
                    echo '<span style="background: #2271b1; color: white; padding: 2px 8px; border-radius: 3px; font-size: 11px;">' . esc_html( $classification->post_title ) . '</span>';
                } else {
                    echo '<span style="color: #d63638;">❌ Deleted</span>';
                }
            } else {
                echo '<span style="color: #999;">No Classification</span>';
            }
            break;
    }
}
add_action( 'manage_merii_product_posts_custom_column', 'merii_rcm_render_product_columns', 10, 2 );

/**
 * Make columns sortable
 */
function merii_rcm_product_sortable_columns( $columns ) {
    $columns['price'] = '_merii_product_price';
    $columns['currency'] = '_merii_product_currency';
    $columns['stock_status'] = '_merii_product_stock_status';
    $columns['linked_business'] = '_merii_product_business_id';
    $columns['classification'] = '_merii_product_classification_id';
    return $columns;
}
add_filter( 'manage_edit-merii_product_sortable_columns', 'merii_rcm_product_sortable_columns' );

/**
 * Add filtering options to the products list
 */
function merii_rcm_add_product_admin_filters( $post_type ) {
    if ( $post_type == 'merii_product' ) {
        // Filter by linked business
        $current_business = $_GET['business_filter'] ?? '';
        echo '<select name="business_filter">';
        echo '<option value="">All Businesses</option>';
        
        $businesses = get_posts([
            'post_type' => 'merii_rcm_restaurant',
            'posts_per_page' => -1,
            'orderby' => 'title',
            'order' => 'ASC'
        ]);
        
        foreach ( $businesses as $business ) {
            $business_currency = merii_rcm_get_business_currency( $business->ID );
            printf( 
                '<option value="%s"%s>%s (%s)</option>', 
                esc_attr( $business->ID ), 
                selected( $current_business, $business->ID, false ), 
                esc_html( $business->post_title ),
                esc_html( $business_currency )
            );
        }
        echo '</select>';

        // Filter by currency
        $current_currency = $_GET['currency_filter'] ?? '';
        echo '<select name="currency_filter">';
        echo '<option value="">All Currencies</option>';
        
        // Get unique currencies from products
        global $wpdb;
        $currencies = $wpdb->get_col("
            SELECT DISTINCT meta_value 
            FROM {$wpdb->postmeta} 
            WHERE meta_key = '_merii_product_currency' 
            AND meta_value != ''
            ORDER BY meta_value
        ");
        
        foreach ( $currencies as $currency ) {
            $currency_symbol = merii_rcm_get_currency_symbol( $currency );
            printf( 
                '<option value="%s"%s>%s (%s)</option>', 
                esc_attr( $currency ), 
                selected( $current_currency, $currency, false ), 
                esc_html( $currency ),
                esc_html( $currency_symbol )
            );
        }
        echo '</select>';

        // Filter by stock status
        $current_stock = $_GET['stock_filter'] ?? '';
        echo '<select name="stock_filter">';
        echo '<option value="">All Stock Status</option>';
        echo '<option value="in_stock"' . selected( $current_stock, 'in_stock', false ) . '>In Stock</option>';
        echo '<option value="out_of_stock"' . selected( $current_stock, 'out_of_stock', false ) . '>Out of Stock</option>';
        echo '<option value="backorder"' . selected( $current_stock, 'backorder', false ) . '>Backorder</option>';
        echo '</select>';

        // Filter by featured
        $current_featured = $_GET['featured_filter'] ?? '';
        echo '<select name="featured_filter">';
        echo '<option value="">All Products</option>';
        echo '<option value="1"' . selected( $current_featured, '1', false ) . '>Featured Only</option>';
        echo '<option value="0"' . selected( $current_featured, '0', false ) . '>Non-Featured</option>';
        echo '</select>';

        // Filter by currency override status
        $current_override = $_GET['currency_override_filter'] ?? '';
        echo '<select name="currency_override_filter">';
        echo '<option value="">All Currency Types</option>';
        echo '<option value="business_default"' . selected( $current_override, 'business_default', false ) . '>Business Default</option>';
        echo '<option value="override"' . selected( $current_override, 'override', false ) . '>Currency Override</option>';
        echo '</select>';
    }
}
add_action( 'restrict_manage_posts', 'merii_rcm_add_product_admin_filters' );

/**
 * Handle the filtering - Enhanced with currency override filter
 */
function merii_rcm_filter_product_admin_query( $query ) {
    if ( ! is_admin() || ! $query->is_main_query() || $query->get( 'post_type' ) !== 'merii_product' ) {
        return;
    }

    $meta_query = [];

    if ( ! empty( $_GET['business_filter'] ) ) {
        $meta_query[] = [
            'key' => '_merii_product_business_id',
            'value' => absint( $_GET['business_filter'] ),
            'compare' => '='
        ];
    }

    if ( ! empty( $_GET['currency_filter'] ) ) {
        $meta_query[] = [
            'key' => '_merii_product_currency',
            'value' => sanitize_text_field( $_GET['currency_filter'] ),
            'compare' => '='
        ];
    }

    if ( ! empty( $_GET['stock_filter'] ) ) {
        $meta_query[] = [
            'key' => '_merii_product_stock_status',
            'value' => sanitize_text_field( $_GET['stock_filter'] ),
            'compare' => '='
        ];
    }

    if ( isset( $_GET['featured_filter'] ) && $_GET['featured_filter'] !== '' ) {
        $meta_query[] = [
            'key' => '_merii_product_featured',
            'value' => sanitize_text_field( $_GET['featured_filter'] ),
            'compare' => '='
        ];
    }

    // Enhanced: Filter by currency override status
    if ( ! empty( $_GET['currency_override_filter'] ) ) {
        if ( $_GET['currency_override_filter'] === 'override' ) {
            // Show only products with currency overrides
            global $wpdb;
            $override_product_ids = $wpdb->get_col("
                SELECT DISTINCT p.ID 
                FROM {$wpdb->posts} p 
                INNER JOIN {$wpdb->postmeta} pm1 ON p.ID = pm1.post_id AND pm1.meta_key = '_merii_product_currency'
                INNER JOIN {$wpdb->postmeta} pm2 ON p.ID = pm2.post_id AND pm2.meta_key = '_merii_product_business_id'
                INNER JOIN {$wpdb->postmeta} pm3 ON pm2.meta_value = pm3.post_id AND pm3.meta_key = '_merii_rcm_currency'
                WHERE p.post_type = 'merii_product' 
                AND pm1.meta_value != pm3.meta_value
            ");
            
            if ( ! empty( $override_product_ids ) ) {
                $query->set( 'post__in', $override_product_ids );
            } else {
                // No overrides found, return empty result
                $query->set( 'post__in', [0] );
            }
        } elseif ( $_GET['currency_override_filter'] === 'business_default' ) {
            // Show only products using business default currency
            global $wpdb;
            $default_product_ids = $wpdb->get_col("
                SELECT DISTINCT p.ID 
                FROM {$wpdb->posts} p 
                INNER JOIN {$wpdb->postmeta} pm1 ON p.ID = pm1.post_id AND pm1.meta_key = '_merii_product_currency'
                INNER JOIN {$wpdb->postmeta} pm2 ON p.ID = pm2.post_id AND pm2.meta_key = '_merii_product_business_id'
                INNER JOIN {$wpdb->postmeta} pm3 ON pm2.meta_value = pm3.post_id AND pm3.meta_key = '_merii_rcm_currency'
                WHERE p.post_type = 'merii_product' 
                AND pm1.meta_value = pm3.meta_value
            ");
            
            if ( ! empty( $default_product_ids ) ) {
                $query->set( 'post__in', $default_product_ids );
            } else {
                // No defaults found, return empty result
                $query->set( 'post__in', [0] );
            }
        }
    }

    if ( ! empty( $meta_query ) ) {
        if ( count( $meta_query ) > 1 ) {
            $meta_query['relation'] = 'AND';
        }
        $query->set( 'meta_query', $meta_query );
    }
}
add_action( 'pre_get_posts', 'merii_rcm_filter_product_admin_query' );

/**
 * Register products with Elementor (if available)
 */
function merii_rcm_register_product_elementor_support() {
    if ( did_action( 'elementor/loaded' ) ) {
        add_post_type_support( 'merii_product', 'elementor' );
    }
}
add_action( 'init', 'merii_rcm_register_product_elementor_support' );

/**
 * Register meta fields for REST API (Elementor Pro compatibility)
 */
function merii_rcm_product_acf_compatibility() {
    $meta_fields = [
        '_merii_product_price' => 'number',
        '_merii_product_sale_price' => 'number',
        '_merii_product_sku' => 'string',
        '_merii_product_stock_status' => 'string',
        '_merii_product_business_id' => 'integer',
        '_merii_product_classification_id' => 'integer',
        '_merii_product_featured' => 'boolean',
        '_merii_product_currency' => 'string',
    ];

    foreach ( $meta_fields as $meta_key => $type ) {
        register_meta( 'post', $meta_key, [
            'object_subtype' => 'merii_product',
            'type' => $type,
            'description' => str_replace( '_merii_product_', '', $meta_key ),
            'single' => true,
            'show_in_rest' => true,
            'auth_callback' => function() {
                return current_user_can( 'edit_posts' );
            }
        ]);
    }
}
add_action( 'init', 'merii_rcm_product_acf_compatibility' );    

function merii_rcm_enhanced_product_price_shortcode_v2( $atts ) {
    $atts = shortcode_atts( [
        'format' => 'simple', // simple, comparison, currency
        'currency_symbol' => '', // Override currency symbol
    ], $atts );

    $post_id = get_the_ID();
    if ( ! $post_id ) return '';

    $post = get_post( $post_id );
    if ( ! $post || $post->post_type !== 'merii_product' ) return '';

    $price = get_post_meta( $post_id, '_merii_product_price', true );
    $sale_price = get_post_meta( $post_id, '_merii_product_sale_price', true );
    
    // Use enhanced currency detection with overrides
    $currency_code = merii_rcm_get_product_currency( $post_id );

    if ( ! $price ) return '';

    // Get currency symbol (with override support)
    $currency = $atts['currency_symbol'] ?: merii_rcm_get_currency_symbol( $currency_code );

    if ( $atts['format'] === 'comparison' && $sale_price ) {
        return '<del style="color:#999;">' . $currency . number_format( $price, 2 ) . '</del> <strong style="color:#d63638;">' . $currency . number_format( $sale_price, 2 ) . '</strong>';
    } elseif ( $atts['format'] === 'currency' ) {
        $final_price = $sale_price ?: $price;
        return $currency . number_format( $final_price, 2 );
    } else {
        $final_price = $sale_price ?: $price;
        return $currency . number_format( $final_price, 2 );
    }
}
// Override existing shortcode with enhanced version
remove_shortcode( 'merii_product_price' );
add_shortcode( 'merii_product_price', 'merii_rcm_enhanced_product_price_shortcode_v2' );

/**
 * Regular Price with Currency Override Support
 * Usage: [merii_product_regular_price]
 */
function merii_rcm_enhanced_regular_price_shortcode( $atts ) {
    $atts = shortcode_atts( ['currency' => ''], $atts );
    $post_id = get_the_ID();
    if ( ! $post_id ) return '';

    $price = get_post_meta( $post_id, '_merii_product_price', true );
    $currency_code = merii_rcm_get_product_currency( $post_id );
    $currency = $atts['currency'] ?: merii_rcm_get_currency_symbol( $currency_code );
    
    return $price ? $currency . number_format( $price, 2 ) : '';
}
remove_shortcode( 'merii_product_regular_price' );
add_shortcode( 'merii_product_regular_price', 'merii_rcm_enhanced_regular_price_shortcode' );

/**
 * Sale Price with Currency Override Support
 * Usage: [merii_product_sale_price]
 */
function merii_rcm_enhanced_sale_price_shortcode( $atts ) {
    $atts = shortcode_atts( ['currency' => ''], $atts );
    $post_id = get_the_ID();
    if ( ! $post_id ) return '';

    $sale_price = get_post_meta( $post_id, '_merii_product_sale_price', true );
    $currency_code = merii_rcm_get_product_currency( $post_id );
    $currency = $atts['currency'] ?: merii_rcm_get_currency_symbol( $currency_code );
    
    return $sale_price ? $currency . number_format( $sale_price, 2 ) : '';
}
remove_shortcode( 'merii_product_sale_price' );
add_shortcode( 'merii_product_sale_price', 'merii_rcm_enhanced_sale_price_shortcode' );

/**
 * Final Price with Currency Override Support
 * Usage: [merii_product_final_price]
 */
function merii_rcm_enhanced_final_price_shortcode( $atts ) {
    $atts = shortcode_atts( ['currency' => ''], $atts );
    $post_id = get_the_ID();
    if ( ! $post_id ) return '';

    $sale_price = get_post_meta( $post_id, '_merii_product_sale_price', true );
    $regular_price = get_post_meta( $post_id, '_merii_product_price', true );
    $currency_code = merii_rcm_get_product_currency( $post_id );
    $currency = $atts['currency'] ?: merii_rcm_get_currency_symbol( $currency_code );
    
    $final_price = $sale_price ?: $regular_price;
    
    return $final_price ? $currency . number_format( $final_price, 2 ) : '';
}
remove_shortcode( 'merii_product_final_price' );
add_shortcode( 'merii_product_final_price', 'merii_rcm_enhanced_final_price_shortcode' );

/**
 * Enhanced Currency Code Shortcode with Override Support
 * Usage: [merii_product_currency_code]
 */
function merii_rcm_enhanced_product_currency_code_shortcode( $atts ) {
    $post_id = get_the_ID();
    if ( ! $post_id ) return '';

    return merii_rcm_get_product_currency( $post_id );
}
remove_shortcode( 'merii_product_currency_code' );
add_shortcode( 'merii_product_currency_code', 'merii_rcm_enhanced_product_currency_code_shortcode' );

/**
 * Enhanced Currency Symbol Shortcode with Override Support
 * Usage: [merii_product_currency_symbol]
 */
function merii_rcm_enhanced_product_currency_symbol_shortcode( $atts ) {
    $post_id = get_the_ID();
    if ( ! $post_id ) return '';

    $currency_code = merii_rcm_get_product_currency( $post_id );
    return merii_rcm_get_currency_symbol( $currency_code );
}
remove_shortcode( 'merii_product_currency_symbol' );
add_shortcode( 'merii_product_currency_symbol', 'merii_rcm_enhanced_product_currency_symbol_shortcode' );

/**
 * Discount Percentage
 * Usage: [merii_product_discount]
 */
function merii_rcm_discount_shortcode( $atts ) {
    $post_id = get_the_ID();
    if ( ! $post_id ) return '';

    $sale_price = get_post_meta( $post_id, '_merii_product_sale_price', true );
    $regular_price = get_post_meta( $post_id, '_merii_product_price', true );
    
    if ( $sale_price && $regular_price && $regular_price > 0 ) {
        $discount = ( ( $regular_price - $sale_price ) / $regular_price ) * 100;
        return round( $discount, 0 ) . '%';
    }
    return '';
}
add_shortcode( 'merii_product_discount', 'merii_rcm_discount_shortcode' );

/**
 * Product SKU
 * Usage: [merii_product_sku]
 */
function merii_rcm_sku_shortcode( $atts ) {
    $post_id = get_the_ID();
    if ( ! $post_id ) return '';

    return get_post_meta( $post_id, '_merii_product_sku', true );
}
add_shortcode( 'merii_product_sku', 'merii_rcm_sku_shortcode' );

/**
 * Stock Status
 * Usage: [merii_product_stock] or [merii_product_stock format="badge"]
 */
function merii_rcm_stock_shortcode( $atts ) {
    $atts = shortcode_atts( ['format' => 'text'], $atts );
    $post_id = get_the_ID();
    if ( ! $post_id ) return '';

    $stock = get_post_meta( $post_id, '_merii_product_stock_status', true );
    $labels = [
        'in_stock' => 'In Stock',
        'out_of_stock' => 'Out of Stock',
        'backorder' => 'Backorder'
    ];
    $label = $labels[ $stock ] ?? 'Unknown';

    if ( $atts['format'] === 'badge' ) {
        $colors = [
            'in_stock' => '#00a32a',
            'out_of_stock' => '#d63638',
            'backorder' => '#dba617'
        ];
        $color = $colors[ $stock ] ?? '#999';
        return '<span style="display:inline-block;padding:4px 8px;border-radius:12px;color:#fff;background-color:' . esc_attr( $color ) . ';font-size:11px;font-weight:600;">' . esc_html( $label ) . '</span>';
    }

    return $label;
}
add_shortcode( 'merii_product_stock', 'merii_rcm_stock_shortcode' );

/**
 * Featured Badge
 * Usage: [merii_product_featured] or [merii_product_featured format="badge"]
 */
function merii_rcm_featured_shortcode( $atts ) {
    $atts = shortcode_atts( ['format' => 'text'], $atts );
    $post_id = get_the_ID();
    if ( ! $post_id ) return '';

    $featured = get_post_meta( $post_id, '_merii_product_featured', true );
    
    if ( $atts['format'] === 'badge' && $featured ) {
        return '<span style="background:#ff6b35;color:white;padding:2px 8px;border-radius:3px;font-size:10px;font-weight:600;text-transform:uppercase;">Featured</span>';
    }
    
    return $featured ? 'Yes' : '';
}
add_shortcode( 'merii_product_featured', 'merii_rcm_featured_shortcode' );

/**
 * Business Name
 * Usage: [merii_product_business]
 */
function merii_rcm_business_shortcode( $atts ) {
    $post_id = get_the_ID();
    if ( ! $post_id ) return '';

    $business_id = get_post_meta( $post_id, '_merii_product_business_id', true );
    if ( $business_id ) {
        $business = get_post( $business_id );
        return $business ? $business->post_title : '';
    }
    return '';
}
add_shortcode( 'merii_product_business', 'merii_rcm_business_shortcode' );

/**
 * Business ID
 * Usage: [merii_product_business_id]
 */
function merii_rcm_business_id_shortcode( $atts ) {
    $post_id = get_the_ID();
    if ( ! $post_id ) return '';

    return get_post_meta( $post_id, '_merii_product_business_id', true );
}
add_shortcode( 'merii_product_business_id', 'merii_rcm_business_id_shortcode' );

/**
 * Classification Name
 * Usage: [merii_product_classifications]
 */
function merii_rcm_classification_shortcodes( $atts ) {
    $post_id = get_the_ID();
    if ( ! $post_id ) return '';

    $classification_id = get_post_meta( $post_id, '_merii_product_classification_id', true );
    if ( $classification_id ) {
        $classification = get_post( $classification_id );
        return $classification ? $classification->post_title : '';
    }
    return '';
}
add_shortcode( 'merii_product_classifications', 'merii_rcm_classification_shortcodes' );

/**
 * Classification ID
 * Usage: [merii_product_classification_id]
 */
function merii_rcm_classification_id_shortcode( $atts ) {
    $post_id = get_the_ID();
    if ( ! $post_id ) return '';

    return get_post_meta( $post_id, '_merii_product_classification_id', true );
}
add_shortcode( 'merii_product_classification_id', 'merii_rcm_classification_id_shortcode' );

/**
 * Product Image
 * Usage: [merii_product_image] or [merii_product_image size="large" link="yes"]
 */
function merii_rcm_image_shortcode( $atts ) {
    $atts = shortcode_atts( [
        'size' => 'medium',
        'link' => 'no',
        'class' => '',
    ], $atts );

    $post_id = get_the_ID();
    if ( ! $post_id ) return '';

    $image = get_the_post_thumbnail( $post_id, $atts['size'], [
        'class' => $atts['class']
    ]);

    if ( ! $image ) return '';

    if ( $atts['link'] === 'yes' ) {
        return '<a href="' . get_permalink( $post_id ) . '">' . $image . '</a>';
    }

    return $image;
}
add_shortcode( 'merii_product_image', 'merii_rcm_image_shortcode' );

/**
 * Product Description/Excerpt
 * Usage: [merii_product_description] or [merii_product_description words="20"]
 */
function merii_rcm_description_shortcode( $atts ) {
    $atts = shortcode_atts( ['words' => '0'], $atts );
    $post_id = get_the_ID();
    if ( ! $post_id ) return '';

    $post = get_post( $post_id );
    $content = $post->post_content;

    if ( $atts['words'] > 0 ) {
        return wp_trim_words( strip_tags( $content ), intval( $atts['words'] ) );
    }

    return $content;
}
add_shortcode( 'merii_product_description', 'merii_rcm_description_shortcode' );

/**
 * Product Permalink
 * Usage: [merii_product_link] or [merii_product_link text="View Product"]
 */
function merii_rcm_link_shortcode( $atts ) {
    $atts = shortcode_atts( ['text' => 'View Product'], $atts );
    $post_id = get_the_ID();
    if ( ! $post_id ) return '';

    return '<a href="' . get_permalink( $post_id ) . '">' . esc_html( $atts['text'] ) . '</a>';
}
add_shortcode( 'merii_product_link', 'merii_rcm_link_shortcode' );

/**
 * NEW: Currency Override Status Shortcode
 * Usage: [merii_product_currency_override] or [merii_product_currency_override format="badge"]
 */
function merii_rcm_currency_override_shortcode( $atts ) {
    $atts = shortcode_atts( ['format' => 'text'], $atts );
    $post_id = get_the_ID();
    if ( ! $post_id ) return '';

    $has_override = merii_rcm_product_has_currency_override( $post_id );
    
    if ( $atts['format'] === 'badge' ) {
        if ( $has_override ) {
            return '<span style="background:#ff6b35;color:white;padding:2px 8px;border-radius:3px;font-size:10px;font-weight:600;">⚠️ OVERRIDE</span>';
        } else {
            return '<span style="background:#28a745;color:white;padding:2px 8px;border-radius:3px;font-size:10px;font-weight:600;">✓ DEFAULT</span>';
        }
    }
    
    return $has_override ? 'Override' : 'Default';
}
add_shortcode( 'merii_product_currency_override', 'merii_rcm_currency_override_shortcode' );

/**
 * Complete Product Card with Enhanced Currency Support
 * Usage: [merii_product_card show="image,title,price,stock,currency_info"]
 */
function merii_rcm_enhanced_card_shortcode( $atts ) {
    $atts = shortcode_atts( [
        'show' => 'title,price,image',
        'image_size' => 'medium',
        'button_text' => 'View Product',
        'class' => 'merii-product-card',
    ], $atts );

    $post_id = get_the_ID();
    if ( ! $post_id ) return '';

    $post = get_post( $post_id );
    if ( ! $post || $post->post_type !== 'merii_product' ) return '';

    $show_items = array_map( 'trim', explode( ',', $atts['show'] ) );
    $output = '<div class="' . esc_attr( $atts['class'] ) . '">';

    foreach ( $show_items as $item ) {
        switch ( $item ) {
            case 'image':
                $image = do_shortcode( '[merii_product_image size="' . $atts['image_size'] . '"]' );
                if ( $image ) {
                    $output .= '<div class="product-image">' . $image . '</div>';
                }
                break;

            case 'title':
                $output .= '<h3 class="product-title">' . esc_html( $post->post_title ) . '</h3>';
                break;

            case 'price':
                $price_html = do_shortcode( '[merii_product_price format="comparison"]' );
                if ( $price_html ) {
                    $output .= '<div class="product-price">' . $price_html . '</div>';
                }
                break;

            case 'currency':
                $currency_info = do_shortcode( '[merii_product_currency_code]' );
                if ( $currency_info ) {
                    $output .= '<div class="product-currency"><small>Currency: ' . esc_html( $currency_info ) . '</small></div>';
                }
                break;

            case 'currency_info':
                $currency_code = do_shortcode( '[merii_product_currency_code]' );
                $currency_symbol = do_shortcode( '[merii_product_currency_symbol]' );
                $override_status = do_shortcode( '[merii_product_currency_override format="badge"]' );
                if ( $currency_code ) {
                    $output .= '<div class="product-currency-info">';
                    $output .= '<small>💰 ' . esc_html( $currency_code ) . ' (' . esc_html( $currency_symbol ) . ') ' . $override_status . '</small>';
                    $output .= '</div>';
                }
                break;

            case 'description':
                $excerpt = do_shortcode( '[merii_product_description words="15"]' );
                if ( $excerpt ) {
                    $output .= '<div class="product-description">' . esc_html( $excerpt ) . '</div>';
                }
                break;

            case 'stock':
                $stock_badge = do_shortcode( '[merii_product_stock format="badge"]' );
                if ( $stock_badge ) {
                    $output .= '<div class="product-stock">' . $stock_badge . '</div>';
                }
                break;

            case 'featured':
                $featured_badge = do_shortcode( '[merii_product_featured format="badge"]' );
                if ( $featured_badge ) {
                    $output .= '<div class="product-featured">' . $featured_badge . '</div>';
                }
                break;

            case 'business':
                $business_name = do_shortcode( '[merii_product_business]' );
                if ( $business_name ) {
                    $output .= '<div class="product-business"><small>🏢 ' . esc_html( $business_name ) . '</small></div>';
                }
                break;

            case 'classification':
                $classification_name = do_shortcode( '[merii_product_classifications]' );
                if ( $classification_name ) {
                    $output .= '<div class="product-classification"><small>🏷️ ' . esc_html( $classification_name ) . '</small></div>';
                }
                break;

            case 'button':
                $button = do_shortcode( '[merii_product_link text="' . $atts['button_text'] . '"]' );
                $output .= '<div class="product-button">' . $button . '</div>';
                break;
        }
    }

    $output .= '</div>';
    return $output;
}
remove_shortcode( 'merii_product_card' );
add_shortcode( 'merii_product_card', 'merii_rcm_enhanced_card_shortcode' );

/**
 * ===================================================================
 * ADMIN ENHANCEMENTS AND UTILITY FUNCTIONS
 * ===================================================================
 */

/**
 * Add custom CSS for better admin experience
 */
function merii_rcm_product_admin_styles() {
    $screen = get_current_screen();
    if ( $screen && $screen->post_type === 'merii_product' ) {
        ?>
        <style>
            .post-type-merii_product .wrap h1::before {
                content: "📦";
                margin-right: 10px;
            }
            
            /* Custom column styling */
            .fixed .column-product_image { width: 80px; }
            .fixed .column-price { width: 120px; }
            .fixed .column-currency { width: 100px; }
            .fixed .column-stock_status { width: 100px; }
            .fixed .column-linked_business { width: 150px; }
            .fixed .column-classification { width: 120px; }
            
            /* Featured image styling for product images */
            .post-type-merii_product #postimagediv .inside img {
                max-width: 200px;
                height: auto;
                border: 1px solid #ddd;
                border-radius: 4px;
                padding: 10px;
                background: #f9f9f9;
            }

            /* Currency column styling */
            .column-currency .wp-list-table td {
                text-align: center;
            }

            /* Enhanced currency override styling */
            .currency-override-notice {
                border-left-color: #ff6b35 !important;
                background: #fff8f5 !important;
            }

            .currency-default-notice {
                border-left-color: #28a745 !important;
                background: #f8fff8 !important;
            }
        </style>
        <?php
    }
}
add_action( 'admin_head', 'merii_rcm_product_admin_styles' );

/**
 * Enhanced admin notices showing currency override information
 */
function merii_rcm_enhanced_product_admin_notices() {
    $screen = get_current_screen();
    if ( $screen && $screen->post_type === 'merii_product' && $screen->base === 'edit' ) {
        // Count products with currency overrides
        global $wpdb;
        $override_count = $wpdb->get_var("
            SELECT COUNT(DISTINCT p.ID) 
            FROM {$wpdb->posts} p 
            INNER JOIN {$wpdb->postmeta} pm1 ON p.ID = pm1.post_id AND pm1.meta_key = '_merii_product_currency'
            INNER JOIN {$wpdb->postmeta} pm2 ON p.ID = pm2.post_id AND pm2.meta_key = '_merii_product_business_id'
            INNER JOIN {$wpdb->postmeta} pm3 ON pm2.meta_value = pm3.post_id AND pm3.meta_key = '_merii_rcm_currency'
            WHERE p.post_type = 'merii_product' 
            AND pm1.meta_value != pm3.meta_value
        ");
        
        $total_count = wp_count_posts( 'merii_product' )->publish;
        
        ?>
        <div class="notice notice-info is-dismissible">
            <p>
                <strong>🚀 Enhanced Currency System Active!</strong> 
                Products inherit business currency by default, but admins can override per product.
                <br><strong>📊 Status:</strong> 
                <?php echo absint( $total_count ); ?> total products | 
                <?php echo absint( $override_count ); ?> with currency overrides | 
                <?php echo absint( $total_count - $override_count ); ?> using business default
                <br><strong>💡 Visual Guide:</strong> 
                <span style="background:#28a745;color:white;padding:2px 6px;border-radius:3px;font-size:11px;">Green = Business Default</span> | 
                <span style="background:#ff6b35;color:white;padding:2px 6px;border-radius:3px;font-size:11px;">Orange = Override</span>
            </p>
        </div>
        <?php
    }
}
add_action( 'admin_notices', 'merii_rcm_enhanced_product_admin_notices' );

/**
 * Set default values for new products
 */
function merii_rcm_set_product_defaults( $post_id, $post, $update ) {
    if ( $post->post_type === 'merii_product' && ! $update ) {
        // Set default stock status
        update_post_meta( $post_id, '_merii_product_stock_status', 'in_stock' );
        
        // Set featured to false by default
        update_post_meta( $post_id, '_merii_product_featured', '0' );
    }
}
add_action( 'wp_insert_post', 'merii_rcm_set_product_defaults', 10, 3 );

/**
 * Add quick actions to products list
 */
function merii_rcm_product_row_actions( $actions, $post ) {
    if ( $post->post_type === 'merii_product' ) {
        // Add featured toggle
        $featured = get_post_meta( $post->ID, '_merii_product_featured', true );
        $toggle_text = $featured ? 'Remove Featured' : 'Mark Featured';
        $toggle_url = wp_nonce_url(
            admin_url( 'admin-post.php?action=merii_product_toggle_featured&post_id=' . $post->ID ),
            'toggle_featured_' . $post->ID
        );
        
        $actions['toggle_featured'] = sprintf(
            '<a href="%s">%s</a>',
            esc_url( $toggle_url ),
            esc_html( $toggle_text )
        );
        
        // Add currency override reset action
        if ( merii_rcm_product_has_currency_override( $post->ID ) ) {
            $reset_url = wp_nonce_url(
                admin_url( 'admin-post.php?action=merii_product_reset_currency&post_id=' . $post->ID ),
                'reset_currency_' . $post->ID
            );
            
            $actions['reset_currency'] = sprintf(
                '<a href="%s" style="color: #ff6b35;">Reset Currency</a>',
                esc_url( $reset_url )
            );
        }
        
        // Add duplicate product action
        $duplicate_url = wp_nonce_url(
            admin_url( 'admin-post.php?action=merii_product_duplicate&post_id=' . $post->ID ),
            'duplicate_product_' . $post->ID
        );
        
        $actions['duplicate'] = sprintf(
            '<a href="%s">Duplicate</a>',
            esc_url( $duplicate_url )
        );
    }
    
    return $actions;
}
add_filter( 'post_row_actions', 'merii_rcm_product_row_actions', 10, 2 );

/**
 * Handle toggle featured action
 */
function merii_rcm_handle_toggle_featured() {
    if ( ! isset( $_GET['post_id'] ) || ! wp_verify_nonce( $_GET['_wpnonce'], 'toggle_featured_' . $_GET['post_id'] ) ) {
        wp_die( 'Invalid request' );
    }
    
    $post_id = absint( $_GET['post_id'] );
    $featured = get_post_meta( $post_id, '_merii_product_featured', true );
    $new_featured = $featured ? '0' : '1';
    
    update_post_meta( $post_id, '_merii_product_featured', $new_featured );
    
    $redirect_url = add_query_arg([
        'post_type' => 'merii_product',
        'featured_updated' => 1
    ], admin_url( 'edit.php' ));
    
    wp_redirect( $redirect_url );
    exit;
}
add_action( 'admin_post_merii_product_toggle_featured', 'merii_rcm_handle_toggle_featured' );

/**
 * Handle currency reset action
 */
function merii_rcm_handle_reset_currency() {
    if ( ! isset( $_GET['post_id'] ) || ! wp_verify_nonce( $_GET['_wpnonce'], 'reset_currency_' . $_GET['post_id'] ) ) {
        wp_die( 'Invalid request' );
    }
    
    $post_id = absint( $_GET['post_id'] );
    
    // Get business currency and set it as product currency
    $business_id = get_post_meta( $post_id, '_merii_product_business_id', true );
    if ( $business_id ) {
        $business_currency = merii_rcm_get_business_currency( $business_id );
        update_post_meta( $post_id, '_merii_product_currency', $business_currency );
    }
    
  $redirect_url = add_query_arg([
        'post_type' => 'merii_product',
        'currency_reset' => 1
    ], admin_url( 'edit.php' ));
    
    wp_redirect( $redirect_url );
    exit;
}
add_action( 'admin_post_merii_product_reset_currency', 'merii_rcm_handle_reset_currency' );

/**
 * Handle duplicate product action
 */
function merii_rcm_handle_duplicate_product() {
    if ( ! isset( $_GET['post_id'] ) || ! wp_verify_nonce( $_GET['_wpnonce'], 'duplicate_product_' . $_GET['post_id'] ) ) {
        wp_die( 'Invalid request' );
    }
    
    $original_post_id = absint( $_GET['post_id'] );
    $original_post = get_post( $original_post_id );
    
    if ( ! $original_post || $original_post->post_type !== 'merii_product' ) {
        wp_die( 'Invalid product' );
    }
    
    // Create duplicate post
    $new_post_id = wp_insert_post([
        'post_title' => $original_post->post_title . ' (Copy)',
        'post_content' => $original_post->post_content,
        'post_type' => 'merii_product',
        'post_status' => 'draft'
    ]);
    
    if ( $new_post_id ) {
        // Copy all meta fields including currency
        $meta_fields = [
            '_merii_product_price',
            '_merii_product_sale_price', 
            '_merii_product_sku',
            '_merii_product_stock_status',
            '_merii_product_business_id',
            '_merii_product_classification_id',
            '_merii_product_featured',
            '_merii_product_currency'
        ];
        
        foreach ( $meta_fields as $meta_key ) {
            $meta_value = get_post_meta( $original_post_id, $meta_key, true );
            if ( $meta_value ) {
                update_post_meta( $new_post_id, $meta_key, $meta_value );
            }
        }
        
        // Copy featured image
        $thumbnail_id = get_post_thumbnail_id( $original_post_id );
        if ( $thumbnail_id ) {
            set_post_thumbnail( $new_post_id, $thumbnail_id );
        }
        
        wp_redirect( get_edit_post_link( $new_post_id, 'redirect' ) );
    } else {
        wp_redirect( admin_url( 'edit.php?post_type=merii_product&duplicate_error=1' ) );
    }
    exit;
}
add_action( 'admin_post_merii_product_duplicate', 'merii_rcm_handle_duplicate_product' );

/**
 * Show admin notices for actions
 */
function merii_rcm_product_action_notices() {
    if ( isset( $_GET['featured_updated'] ) && $_GET['featured_updated'] === '1' ) {
        ?>
        <div class="notice notice-success is-dismissible">
            <p>Product featured status updated successfully!</p>
        </div>
        <?php
    }
    
    if ( isset( $_GET['currency_reset'] ) && $_GET['currency_reset'] === '1' ) {
        ?>
        <div class="notice notice-success is-dismissible">
            <p>Product currency reset to business default successfully!</p>
        </div>
        <?php
    }
    
    if ( isset( $_GET['duplicate_error'] ) && $_GET['duplicate_error'] === '1' ) {
        ?>
        <div class="notice notice-error is-dismissible">
            <p>Error duplicating product. Please try again.</p>
        </div>
        <?php
    }
}
add_action( 'admin_notices', 'merii_rcm_product_action_notices' );

/**
 * ===================================================================
 * HELPER FUNCTIONS
 * ===================================================================
 */

/**
 * Helper function to check if product has currency override
 */
function merii_rcm_product_has_currency_override( $product_id ) {
    $product_currency = get_post_meta( $product_id, '_merii_product_currency', true );
    $business_id = get_post_meta( $product_id, '_merii_product_business_id', true );
    
    if ( ! $business_id || ! $product_currency ) {
        return false;
    }
    
    $business_currency = merii_rcm_get_business_currency( $business_id );
    
    return ( $product_currency !== $business_currency );
}

/**
 * Helper function to get all products
 */
function merii_rcm_get_all_products() {
    return get_posts([
        'post_type' => 'merii_product',
        'posts_per_page' => -1,
        'orderby' => 'title',
        'order' => 'ASC'
    ]);
}

/**
 * Helper function to get products by business
 */
function merii_rcm_get_products_by_business( $business_id ) {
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
 * Helper function to get products by classification
 */
function merii_rcm_get_products_by_classification( $classification_id ) {
    return get_posts([
        'post_type' => 'merii_product',
        'meta_query' => [
            [
                'key' => '_merii_product_classification_id',
                'value' => $classification_id,
                'compare' => '='
            ]
        ],
        'posts_per_page' => -1,
        'orderby' => 'title',
        'order' => 'ASC'
    ]);
}

/**
 * Helper function to get featured products
 */
function merii_rcm_get_featured_products( $limit = -1 ) {
    return get_posts([
        'post_type' => 'merii_product',
        'meta_query' => [
            [
                'key' => '_merii_product_featured',
                'value' => '1',
                'compare' => '='
            ]
        ],
        'posts_per_page' => $limit,
        'orderby' => 'title',
        'order' => 'ASC'
    ]);
}

/**
 * Helper function to get products by currency
 */
function merii_rcm_get_products_by_currency( $currency_code ) {
    return get_posts([
        'post_type' => 'merii_product',
        'meta_query' => [
            [
                'key' => '_merii_product_currency',
                'value' => $currency_code,
                'compare' => '='
            ]
        ],
        'posts_per_page' => -1,
        'orderby' => 'title',
        'order' => 'ASC'
    ]);
}

/**
 * Helper function to get products with currency overrides
 */
function merii_rcm_get_products_with_currency_overrides() {
    global $wpdb;
    
    $product_ids = $wpdb->get_col("
        SELECT DISTINCT p.ID 
        FROM {$wpdb->posts} p 
        INNER JOIN {$wpdb->postmeta} pm1 ON p.ID = pm1.post_id AND pm1.meta_key = '_merii_product_currency'
        INNER JOIN {$wpdb->postmeta} pm2 ON p.ID = pm2.post_id AND pm2.meta_key = '_merii_product_business_id'
        INNER JOIN {$wpdb->postmeta} pm3 ON pm2.meta_value = pm3.post_id AND pm3.meta_key = '_merii_rcm_currency'
        WHERE p.post_type = 'merii_product' 
        AND pm1.meta_value != pm3.meta_value
    ");
    
    if ( empty( $product_ids ) ) {
        return [];
    }
    
    return get_posts([
        'post_type' => 'merii_product',
        'post__in' => $product_ids,
        'posts_per_page' => -1,
        'orderby' => 'title',
        'order' => 'ASC'
    ]);
}

/**
 * Helper function to get currency statistics
 */
function merii_rcm_get_currency_statistics() {
    global $wpdb;
    
    $stats = [];
    
    // Total products
    $stats['total_products'] = wp_count_posts( 'merii_product' )->publish;
    
    // Products with currency overrides
    $stats['override_count'] = $wpdb->get_var("
        SELECT COUNT(DISTINCT p.ID) 
        FROM {$wpdb->posts} p 
        INNER JOIN {$wpdb->postmeta} pm1 ON p.ID = pm1.post_id AND pm1.meta_key = '_merii_product_currency'
        INNER JOIN {$wpdb->postmeta} pm2 ON p.ID = pm2.post_id AND pm2.meta_key = '_merii_product_business_id'
        INNER JOIN {$wpdb->postmeta} pm3 ON pm2.meta_value = pm3.post_id AND pm3.meta_key = '_merii_rcm_currency'
        WHERE p.post_type = 'merii_product' 
        AND pm1.meta_value != pm3.meta_value
    ");
    
    // Products using business default
    $stats['default_count'] = $stats['total_products'] - $stats['override_count'];
    
    // Currency breakdown
    $currency_breakdown = $wpdb->get_results("
        SELECT meta_value as currency, COUNT(*) as count 
        FROM {$wpdb->postmeta} 
        WHERE meta_key = '_merii_product_currency' 
        AND meta_value != ''
        GROUP BY meta_value 
        ORDER BY count DESC
    ");
    
    $stats['currency_breakdown'] = [];
    foreach ( $currency_breakdown as $row ) {
        $stats['currency_breakdown'][$row->currency] = $row->count;
    }
    
    return $stats;
}

/**
 * ===================================================================
 * DASHBOARD WIDGET FOR CURRENCY OVERVIEW
 * ===================================================================
 */

/**
 * Add dashboard widget for product currency overview
 */
function merii_rcm_product_dashboard_widget() {
    wp_add_dashboard_widget(
        'merii_rcm_product_currency_overview',
        '📦 Merii Products - Currency Overview',
        'merii_rcm_product_dashboard_widget_content'
    );
}
add_action( 'wp_dashboard_setup', 'merii_rcm_product_dashboard_widget' );

/**
 * Dashboard widget content
 */
function merii_rcm_product_dashboard_widget_content() {
    $stats = merii_rcm_get_currency_statistics();
    ?>
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(120px, 1fr)); gap: 15px; margin-bottom: 15px;">
        <div style="text-align: center; padding: 10px; background: #f0f6fc; border-radius: 4px;">
            <div style="font-size: 24px; font-weight: bold; color: #0073aa;"><?php echo $stats['total_products']; ?></div>
            <div style="font-size: 12px; color: #666;">Total Products</div>
        </div>
        <div style="text-align: center; padding: 10px; background: #fff3cd; border-radius: 4px;">
            <div style="font-size: 24px; font-weight: bold; color: #ff6b35;"><?php echo $stats['override_count']; ?></div>
            <div style="font-size: 12px; color: #666;">Currency Overrides</div>
        </div>
        <div style="text-align: center; padding: 10px; background: #d1edcc; border-radius: 4px;">
            <div style="font-size: 24px; font-weight: bold; color: #28a745;"><?php echo $stats['default_count']; ?></div>
            <div style="font-size: 12px; color: #666;">Business Default</div>
        </div>
    </div>
    
    <?php if ( ! empty( $stats['currency_breakdown'] ) ) : ?>
        <div style="margin-bottom: 15px;">
            <strong>Currency Distribution:</strong>
            <ul style="margin: 5px 0 0 0; padding-left: 20px;">
                <?php foreach ( $stats['currency_breakdown'] as $currency => $count ) : ?>
                    <li><?php echo esc_html( $currency ); ?>: <?php echo $count; ?> products</li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
    
    <div style="text-align: center;">
        <a href="<?php echo admin_url( 'edit.php?post_type=merii_product' ); ?>" class="button button-primary">
            Manage Products
        </a>
        <a href="<?php echo admin_url( 'post-new.php?post_type=merii_product' ); ?>" class="button">
            Add New Product
        </a>
    </div>
    
    <?php if ( $stats['override_count'] > 0 ) : ?>
        <div style="margin-top: 15px; padding: 10px; background: #fff3cd; border-radius: 4px; font-size: 12px;">
            <strong>💡 Tip:</strong> You have <?php echo $stats['override_count']; ?> products with currency overrides. 
            <a href="<?php echo admin_url( 'edit.php?post_type=merii_product&currency_override_filter=override' ); ?>">View them here</a>.
        </div>
    <?php endif; ?>
    <?php
}

/**
 * ===================================================================
 * AJAX ENDPOINTS FOR FRONTEND INTEGRATION
 * ===================================================================
 */

/**
 * AJAX endpoint to get product currency info
 */
function merii_rcm_ajax_get_product_currency_info() {
    if ( ! wp_verify_nonce( $_POST['nonce'], 'merii_product_currency_nonce' ) ) {
        wp_send_json_error( 'Security check failed' );
    }
    
    $product_id = absint( $_POST['product_id'] );
    
    if ( ! $product_id ) {
        wp_send_json_error( 'Invalid product ID' );
    }
    
    $currency_code = merii_rcm_get_product_currency( $product_id );
    $currency_symbol = merii_rcm_get_currency_symbol( $currency_code );
    $has_override = merii_rcm_product_has_currency_override( $product_id );
    
    $business_id = get_post_meta( $product_id, '_merii_product_business_id', true );
    $business_currency = $business_id ? merii_rcm_get_business_currency( $business_id ) : '';
    
    wp_send_json_success([
        'currency_code' => $currency_code,
        'currency_symbol' => $currency_symbol,
        'has_override' => $has_override,
        'business_currency' => $business_currency
    ]);
}
add_action( 'wp_ajax_merii_get_product_currency_info', 'merii_rcm_ajax_get_product_currency_info' );
add_action( 'wp_ajax_nopriv_merii_get_product_currency_info', 'merii_rcm_ajax_get_product_currency_info' );

/**
 * ===================================================================
 * EXPORT/IMPORT FUNCTIONALITY
 * ===================================================================
 */

/**
 * Export products with currency information to CSV
 */
function merii_rcm_export_products_csv() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( 'Insufficient permissions' );
    }
    
    $products = get_posts([
        'post_type' => 'merii_product',
        'posts_per_page' => -1,
        'post_status' => 'any'
    ]);
    
    header( 'Content-Type: text/csv' );
    header( 'Content-Disposition: attachment; filename="merii-products-export-' . date( 'Y-m-d' ) . '.csv"' );
    
    $output = fopen( 'php://output', 'w' );
    
    // CSV Headers
    fputcsv( $output, [
        'ID',
        'Title',
        'Description',
        'Regular Price',
        'Sale Price',
        'Currency',
        'Currency Symbol',
        'Has Currency Override',
        'SKU',
        'Stock Status',
        'Featured',
        'Business ID',
        'Business Name',
        'Classification ID',
        'Classification Name',
        'Featured Image URL'
    ]);
    
    foreach ( $products as $product ) {
        $business_id = get_post_meta( $product->ID, '_merii_product_business_id', true );
        $classification_id = get_post_meta( $product->ID, '_merii_product_classification_id', true );
        $currency_code = merii_rcm_get_product_currency( $product->ID );
        
        $business_name = $business_id ? get_the_title( $business_id ) : '';
        $classification_name = $classification_id ? get_the_title( $classification_id ) : '';
        
        fputcsv( $output, [
            $product->ID,
            $product->post_title,
            wp_strip_all_tags( $product->post_content ),
            get_post_meta( $product->ID, '_merii_product_price', true ),
            get_post_meta( $product->ID, '_merii_product_sale_price', true ),
            $currency_code,
            merii_rcm_get_currency_symbol( $currency_code ),
            merii_rcm_product_has_currency_override( $product->ID ) ? 'Yes' : 'No',
            get_post_meta( $product->ID, '_merii_product_sku', true ),
            get_post_meta( $product->ID, '_merii_product_stock_status', true ),
            get_post_meta( $product->ID, '_merii_product_featured', true ) ? 'Yes' : 'No',
            $business_id,
            $business_name,
            $classification_id,
            $classification_name,
            get_the_post_thumbnail_url( $product->ID, 'full' )
        ]);
    }
    
    fclose( $output );
    exit;
}
add_action( 'admin_post_merii_export_products', 'merii_rcm_export_products_csv' );

/**
 * Add export link to admin menu
 */
function merii_rcm_add_product_export_link() {
    $hook = add_submenu_page(
        'edit.php?post_type=merii_product',
        'Export Products',
        'Export Products',
        'manage_options',
        'admin-post.php?action=merii_export_products',
        ''
    );
}
add_action( 'admin_menu', 'merii_rcm_add_product_export_link' );




function merii_rcm_handle_product_image_upload() {
    if (!isset($_FILES['product_image']) || $_FILES['product_image']['error'] !== UPLOAD_ERR_OK) {
        return array('success' => false, 'message' => 'No file uploaded or upload error.');
    }

    if (!function_exists('wp_handle_upload')) {
        require_once(ABSPATH . 'wp-admin/includes/file.php');
    }

    $uploadedfile = $_FILES['product_image'];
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

            return array(
                'success' => true,
                'attachment_id' => $attachment_id,
                'image_url' => wp_get_attachment_image_url($attachment_id, 'medium')
            );
        }
    }

    return array('success' => false, 'message' => 'Failed to upload image. Please try again.');
}
/**
 * ===================================================================
 * 🎉 MERII RCM PRODUCTS v2.1 - ENHANCED WITH CURRENCY OVERRIDE SYSTEM! 
 * ===================================================================
 * 
 * 🆕 NEW FEATURES IN v2.1:
 * 
 * 💰 FLEXIBLE CURRENCY SYSTEM:
 * - Products inherit business currency by DEFAULT
 * - Admins can OVERRIDE currency per individual product
 * - Visual indicators show when currency is overridden
 * - All shortcodes automatically use correct currency
 * 
 * 🎯 ENHANCED ADMIN INTERFACE:
 * - Currency dropdown in product editor
 * - Real-time currency notices and preview
 * - Color-coded currency column (Green = business, Orange = override)
 * - Enhanced filtering by currency override status
 * - Quick actions: Reset currency, Toggle featured, Duplicate
 * 
 * 📊 ENHANCED SHORTCODES (all support overrides):
 * 
 * 💱 CURRENCY SHORTCODES:
 * - [merii_product_currency_code] - Shows actual product currency
 * - [merii_product_currency_symbol] - Shows product currency symbol
 * - [merii_product_currency_override] - Shows override status
 * - [merii_product_currency_override format="badge"] - Visual badge
 * 
 * 💰 PRICE SHORTCODES (Auto-formatted with currency):
 * - [merii_product_price] - Auto-formatted with product currency symbol
 * - [merii_product_regular_price] - Regular price with currency
 * - [merii_product_sale_price] - Sale price with currency  
 * - [merii_product_final_price] - Final price (sale or regular)
 * - [merii_product_discount] - Discount percentage
 * 
 * 🏷️ PRODUCT INFO SHORTCODES:
 * - [merii_product_sku] - Product SKU/code
 * - [merii_product_stock] - Stock status (text or badge format)
 * - [merii_product_featured] - Featured status (text or badge format)
 * - [merii_product_business] - Business name
 * - [merii_product_business_id] - Business ID
 * - [merii_product_classifications] - Classification name
 * - [merii_product_classification_id] - Classification ID
 * 
 * 🖼️ MEDIA & CONTENT SHORTCODES:
 * - [merii_product_image] - Product image with optional link
 * - [merii_product_description] - Product description/excerpt
 * - [merii_product_link] - Product permalink
 * 
 * 🎨 ENHANCED CARD SHORTCODE:
 * - [merii_product_card show="image,title,price,currency_info"] - Complete card with currency info
 * 
 * 🔧 ADMIN ENHANCEMENTS:
 * - Currency override filter in products list
 * - Enhanced admin notices with statistics
 * - Dashboard widget with currency overview
 * - Export functionality with currency data
 * - Real-time currency preview in editor
 * 
 * 📋 HELPER FUNCTIONS:
 * - merii_rcm_get_product_currency($product_id) - Smart currency detection
 * - merii_rcm_product_has_currency_override($product_id) - Check override status
 * - merii_rcm_get_products_with_currency_overrides() - Get override products
 * - merii_rcm_get_currency_statistics() - Currency usage stats
 * 
 * 🚀 PERFECT FOR:
 * - International chains with local and foreign products
 * - Marketplaces with multi-currency needs
 * - Businesses offering imported goods in different currencies
 * - Complex pricing scenarios requiring flexibility
 * - Multi-location businesses with different base currencies
 * 
 * ===================================================================
 * 
 * 🎯 DATABASE FIELDS:
 * - _merii_product_price (Regular price)
 * - _merii_product_sale_price (Sale price)
 * - _merii_product_sku (Product code)
 * - _merii_product_stock_status (Stock status)
 * - _merii_product_business_id (Linked business)
 * - _merii_product_classification_id (Linked classification)
 * - _merii_product_featured (Featured status)
 * - _merii_product_currency (Currency code - AUTO-INHERITED OR OVERRIDE)
 * 
 * 🎨 USAGE EXAMPLES:
 * 
 * Business Default (McDonald's Tunisia - TND):
 * - Product: Big Mac → Currency: TND (inherited from business)
 * - [merii_product_price] → "15.50 TND"
 * - [merii_product_currency_override format="badge"] → "✓ DEFAULT"
 * 
 * Admin Override (Same business, special USD product):
 * - Product: Special International Meal → Currency: USD (admin override)
 * - [merii_product_price] → "$12.99"
 * - [merii_product_currency_override format="badge"] → "⚠️ OVERRIDE"
 * 
 * Enhanced Card with Currency Info:
 * - [merii_product_card show="image,title,price,currency_info,stock"]
 * - Shows: Image, Title, Price, Currency badge, Stock status
 * 
 * ===================================================================
 * 
 * Your Enhanced Merii RCM Products system now has COMPLETE currency 
 * flexibility while maintaining simplicity for users who don't need it!
 * 
 * ===================================================================
 */

// End of Enhanced Products System v2.1 with Complete Currency Override Support