/**
 * Merii RCM - Client-side QR Code Generator
 * Uses QRCode.js library for reliable QR code generation
 * 
 * @package Merii_RCM
 * @version 1.0.0
 * @file includes/qr-code-generator.js
 */

(function($) {
    'use strict';

    // QR Code generation configuration
    const QRConfig = {
        size: 300,
        level: 'M', // Error correction level
        background: '#ffffff',
        foreground: '#000000',
        margin: 2
    };

    // Main QR Code Generator object
    window.MeriiQRGenerator = {
        
        // Initialize the QR code system
        init: function() {
            console.log('Merii QR Code Generator initialized');
            this.bindEvents();
            this.generateAllQRCodes();
        },

        // Bind event listeners
        bindEvents: function() {
            // Regenerate button
            $(document).on('click', '.merii-regenerate-qr-codes', this.regenerateAllQRCodes.bind(this));
            
            // Individual QR code generation
            $(document).on('click', '.merii-generate-single-qr', this.generateSingleQRCode.bind(this));
            
            // Download QR code
            $(document).on('click', '.merii-download-qr', this.downloadQRCode.bind(this));
        },

        // Generate all QR codes on page load
        generateAllQRCodes: function() {
            const self = this;
            $('.merii-qr-placeholder').each(function() {
                const $placeholder = $(this);
                const url = $placeholder.data('url');
                const tableId = $placeholder.data('table-id');
                const tableNumber = $placeholder.data('table-number');
                
                if (url && tableId) {
                    self.generateQRCodeElement($placeholder, url, tableId, tableNumber);
                }
            });
        },

        // Generate QR code for a specific element
        generateQRCodeElement: function($container, url, tableId, tableNumber) {
            const self = this;
            
            // Clear existing content
            $container.html('<div class="qr-generating">Generating QR Code...</div>');
            
            try {
                // Create canvas element
                const canvas = document.createElement('canvas');
                const canvasId = 'qr-canvas-' + tableId;
                canvas.id = canvasId;
                canvas.width = QRConfig.size;
                canvas.height = QRConfig.size;
                
                // Generate QR code using QRCode.js
                QRCode.toCanvas(canvas, url, {
                    width: QRConfig.size,
                    height: QRConfig.size,
                    margin: QRConfig.margin,
                    color: {
                        dark: QRConfig.foreground,
                        light: QRConfig.background
                    },
                    errorCorrectionLevel: QRConfig.level
                }, function(error) {
                    if (error) {
                        console.error('QR Code generation failed:', error);
                        $container.html('<div class="qr-error">❌ QR Generation Failed</div>');
                        return;
                    }
                    
                    // Success - display the QR code
                    const $qrWrapper = $('<div class="merii-qr-wrapper"></div>');
                    const $qrCanvas = $(canvas);
                    
                    // Style the canvas
                    $qrCanvas.css({
                        'max-width': '200px',
                        'height': 'auto',
                        'border': '1px solid #ddd',
                        'border-radius': '4px',
                        'background': '#fff'
                    });
                    
                    $qrWrapper.append($qrCanvas);
                    
                    // Add label
                    const $label = $('<p style="font-size: 12px; color: #666; margin-top: 10px;">QR Code for Table ' + tableNumber + '</p>');
                    $qrWrapper.append($label);
                    
                    // Replace placeholder content
                    $container.html($qrWrapper);
                    
                    // Store canvas data for download
                    $container.data('qr-canvas', canvas);
                    
                    // Enable download button
                    $container.closest('.merii-table-card').find('.merii-download-qr').prop('disabled', false);
                    
                    console.log('QR Code generated successfully for table ' + tableNumber);
                });
                
            } catch (error) {
                console.error('QR Code generation error:', error);
                $container.html('<div class="qr-error">❌ QR Generation Error</div>');
            }
        },

        // Regenerate all QR codes
        regenerateAllQRCodes: function(e) {
            if (e) {
                e.preventDefault();
            }
            
            const $button = $(e.target);
            const originalText = $button.text();
            
            // Show loading state
            $button.text('🔄 Regenerating...').prop('disabled', true);
            
            // Clear all existing QR codes
            $('.merii-qr-placeholder').html('<div class="qr-generating">Regenerating...</div>');
            
            // Regenerate all
            const self = this;
            setTimeout(function() {
                self.generateAllQRCodes();
                $button.text(originalText).prop('disabled', false);
                
                // Show success message
                self.showNotification('✅ QR codes regenerated successfully!', 'success');
            }, 500);
        },

        // Generate single QR code
        generateSingleQRCode: function(e) {
            e.preventDefault();
            
            const $button = $(e.target);
            const $card = $button.closest('.merii-table-card');
            const $placeholder = $card.find('.merii-qr-placeholder');
            const url = $placeholder.data('url');
            const tableId = $placeholder.data('table-id');
            const tableNumber = $placeholder.data('table-number');
            
            if (url && tableId) {
                this.generateQRCodeElement($placeholder, url, tableId, tableNumber);
            }
        },

        // Download QR code as PNG
        downloadQRCode: function(e) {
            e.preventDefault();
            
            const $button = $(e.target);
            const $card = $button.closest('.merii-table-card');
            const $placeholder = $card.find('.merii-qr-placeholder');
            const canvas = $placeholder.data('qr-canvas');
            const tableNumber = $placeholder.data('table-number');
            
            if (!canvas) {
                this.showNotification('❌ QR code not ready for download', 'error');
                return;
            }
            
            try {
                // Convert canvas to blob and download
                canvas.toBlob(function(blob) {
                    const url = URL.createObjectURL(blob);
                    const link = document.createElement('a');
                    link.href = url;
                    link.download = 'table-' + tableNumber + '-qr-code.png';
                    document.body.appendChild(link);
                    link.click();
                    document.body.removeChild(link);
                    URL.revokeObjectURL(url);
                }, 'image/png', 1.0);
                
                this.showNotification('📥 QR code downloaded successfully!', 'success');
                
            } catch (error) {
                console.error('Download error:', error);
                this.showNotification('❌ Download failed', 'error');
            }
        },

        // Show notification message
        showNotification: function(message, type) {
            const $notification = $('<div class="merii-qr-notification merii-qr-notification-' + type + '">' + message + '</div>');
            
            $notification.css({
                'position': 'fixed',
                'top': '20px',
                'right': '20px',
                'z-index': '999999',
                'background': type === 'success' ? '#d4edda' : '#f8d7da',
                'color': type === 'success' ? '#155724' : '#721c24',
                'border': '1px solid ' + (type === 'success' ? '#c3e6cb' : '#f5c6cb'),
                'border-radius': '6px',
                'padding': '15px 20px',
                'max-width': '400px',
                'box-shadow': '0 4px 12px rgba(0,0,0,0.15)',
                'font-weight': '500'
            });
            
            $('body').append($notification);
            
            // Auto remove after 4 seconds
            setTimeout(function() {
                $notification.fadeOut(300, function() {
                    $(this).remove();
                });
            }, 4000);
        },

        // Utility: Convert data URL to blob
        dataURLtoBlob: function(dataURL) {
            const arr = dataURL.split(',');
            const mime = arr[0].match(/:(.*?);/)[1];
            const bstr = atob(arr[1]);
            let n = bstr.length;
            const u8arr = new Uint8Array(n);
            while (n--) {
                u8arr[n] = bstr.charCodeAt(n);
            }
            return new Blob([u8arr], {type: mime});
        }
    };

    // Initialize when document is ready
    $(document).ready(function() {
        // Check if QRCode library is loaded
        if (typeof QRCode === 'undefined') {
            console.error('QRCode.js library not loaded!');
            $('.merii-qr-placeholder').html('<div class="qr-error">❌ QR Library Missing</div>');
            return;
        }
        
        // Initialize the QR generator
        MeriiQRGenerator.init();
    });

})(jQuery);

// CSS styles for QR code elements
const qrStyles = `
<style>
.merii-qr-wrapper {
    text-align: center;
    padding: 10px;
}

.qr-generating {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    height: 200px;
    background: #f9f9f9;
    border: 2px dashed #ddd;
    border-radius: 8px;
    color: #666;
    font-size: 14px;
}

.qr-generating::before {
    content: "🔄";
    font-size: 24px;
    margin-bottom: 10px;
    animation: spin 2s linear infinite;
}

.qr-error {
    display: flex;
    align-items: center;
    justify-content: center;
    height: 200px;
    background: #ffeaea;
    border: 2px dashed #ff6b6b;
    border-radius: 8px;
    color: #d63447;
    font-size: 14px;
    font-weight: 600;
}

@keyframes spin {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}

.merii-qr-notification {
    transition: all 0.3s ease;
}

.merii-download-qr:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}

/* Responsive QR codes */
@media (max-width: 768px) {
    .merii-qr-wrapper canvas {
        max-width: 150px !important;
    }
}
</style>
`;

// Inject CSS
if (typeof document !== 'undefined') {
    document.head.insertAdjacentHTML('beforeend', qrStyles);
}