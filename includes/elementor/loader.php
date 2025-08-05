<?php
// If this file is called directly, abort.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Merii_RCM_Elementor_Loader {

    private static $_instance = null;

    public static function instance() {
        if ( is_null( self::$_instance ) ) {
            self::$_instance = new self();
        }
        return self::$_instance;
    }

    public function __construct() {
        add_action( 'elementor/widgets/register', [ $this, 'register_widgets' ] );
        add_action( 'elementor/elements/categories_registered', [ $this, 'register_widget_category' ] );
    }

    public function register_widget_category( $elements_manager ) {
        $elements_manager->add_category(
            'merii-rcm-category',
            [
                'title' => __( 'Merii RCM', 'merii-rcm' ),
                'icon'  => 'eicon-form-horizontal',
            ]
        );
    }

    /**
     * Register widgets.
     */
    public function register_widgets( $widgets_manager ) {
        // Include the business creation widget file
        require_once( MERII_RCM_PATH . 'includes/elementor/widgets/business-creation-form.php' );

        // Include the user registration widget file
        require_once( MERII_RCM_PATH . 'includes/elementor/widgets/user-registration-form.php' );

        // Include the POS widget file
        require_once( MERII_RCM_PATH . 'includes/elementor/widgets/merii-pos.php' );

        // Register the business creation widget
        $widgets_manager->register( new \Elementor_Merii_Business_Creation_Form() );

        // Register the user registration widget
        $widgets_manager->register( new \Elementor_Merii_User_Registration_Form() );

        // Register the POS widget
        $widgets_manager->register( new \Elementor_Merii_POS() );
    }
}

Merii_RCM_Elementor_Loader::instance();