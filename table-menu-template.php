<?php
/**
 * Template Name: Table Menu Page - AJAX Submission
 *
 * This template handles the customer-facing menu page accessed via QR codes.
 * It now uses a secure AJAX method to submit orders, resolving previous save issues.
 *
 * @version 2.2.0 - Enhanced success page with items and date/time.
 */

// Global variables for the current business and table
$business_id = isset($_GET['business']) ? absint($_GET['business']) : 0;
$table_number = isset($_GET['table']) ? absint($_GET['table']) : 0;

// Validate business and table before proceeding
if (!$business_id || !$table_number) {
    ?>
    <!DOCTYPE html>
    <html <?php language_attributes(); ?>>
    <head>
        <meta charset="<?php bloginfo('charset'); ?>">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Invalid QR Code</title>
        <style>
            body { font-family: -apple-system, BlinkMacSystemFont, sans-serif; text-align: center; padding: 50px 20px; background: #f8f9fa; }
            .error-container { max-width: 400px; margin: 0 auto; background: white; padding: 40px 20px; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
            .error-icon { font-size: 48px; margin-bottom: 20px; }
            h1 { color: #d63638; margin-bottom: 15px; }
            p { color: #666; margin-bottom: 20px; }
            .home-link { display: inline-block; padding: 12px 24px; background: #0073aa; color: white; text-decoration: none; border-radius: 6px; }
        </style>
    </head>
    <body>
        <div class="error-container">
            <div class="error-icon">❌</div>
            <h1>Invalid QR Code</h1>
            <p>This QR code appears to be invalid or incomplete. Please scan a valid table QR code.</p>
            <a href="<?php echo home_url(); ?>" class="home-link">Go to Homepage</a>
        </div>
    </body>
    </html>
    <?php
    exit;
}

$business = get_post($business_id);
if (!$business || $business->post_type !== 'merii_rcm_restaurant') {
    wp_redirect(home_url());
    exit;
}

// Get table information
$table_name = 'Table ' . $table_number;
$table_post = null;

if ($business_id && $table_number) {
    $tables = get_posts([
        'post_type' => 'merii_table',
        'meta_query' => [
            ['key' => '_merii_table_business_id', 'value' => $business_id],
            ['key' => '_merii_table_number', 'value' => $table_number]
        ],
        'posts_per_page' => 1
    ]);
    
    if (!empty($tables)) {
        $table_post = $tables[0];
        $custom_table_name = get_post_meta($table_post->ID, '_merii_table_name', true);
        
        if (!empty($custom_table_name)) {
            $table_name = $custom_table_name;
        }
    }
}

$business_logo = get_the_post_thumbnail_url($business_id, 'medium');
$business_name = $business->post_title;
$business_currency = get_post_meta($business_id, '_merii_rcm_currency', true) ?: 'TND';

// Currency helper functions
if (!function_exists('merii_rcm_get_currency_symbol')) {
    function merii_rcm_get_currency_symbol($currency_code) {
        $symbols = [
            'TND' => 'TND', 'USD' => '$', 'EUR' => '€', 'GBP' => '£', 'JPY' => '¥',
            'AUD' => 'A$', 'CAD' => 'C$', 'CHF' => 'CHF', 'CNY' => '¥', 'SEK' => 'kr',
            'NZD' => 'NZ$', 'MXN' => '$', 'SGD' => 'S$', 'HKD' => 'HK$', 'NOK' => 'kr',
            'KRW' => '₩', 'TRY' => '₺', 'RUB' => '₽', 'INR' => '₹', 'BRL' => 'R$'
        ];
        return $symbols[$currency_code] ?? $currency_code;
    }
}

if (!function_exists('merii_rcm_get_product_currency')) {
    function merii_rcm_get_product_currency($product_id) {
        $product_currency = get_post_meta($product_id, '_merii_product_currency', true);
        if (!empty($product_currency)) {
            return $product_currency;
        }
        
        $business_id = get_post_meta($product_id, '_merii_product_business_id', true);
        if ($business_id) {
            $business_currency = get_post_meta($business_id, '_merii_rcm_currency', true);
            return $business_currency ?: 'TND';
        }
        
        return 'TND';
    }
}

$currency_symbol = merii_rcm_get_currency_symbol($business_currency);

if (!$business_logo) {
    $business_logo = 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTAwIiBoZWlnaHQ9IjEwMCIgdmlld0JveD0iMCAwIDEwMCAxMDAiIGZpbGw9Im5vbmUiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+CjxyZWN0IHdpZHRoPSIxMDAiIGhlaWdodD0iMTAwIiBmaWxsPSIjZmZhNTAwIi8+Cjx0ZXh0IHg9IjUwIiB5PSI1NSIgZm9udC1mYW1pbHk9IkFyaWFsLCBzYW5zLXNlcmlmIiBmb250LXNpemU9IjE0IiBmaWxsPSJ3aGl0ZSIgdGV4dC1hbmNob3I9Im1pZGRsZSI+TG9nbzwvdGV4dD4KPHN2Zz4=';
}

// Get products for this business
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

// Get classifications for this business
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

?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
    <title><?php echo esc_html($business_name); ?> - <?php echo esc_html($table_name); ?></title>
    
    <meta name="description" content="Digital menu for <?php echo esc_attr($business_name); ?> - <?php echo esc_attr($table_name); ?>">
    <meta name="robots" content="noindex, nofollow">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="theme-color" content="#ffa500">
    
    <script>
        // Pass PHP variables to JavaScript for the AJAX request
        const meriiOrderData = {
            ajaxUrl: '<?php echo admin_url('admin-ajax.php'); ?>',
            nonce: '<?php echo wp_create_nonce('merii_order_nonce_ajax'); ?>',
            businessId: <?php echo $business_id; ?>,
            tableNumber: <?php echo $table_number; ?>
        };
    </script>
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Poppins', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;

            /* background: linear-gradient(135deg, #ffa500 0%, #ff8c00 100%); */
            color: #333;
            padding-bottom: 80px;
            min-height: 100vh;
        }
        
        .header {
            background: linear-gradient(135deg, #ffa500 0%, #ff8c00 100%);
            padding: 20px 15px;
            text-align: center;
            color: white;
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
                border-bottom-left-radius: 14px;
    border-bottom-right-radius: 14px;
        }
        
        .header-content {
            display: flex;
            align-items: center;
            justify-content: space-between;
            max-width: 600px;
            margin: 0 auto;
        }
        
        .business-logo {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid rgba(255,255,255,0.3);
        }
        
        .business-info h1 {
            color: black;
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 2px;
        }
        
        .table-badge {
            background: rgba(0, 0, 0, 0.49);
            padding: 6px 12px;
            border-radius: 15px;
            font-size: 14px;
            font-weight: 600;
        }
        
        .main-content {
            background: white;
            border-radius: 20px 20px 0 0;
            margin-top: 5px;
            min-height: calc(100vh - 120px);
            position: relative;
            z-index: 10;
        }
        
        .search-container {
            padding: 10px 15px 10px;
            position: sticky;
            top: 87px;
            background: #fff4e3ff;
            z-index: 90;
            /* border-bottom: 1px solid #f0f0f0; */
        }
        
        .search-box {
            position: relative;
            max-width: 600px;
            margin: 0 auto;
        }
        
        .search-input {
            width: 100%;
            padding: 12px 40px 12px 40px;
            border: 1px solid #e0e0e0;
            border-radius: 25px;
            font-size: 16px;
            background: #f8f9fa;
            outline: none;
            transition: all 0.3s ease;
        }
        
        .search-input:focus {
            border-color: #ffa500;
            background: white;
            box-shadow: 0 0 0 3px rgba(255,165,0,0.1);
        }
        
        .search-icon {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #666;
            font-size: 18px;
        }
        
        .clear-search {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #999;
            cursor: pointer;
            font-size: 18px;
            display: none;
        }
        
        .classifications-container {
            padding: 15px;
            background: #fff4e3ff;
            position: sticky;
            top: 150px;
            z-index: 80;
            border-bottom: 1px solid #fff4e3ff;
        }
        
        .classifications-scroll {
            display: flex;
            gap: 10px;
            overflow-x: auto;
            padding: 5px 0;
            scrollbar-width: none;
            -ms-overflow-style: none;
        }
        
        .classifications-scroll::-webkit-scrollbar {
            display: none;
        }
        
        .classification-btn {
            background: #f8f9fa;
            border: 1px solid #e0e0e0;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 500;
            color: #666;
            cursor: pointer;
            white-space: nowrap;
            transition: all 0.3s ease;
            min-width: fit-content;
        }
        
        .classification-btn.active {
            background: #ffa500;
            color: black;
            border-color: #ffa500;
        }
        
        .classification-btn:hover {
            background: #ffa500;
            color: white;
            border-color: #ffa500;
        }
        
        .products-container {
            padding: 20px 15px;
            max-width: 600px;
            margin: 0 auto;
        }
        
        .products-grid {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }
        
        .product-card {
            background: #fffbf8ff;
            border-radius: 12px;
            padding: 15px;
           
            transition: all 0.3s ease;
            cursor: pointer;
             border: 1px solid orange;
        }
        
        .product-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 16px rgba(0,0,0,0.15);
        }
        
        .product-content {
            display: flex;
            gap: 15px;
            align-items: center;
        }
        
        .product-image {
            width: 80px;
            height: 80px;
            border-radius: 8px;
            object-fit: cover;
            background: #f0f0f0;
            flex-shrink: 0;
        }
        
        .product-image.no-image {
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: #999;
        }
        
        .product-info {
            flex: 1;
            min-width: 0;
        }
        
        .product-title {
            font-size: 16px;
            font-weight: 600;
            color: #333;
            margin-bottom: 5px;
            line-height: 1.3;
        }
        
        .product-description {
            color: #666;
            font-size: 14px;
            line-height: 1.4;
            margin-bottom: 8px;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .product-price {
            font-size: 18px;
            font-weight: 700;
            color: #000000ff;
            margin-bottom: 10px;
        }
        
        .product-price .original-price {
            text-decoration: line-through;
            color: red;
            font-size: 14px;
            margin-right: 8px;
        }
        
        .product-actions {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-top: 10px;
        }
        
        .quantity-controller {
            display: flex;
            align-items: center;
            gap: 12px;
            background: #f8f9fa;
            border-radius: 20px;
            padding: 4px;
        }
        
        .qty-btn {
            width: 30px;
            height: 30px;
            border: none;
            background: #ffa500;
            color: white;
            border-radius: 50%;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
        }
        
        .qty-btn:hover {
            background: #ff8c00;
            transform: scale(1.1);
        }
        
        .qty-btn:disabled {
            background: #ccc;
            cursor: not-allowed;
            transform: none;
        }
        
        .quantity-input {
            width: 40px;
            text-align: center;
            border: none;
            background: transparent;
            font-size: 16px;
            font-weight: 600;
            color: #333;
        }
        
        .add-to-cart-btn {
            background: #000000ff;
            color: white;
           
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        
        .add-to-cart-btn:hover {
            background: #ff8c00;
            transform: translateY(-1px);
        }
        
.cart-button-container {
    position: fixed;
    bottom: 0;
    left: 0;
    right: 0;
    background: white;
    padding: 15px;
   
    z-index: 1000;

    border-bottom-left-radius: 25px;
    border-bottom-right-radius: 25px;
}

        
        .cart-button {
            width: 100%;
            max-width: 600px;
            margin: 0 auto;
            background: black;
            color: white;
            border: none;
            padding: 15px;
            border-radius: 25px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: space-between;
            transition: all 0.3s ease;
            position: relative;
        }
        
        .cart-button:hover {
            background: #555;
            transform: translateY(-2px);
        }
        
        .cart-items-count {
            background: #ffa500;
            color: white;
            border-radius: 50%;
            width: 24px;
            height: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight:700;
            position: absolute;
            left: 20px;
        }
        
        .cart-total {
            font-weight: 700;
        }
        
        .product-modal {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            z-index: 2000;
            display: none;
            align-items: flex-end;
        }
        
        .product-modal.show {
            display: flex;
        }
        
        .modal-content {
            background: white;
            width: 100%;
            max-height: 90vh;
            border-radius: 20px 20px 0 0;
            overflow-y: auto;
            animation: slideUp 0.3s ease;
        }
        
        @keyframes slideUp {
            from { transform: translateY(100%); }
            to { transform: translateY(0); }
        }
        
        .modal-header {
            position: sticky;
            top: 0;
            background: white;
            padding: 15px;
            border-bottom: 1px solid #f0f0f0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            z-index: 10;
        }
        
        .close-modal {
            background: none;
            border: none;
            font-size: 24px;
            cursor: pointer;
            color: #666;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .close-modal:hover {
            background: #f0f0f0;
        }
        
       .modal-product-image {
            width: 100%;
            height: 250px;
            object-fit: cover;
            background: #f0f0f0;
        }
        
        .modal-product-info {
            padding: 20px;
        }
        
        .modal-product-title {
            font-size: 24px;
            font-weight: 700;
            color: #333;
            margin-bottom: 10px;
        }
        
        .modal-product-price {
            font-size: 22px;
            font-weight: 700;
            color: #ffa500;
            margin-bottom: 15px;
        }
        
        .modal-product-description {
            color: #666;
            font-size: 16px;
            line-height: 1.6;
            margin-bottom: 20px;
        }
        
        .modal-quantity-section {
            margin: 20px 0;
            text-align: center;
        }
        
        .modal-quantity-controller {
            display: inline-flex;
            align-items: center;
            gap: 20px;
            background: #f8f9fa;
            border-radius: 25px;
            padding: 8px 20px;
        }
        
        .modal-qty-btn {
            width: 40px;
            height: 40px;
            border: none;
            background: #ffa500;
            color: white;
            border-radius: 50%;
            font-size: 20px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        
        .modal-qty-input {
            width: 60px;
            text-align: center;
            border: none;
            background: transparent;
            font-size: 20px;
            font-weight: 600;
            color: #333;
        }
        
        .modal-add-to-cart {
            width: 100%;
            background: #ffa500;
            color: white;
            border: none;
            padding: 15px;
            border-radius: 25px;
            font-size: 18px;
            font-weight: 600;
            cursor: pointer;
            margin-bottom: 10px;
            transition: all 0.3s ease;
        }
        
        .modal-add-to-cart:hover {
            background: #ff8c00;
        }
        
        .cart-modal {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            z-index: 3000;
            display: none;
        }
        
        .cart-modal.show {
            display: block;
        }
        
        .cart-modal-content {
            background: white;
            width: 100%;
            height: 100%;
            overflow-y: auto;
            position: relative;
        }
        
        .cart-header {
            background: #ffa500;
            color: white;
            padding: 20px 15px;
            position: sticky;
            top: 0;
            z-index: 10;

    border-bottom-left-radius: 14px;
    border-bottom-right-radius: 14px;


        }
        
        .cart-header-content {
            display: flex;
            align-items: center;
            justify-content: space-between;
            max-width: 600px;
            margin: 0 auto;
        }
        
        .cart-title {
            font-size: 20px;
            font-weight: 700;
            color: black;
        }
        
        .add-more-btn {
            background: rgba(255,255,255,0.2);
            color: black;
            border: 1px solid rgba(255,255,255,0.3);
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 14px;
            cursor: pointer;
        }
        
        .cart-items-container {
            padding: 20px 15px;
            max-width: 600px;
            margin: 0 auto;
            min-height: 60vh;
        }
        
        .cart-item {
            display: flex;
            gap: 15px;
            background: white;
            border-radius: 12px;
            padding: 15px;
            margin-bottom: 15px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        
        .cart-item-image {
            width: 60px;
            height: 60px;
            border-radius: 8px;
            object-fit: cover;
            background: #f0f0f0;
            flex-shrink: 0;
        }
        
        .cart-item-info {
            flex: 1;
            min-width: 0;
        }
        
        .cart-item-title {
            font-size: 16px;
            font-weight: 600;
            color: #333;
            margin-bottom: 5px;
        }
        
        .cart-item-price {
            font-size: 14px;
            color: #ffa500;
            font-weight: 600;
        }
        
        .cart-item-actions {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 8px;
        }
        
        .note-section {
            margin: 20px 0;
        }
        
        .note-label {
            font-size: 16px;
            font-weight: 600;
            color: #333;
            margin-bottom: 10px;
            padding-bottom: 20px;
        }
        
        .note-textarea {
            width: 100%;
            min-height: 100px;
            padding: 15px;
            border: 1px solid #e0e0e0;
            border-radius: 12px;
            font-size: 16px;
            resize: vertical;
            outline: none;
            background: #f8f9fa;
            margin-top: 10px !important;
        }
        
        .note-textarea:focus {
            border-color: #ffa500;
            background: white;
        }
        
        .cart-total-section {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 12px;
            margin: 20px 0;
            text-align: center;
        }
        
        .cart-total-label {
            font-size: 16px;
            color: #666;
            margin-bottom: 5px;
        }
        
        .cart-total-amount {
            font-size: 24px;
            font-weight: 700;
            color: black;
        }
        
        .confirm-order-btn {
            width: 100%;
            background: black;
            color: white;
            border: none;
            padding: 15px;
            border-radius: 25px;
            font-size: 18px;
            font-weight: 600;
            cursor: pointer;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            transition: all 0.3s ease;
        }
        
        .confirm-order-btn:hover {
            background: #555;
        }
        
        .loading {
            opacity: 0.6;
            pointer-events: none;
        }
        
        .spinner {
            display: inline-block;
            width: 16px;
            height: 16px;
            border: 2px solid #ffffff;
            border-radius: 50%;
            border-top-color: transparent;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        .no-products {
            text-align: center;
            padding: 60px 20px;
            color: #666;
        }
        
        .no-products-icon {
            font-size: 64px;
            margin-bottom: 20px;
            opacity: 0.7;
        }
        
        .hidden {
            display: none !important;
        }
        
        .empty-cart {
            text-align: center;
            padding: 60px 20px;
            color: #666;
        }
        
        .empty-cart-icon {
            font-size: 64px;
            margin-bottom: 20px;
            opacity: 0.7;
        }
        .mouhebcart{
            padding-left: 40px;
        }
        .error-message {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
            border-radius: 4px;
            padding: 15px;
            margin: 20px 0;
            text-align: center;
        }
        
        @media (max-width: 480px) {
            .header {
                padding: 15px 10px;
            }
            
            .business-info h1 {
                font-size: 16px;
            }
            
            .table-badge {
                font-size: 12px;
                padding: 4px 8px;
            }
            
            .product-content {
                gap: 10px;
            }
            
            .product-image {
                width: 60px;
                height: 60px;
            }
            
            .product-title {
                font-size: 14px;
            }
            
            .product-description {
                font-size: 12px;
            }
            
            .modal-product-image {
                height: 200px;
            }
            
            .modal-product-info {
                padding: 15px;
            }
        }
    </style>
</head>

<body>
    <header class="header">
        <div class="header-content">
            <img src="<?php echo esc_url($business_logo); ?>" alt="<?php echo esc_attr($business_name); ?>" class="business-logo">
            <div class="business-info">
                <h1><?php echo esc_html($business_name); ?></h1>
                <div class="table-badge"><?php echo esc_html($table_name); ?></div>
            </div>
        </div>
    </header>

    <main class="main-content">
        <div id="order-error-message" class="error-message" style="display: none;"></div>

        <div class="search-container">
            <div class="search-box">
                <span class="search-icon">🔍</span>
                <input type="text" class="search-input" placeholder="I want to buy..." id="searchInput">
                <button class="clear-search" id="clearSearch">✕</button>
            </div>
        </div>

        <?php if (!empty($classifications)) : ?>
        <div class="classifications-container">
            <div class="classifications-scroll">
                <button class="classification-btn active" data-classification="all">All</button>
                <?php foreach ($classifications as $classification) : ?>
                    <button class="classification-btn" data-classification="<?php echo esc_attr($classification->ID); ?>">
                        <?php echo esc_html($classification->post_title); ?>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <div class="products-container">
            <?php if (!empty($products)) : ?>
                <div class="products-grid" id="productsGrid">
                    <?php foreach ($products as $product) : 
                        $price = get_post_meta($product->ID, '_merii_product_price', true);
                        $sale_price = get_post_meta($product->ID, '_merii_product_sale_price', true);
                        $final_price = $sale_price ?: $price;
                        $classification_id = get_post_meta($product->ID, '_merii_product_classification_id', true);
                        $product_image = get_the_post_thumbnail_url($product->ID, 'medium');
                        $stock_status = get_post_meta($product->ID, '_merii_product_stock_status', true) ?: 'in_stock';
                        
                        $product_currency = merii_rcm_get_product_currency($product->ID);
                        $product_currency_symbol = merii_rcm_get_currency_symbol($product_currency);
                        
                        $description = wp_trim_words(strip_tags($product->post_content), 15, '...');
                        if (strlen($description) > 75) {
                            $description = substr($description, 0, 75) . '...';
                        }
                    ?>
                        <div class="product-card" 
                             data-product-id="<?php echo esc_attr($product->ID); ?>"
                             data-classification="<?php echo esc_attr($classification_id); ?>"
                             data-title="<?php echo esc_attr(strtolower($product->post_title)); ?>"
                             data-description="<?php echo esc_attr(strtolower($description)); ?>"
                             data-stock="<?php echo esc_attr($stock_status); ?>">
                            
                            <div class="product-content" 
                                 <?php if ($stock_status === 'in_stock') : ?>
                                     onclick="openProductModal(<?php echo esc_attr($product->ID); ?>)"
                                 <?php else : ?>
                                     style="cursor: not-allowed;"
                                 <?php endif; ?>
                            >
                                <?php if ($product_image) : ?>
                                    <img src="<?php echo esc_url($product_image); ?>" alt="<?php echo esc_attr($product->post_title); ?>" class="product-image">
                                <?php else : ?>
                                    <div class="product-image no-image">🍽️</div>
                                <?php endif; ?>
                                
                                <div class="product-info">
                                    <h3 class="product-title"><?php echo esc_html($product->post_title); ?></h3>
                                    <?php if ($description) : ?>
                                        <p class="product-description"><?php echo esc_html($description); ?></p>
                                    <?php endif; ?>
                                    
                                    <div class="product-price">
                                        <?php if ($sale_price && $sale_price < $price) : ?>
                                            <span class="original-price"><?php echo $product_currency_symbol . number_format($price, 2); ?></span>
                                        <?php endif; ?>
                                        <span><?php echo $product_currency_symbol . number_format($final_price, 2); ?></span>
                                    </div>
                                </div>
                            </div>
                            
                            <?php if ($stock_status === 'in_stock') : ?>
                                <div class="product-actions">
                                    <div class="quantity-controller">
                                        <button class="qty-btn" onclick="updateQuantity(<?php echo $product->ID; ?>, -1)">−</button>
                                        <input type="number" class="quantity-input" value="1" min="1" max="99" 
                                               id="qty-<?php echo $product->ID; ?>" readonly>
                                        <button class="qty-btn" onclick="updateQuantity(<?php echo $product->ID; ?>, 1)">+</button>
                                    </div>
                                    <button class="add-to-cart-btn" onclick="addToCart(event, <?php echo $product->ID; ?>)">
                                        Add to Cart
                                    </button>
                                </div>
                            <?php else : ?>
                                <div class="product-actions">
                                    <span style="color: #d63638; font-weight: 600;">Out of Stock</span>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <script type="application/json" id="product-data-<?php echo $product->ID; ?>">
                        {
                            "id": <?php echo $product->ID; ?>,
                            "title": <?php echo json_encode($product->post_title); ?>,
                            "description": <?php echo json_encode(strip_tags($product->post_content)); ?>,
                            "price": <?php echo $price; ?>,
                            "sale_price": <?php echo $sale_price ?: 0; ?>,
                            "final_price": <?php echo $final_price; ?>,
                            "currency_symbol": <?php echo json_encode($product_currency_symbol); ?>,
                            "image": <?php echo json_encode($product_image ?: ''); ?>,
                            "stock_status": <?php echo json_encode($stock_status); ?>
                        }
                        </script>
                    <?php endforeach; ?>
                </div>
            <?php else : ?>
                <div class="no-products">
                    <div class="no-products-icon">🍽️</div>
                    <h3>No Menu Items Available</h3>
                    <p>Please check back later or contact the restaurant staff.</p>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <div class="cart-button-container">
        <button class="cart-button" id="cartButton" onclick="openCart()" style="display: none;">
            <span class="cart-items-count" id="cartCount">0</span>
            <span class="mouhebcart">View Cart</span>
            <span class="cart-total" id="cartTotal"><?php echo $currency_symbol; ?>0.00</span>
        </button>
    </div>

    <!-- Product Modal -->
    <div class="product-modal" id="productModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Product Details</h2>
                <button class="close-modal" onclick="closeProductModal()">✕</button>
            </div>
            
            <img id="modalProductImage" class="modal-product-image" src="" alt="">
            
            <div class="modal-product-info">
                <h3 id="modalProductTitle" class="modal-product-title"></h3>
                <div id="modalProductPrice" class="modal-product-price"></div>
                <p id="modalProductDescription" class="modal-product-description"></p>
                
                <div class="modal-quantity-section">
                    <div class="modal-quantity-controller">
                        <button class="modal-qty-btn" onclick="updateModalQuantity(-1)">−</button>
                        <input type="number" id="modalQuantity" class="modal-qty-input" value="1" min="1" max="99" readonly>
                        <button class="modal-qty-btn" onclick="updateModalQuantity(1)">+</button>
                    </div>
                </div>
                
                <button class="modal-add-to-cart" onclick="addToCartFromModal()">Add to Cart</button>
                <button class="cart-button" onclick="openCart()" id="modalViewCart" style="display: none;">
                    <span class="cart-items-count" id="modalCartCount">0</span>
                    <span class="mouhebcart">View Cart</span>
                    <span class="cart-total" id="modalCartTotal"><?php echo $currency_symbol; ?>0.00</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Cart Modal -->
    <div class="cart-modal" id="cartModal">
        <div class="cart-modal-content">
            <div class="cart-header">
                <div class="cart-header-content">
                    <button class="close-modal" onclick="closeCart()" style="color: white;">←</button>
                    <h2 class="cart-title"><?php echo esc_html($table_name); ?></h2>
                    <button class="add-more-btn" onclick="closeCart()">+ Add More</button>
                </div>
            </div>
            
            <div class="cart-items-container">
                <h3 style="margin-bottom: 20px;">My Cart</h3>
                
                <div id="cartItems"></div>
                
                <div id="orderForm">
                    <div class="note-section">
                        <label class="note-label">Special Instructions</label>
                        <textarea class="note-textarea" name="order_note" id="orderNote" placeholder="Any special requests, allergies, or additional information..."></textarea>
                    </div>
                    
                    <div class="cart-total-section">
                        <div class="cart-total-label">Total</div>
                        <div class="cart-total-amount" id="cartTotalAmount"><?php echo $currency_symbol; ?>0.00</div>
                    </div>
                    
                    <button type="button" id="confirm-order-btn" class="confirm-order-btn">
                        <span>Confirm Order</span>
                        <span>→</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        let cart = [];
        let currentProductId = null;

        document.addEventListener('DOMContentLoaded', function() {
            updateCartUI();
            setupEventListeners();
        });

        function setupEventListeners() {
            document.getElementById('confirm-order-btn').addEventListener('click', handleOrderSubmission);

            const searchInput = document.getElementById('searchInput');
            const clearSearch = document.getElementById('clearSearch');
            
            searchInput.addEventListener('input', function() {
                const query = this.value.toLowerCase();
                filterProducts(query);
                clearSearch.style.display = query ? 'block' : 'none';
            });
            
            clearSearch.addEventListener('click', function() {
                searchInput.value = '';
                filterProducts('');
                this.style.display = 'none';
            });

            const classificationBtns = document.querySelectorAll('.classification-btn');
            classificationBtns.forEach(btn => {
                btn.addEventListener('click', function() {
                    classificationBtns.forEach(b => b.classList.remove('active'));
                    this.classList.add('active');
                    
                    const classification = this.dataset.classification;
                    filterByClassification(classification);
                });
            });

            document.getElementById('productModal').addEventListener('click', function(e) {
                if (e.target === this) closeProductModal();
            });
            
            document.getElementById('cartModal').addEventListener('click', function(e) {
                if (e.target === this) closeCart();
            });
        }

        function filterProducts(query) {
            const products = document.querySelectorAll('.product-card');
            products.forEach(product => {
                const title = product.dataset.title;
                const description = product.dataset.description;
                const matches = title.includes(query) || description.includes(query);
                product.style.display = matches ? 'block' : 'none';
            });
        }

        function filterByClassification(classificationId) {
            const products = document.querySelectorAll('.product-card');
            products.forEach(product => {
                if (classificationId === 'all') {
                    product.style.display = 'block';
                } else {
                    const productClassification = product.dataset.classification;
                    product.style.display = productClassification === classificationId ? 'block' : 'none';
                }
            });
        }

        function updateQuantity(productId, change) {
            const qtyInput = document.getElementById(`qty-${productId}`);
            let currentQty = parseInt(qtyInput.value);
            let newQty = currentQty + change;
            
            if (newQty < 1) newQty = 1;
            if (newQty > 99) newQty = 99;
            
            qtyInput.value = newQty;
        }

        function addToCart(event, productId) {
            event.stopPropagation();
            const qtyInput = document.getElementById(`qty-${productId}`);
            const quantity = parseInt(qtyInput.value);
            
            const productData = JSON.parse(document.getElementById(`product-data-${productId}`).textContent);
            
            const existingItemIndex = cart.findIndex(item => item.id === productId);
            
            if (existingItemIndex > -1) {
                cart[existingItemIndex].quantity += quantity;
            } else {
                cart.push({
                    id: productId,
                    title: productData.title,
                    price: productData.final_price,
                    currency_symbol: productData.currency_symbol,
                    image: productData.image,
                    quantity: quantity
                });
            }
            
            qtyInput.value = 1;
            updateCartUI();
            showAddedToCartFeedback();
        }

        function openProductModal(productId) {
            currentProductId = productId;
            const productData = JSON.parse(document.getElementById(`product-data-${productId}`).textContent);
            
            document.getElementById('modalProductImage').src = productData.image || '';
            document.getElementById('modalProductTitle').textContent = productData.title;
            document.getElementById('modalProductDescription').textContent = productData.description;
            document.getElementById('modalQuantity').value = 1;
            
            let priceHtml = '';
            if (productData.sale_price > 0 && productData.sale_price < productData.price) {
                priceHtml = `<span style="text-decoration: line-through; color: #999; margin-right: 10px;">${productData.currency_symbol}${productData.price.toFixed(2)}</span>`;
                priceHtml += `${productData.currency_symbol}${productData.final_price.toFixed(2)}`;
            } else {
                priceHtml = `${productData.currency_symbol}${productData.final_price.toFixed(2)}`;
            }
            document.getElementById('modalProductPrice').innerHTML = priceHtml;
            
            document.getElementById('productModal').classList.add('show');
            updateModalCartButton();
        }

        function closeProductModal() {
            document.getElementById('productModal').classList.remove('show');
            currentProductId = null;
        }

        function updateModalQuantity(change) {
            const qtyInput = document.getElementById('modalQuantity');
            let currentQty = parseInt(qtyInput.value);
            let newQty = currentQty + change;
            
            if (newQty < 1) newQty = 1;
            if (newQty > 99) newQty = 99;
            
            qtyInput.value = newQty;
        }

        function addToCartFromModal() {
            if (!currentProductId) return;
            
            const quantity = parseInt(document.getElementById('modalQuantity').value);
            const productData = JSON.parse(document.getElementById(`product-data-${currentProductId}`).textContent);
            
            const existingItemIndex = cart.findIndex(item => item.id === currentProductId);
            
            if (existingItemIndex > -1) {
                cart[existingItemIndex].quantity += quantity;
            } else {
                cart.push({
                    id: currentProductId,
                    title: productData.title,
                    price: productData.final_price,
                    currency_symbol: productData.currency_symbol,
                    image: productData.image,
                    quantity: quantity
                });
            }
            
            updateCartUI();
            updateModalCartButton();
            showAddedToCartFeedback();
        }

        function updateModalCartButton() {
            const modalViewCart = document.getElementById('modalViewCart');
            const modalCartCount = document.getElementById('modalCartCount');
            const modalCartTotal = document.getElementById('modalCartTotal');
            
            if (cart.length > 0) {
                modalViewCart.style.display = 'flex';
                modalCartCount.textContent = getTotalItems();
                modalCartTotal.textContent = getCartTotal();
            } else {
                modalViewCart.style.display = 'none';
            }
        }

        function openCart() {
            closeProductModal();
            renderCartItems();
            document.getElementById('cartModal').classList.add('show');
        }

        function closeCart() {
            document.getElementById('cartModal').classList.remove('show');
        }

        function renderCartItems() {
            const cartItemsContainer = document.getElementById('cartItems');
            const orderForm = document.getElementById('orderForm');
            
            if (cart.length === 0) {
                cartItemsContainer.innerHTML = `
                    <div class="empty-cart">
                        <div class="empty-cart-icon">🛒</div>
                        <h3>Your cart is empty</h3>
                        <p>Add some delicious items to get started!</p>
                    </div>
                `;
                orderForm.style.display = 'none';
                return;
            }
            
            let html = '';
            cart.forEach((item, index) => {
                html += `
                    <div class="cart-item">${item.image ? `<img src="${item.image}" class="cart-item-image" alt="${item.title}">` : '<div class="cart-item-image no-image">🍽️</div>'}
                        <div class="cart-item-info">
                            <div class="cart-item-title">${item.title}</div>
                            <div class="cart-item-price">${item.currency_symbol}${item.price.toFixed(2)}</div>
                        </div>
                        <div class="cart-item-actions">
                            <div class="quantity-controller">
                                <button class="qty-btn" onclick="updateCartItemQuantity(${index}, -1)">−</button>
                                <input type="number" class="quantity-input" value="${item.quantity}" min="1" max="99" readonly>
                                <button class="qty-btn" onclick="updateCartItemQuantity(${index}, 1)">+</button>
                            </div>
                        </div>
                    </div>
                `;
            });
            
            cartItemsContainer.innerHTML = html;
            orderForm.style.display = 'block';
            document.getElementById('cartTotalAmount').textContent = getCartTotal();
        }

        function updateCartItemQuantity(index, change) {
            if (cart[index]) {
                cart[index].quantity += change;
                if (cart[index].quantity <= 0) {
                    cart.splice(index, 1);
                }
                updateCartUI();
                renderCartItems();
                updateModalCartButton();
            }
        }

        function updateCartUI() {
            const cartButton = document.getElementById('cartButton');
            const cartCount = document.getElementById('cartCount');
            const cartTotal = document.getElementById('cartTotal');
            
            if (cart.length > 0) {
                cartButton.style.display = 'flex';
                cartCount.textContent = getTotalItems();
                cartTotal.textContent = getCartTotal();
            } else {
                cartButton.style.display = 'none';
            }
        }

        function getTotalItems() {
            return cart.reduce((total, item) => total + item.quantity, 0);
        }

        function getCartTotal() {
            const currencyTotals = {};
            
            cart.forEach(item => {
                const currency = item.currency_symbol || currencySymbol;
                const total = item.price * item.quantity;
                
                if (!currencyTotals[currency]) {
                    currencyTotals[currency] = 0;
                }
                currencyTotals[currency] += total;
            });
            
            let totalDisplay = '';
            Object.keys(currencyTotals).forEach(currency => {
                totalDisplay += currency + currencyTotals[currency].toFixed(2) + ' ';
            });
            
            return totalDisplay.trim();
        }

        function showAddedToCartFeedback() {
            const cartButton = document.getElementById('cartButton');
            cartButton.style.transform = 'scale(1.05)';
            setTimeout(() => {
                cartButton.style.transform = 'scale(1)';
            }, 200);
        }

        function handleOrderSubmission(e) {
            if (cart.length === 0) {
                alert('Your cart is empty!');
                return;
            }

            const submitBtn = e.target.closest('.confirm-order-btn');
            submitBtn.innerHTML = '<span class="spinner"></span> Placing Order...';
            submitBtn.disabled = true;

            const formData = new FormData();
            formData.append('action', 'merii_place_order');
            formData.append('security', meriiOrderData.nonce);
            formData.append('business_id', meriiOrderData.businessId);
            formData.append('table_number', meriiOrderData.tableNumber);
            formData.append('cart_items', JSON.stringify(cart));
            formData.append('order_note', document.getElementById('orderNote').value);

            fetch(meriiOrderData.ajaxUrl, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    displaySuccessPage(result.data);
                } else {
                    displayError(result.data.message || 'An unknown error occurred.');
                    submitBtn.innerHTML = '<span>Confirm Order</span><span>→</span>';
                    submitBtn.disabled = false;
                }
            })
            .catch(error => {
                displayError('A network error occurred. Please try again.');
                submitBtn.innerHTML = '<span>Confirm Order</span><span>→</span>';
                submitBtn.disabled = false;
            });
        }

        function displayError(message) {
            closeCart();
            const errorDiv = document.getElementById('order-error-message');
            errorDiv.innerHTML = `<strong>Error:</strong> ${message}`;
            errorDiv.style.display = 'block';
            window.scrollTo(0, 0);
        }

        function displaySuccessPage(data) {
            // Build the list of ordered items
            let itemsHtml = '';
            if (data.order_items && Array.isArray(data.order_items)) {
                itemsHtml = data.order_items.map(item => `
                    <div class="order-item-row">
                        <span class="item-name">${item.quantity} x ${item.name}</span>
                        <span class="item-total">${item.currency}${parseFloat(item.total).toFixed(2)}</span>
                    </div>
                `).join('');
            }

            const successHtml = `
                <head>
                    <meta charset="UTF-8">
                    <meta name="viewport" content="width=device-width, initial-scale=1.0">
                    <title>Order Placed - ${data.business_name}</title>
                    <style>
                        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: linear-gradient(135deg, #ffa500 0%, #ff8c00 100%); margin: 0; padding: 20px; min-height: 100vh; display: flex; align-items: center; justify-content: center; }
                        .success-container { background: white; padding: 40px 30px; border-radius: 20px; text-align: center; max-width: 400px; width: 100%; box-shadow: 0 10px 30px rgba(0,0,0,0.2); }
                        .success-icon { width: 80px; height: 80px; background: #4CAF50; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px; font-size: 40px; color: white; }
                        .success-title { font-size: 24px; font-weight: 700; color: #333; margin-bottom: 15px; }
                        .success-message { color: #666; font-size: 16px; line-height: 1.6; margin-bottom: 20px; }
                        .order-details { background: #f8f9fa; padding: 20px; border-radius: 12px; text-align: left; margin: 20px 0; }
                        .order-detail-row { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; font-size: 14px; }
                        .order-items-summary { margin-top: 15px; padding-top: 15px; border-top: 1px dashed #ccc; }
                        .order-items-summary h4 { font-size: 16px; margin-bottom: 10px; color: #333; text-align: center; }
                        .order-item-row { display: flex; justify-content: space-between; font-size: 14px; margin-bottom: 5px; }
                        .item-name { color: #555; }
                        .item-total { color: #333; font-weight: 500; }
                        .order-total-row { margin-top: 15px; padding-top: 10px; border-top: 1px solid #e0e0e0; font-weight: 600; font-size: 16px; }
                        .footer-text { font-size: 12px; color: #999; margin-top: 30px; border-top: 1px solid #eee; padding-top: 20px; }
                    </style>
                </head>
                <body>
                    <div class="success-container">
                        <div class="success-icon">✓</div>
                        <h1 class="success-title">Order Placed Successfully!</h1>
                        <p class="success-message">Your order has been sent to the kitchen. Please wait for your items to be prepared.</p>
                        <div class="order-details">
                            <div class="order-detail-row"><span>Business:</span><span>${data.business_name}</span></div>
                            <div class="order-detail-row"><span>Table:</span><span>${data.table_name}</span></div>
                            <div class="order-detail-row"><span>Order #:</span><span>${data.order_number}</span></div>
                            <div class="order-detail-row"><span>Date & Time:</span><span>${data.order_time}</span></div>
                            
                            <div class="order-items-summary">
                                <h4>Your Items</h4>
                                ${itemsHtml}
                            </div>

                            <div class="order-detail-row order-total-row"><span>Total:</span><span>${data.total_amount}</span></div>
                        </div>
                        <p class="footer-text">Powered by Merii RCM - By Mouheb Merii</p>
                    </div>
                </body>
            `;
            document.documentElement.innerHTML = successHtml;
        }

        // Close modals when clicking outside
        window.addEventListener('click', function(e) {
            if (e.target === document.getElementById('productModal')) {
                closeProductModal();
            }
            if (e.target === document.getElementById('cartModal')) {
                closeCart();
            }
        });

        // Handle back button behavior
        window.addEventListener('popstate', function(e) {
            closeProductModal();
            closeCart();
        });

        // Add keyboard support
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeProductModal();
                closeCart();
            }
        });

        // Prevent zoom on double tap for mobile
        let lastTouchEnd = 0;
        document.addEventListener('touchend', function (event) {
            const now = (new Date()).getTime();
            if (now - lastTouchEnd <= 300) {
                event.preventDefault();
            }
            lastTouchEnd = now;
        }, false);

    </script>

</body>
</html>
