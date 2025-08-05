<?php
/**
 * Merii POS Products Handler - AJAX Version
 * Products and Classifications management for the POS widget - Using AJAX
 * 
 * @package Merii_RCM
 * @version 3.0.0 - AJAX Version - Same Interface, Better Performance
 * @file merii-pos-products-handler.php
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Merii_POS_Products_Handler {

    /**
     * Initialize the products handler
     */
    public function __construct() {
        // Pure AJAX handler - no server-side form processing needed
    }

    /**
     * Check if user can access Products feature
     */
    public function can_access_products() {
        $current_user = wp_get_current_user();
        $allowed_roles = ['administrator', 'business_owner', 'moderator'];
        
        return array_intersect($allowed_roles, $current_user->roles) ? true : false;
    }

    /**
     * Handle products form submissions - REMOVED (Now using AJAX)
     * This method is kept for compatibility but always returns success
     */
    public function handle_products_form_submission( $user_business ) {
        // No longer needed - everything is AJAX now
        return [
            'success' => true,
            'message' => __( 'Using AJAX now - no server-side form processing needed.', 'merii-rcm' )
        ];
    }

    /**
     * Get business currency
     */
    private function get_business_currency( $business_id ) {
        $currency = get_post_meta( $business_id, '_merii_rcm_currency', true );
        return $currency ?: 'TND'; // Default to TND if not set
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
            'AUD' => 'A$',
            'CAD' => 'C$',
            'CHF' => 'CHF',
            'CNY' => '¥',
            'SEK' => 'kr',
            'NZD' => 'NZ$',
            'MXN' => '$',
            'SGD' => 'S$',
            'HKD' => 'HK$',
            'NOK' => 'kr',
            'KRW' => '₩',
            'TRY' => '₺',
            'RUB' => '₽',
            'INR' => '₹',
            'BRL' => 'R$',
            'ZAR' => 'R',
            'DKK' => 'kr',
            'PLN' => 'zł',
            'AED' => 'د.إ',
            'SAR' => '﷼',
            'QAR' => '﷼',
            'KWD' => 'د.ك',
            'BHD' => '.د.ب',
            'OMR' => '﷼',
            'JOD' => 'د.ا',
            'EGP' => '£',
            'MAD' => 'د.م.',
            'DZD' => 'د.ج',
            'LYD' => 'ل.د',
            'NGN' => '₦',
            'PKR' => '₨',
            'BDT' => '৳',
            'ARS' => '$',
            'CLP' => '$',
            'COP' => '$',
            'PEN' => 'S/',
            'PHP' => '₱',
            'THB' => '฿',
            'MYR' => 'RM',
            'IDR' => 'Rp',
            'VND' => '₫'
        ];
        
        return $symbols[ $currency_code ] ?? $currency_code;
    }

    /**
     * Get business products
     */
    public function get_business_products( $business_id ) {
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
     * Get business classifications
     */
    public function get_business_classifications( $business_id ) {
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
     * Generate products content for POS - AJAX VERSION - Same Interface
     */
    public function generate_products_content( $user_business, $settings ) {
        $business_classifications = $this->get_business_classifications( $user_business->ID );
        $business_products = $this->get_business_products( $user_business->ID );
        $business_currency = $this->get_business_currency( $user_business->ID );
        $currency_symbol = $this->get_currency_symbol( $business_currency );
        
        ob_start();
        ?>
        <div class="pos-section">
            <h2>📦 Products Management</h2>
            
            <!-- AJAX Notice Area -->
            <div id="products-notice-area"></div>
            
            <!-- Action Buttons - Same as before -->
            <div class="merii-products-actions">
                <button type="button" class="merii-action-btn merii-btn-primary" onclick="meriiShowAddProduct()">
                    ➕ Add New Product
                </button>
                <button type="button" class="merii-action-btn merii-btn-secondary" onclick="meriiShowManageClassifications()">
                    🏷️ Manage Classifications
                </button>
                <button type="button" class="merii-action-btn merii-btn-secondary" onclick="meriiShowAddClassification()">
                    ➕ Add Classification
                </button>
            </div>

            <!-- Current Products List - Same Interface, AJAX Powered -->
            <div class="merii-current-products">
                <h3>📋 Your Products (<span id="products-count"><?php echo count($business_products); ?></span>)</h3>
                <div id="products-grid-container">
                    <?php if ( ! empty( $business_products ) ) : ?>
                        <div class="merii-products-grid" id="merii-products-grid">
                            <?php foreach ( $business_products as $product ) : 
                                echo $this->render_product_card( $product, $currency_symbol );
                            endforeach; ?>
                        </div>
                    <?php else : ?>
                        <div class="merii-empty-state" id="products-empty-state">
                            <p>No products found for your business.</p>
                            <p><em>Create your first product to start selling!</em></p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Current Classifications List - Same Interface, AJAX Powered -->
            <div class="merii-current-classifications">
                <h3>📋 Current Classifications (<span id="classifications-count"><?php echo count($business_classifications); ?></span>)</h3>
                <div id="classifications-grid-container">
                    <?php if ( ! empty( $business_classifications ) ) : ?>
                        <div class="merii-classifications-grid" id="merii-classifications-grid">
                            <?php foreach ( $business_classifications as $classification ) : ?>
                                <div class="merii-classification-card" data-id="<?php echo $classification->ID; ?>">
                                    <div class="classification-info">
                                        <strong><?php echo esc_html( $classification->post_title ); ?></strong>
                                        <small>ID: <?php echo $classification->ID; ?></small>
                                    </div>
                                    <div class="classification-actions">
                                        <button type="button" class="merii-btn-small merii-btn-edit" onclick="meriiEditClassification(<?php echo $classification->ID; ?>, '<?php echo esc_js( $classification->post_title ); ?>')">
                                            ✏️ Edit
                                        </button>
                                        <button type="button" class="merii-btn-small merii-btn-delete" onclick="meriiDeleteClassification(<?php echo $classification->ID; ?>, '<?php echo esc_js( $classification->post_title ); ?>')">
                                            🗑️ Delete
                                        </button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else : ?>
                        <div class="merii-empty-state" id="classifications-empty-state">
                            <p>No classifications found for your business.</p>
                            <p><em>Create your first classification to organize your products!</em></p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- All Popups - Same Interface -->
            <?php $this->render_all_popups( $user_business, $business_classifications, $business_currency, $currency_symbol ); ?>
        </div>

        <!-- Same CSS Styles -->
        <?php $this->render_css_styles(); ?>
        
        <!-- Enhanced AJAX JavaScript -->
        <?php $this->render_ajax_javascript( $user_business, $business_currency, $currency_symbol ); ?>
        <?php
        return ob_get_clean();
    }

    /**
     * Render individual product card
     */
    private function render_product_card( $product, $currency_symbol ) {
        $price = get_post_meta( $product->ID, '_merii_product_price', true );
        $sale_price = get_post_meta( $product->ID, '_merii_product_sale_price', true );
        $stock = get_post_meta( $product->ID, '_merii_product_stock_status', true );
        $featured = get_post_meta( $product->ID, '_merii_product_featured', true );
        $sku = get_post_meta( $product->ID, '_merii_product_sku', true );
        $classification_id = get_post_meta( $product->ID, '_merii_product_classification_id', true );
        $classification_name = $classification_id ? get_the_title( $classification_id ) : 'No Category';
        $product_image = get_the_post_thumbnail_url( $product->ID, 'medium' );
        $product_description = $product->post_content;
        
        ob_start();
        ?>
        <div class="merii-product-card" data-id="<?php echo $product->ID; ?>" 
             data-title="<?php echo esc_attr( $product->post_title ); ?>"
             data-description="<?php echo esc_attr( $product_description ); ?>"
             data-price="<?php echo esc_attr( $price ); ?>"
             data-sale-price="<?php echo esc_attr( $sale_price ); ?>"
             data-stock="<?php echo esc_attr( $stock ); ?>"
             data-featured="<?php echo esc_attr( $featured ); ?>"
             data-sku="<?php echo esc_attr( $sku ); ?>"
             data-classification-id="<?php echo esc_attr( $classification_id ); ?>">
            <div class="product-image">
                <?php if ( $product_image ) : ?>
                    <img src="<?php echo esc_url( $product_image ); ?>" alt="<?php echo esc_attr( $product->post_title ); ?>">
                <?php else : ?>
                    <div class="no-image">📦</div>
                <?php endif; ?>
            </div>
            <div class="product-info">
                <h4><?php echo esc_html( $product->post_title ); ?></h4>
                <div class="product-price">
                    <?php if ( $sale_price && $sale_price > 0 ) : ?>
                        <span class="regular-price"><?php echo $currency_symbol . number_format( $price, 2 ); ?></span>
                        <span class="sale-price"><?php echo $currency_symbol . number_format( $sale_price, 2 ); ?></span>
                    <?php else : ?>
                        <span class="current-price"><?php echo $currency_symbol . number_format( $price, 2 ); ?></span>
                    <?php endif; ?>
                </div>
                <div class="product-meta">
                    <span class="classification" data-classification-id="<?php echo esc_attr( $classification_id ); ?>">
                        🏷️ <?php echo esc_html( $classification_name ); ?>
                    </span>
                    <span class="stock stock-<?php echo esc_attr( $stock ); ?>">
                        <?php echo $stock === 'in_stock' ? '✅' : ($stock === 'out_of_stock' ? '❌' : '⏳'); ?>
                        <?php echo ucfirst( str_replace( '_', ' ', $stock ) ); ?>
                    </span>
                    <?php if ( $featured ) : ?>
                        <span class="featured">⭐ Featured</span>
                    <?php endif; ?>
                    <?php if ( $sku ) : ?>
                        <span class="sku">SKU: <?php echo esc_html( $sku ); ?></span>
                    <?php endif; ?>
                </div>
                <div class="product-actions">
                    <button type="button" class="merii-btn-small merii-btn-edit" onclick="meriiEditProduct(<?php echo $product->ID; ?>)">
                        ✏️ Edit
                    </button>
                    <button type="button" class="merii-btn-small merii-btn-delete" onclick="meriiDeleteProduct(<?php echo $product->ID; ?>, '<?php echo esc_js( $product->post_title ); ?>')">
                        🗑️ Delete
                    </button>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Render all popups - Same interface as before
     */
    private function render_all_popups( $user_business, $business_classifications, $business_currency, $currency_symbol ) {
        ?>
        <!-- Add Product Form - Same Interface, AJAX Powered -->
        <div id="merii-add-product-popup" class="merii-popup" style="display: none;">
            <div class="merii-popup-overlay" onclick="meriiClosePopup('merii-add-product-popup')"></div>
            <div class="merii-popup-content merii-popup-large">
                <form id="merii-add-product-form" class="merii-product-form">
                    <div class="merii-popup-header">
                        <h3>➕ Add New Product</h3>
                        <button type="button" class="merii-popup-close" onclick="meriiClosePopup('merii-add-product-popup')">&times;</button>
                    </div>
                    <div class="merii-popup-body">
                        <div class="merii-form-row">
                            <div class="merii-form-group merii-form-group-full">
                                <label for="product_title">Product Title *</label>
                                <input type="text" id="product_title" name="product_title" class="merii-form-input" placeholder="e.g., Delicious Pizza, Coffee Latte..." required maxlength="200">
                            </div>
                        </div>

                        <div class="merii-form-row">
                            <div class="merii-form-group merii-form-group-full">
                                <label for="product_description">Product Description</label>
                                <textarea id="product_description" name="product_description" class="merii-form-input" rows="3" placeholder="Describe your product..."></textarea>
                            </div>
                        </div>

                        <div class="merii-form-row">
                            <div class="merii-form-group">
                                <label for="product_price">Price * (<?php echo esc_html( $currency_symbol ); ?>)</label>
                                <input type="number" id="product_price" name="product_price" class="merii-form-input" step="0.01" min="0.01" placeholder="0.00" required>
                                <small>Currency: <?php echo esc_html( $business_currency ); ?> (<?php echo esc_html( $currency_symbol ); ?>)</small>
                            </div>
                            <div class="merii-form-group">
                                <label for="product_sale_price">Sale Price (<?php echo esc_html( $currency_symbol ); ?>)</label>
                                <input type="number" id="product_sale_price" name="product_sale_price" class="merii-form-input" step="0.01" min="0" placeholder="0.00">
                                <small>Optional - Must be lower than regular price</small>
                            </div>
                        </div>

                        <div class="merii-form-row">
                            <div class="merii-form-group">
                                <label for="product_classification">Classification</label>
                                <select id="product_classification" name="product_classification" class="merii-form-input">
                                    <option value="">-- No Classification --</option>
                                    <?php foreach ( $business_classifications as $classification ) : ?>
                                        <option value="<?php echo esc_attr( $classification->ID ); ?>">
                                            <?php echo esc_html( $classification->post_title ); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if ( empty( $business_classifications ) ) : ?>
                                    <small style="color: #d63638;">No classifications available. <a href="#" onclick="meriiClosePopup('merii-add-product-popup'); meriiShowAddClassification();">Create one first</a></small>
                                <?php endif; ?>
                            </div>
                            <div class="merii-form-group">
                                <label for="product_stock">Stock Status</label>
                                <select id="product_stock" name="product_stock" class="merii-form-input">
                                    <option value="in_stock">✅ In Stock</option>
                                    <option value="out_of_stock">❌ Out of Stock</option>
                                    <option value="backorder">⏳ Backorder</option>
                                </select>
                            </div>
                        </div>

                        <div class="merii-form-row">
                            <div class="merii-form-group">
                                <label for="product_sku">SKU (Product Code)</label>
                                <input type="text" id="product_sku" name="product_sku" class="merii-form-input" placeholder="e.g., PROD-001" maxlength="50">
                                <small>Optional - Must be unique</small>
                            </div>
                            <div class="merii-form-group">
                                <label for="product_image">Product Image</label>
                                <input type="file" id="product_image" name="product_image" class="merii-form-input" accept="image/*">
                                <small>Optional - JPG, PNG, GIF (Max 5MB)</small>
                            </div>
                        </div>

                        <div class="merii-form-row">
                            <div class="merii-form-group merii-form-group-full">
                                <label class="merii-checkbox-label">
                                    <input type="checkbox" id="product_featured" name="product_featured" value="1">
                                    <span class="checkmark"></span>
                                    ⭐ Mark as Featured Product
                                </label>
                                <small>Featured products get special visibility</small>
                            </div>
                        </div>
                    </div>
                    <div class="merii-popup-footer">
                        <button type="button" class="merii-btn-secondary" onclick="meriiClosePopup('merii-add-product-popup')">Cancel</button>
                        <button type="submit" class="merii-btn-primary">💾 Save Product</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Edit Product Form - Same Interface, AJAX Powered -->
        <div id="merii-edit-product-popup" class="merii-popup" style="display: none;">
            <div class="merii-popup-overlay" onclick="meriiClosePopup('merii-edit-product-popup')"></div>
            <div class="merii-popup-content merii-popup-large">
                <form id="merii-edit-product-form" class="merii-product-form">
                    <input type="hidden" id="edit_product_id" name="product_id" value="">
                    
                    <div class="merii-popup-header">
                        <h3>✏️ Edit Product</h3>
                        <button type="button" class="merii-popup-close" onclick="meriiClosePopup('merii-edit-product-popup')">&times;</button>
                    </div>
                    <div class="merii-popup-body">
                        <div class="merii-form-row">
                            <div class="merii-form-group merii-form-group-full">
                                <label for="edit_product_title">Product Title *</label>
                                <input type="text" id="edit_product_title" name="product_title" class="merii-form-input" required maxlength="200">
                            </div>
                        </div>

                        <div class="merii-form-row">
                            <div class="merii-form-group merii-form-group-full">
                                <label for="edit_product_description">Product Description</label>
                                <textarea id="edit_product_description" name="product_description" class="merii-form-input" rows="3"></textarea>
                            </div>
                        </div>

                        <div class="merii-form-row">
                            <div class="merii-form-group">
                                <label for="edit_product_price">Price * (<?php echo esc_html( $currency_symbol ); ?>)</label>
                                <input type="number" id="edit_product_price" name="product_price" class="merii-form-input" step="0.01" min="0.01" required>
                                <small>Currency: <?php echo esc_html( $business_currency ); ?> (<?php echo esc_html( $currency_symbol ); ?>)</small>
                            </div>
                            <div class="merii-form-group">
                                <label for="edit_product_sale_price">Sale Price (<?php echo esc_html( $currency_symbol ); ?>)</label>
                                <input type="number" id="edit_product_sale_price" name="product_sale_price" class="merii-form-input" step="0.01" min="0">
                                <small>Optional - Must be lower than regular price</small>
                            </div>
                        </div>

                        <div class="merii-form-row">
                            <div class="merii-form-group">
                                <label for="edit_product_classification">Classification</label>
                                <select id="edit_product_classification" name="product_classification" class="merii-form-input">
                                    <option value="">-- No Classification --</option>
                                    <?php foreach ( $business_classifications as $classification ) : ?>
                                        <option value="<?php echo esc_attr( $classification->ID ); ?>">
                                            <?php echo esc_html( $classification->post_title ); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="merii-form-group">
                                <label for="edit_product_stock">Stock Status</label>
                                <select id="edit_product_stock" name="product_stock" class="merii-form-input">
                                    <option value="in_stock">✅ In Stock</option>
                                    <option value="out_of_stock">❌ Out of Stock</option>
                                    <option value="backorder">⏳ Backorder</option>
                                </select>
                            </div>
                        </div>

                        <div class="merii-form-row">
                            <div class="merii-form-group">
                                <label for="edit_product_sku">SKU (Product Code)</label>
                                <input type="text" id="edit_product_sku" name="product_sku" class="merii-form-input" maxlength="50">
                                <small>Optional - Must be unique</small>
                            </div>
                            <div class="merii-form-group">
                                <label for="edit_product_image">Update Product Image</label>
                                <input type="file" id="edit_product_image" name="product_image" class="merii-form-input" accept="image/*">
                                <small>Optional - Upload new image to replace current</small>
                            </div>
                        </div>

                        <div class="merii-form-row">
                            <div class="merii-form-group merii-form-group-full">
                                <label class="merii-checkbox-label">
                                    <input type="checkbox" id="edit_product_featured" name="product_featured" value="1">
                                    <span class="checkmark"></span>
                                    ⭐ Mark as Featured Product
                                </label>
                                <small>Featured products get special visibility</small>
                            </div>
                        </div>
                    </div>
                    <div class="merii-popup-footer">
                        <button type="button" class="merii-btn-secondary" onclick="meriiClosePopup('merii-edit-product-popup')">Cancel</button>
                        <button type="submit" class="merii-btn-primary">💾 Update Product</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Delete Product Confirmation -->
        <div id="merii-delete-product-popup" class="merii-popup" style="display: none;">
            <div class="merii-popup-overlay" onclick="meriiClosePopup('merii-delete-product-popup')"></div>
            <div class="merii-popup-content">
                <div class="merii-popup-header">
                    <h3>🗑️ Delete Product</h3>
                    <button type="button" class="merii-popup-close" onclick="meriiClosePopup('merii-delete-product-popup')">&times;</button>
                </div>
                <div class="merii-popup-body">
                    <div class="merii-warning-message">
                        <p><strong>⚠️ Warning:</strong> Are you sure you want to delete the product "<span id="delete_product_name"></span>"?</p>
                        <p><em>This action cannot be undone. The product will be permanently removed from your inventory.</em></p>
                    </div>
                </div>
                <div class="merii-popup-footer">
                    <button type="button" class="merii-btn-secondary" onclick="meriiClosePopup('merii-delete-product-popup')">Cancel</button>
                    <button type="button" class="merii-btn-danger" onclick="meriiConfirmDeleteProduct()">🗑️ Delete Product</button>
                </div>
            </div>
        </div>

        <!-- Manage Classifications Popup -->
        <div id="merii-manage-classifications-popup" class="merii-popup" style="display: none;">
            <div class="merii-popup-overlay" onclick="meriiClosePopup('merii-manage-classifications-popup')"></div>
            <div class="merii-popup-content merii-popup-large">
                <div class="merii-popup-header">
                    <h3>🏷️ Manage Classifications</h3>
                    <button type="button" class="merii-popup-close" onclick="meriiClosePopup('merii-manage-classifications-popup')">&times;</button>
                </div>
                <div class="merii-popup-body">
                    <div id="manage-classifications-content">
                        <!-- Content will be loaded via AJAX or from current page -->
                    </div>
                </div>
                <div class="merii-popup-footer">
                    <button type="button" class="merii-btn-secondary" onclick="meriiClosePopup('merii-manage-classifications-popup')">Close</button>
                    <button type="button" class="merii-btn-primary" onclick="meriiClosePopup('merii-manage-classifications-popup'); meriiShowAddClassification();">➕ Add New Classification</button>
                </div>
            </div>
        </div>

        <!-- Add Classification Form -->
        <div id="merii-add-classification-popup" class="merii-popup" style="display: none;">
            <div class="merii-popup-overlay" onclick="meriiClosePopup('merii-add-classification-popup')"></div>
            <div class="merii-popup-content">
                <form id="merii-add-classification-form" class="merii-classification-form">
                    <div class="merii-popup-header">
                        <h3>➕ Add New Classification</h3>
                        <button type="button" class="merii-popup-close" onclick="meriiClosePopup('merii-add-classification-popup')">&times;</button>
                    </div>
                    <div class="merii-popup-body">
                        <div class="merii-form-group">
                            <label for="classification_name">Classification Name *</label>
                            <input type="text" id="classification_name" name="classification_name" class="merii-form-input" placeholder="e.g., Drinks, Food, Desserts..." required maxlength="100">
                         <small>This classification will be linked to your business: <strong><?php echo esc_html( $user_business->post_title ); ?></strong></small>
                        </div>
                    </div>
                    <div class="merii-popup-footer">
                        <button type="button" class="merii-btn-secondary" onclick="meriiClosePopup('merii-add-classification-popup')">Cancel</button>
                        <button type="submit" class="merii-btn-primary">💾 Save Classification</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Edit Classification Form -->
        <div id="merii-edit-classification-popup" class="merii-popup" style="display: none;">
            <div class="merii-popup-overlay" onclick="meriiClosePopup('merii-edit-classification-popup')"></div>
            <div class="merii-popup-content">
                <form id="merii-edit-classification-form" class="merii-classification-form">
                    <input type="hidden" id="edit_classification_id" name="classification_id" value="">
                    
                    <div class="merii-popup-header">
                        <h3>✏️ Edit Classification</h3>
                        <button type="button" class="merii-popup-close" onclick="meriiClosePopup('merii-edit-classification-popup')">&times;</button>
                    </div>
                    <div class="merii-popup-body">
                        <div class="merii-form-group">
                            <label for="edit_classification_name">Classification Name *</label>
                            <input type="text" id="edit_classification_name" name="classification_name" class="merii-form-input" required maxlength="100">
                        </div>
                    </div>
                    <div class="merii-popup-footer">
                        <button type="button" class="merii-btn-secondary" onclick="meriiClosePopup('merii-edit-classification-popup')">Cancel</button>
                        <button type="submit" class="merii-btn-primary">💾 Update Classification</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Delete Classification Confirmation -->
        <div id="merii-delete-classification-popup" class="merii-popup" style="display: none;">
            <div class="merii-popup-overlay" onclick="meriiClosePopup('merii-delete-classification-popup')"></div>
            <div class="merii-popup-content">
                <div class="merii-popup-header">
                    <h3>🗑️ Delete Classification</h3>
                    <button type="button" class="merii-popup-close" onclick="meriiClosePopup('merii-delete-classification-popup')">&times;</button>
                </div>
                <div class="merii-popup-body">
                    <div class="merii-warning-message">
                        <p><strong>⚠️ Warning:</strong> Are you sure you want to delete the classification "<span id="delete_classification_name"></span>"?</p>
                        <p><em>This action cannot be undone. Make sure no products are using this classification.</em></p>
                    </div>
                </div>
                <div class="merii-popup-footer">
                    <button type="button" class="merii-btn-secondary" onclick="meriiClosePopup('merii-delete-classification-popup')">Cancel</button>
                    <button type="button" class="merii-btn-danger" onclick="meriiConfirmDeleteClassification()">🗑️ Delete Classification</button>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Render CSS Styles - Same as before
     */
    private function render_css_styles() {
        ?>
        <style>
            /* Action Buttons */
            .merii-products-actions {
                display: flex;
                gap: 15px;
                margin: 20px 0;
                flex-wrap: wrap;
            }

            .merii-action-btn {
                padding: 12px 20px;
                border: none;
                border-radius: 6px;
                cursor: pointer;
                font-size: 14px;
                font-weight: 600;
                transition: all 0.3s ease;
                text-decoration: none;
                display: inline-block;
            }

            .merii-btn-primary {
                background: #ffd693ff;
                color: black;
            }

            .merii-btn-primary:hover {
                background: rgba(255, 179, 79, 1)ff;
                transform: translateY(-1px);
            }

            .merii-btn-secondary {
                background: #f0f0f1;
                color: #333;
                border: 1px solid #ddd;
            }

            .merii-btn-secondary:hover {
                background: #e0e0e1;
                border-color: #ccc;
            }

            .merii-btn-danger {
                background: #d63638;
                color: white;
            }

            .merii-btn-danger:hover {
                background: #b32424;
            }

            .merii-btn-small {
                padding: 6px 12px;
                font-size: 12px;
                border: none;
                border-radius: 4px;
                cursor: pointer;
                margin: 0 2px;
            }

            .merii-btn-edit {
                background: #f0f6fc;
                color: #0073aa;
            }

            .merii-btn-delete {
                background: #fef2f2;
                color: #dc2626;
            }

            /* Products Grid */
            .merii-current-products {
                margin: 30px 0;
                background: white;
                border-radius: 8px;
                padding: 20px;
                box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            }

            .merii-current-products h3 {
                margin: 0 0 20px 0;
                color: #333;
                border-bottom: 2px solid #007cba;
                padding-bottom: 10px;
            }

            .merii-products-grid {
                display: grid;
                grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
                gap: 20px;
                margin-top: 20px;
            }

            .merii-product-card {
                background: #f8f9fa;
                border: 1px solid #e0e0e0;
                border-radius: 8px;
                overflow: hidden;
                transition: all 0.2s ease;
                box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            }

            .merii-product-card:hover {
                transform: translateY(-2px);
                box-shadow: 0 4px 12px rgba(0,0,0,0.1);
                border-color: #007cba;
            }

            .product-image {
                height: 150px;
                background: #e9ecef;
                display: flex;
                align-items: center;
                justify-content: center;
                overflow: hidden;
            }

            .product-image img {
                width: 100%;
                height: 100%;
                object-fit: cover;
            }

            .product-image .no-image {
                font-size: 48px;
                color: #666;
            }

            .product-info {
                padding: 15px;
            }

            .product-info h4 {
                margin: 0 0 10px 0;
                color: #333;
                font-size: 16px;
                font-weight: 600;
            }

            .product-price {
                margin-bottom: 10px;
            }

            .regular-price {
                text-decoration: line-through;
                color: #999;
                margin-right: 8px;
            }

            .sale-price {
                color: #d63638;
                font-weight: 600;
            }

            .current-price {
                color: #007cba;
                font-weight: 600;
            }

            .product-meta {
                display: flex;
                flex-direction: column;
                gap: 5px;
                margin-bottom: 15px;
                font-size: 12px;
            }

            .product-meta span {
                display: inline-block;
                padding: 2px 6px;
                border-radius: 3px;
                background: #e9ecef;
                color: #495057;
            }

            .product-meta .classification {
                background: #e7f3ff;
                color: #0073aa;
            }

            .product-meta .stock-in_stock {
                background: #d4edda;
                color: #155724;
            }

            .product-meta .stock-out_of_stock {
                background: #f8d7da;
                color: #721c24;
            }

            .product-meta .stock-backorder {
                background: #fff3cd;
                color: #856404;
            }

            .product-meta .featured {
                background: #fff3cd;
                color: #856404;
            }

            .product-meta .sku {
                background: #f8f9fa;
                color: #6c757d;
                font-family: monospace;
            }

            .product-actions {
                display: flex;
                justify-content: space-between;
                gap: 8px;
            }

            .product-actions .merii-btn-small {
                flex: 1;
                text-align: center;
            }

            /* Current Classifications */
            .merii-current-classifications {
                margin: 30px 0;
                background: white;
                border-radius: 8px;
                padding: 20px;
                box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            }

            .merii-current-classifications h3 {
                margin: 0 0 20px 0;
                color: #333;
                border-bottom: 2px solid #007cba;
                padding-bottom: 10px;
            }

            .merii-classifications-grid {
                display: grid;
                grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
                gap: 15px;
            }

            .merii-classification-card {
                background: #f8f9fa;
                border: 1px solid #e0e0e0;
                border-radius: 6px;
                padding: 15px;
                transition: all 0.2s ease;
                text-align: center;
                display: flex;
                flex-direction: column;
                justify-content: space-between;
                gap: 10px;
            }

            .merii-classification-card:hover {
                background: #f0f0f0;
                border-color: #007cba;
                transform: translateY(-2px);
                box-shadow: 0 4px 8px rgba(0,0,0,0.1);
            }

            .classification-info strong {
                display: block;
                color: #333;
                margin-bottom: 5px;
                font-size: 16px;
            }

            .classification-info small {
                color: #666;
                font-size: 11px;
            }

            .classification-actions {
                display: flex;
                gap: 5px;
                justify-content: center;
                margin-top: 10px;
            }

            /* Popup Styles */
            .merii-popup {
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                z-index: 999999;
            }

            .merii-popup-overlay {
                position: absolute;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0, 0, 0, 0.5);
            }

            .merii-popup-content {
                position: absolute;
                top: 50%;
                left: 50%;
                transform: translate(-50%, -50%);
                background: white;
                border-radius: 8px;
                box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
                max-width: 500px;
                width: 90%;
                overflow: hidden;
            }

            .merii-popup-large {
                max-width: 800px;
                width: 95%;
            }

            .merii-popup-header {
                display: flex;
                justify-content: space-between;
                align-items: center;
                padding: 20px;
                border-bottom: 1px solid #e0e0e0;
                background: #f8f9fa;
            }

            .merii-popup-header h3 {
                margin: 0;
                color: #333;
            }

            .merii-popup-close {
                background: none;
                border: none;
                font-size: 24px;
                cursor: pointer;
                color: #666;
                padding: 0;
                width: 30px;
                height: 30px;
                display: flex;
                align-items: center;
                justify-content: center;
            }

            .merii-popup-close:hover {
                color: #333;
                background: rgba(0, 0, 0, 0.1);
                border-radius: 50%;
            }

            .merii-popup-body {
                padding: 20px;
                max-height: 60vh;
                overflow-y: auto;
            }

            .merii-popup-footer {
                display: flex;
                justify-content: space-between;
                gap: 10px;
                padding: 20px;
                border-top: 1px solid #e0e0e0;
                background: #f8f9fa;
            }

            /* Form Styles */
            .merii-form-row {
                display: flex;
                gap: 20px;
                margin-bottom: 20px;
                flex-wrap: wrap;
            }

            .merii-form-group {
                flex: 1;
                min-width: 200px;
            }

            .merii-form-group-full {
                flex: 0 0 100%;
            }

            .merii-form-group label {
                display: block;
                font-weight: 600;
                margin-bottom: 8px;
                color: #333;
                font-size: 14px;
            }

            .merii-form-input {
                width: 100%;
                padding: 10px 12px;
                border: 1px solid #ddd;
                border-radius: 4px;
                font-size: 14px;
                transition: border-color 0.3s ease;
                box-sizing: border-box;
            }

            .merii-form-input:focus {
                outline: none;
                border-color: #007cba;
                box-shadow: 0 0 0 2px rgba(0, 124, 186, 0.1);
            }

            .merii-form-input[type="file"] {
                padding: 8px 12px;
            }

            .merii-form-group small {
                display: block;
                margin-top: 5px;
                color: #666;
                font-size: 12px;
            }

            /* Checkbox Styles */
            .merii-checkbox-label {
                display: flex;
                align-items: center;
                gap: 10px;
                cursor: pointer;
                font-weight: normal !important;
                margin-bottom: 8px !important;
            }

            .merii-checkbox-label input[type="checkbox"] {
                width: auto !important;
                margin: 0 !important;
                transform: scale(1.2);
            }

            /* Empty State */
            .merii-empty-state {
                text-align: center;
                padding: 40px 20px;
                color: #666;
            }

            .merii-empty-state p {
                margin: 10px 0;
            }

            /* Warning Message */
            .merii-warning-message {
                background: #fff3cd;
                border: 1px solid #ffeaa7;
                border-radius: 4px;
                padding: 15px;
                margin: 10px 0;
            }

            .merii-warning-message p {
                margin: 8px 0;
            }

            /* Notice Styles */
            .products-notice {
                padding: 12px 16px;
                margin: 10px 0;
                border-radius: 4px;
                font-weight: 500;
            }

            .products-notice-success {
                background: #d4edda;
                color: #155724;
                border: 1px solid #c3e6cb;
            }

            .products-notice-error {
                background: #f8d7da;
                color: #721c24;
                border: 1px solid #f5c6cb;
            }

            .products-notice-info {
                background: #d1ecf1;
                color: #0c5460;
                border: 1px solid #bee5eb;
            }

            /* Loading States */
            .loading-spinner {
                display: inline-block;
                margin-right: 10px;
                width: 16px;
                height: 16px;
                border: 2px solid #f3f3f3;
                border-top: 2px solid #007cba;
                border-radius: 50%;
                animation: spin 1s linear infinite;
            }

            @keyframes spin {
                0% { transform: rotate(0deg); }
                100% { transform: rotate(360deg); }
            }

            /* Responsive */
            @media (max-width: 768px) {
                .merii-products-actions {
                    flex-direction: column;
                }

                .merii-action-btn {
                    width: 100%;
                    text-align: center;
                }

                .merii-popup-content {
                    width: 95%;
                    margin: 20px;
                }

                .merii-classifications-grid,
                .merii-products-grid {
                    grid-template-columns: 1fr;
                }

                .merii-form-row {
                    flex-direction: column;
                }

                .merii-form-group {
                    min-width: auto;
                }

                .product-actions {
                    flex-direction: column;
                }

                .product-actions .merii-btn-small {
                    width: 100%;
                }
            }
        </style>
        <?php
    }

    /**
     * Render AJAX JavaScript - Enhanced version using your AJAX handlers
     */
    private function render_ajax_javascript( $user_business, $business_currency, $currency_symbol ) {
        ?>
        <script>
            // Global variables
            window.meriiProductsAjax = {
                businessId: <?php echo $user_business->ID; ?>,
                businessCurrency: '<?php echo esc_js( $business_currency ); ?>',
                currencySymbol: '<?php echo esc_js( $currency_symbol ); ?>',
                currentDeleteProductId: null,
                currentDeleteClassificationId: null
            };

            // Utility Functions
            function showProductsNotice(message, type = 'info') {
                const noticeArea = jQuery('#products-notice-area');
                const noticeClass = 'products-notice-' + type;
                const noticeHtml = `<div class="products-notice ${noticeClass}">${message}</div>`;
                noticeArea.html(noticeHtml);
                
                // Auto-hide after 5 seconds
                setTimeout(() => {
                    noticeArea.fadeOut(300, () => noticeArea.html(''));
                    noticeArea.show();
                }, 5000);
            }

            function updateProductsCount(count) {
                jQuery('#products-count').text(count);
            }

            function updateClassificationsCount(count) {
                jQuery('#classifications-count').text(count);
            }

            // PRODUCT MANAGEMENT FUNCTIONS

            function meriiShowAddProduct() {
                document.getElementById('merii-add-product-popup').style.display = 'block';
                document.body.style.overflow = 'hidden';
                setTimeout(() => {
                    document.getElementById('product_title').focus();
                }, 100);
            }

            function meriiEditProduct(productId) {
                const productCard = jQuery(`.merii-product-card[data-id="${productId}"]`);
                
                if (productCard.length) {
                    // Fill form with data attributes
                    document.getElementById('edit_product_id').value = productId;
                    document.getElementById('edit_product_title').value = productCard.data('title');
                    document.getElementById('edit_product_description').value = productCard.data('description');
                    document.getElementById('edit_product_price').value = productCard.data('price');
                    document.getElementById('edit_product_sale_price').value = productCard.data('sale-price') || '';
                    document.getElementById('edit_product_stock').value = productCard.data('stock');
                    document.getElementById('edit_product_featured').checked = productCard.data('featured') == '1';
                    document.getElementById('edit_product_sku').value = productCard.data('sku') || '';
                    document.getElementById('edit_product_classification').value = productCard.data('classification-id') || '';
                    
                    document.getElementById('merii-edit-product-popup').style.display = 'block';
                    document.body.style.overflow = 'hidden';
                    setTimeout(() => {
                        document.getElementById('edit_product_title').focus();
                        document.getElementById('edit_product_title').select();
                    }, 100);
                }
            }

            function meriiDeleteProduct(productId, productName) {
                window.meriiProductsAjax.currentDeleteProductId = productId;
                document.getElementById('delete_product_name').textContent = productName;
                document.getElementById('merii-delete-product-popup').style.display = 'block';
                document.body.style.overflow = 'hidden';
            }

            function meriiConfirmDeleteProduct() {
                const productId = window.meriiProductsAjax.currentDeleteProductId;
                if (!productId) return;

                const deleteButton = jQuery('.merii-btn-danger');
                deleteButton.prop('disabled', true).html('<span class="loading-spinner"></span>Deleting...');

                jQuery.post(meriiPOSAjax.ajaxUrl, {
                    action: 'merii_product_actions',
                    product_action: 'delete',
                    product_id: productId,
                    security: meriiPOSAjax.nonce
                }, function(response) {
                    if (response.success) {
                        // Remove product card from grid
                        const productCard = jQuery(`.merii-product-card[data-id="${productId}"]`);
                        productCard.fadeOut(300, function() {
                            jQuery(this).remove();
                            
                            // Update count
                            const remainingProducts = jQuery('.merii-product-card').length;
                            updateProductsCount(remainingProducts);
                            
                            // Show empty state if no products
                            if (remainingProducts === 0) {
                                jQuery('#products-grid-container').html(`
                                    <div class="merii-empty-state" id="products-empty-state">
                                        <p>No products found for your business.</p>
                                        <p><em>Create your first product to start selling!</em></p>
                                    </div>
                                `);
                            }
                        });
                        
                        meriiClosePopup('merii-delete-product-popup');
                        showProductsNotice(response.data.message, 'success');
                    } else {
                        showProductsNotice(response.data.message, 'error');
                    }
                    
                    deleteButton.prop('disabled', false).html('🗑️ Delete Product');
                }).fail(function() {
                    showProductsNotice('Network error. Please try again.', 'error');
                    deleteButton.prop('disabled', false).html('🗑️ Delete Product');
                });
            }

            // CLASSIFICATION MANAGEMENT FUNCTIONS

            function meriiShowManageClassifications() {
                // Load current classifications into manage popup
                const currentClassifications = jQuery('#merii-classifications-grid').html();
                jQuery('#manage-classifications-content').html(`
                    <div class="merii-classifications-list">
                        ${currentClassifications}
                    </div>
                `);
                
                document.getElementById('merii-manage-classifications-popup').style.display = 'block';
                document.body.style.overflow = 'hidden';
            }

            function meriiShowAddClassification() {
                document.getElementById('merii-add-classification-popup').style.display = 'block';
                document.body.style.overflow = 'hidden';
                setTimeout(() => {
                    document.getElementById('classification_name').focus();
                }, 100);
            }

            function meriiEditClassification(id, name) {
                document.getElementById('edit_classification_id').value = id;
                document.getElementById('edit_classification_name').value = name;
                document.getElementById('merii-edit-classification-popup').style.display = 'block';
                document.body.style.overflow = 'hidden';
                setTimeout(() => {
                    document.getElementById('edit_classification_name').focus();
                    document.getElementById('edit_classification_name').select();
                }, 100);
            }

            function meriiDeleteClassification(id, name) {
                window.meriiProductsAjax.currentDeleteClassificationId = id;
                document.getElementById('delete_classification_name').textContent = name;
                document.getElementById('merii-delete-classification-popup').style.display = 'block';
                document.body.style.overflow = 'hidden';
            }

            function meriiConfirmDeleteClassification() {
                const classificationId = window.meriiProductsAjax.currentDeleteClassificationId;
                if (!classificationId) return;

                const deleteButton = jQuery('#merii-delete-classification-popup .merii-btn-danger');
                deleteButton.prop('disabled', true).html('<span class="loading-spinner"></span>Deleting...');

                jQuery.post(meriiPOSAjax.ajaxUrl, {
                    action: 'merii_classification_actions',
                    classification_action: 'delete',
                    classification_id: classificationId,
                    security: meriiPOSAjax.nonce
                }, function(response) {
                    if (response.success) {
                        // Remove classification card from grid
                        const classificationCard = jQuery(`.merii-classification-card[data-id="${classificationId}"]`);
                        classificationCard.fadeOut(300, function() {
                            jQuery(this).remove();
                            
                            // Update count
                            const remainingClassifications = jQuery('.merii-classification-card').length;
                            updateClassificationsCount(remainingClassifications);
                            
                            // Show empty state if no classifications
                            if (remainingClassifications === 0) {
                                jQuery('#classifications-grid-container').html(`
                                    <div class="merii-empty-state" id="classifications-empty-state">
                                        <p>No classifications found for your business.</p>
                                        <p><em>Create your first classification to organize your products!</em></p>
                                    </div>
                                `);
                            }
                        });
                        
                        // Also update dropdowns in product forms
                        updateClassificationDropdowns();
                        
                        meriiClosePopup('merii-delete-classification-popup');
                        showProductsNotice(response.data.message, 'success');
                    } else {
                        showProductsNotice(response.data.message, 'error');
                    }
                    
                    deleteButton.prop('disabled', false).html('🗑️ Delete Classification');
                }).fail(function() {
                    showProductsNotice('Network error. Please try again.', 'error');
                    deleteButton.prop('disabled', false).html('🗑️ Delete Classification');
                });
            }

            // POPUP MANAGEMENT FUNCTIONS

            function meriiClosePopup(popupId) {
                document.getElementById(popupId).style.display = 'none';
                document.body.style.overflow = 'auto';
                
                // Clear forms when closing
                const forms = document.querySelectorAll('#' + popupId + ' form');
                forms.forEach(form => {
                    const inputs = form.querySelectorAll('input[type="text"], input[type="number"], textarea');
                    inputs.forEach(input => {
                        if (!input.id.includes('_id') && input.name !== 'product_id' && input.name !== 'classification_id') {
                            input.value = '';
                        }
                    });
                    
                    const checkboxes = form.querySelectorAll('input[type="checkbox"]');
                    checkboxes.forEach(checkbox => checkbox.checked = false);
                    
                    const selects = form.querySelectorAll('select');
                    selects.forEach(select => select.selectedIndex = 0);
                    
                    const fileInputs = form.querySelectorAll('input[type="file"]');
                    fileInputs.forEach(fileInput => fileInput.value = '');
                });
            }

            // AJAX FORM HANDLERS

            function setupAjaxForms() {
                // Add Product Form
                jQuery('#merii-add-product-form').on('submit', function(e) {
    e.preventDefault();
    
    const form = jQuery(this);
    const submitButton = form.find('button[type="submit"]');
    
    // Get form data with correct parameter names - FIXED featured handling
    const productData = {
        action: 'merii_product_actions',
        product_action: 'add',
        business_id: window.meriiProductsAjax.businessId,
        product_name: form.find('[name="product_title"]').val(),
        product_description: form.find('[name="product_description"]').val(),
        product_price: form.find('[name="product_price"]').val(),
        product_sale_price: form.find('[name="product_sale_price"]').val(),
        product_classification: form.find('[name="product_classification"]').val(),
        product_stock: form.find('[name="product_stock"]').val(),
        product_sku: form.find('[name="product_sku"]').val(),
        product_currency: window.meriiProductsAjax.businessCurrency,
        security: meriiPOSAjax.nonce
    };
    
    // FIXED: Properly handle featured checkbox - always send the value
    if (form.find('[name="product_featured"]').is(':checked')) {
        productData.product_featured = '1';
    } else {
        productData.product_featured = '0'; // Explicitly send 0 when unchecked
    }
    
    // Handle file upload separately if there's an image
    const imageFile = form.find('[name="product_image"]')[0].files[0];
    
    if (imageFile) {
        // Use FormData if there's an image
        const formData = new FormData();
        Object.keys(productData).forEach(key => {
            formData.append(key, productData[key]);
        });
        formData.append('product_image', imageFile);
        
        submitButton.prop('disabled', true).html('<span class="loading-spinner"></span>Saving...');
        
        jQuery.ajax({
            url: meriiPOSAjax.ajaxUrl,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: handleAddSuccess,
            error: handleAddError
        });
    } else {
        // Use regular POST if no image
        submitButton.prop('disabled', true).html('<span class="loading-spinner"></span>Saving...');
        
        jQuery.post(meriiPOSAjax.ajaxUrl, productData)
            .done(handleAddSuccess)
            .fail(handleAddError);
    }
    
    function handleAddSuccess(response) {
        console.log('Add Product Response:', response);
        
        if (response.success) {
            // Create product object for grid update
            const newProduct = {
                id: response.data.product.id,
                name: productData.product_name,
                description: productData.product_description,
                price: productData.product_price,
                sale_price: productData.product_sale_price,
                stock: productData.product_stock,
                featured: productData.product_featured, // FIXED: Use the correct value
                sku: productData.product_sku,
                classification_id: productData.product_classification,
                classification_name: form.find('[name="product_classification"] option:selected').text(),
                currency: productData.product_currency,
                image_url: response.data.product.image_url || null
            };
            
            addProductCardToGrid(newProduct);
            meriiClosePopup('merii-add-product-popup');
            showProductsNotice(response.data.message, 'success');
        } else {
            showProductsNotice(response.data.message || 'Failed to create product', 'error');
        }
        
        submitButton.prop('disabled', false).html('💾 Save Product');
    }
    
    function handleAddError(xhr, status, error) {
        console.error('Add Product AJAX Error:', xhr.status, xhr.responseText, error);
        showProductsNotice('Network error: ' + (xhr.status || 'Unknown error'), 'error');
        submitButton.prop('disabled', false).html('💾 Save Product');
    }
});
                // Edit Product Form
                jQuery('#merii-edit-product-form').on('submit', function(e) {
    e.preventDefault();
    
    const form = jQuery(this);
    const submitButton = form.find('button[type="submit"]');
    
    // Get form data as regular object - FIXED featured handling
    const productData = {
        action: 'merii_product_actions',
        product_action: 'edit',
        product_id: document.getElementById('edit_product_id').value,
        product_name: form.find('[name="product_title"]').val(),
        product_description: form.find('[name="product_description"]').val(),
        product_price: form.find('[name="product_price"]').val(),
        product_sale_price: form.find('[name="product_sale_price"]').val(),
        product_classification: form.find('[name="product_classification"]').val(),
        product_stock: form.find('[name="product_stock"]').val(),
        product_sku: form.find('[name="product_sku"]').val(),
        security: meriiPOSAjax.nonce
    };
    
    // FIXED: Properly handle featured checkbox - always send the value
    if (form.find('[name="product_featured"]').is(':checked')) {
        productData.product_featured = '1';
    } else {
        productData.product_featured = '0'; // Explicitly send 0 when unchecked
    }
    
    // Handle file upload separately if there's an image
    const imageFile = form.find('[name="product_image"]')[0].files[0];
    
    if (imageFile) {
        // Use FormData if there's an image
        const formData = new FormData();
        Object.keys(productData).forEach(key => {
            formData.append(key, productData[key]);
        });
        formData.append('product_image', imageFile);
        
        submitButton.prop('disabled', true).html('<span class="loading-spinner"></span>Updating...');
        
        jQuery.ajax({
            url: meriiPOSAjax.ajaxUrl,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: handleEditSuccess,
            error: handleEditError
        });
    } else {
        // Use regular POST if no image
        submitButton.prop('disabled', true).html('<span class="loading-spinner"></span>Updating...');
        
        jQuery.post(meriiPOSAjax.ajaxUrl, productData)
            .done(handleEditSuccess)
            .fail(handleEditError);
    }
    
    function handleEditSuccess(response) {
        if (response.success) {
            // Update product card in grid with FIXED featured value
            const updatedProduct = {
                id: productData.product_id,
                name: productData.product_name,
                description: productData.product_description,
                price: productData.product_price,
                sale_price: productData.product_sale_price,
                stock: productData.product_stock,
                featured: productData.product_featured, // FIXED: Use the correct value
                sku: productData.product_sku,
                classification_id: productData.product_classification,
                classification_name: form.find('[name="product_classification"] option:selected').text(),
                image_url: response.data.product.image_url || null
            };
            
            updateProductCardInGrid(updatedProduct);
            meriiClosePopup('merii-edit-product-popup');
            showProductsNotice(response.data.message, 'success');
        } else {
            showProductsNotice(response.data.message, 'error');
        }
        
        submitButton.prop('disabled', false).html('💾 Update Product');
    }
    
    function handleEditError(xhr, status, error) {
        console.error('Edit Product AJAX Error:', xhr.status, xhr.responseText, error);
        showProductsNotice('Network error: ' + (xhr.status || 'Unknown error'), 'error');
        submitButton.prop('disabled', false).html('💾 Update Product');
    }
});

                // Add Classification Form
                jQuery('#merii-add-classification-form').on('submit', function(e) {
                    e.preventDefault();
                    
                    const form = jQuery(this);
                    const submitButton = form.find('button[type="submit"]');
                    
                    submitButton.prop('disabled', true).html('<span class="loading-spinner"></span>Saving...');
                    
                    jQuery.post(meriiPOSAjax.ajaxUrl, {
                        action: 'merii_classification_actions',
                        classification_action: 'add',
                        business_id: window.meriiProductsAjax.businessId,
                        classification_name: form.find('[name="classification_name"]').val(),
                        security: meriiPOSAjax.nonce
                    }, function(response) {
                        if (response.success) {
                            // Add new classification card to grid
                            addClassificationCardToGrid(response.data.classification);
                            
                            // Update dropdowns in product forms
                            updateClassificationDropdowns();
                            
                            meriiClosePopup('merii-add-classification-popup');
                            showProductsNotice(response.data.message, 'success');
                        } else {
                            showProductsNotice(response.data.message, 'error');
                        }
                        
                        submitButton.prop('disabled', false).html('💾 Save Classification');
                    }).fail(function() {
                        showProductsNotice('Network error. Please try again.', 'error');
                        submitButton.prop('disabled', false).html('💾 Save Classification');
                    });
                });

                // Edit Classification Form
                jQuery('#merii-edit-classification-form').on('submit', function(e) {
                    e.preventDefault();
                    
                    const form = jQuery(this);
                    const submitButton = form.find('button[type="submit"]');
                    
                    submitButton.prop('disabled', true).html('<span class="loading-spinner"></span>Updating...');
                    
                    jQuery.post(meriiPOSAjax.ajaxUrl, {
                        action: 'merii_classification_actions',
                        classification_action: 'edit',
                        classification_id: form.find('[name="classification_id"]').val(),
                        classification_name: form.find('[name="classification_name"]').val(),
                        security: meriiPOSAjax.nonce
                    }, function(response) {
                        if (response.success) {
                            // Update classification card in grid
                            updateClassificationCardInGrid(response.data.classification);
                            
                            // Update dropdowns in product forms
                            updateClassificationDropdowns();
                            
                            meriiClosePopup('merii-edit-classification-popup');
                            showProductsNotice(response.data.message, 'success');
                        } else {
                            showProductsNotice(response.data.message, 'error');
                        }
                        
                        submitButton.prop('disabled', false).html('💾 Update Classification');
                    }).fail(function() {
                        showProductsNotice('Network error. Please try again.', 'error');
                        submitButton.prop('disabled', false).html('💾 Update Classification');
                    });
                });
            }

            // GRID UPDATE FUNCTIONS

            function addProductCardToGrid(product) {
                // Remove empty state if exists
                jQuery('#products-empty-state').remove();
                
                // Ensure grid exists
                if (jQuery('#merii-products-grid').length === 0) {
                    jQuery('#products-grid-container').html('<div class="merii-products-grid" id="merii-products-grid"></div>');
                }
                
                const currencySymbol = window.meriiProductsAjax.currencySymbol;
                const productCard = createProductCardHTML(product, currencySymbol);
                
                jQuery('#merii-products-grid').append(productCard);
                
                // Update count
                const newCount = jQuery('.merii-product-card').length;
                updateProductsCount(newCount);
                
                // Animate new card
                jQuery(`.merii-product-card[data-id="${product.id}"]`).hide().fadeIn(300);
            }

            function updateProductCardInGrid(product) {
                const currencySymbol = window.meriiProductsAjax.currencySymbol;
                const productCard = createProductCardHTML(product, currencySymbol);
                
                jQuery(`.merii-product-card[data-id="${product.id}"]`).replaceWith(productCard);
                
                // Animate updated card
                jQuery(`.merii-product-card[data-id="${product.id}"]`).hide().fadeIn(300);
            }

            function createProductCardHTML(product, currencySymbol) {
                const regularPrice = parseFloat(product.price || 0);
                const salePrice = parseFloat(product.sale_price || 0);
                const hasImage = product.image_url && product.image_url !== '';
                const classificationName = product.classification_name || 'No Category';
                const stockClass = product.stock || 'in_stock';
                const stockIcon = stockClass === 'in_stock' ? '✅' : (stockClass === 'out_of_stock' ? '❌' : '⏳');
                const stockLabel = stockClass.replace('_', ' ');
                
                let priceHTML = '';
                if (salePrice > 0) {
                    priceHTML = `
                        <span class="regular-price">${currencySymbol}${regularPrice.toFixed(2)}</span>
                        <span class="sale-price">${currencySymbol}${salePrice.toFixed(2)}</span>
                    `;
                } else {
                    priceHTML = `<span class="current-price">${currencySymbol}${regularPrice.toFixed(2)}</span>`;
                }
                
                return `
                    <div class="merii-product-card" data-id="${product.id}" 
                         data-title="${product.name || ''}"
                         data-description="${product.description || ''}"
                         data-price="${regularPrice}"
                         data-sale-price="${salePrice}"
                         data-stock="${stockClass}"
                         data-featured="${product.featured ? '1' : '0'}"
                         data-sku="${product.sku || ''}"
                         data-classification-id="${product.classification_id || ''}">
                        <div class="product-image">
                            ${hasImage ? 
                                `<img src="${product.image_url}" alt="${product.name}">` : 
                                '<div class="no-image">📦</div>'
                            }
                        </div>
                        <div class="product-info">
                            <h4>${product.name || 'Untitled Product'}</h4>
                            <div class="product-price">${priceHTML}</div>
                            <div class="product-meta">
                                <span class="classification" data-classification-id="${product.classification_id || ''}">
                                    🏷️ ${classificationName}
                                </span>
                                <span class="stock stock-${stockClass}">
                                    ${stockIcon} ${stockLabel.charAt(0).toUpperCase() + stockLabel.slice(1)}
                                </span>
                                ${product.featured ? '<span class="featured">⭐ Featured</span>' : ''}
                                ${product.sku ? `<span class="sku">SKU: ${product.sku}</span>` : ''}
                            </div>
                            <div class="product-actions">
                                <button type="button" class="merii-btn-small merii-btn-edit" onclick="meriiEditProduct(${product.id})">
                                    ✏️ Edit
                                </button>
                                <button type="button" class="merii-btn-small merii-btn-delete" onclick="meriiDeleteProduct(${product.id}, '${product.name || 'Untitled'}')">
                                    🗑️ Delete
                                </button>
                            </div>
                        </div>
                    </div>
                `;
            }

            function addClassificationCardToGrid(classification) {
                // Remove empty state if exists
                jQuery('#classifications-empty-state').remove();
                
                // Ensure grid exists
                if (jQuery('#merii-classifications-grid').length === 0) {
                    jQuery('#classifications-grid-container').html('<div class="merii-classifications-grid" id="merii-classifications-grid"></div>');
                }
                
                const classificationCard = `
                    <div class="merii-classification-card" data-id="${classification.id}">
                        <div class="classification-info">
                            <strong>${classification.name}</strong>
                            <small>ID: ${classification.id}</small>
                        </div>
                        <div class="classification-actions">
                            <button type="button" class="merii-btn-small merii-btn-edit" onclick="meriiEditClassification(${classification.id}, '${classification.name}')">
                                ✏️ Edit
                            </button>
                            <button type="button" class="merii-btn-small merii-btn-delete" onclick="meriiDeleteClassification(${classification.id}, '${classification.name}')">
                                🗑️ Delete
                            </button>
                        </div>
                    </div>
                `;
                
                jQuery('#merii-classifications-grid').append(classificationCard);
                
                // Update count
                const newCount = jQuery('.merii-classification-card').length;
                updateClassificationsCount(newCount);
                
                // Animate new card
                jQuery(`.merii-classification-card[data-id="${classification.id}"]`).hide().fadeIn(300);
            }

            function updateClassificationCardInGrid(classification) {
                const classificationCard = jQuery(`.merii-classification-card[data-id="${classification.id}"]`);
                
                // Update the title
                classificationCard.find('.classification-info strong').text(classification.name);
                
                // Update onclick handlers
                classificationCard.find('.merii-btn-edit').attr('onclick', `meriiEditClassification(${classification.id}, '${classification.name}')`);
                classificationCard.find('.merii-btn-delete').attr('onclick', `meriiDeleteClassification(${classification.id}, '${classification.name}')`);
                
                // Animate updated card
                classificationCard.hide().fadeIn(300);
            }

            function updateClassificationDropdowns() {
                // Get current classifications from grid
                const classifications = [];
                jQuery('.merii-classification-card').each(function() {
                    const id = jQuery(this).data('id');
                    const name = jQuery(this).find('.classification-info strong').text();
                    classifications.push({id: id, name: name});
                });
                
                // Update both product form dropdowns
                const dropdowns = ['#product_classification', '#edit_product_classification'];
                dropdowns.forEach(selector => {
                    const dropdown = jQuery(selector);
                    const currentValue = dropdown.val();
                    
                    // Clear and rebuild options
                    dropdown.html('<option value="">-- No Classification --</option>');
                    
                    classifications.forEach(classification => {
                        dropdown.append(`<option value="${classification.id}">${classification.name}</option>`);
                    });
                    
                    // Restore selected value if it still exists
                    if (currentValue && classifications.find(c => c.id == currentValue)) {
                        dropdown.val(currentValue);
                    }
                });
            }

            // FORM VALIDATION

            function setupFormValidation() {
                // Price validation for add product form
                const addPriceInput = document.getElementById('product_price');
                const addSalePriceInput = document.getElementById('product_sale_price');
                
                if (addSalePriceInput) {
                    addSalePriceInput.addEventListener('input', function() {
                        const regularPrice = parseFloat(addPriceInput.value) || 0;
                        const salePrice = parseFloat(this.value) || 0;
                        
                        if (salePrice > 0 && salePrice >= regularPrice) {
                            this.setCustomValidity('Sale price must be lower than regular price');
                            this.style.borderColor = '#d63638';
                        } else {
                            this.setCustomValidity('');
                            this.style.borderColor = '';
                        }
                    });
                }
                
                // Price validation for edit product form
                const editPriceInput = document.getElementById('edit_product_price');
                const editSalePriceInput = document.getElementById('edit_product_sale_price');
                
                if (editSalePriceInput) {
                    editSalePriceInput.addEventListener('input', function() {
                        const regularPrice = parseFloat(editPriceInput.value) || 0;
                        const salePrice = parseFloat(this.value) || 0;
                        
                        if (salePrice > 0 && salePrice >= regularPrice) {
                            this.setCustomValidity('Sale price must be lower than regular price');
                            this.style.borderColor = '#d63638';
                        } else {
                            this.setCustomValidity('');
                            this.style.borderColor = '';
                        }
                    });
                }
            }

            // EVENT LISTENERS

            function setupEventListeners() {
                // Close popup when clicking outside
                jQuery(document).on('click', function(e) {
                    if (jQuery(e.target).hasClass('merii-popup-overlay')) {
                        const popup = jQuery(e.target).closest('.merii-popup');
                        meriiClosePopup(popup.attr('id'));
                    }
                });

                // Handle escape key
                jQuery(document).on('keydown', function(e) {
                    if (e.key === 'Escape') {
                        const openPopups = jQuery('.merii-popup[style*="block"]');
                        openPopups.each(function() {
                            meriiClosePopup(jQuery(this).attr('id'));
                        });
                    }
                });

                // File upload preview (optional enhancement)
                function setupImagePreview(inputId) {
                    const input = document.getElementById(inputId);
                    if (input) {
                        input.addEventListener('change', function(e) {
                            const file = e.target.files[0];
                            if (file) {
                                // Could add image preview here if needed
                                console.log('Image selected:', file.name);
                            }
                        });
                    }
                }

                // Initialize image preview for both forms
                setupImagePreview('product_image');
                setupImagePreview('edit_product_image');
            }

            // INITIALIZATION

            jQuery(document).ready(function($) {
                console.log('🚀 Merii Products AJAX System Initialized');
                
                // Initialize all components
                setupAjaxForms();
                setupFormValidation();
                setupEventListeners();
                
                // Log current state
                console.log('Business ID:', window.meriiProductsAjax.businessId);
                console.log('Currency:', window.meriiProductsAjax.businessCurrency, window.meriiProductsAjax.currencySymbol);
                console.log('Products Count:', $('#products-count').text());
                console.log('Classifications Count:', $('#classifications-count').text());
            });

            // Make functions globally accessible for onclick handlers
            window.meriiShowAddProduct = meriiShowAddProduct;
            window.meriiEditProduct = meriiEditProduct;
            window.meriiDeleteProduct = meriiDeleteProduct;
            window.meriiConfirmDeleteProduct = meriiConfirmDeleteProduct;
            window.meriiShowManageClassifications = meriiShowManageClassifications;
            window.meriiShowAddClassification = meriiShowAddClassification;
            window.meriiEditClassification = meriiEditClassification;
            window.meriiDeleteClassification = meriiDeleteClassification;
            window.meriiConfirmDeleteClassification = meriiConfirmDeleteClassification;
            window.meriiClosePopup = meriiClosePopup;
            
            // Debug function
            window.debugProductsSystem = function() {
                console.log('=== Merii Products System Debug ===');
                console.log('Business ID:', window.meriiProductsAjax.businessId);
                console.log('Currency:', window.meriiProductsAjax.businessCurrency, window.meriiProductsAjax.currencySymbol);
                console.log('AJAX URL:', meriiPOSAjax.ajaxUrl);
                console.log('Nonce:', meriiPOSAjax.nonce);
                console.log('Products on page:', jQuery('.merii-product-card').length);
                console.log('Classifications on page:', jQuery('.merii-classification-card').length);
                console.log('Open popups:', jQuery('.merii-popup[style*="block"]').length);
            };
        </script>
        <?php
    }

    /**
     * Render success message
     */
    public function render_success_message( $message ) {
        return '<div class="merii-pos-success" style="padding: 15px; background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; border-radius: 4px; margin-bottom: 20px; font-weight: 500;">' . esc_html( $message ) . '</div>';
    }

    /**
     * Render error message
     */
    public function render_error_message( $message ) {
        return '<div class="merii-pos-error" style="padding: 15px; background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; border-radius: 4px; margin-bottom: 20px; font-weight: 500;">' . esc_html( $message ) . '</div>';
    }
}
