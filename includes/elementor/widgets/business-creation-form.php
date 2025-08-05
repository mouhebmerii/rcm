<?php
/**
 * Elementor Business Creation Form Widget
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Elementor_Merii_Business_Creation_Form extends \Elementor\Widget_Base {

    public function get_name() {
        return 'merii_registration_form';
    }

    public function get_title() {
        return __( 'Merii Registration Form', 'merii-rcm' );
    }

    public function get_icon() {
        return 'eicon-form-horizontal';
    }

    public function get_categories() {
        return [ 'merii-rcm-category' ];
    }

    public function get_keywords() {
        return [ 'merii', 'business', 'registration', 'restaurant', 'form' ];
    }

    protected function register_controls() {
        // Content Tab
        $this->start_controls_section(
            'content_section',
            [
                'label' => __( 'Form Fields', 'merii-rcm' ),
                'tab' => \Elementor\Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'form_title',
            [
                'label' => __( 'Form Title', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => __( 'Register Your Business', 'merii-rcm' ),
                'placeholder' => __( 'Enter form title', 'merii-rcm' ),
            ]
        );

        $this->add_control(
            'show_form_title',
            [
                'label' => __( 'Show Form Title', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'label_on' => __( 'Show', 'merii-rcm' ),
                'label_off' => __( 'Hide', 'merii-rcm' ),
                'return_value' => 'yes',
                'default' => 'yes',
            ]
        );

        // Default Fields Controls
        $this->add_control(
            'default_fields_heading',
            [
                'label' => __( 'Default Fields', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::HEADING,
                'separator' => 'before',
            ]
        );

        $this->add_control(
            'business_name_label',
            [
                'label' => __( 'Business Name Label', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => __( 'Business Name', 'merii-rcm' ),
            ]
        );

        $this->add_control(
            'business_name_required',
            [
                'label' => __( 'Business Name Required', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'return_value' => 'yes',
                'default' => 'yes',
            ]
        );

        $this->add_control(
            'phone_label',
            [
                'label' => __( 'Phone Label', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => __( 'Phone Number', 'merii-rcm' ),
            ]
        );

        $this->add_control(
            'phone_required',
            [
                'label' => __( 'Phone Required', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'return_value' => 'yes',
                'default' => 'yes',
            ]
        );

        $this->add_control(
            'address_label',
            [
                'label' => __( 'Address Label', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => __( 'Address', 'merii-rcm' ),
            ]
        );

        $this->add_control(
            'address_required',
            [
                'label' => __( 'Address Required', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'return_value' => 'yes',
                'default' => 'no',
            ]
        );

        $this->add_control(
            'description_label',
            [
                'label' => __( 'Description Label', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => __( 'Description', 'merii-rcm' ),
            ]
        );

        $this->add_control(
            'description_required',
            [
                'label' => __( 'Description Required', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'return_value' => 'yes',
                'default' => 'no',
            ]
        );

        $this->add_control(
            'logo_label',
            [
                'label' => __( 'Logo Label', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => __( 'Business Logo', 'merii-rcm' ),
            ]
        );

        $this->add_control(
            'logo_required',
            [
                'label' => __( 'Logo Required', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'return_value' => 'yes',
                'default' => 'no',
            ]
        );

        // Custom Fields Management
        $this->add_control(
            'custom_fields_heading',
            [
                'label' => __( 'Custom Fields', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::HEADING,
                'separator' => 'before',
            ]
        );

        $custom_fields = get_option( 'merii_rcm_custom_fields', [] );
        $enabled_fields = array_filter( $custom_fields, function( $field ) {
            return $field['status'] === 'enabled';
        });

        foreach ( $enabled_fields as $field ) {
            $field_key = str_replace( '_merii_rcm_', '', $field['name'] );
            
            $this->add_control(
                'show_' . $field_key,
                [
                    'label' => sprintf( __( 'Show %s', 'merii-rcm' ), $field['label'] ),
                    'type' => \Elementor\Controls_Manager::SWITCHER,
                    'return_value' => 'yes',
                    'default' => 'yes',
                ]
            );

            $this->add_control(
                'label_' . $field_key,
                [
                    'label' => sprintf( __( '%s Label', 'merii-rcm' ), $field['label'] ),
                    'type' => \Elementor\Controls_Manager::TEXT,
                    'default' => $field['label'],
                    'condition' => [
                        'show_' . $field_key => 'yes',
                    ],
                ]
            );

            $this->add_control(
                'required_' . $field_key,
                [
                    'label' => sprintf( __( '%s Required', 'merii-rcm' ), $field['label'] ),
                    'type' => \Elementor\Controls_Manager::SWITCHER,
                    'return_value' => 'yes',
                    'default' => 'no',
                    'condition' => [
                        'show_' . $field_key => 'yes',
                    ],
                ]
            );

            $this->add_control(
                'width_' . $field_key,
                [
                    'label' => sprintf( __( '%s Width', 'merii-rcm' ), $field['label'] ),
                    'type' => \Elementor\Controls_Manager::SELECT,
                    'default' => '100',
                    'options' => [
                        '100' => __( '100%', 'merii-rcm' ),
                        '50' => __( '50%', 'merii-rcm' ),
                    ],
                    'condition' => [
                        'show_' . $field_key => 'yes',
                    ],
                ]
            );
        }

        $this->end_controls_section();

        // Options Tab
        $this->start_controls_section(
            'options_section',
            [
                'label' => __( 'Options', 'merii-rcm' ),
                'tab' => \Elementor\Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'submit_button_text',
            [
                'label' => __( 'Submit Button Text', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => __( 'Register Business', 'merii-rcm' ),
            ]
        );

        $this->add_control(
            'redirect_url',
            [
                'label' => __( 'Redirect URL After Registration', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::URL,
                'placeholder' => __( 'https://your-domain.com/success', 'merii-rcm' ),
                'default' => [
                    'url' => '',
                    'is_external' => false,
                    'nofollow' => false,
                ],
            ]
        );

        $this->add_control(
            'success_message',
            [
                'label' => __( 'Success Message', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::TEXTAREA,
                'default' => __( 'Your business has been registered successfully!', 'merii-rcm' ),
            ]
        );

        $this->add_control(
            'login_required_message',
            [
                'label' => __( 'Login Required Message', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::TEXTAREA,
                'default' => __( 'You must be logged in to register a business.', 'merii-rcm' ),
            ]
        );

        $this->end_controls_section();

        // Style Tab - Form Container
        $this->start_controls_section(
            'form_container_style',
            [
                'label' => __( 'Form Container', 'merii-rcm' ),
                'tab' => \Elementor\Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_responsive_control(
            'form_padding',
            [
                'label' => __( 'Padding', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => [ 'px', 'em', '%' ],
                'selectors' => [
                    '{{WRAPPER}} .merii-registration-form' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'form_margin',
            [
                'label' => __( 'Margin', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => [ 'px', 'em', '%' ],
                'selectors' => [
                    '{{WRAPPER}} .merii-registration-form' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->add_control(
            'form_background_color',
            [
                'label' => __( 'Background Color', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .merii-registration-form' => 'background-color: {{VALUE}}',
                ],
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Border::get_type(),
            [
                'name' => 'form_border',
                'label' => __( 'Border', 'merii-rcm' ),
                'selector' => '{{WRAPPER}} .merii-registration-form',
            ]
        );

        $this->add_control(
            'form_border_radius',
            [
                'label' => __( 'Border Radius', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => [ 'px', '%' ],
                'selectors' => [
                    '{{WRAPPER}} .merii-registration-form' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Box_Shadow::get_type(),
            [
                'name' => 'form_box_shadow',
                'label' => __( 'Box Shadow', 'merii-rcm' ),
                'selector' => '{{WRAPPER}} .merii-registration-form',
            ]
        );

        $this->end_controls_section();

        // Style Tab - Form Title
        $this->start_controls_section(
            'form_title_style',
            [
                'label' => __( 'Form Title', 'merii-rcm' ),
                'tab' => \Elementor\Controls_Manager::TAB_STYLE,
                'condition' => [
                    'show_form_title' => 'yes',
                ],
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Typography::get_type(),
            [
                'name' => 'form_title_typography',
                'label' => __( 'Typography', 'merii-rcm' ),
                'selector' => '{{WRAPPER}} .merii-form-title',
            ]
        );

        $this->add_control(
            'form_title_color',
            [
                'label' => __( 'Color', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .merii-form-title' => 'color: {{VALUE}}',
                ],
            ]
        );

        $this->add_responsive_control(
            'form_title_margin',
            [
                'label' => __( 'Margin', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => [ 'px', 'em', '%' ],
                'selectors' => [
                    '{{WRAPPER}} .merii-form-title' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'form_title_align',
            [
                'label' => __( 'Alignment', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::CHOOSE,
                'options' => [
                    'left' => [
                        'title' => __( 'Left', 'merii-rcm' ),
                        'icon' => 'eicon-text-align-left',
                    ],
                    'center' => [
                        'title' => __( 'Center', 'merii-rcm' ),
                        'icon' => 'eicon-text-align-center',
                    ],
                    'right' => [
                        'title' => __( 'Right', 'merii-rcm' ),
                        'icon' => 'eicon-text-align-right',
                    ],
                ],
                'default' => 'left',
                'selectors' => [
                    '{{WRAPPER}} .merii-form-title' => 'text-align: {{VALUE}};',
                ],
            ]
        );

        $this->end_controls_section();

        // Style Tab - Labels
        $this->start_controls_section(
            'labels_style',
            [
                'label' => __( 'Labels', 'merii-rcm' ),
                'tab' => \Elementor\Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Typography::get_type(),
            [
                'name' => 'labels_typography',
                'label' => __( 'Typography', 'merii-rcm' ),
                'selector' => '{{WRAPPER}} .merii-field-label',
            ]
        );

        $this->add_control(
            'labels_color',
            [
                'label' => __( 'Color', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .merii-field-label' => 'color: {{VALUE}}',
                ],
            ]
        );

        $this->add_responsive_control(
            'labels_margin',
            [
                'label' => __( 'Margin', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => [ 'px', 'em', '%' ],
                'selectors' => [
                    '{{WRAPPER}} .merii-field-label' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->end_controls_section();

        // Style Tab - Fields
        $this->start_controls_section(
            'fields_style',
            [
                'label' => __( 'Form Fields', 'merii-rcm' ),
                'tab' => \Elementor\Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_responsive_control(
            'field_spacing',
            [
                'label' => __( 'Field Spacing', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::SLIDER,
                'size_units' => [ 'px' ],
                'range' => [
                    'px' => [
                        'min' => 0,
                        'max' => 100,
                        'step' => 1,
                    ],
                ],
                'default' => [
                    'unit' => 'px',
                    'size' => 20,
                ],
                'selectors' => [
                    '{{WRAPPER}} .merii-field-group' => 'margin-bottom: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'fields_padding',
            [
                'label' => __( 'Padding', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => [ 'px', 'em', '%' ],
                'selectors' => [
                    '{{WRAPPER}} .merii-form-field' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->add_control(
            'fields_background_color',
            [
                'label' => __( 'Background Color', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .merii-form-field' => 'background-color: {{VALUE}}',
                ],
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Border::get_type(),
            [
                'name' => 'fields_border',
                'label' => __( 'Border', 'merii-rcm' ),
                'selector' => '{{WRAPPER}} .merii-form-field',
            ]
        );

        $this->add_control(
            'fields_border_radius',
            [
                'label' => __( 'Border Radius', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => [ 'px', '%' ],
                'selectors' => [
                    '{{WRAPPER}} .merii-form-field' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Typography::get_type(),
            [
                'name' => 'fields_typography',
                'label' => __( 'Typography', 'merii-rcm' ),
                'selector' => '{{WRAPPER}} .merii-form-field',
            ]
        );

        $this->add_control(
            'fields_text_color',
            [
                'label' => __( 'Text Color', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .merii-form-field' => 'color: {{VALUE}}',
                ],
            ]
        );

        // Focus State
        $this->add_control(
            'fields_focus_heading',
            [
                'label' => __( 'Focus State', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::HEADING,
                'separator' => 'before',
            ]
        );

        $this->add_control(
            'fields_focus_border_color',
            [
                'label' => __( 'Focus Border Color', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .merii-form-field:focus' => 'border-color: {{VALUE}}',
                ],
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Box_Shadow::get_type(),
            [
                'name' => 'fields_focus_shadow',
                'label' => __( 'Focus Box Shadow', 'merii-rcm' ),
                'selector' => '{{WRAPPER}} .merii-form-field:focus',
            ]
        );

        $this->end_controls_section();

        // Style Tab - Submit Button
        $this->start_controls_section(
            'button_style',
            [
                'label' => __( 'Submit Button', 'merii-rcm' ),
                'tab' => \Elementor\Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Typography::get_type(),
            [
                'name' => 'button_typography',
                'label' => __( 'Typography', 'merii-rcm' ),
                'selector' => '{{WRAPPER}} .merii-submit-button',
            ]
        );

        $this->start_controls_tabs( 'button_tabs' );

        $this->start_controls_tab(
            'button_normal_tab',
            [
                'label' => __( 'Normal', 'merii-rcm' ),
            ]
        );

        $this->add_control(
            'button_text_color',
            [
                'label' => __( 'Text Color', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .merii-submit-button' => 'color: {{VALUE}}',
                ],
            ]
        );

        $this->add_control(
            'button_background_color',
            [
                'label' => __( 'Background Color', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .merii-submit-button' => 'background-color: {{VALUE}}',
                ],
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Border::get_type(),
            [
                'name' => 'button_border',
                'label' => __( 'Border', 'merii-rcm' ),
                'selector' => '{{WRAPPER}} .merii-submit-button',
            ]
        );

        $this->end_controls_tab();

        $this->start_controls_tab(
            'button_hover_tab',
            [
                'label' => __( 'Hover', 'merii-rcm' ),
            ]
        );

        $this->add_control(
            'button_hover_text_color',
            [
                'label' => __( 'Text Color', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .merii-submit-button:hover' => 'color: {{VALUE}}',
                ],
            ]
        );

        $this->add_control(
            'button_hover_background_color',
            [
                'label' => __( 'Background Color', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .merii-submit-button:hover' => 'background-color: {{VALUE}}',
                ],
            ]
        );

        $this->add_control(
            'button_hover_border_color',
            [
                'label' => __( 'Border Color', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .merii-submit-button:hover' => 'border-color: {{VALUE}}',
                ],
            ]
        );

        $this->end_controls_tab();

        $this->end_controls_tabs();

        $this->add_responsive_control(
            'button_padding',
            [
                'label' => __( 'Padding', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => [ 'px', 'em', '%' ],
                'selectors' => [
                    '{{WRAPPER}} .merii-submit-button' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
                'separator' => 'before',
            ]
        );

        $this->add_responsive_control(
            'button_margin',
            [
                'label' => __( 'Margin', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => [ 'px', 'em', '%' ],
                'selectors' => [
                    '{{WRAPPER}} .merii-submit-button' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->add_control(
            'button_border_radius',
            [
                'label' => __( 'Border Radius', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => [ 'px', '%' ],
                'selectors' => [
                    '{{WRAPPER}} .merii-submit-button' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Box_Shadow::get_type(),
            [
                'name' => 'button_box_shadow',
                'label' => __( 'Box Shadow', 'merii-rcm' ),
                'selector' => '{{WRAPPER}} .merii-submit-button',
            ]
        );

        $this->add_responsive_control(
            'button_width',
            [
                'label' => __( 'Width', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::SLIDER,
                'size_units' => [ 'px', '%' ],
                'range' => [
                    'px' => [
                        'min' => 0,
                        'max' => 1000,
                        'step' => 1,
                    ],
                    '%' => [
                        'min' => 0,
                        'max' => 100,
                    ],
                ],
                'selectors' => [
                    '{{WRAPPER}} .merii-submit-button' => 'width: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'button_align',
            [
                'label' => __( 'Alignment', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::CHOOSE,
                'options' => [
                    'left' => [
                        'title' => __( 'Left', 'merii-rcm' ),
                        'icon' => 'eicon-text-align-left',
                    ],
                    'center' => [
                        'title' => __( 'Center', 'merii-rcm' ),
                        'icon' => 'eicon-text-align-center',
                    ],
                    'right' => [
                        'title' => __( 'Right', 'merii-rcm' ),
                        'icon' => 'eicon-text-align-right',
                    ],
                ],
                'selectors' => [
                    '{{WRAPPER}} .merii-button-container' => 'text-align: {{VALUE}};',
                ],
            ]
        );

        $this->end_controls_section();
    }

    protected function render() {
        $settings = $this->get_settings_for_display();
        
        // Check if user is logged in
        if ( ! is_user_logged_in() ) {
            echo '<div class="merii-login-message">' . esc_html( $settings['login_required_message'] ) . '</div>';
            return;
        }

        // Handle form submission
        if ( isset( $_POST['merii_business_submit'] ) && wp_verify_nonce( $_POST['merii_business_nonce'], 'merii_business_form' ) ) {
            $this->handle_form_submission( $settings );
            return;
        }

        $custom_fields = get_option( 'merii_rcm_custom_fields', [] );
        $enabled_fields = array_filter( $custom_fields, function( $field ) {
            return $field['status'] === 'enabled';
        } );

        ?>
        <div class="merii-registration-form">
            <?php if ( $settings['show_form_title'] === 'yes' && ! empty( $settings['form_title'] ) ) : ?>
                <h2 class="merii-form-title"><?php echo esc_html( $settings['form_title'] ); ?></h2>
            <?php endif; ?>

            <form method="post" enctype="multipart/form-data" class="merii-business-form">
                <?php wp_nonce_field( 'merii_business_form', 'merii_business_nonce' ); ?>

                <div class="merii-form-row">
                    <!-- Business Name -->
                    <div class="merii-field-group merii-field-width-100">
                        <label class="merii-field-label" for="business_name">
                            <?php echo esc_html( $settings['business_name_label'] ); ?>
                            <?php if ( $settings['business_name_required'] === 'yes' ) : ?>
                                <span class="merii-required">*</span>
                            <?php endif; ?>
                        </label>
                        <input type="text" 
                               id="business_name" 
                               name="business_name" 
                               class="merii-form-field" 
                               <?php echo $settings['business_name_required'] === 'yes' ? 'required' : ''; ?>>
                    </div>
                </div>

                <div class="merii-form-row">
                    <!-- Phone Number -->
                    <div class="merii-field-group merii-field-width-100">
                        <label class="merii-field-label" for="phone">
                            <?php echo esc_html( $settings['phone_label'] ); ?>
                            <?php if ( $settings['phone_required'] === 'yes' ) : ?>
                                <span class="merii-required">*</span>
                            <?php endif; ?>
                        </label>
                        <input type="tel" 
                               id="phone" 
                               name="phone" 
                               class="merii-form-field" 
                               <?php echo $settings['phone_required'] === 'yes' ? 'required' : ''; ?>>
                    </div>
                </div>

                <div class="merii-form-row">
                    <!-- Address -->
                    <div class="merii-field-group merii-field-width-100">
                        <label class="merii-field-label" for="address">
                            <?php echo esc_html( $settings['address_label'] ); ?>
                            <?php if ( $settings['address_required'] === 'yes' ) : ?>
                                <span class="merii-required">*</span>
                            <?php endif; ?>
                        </label>
                        <input type="text" 
                               id="address" 
                               name="address" 
                               class="merii-form-field" 
                               <?php echo $settings['address_required'] === 'yes' ? 'required' : ''; ?>>
                    </div>
                </div>

                <div class="merii-form-row">
                    <!-- Description -->
                    <div class="merii-field-group merii-field-width-100">
                        <label class="merii-field-label" for="description">
                            <?php echo esc_html( $settings['description_label'] ); ?>
                            <?php if ( $settings['description_required'] === 'yes' ) : ?>
                                <span class="merii-required">*</span>
                            <?php endif; ?>
                        </label>
                        <textarea id="description" 
                                  name="description" 
                                  class="merii-form-field" 
                                  rows="4" 
                                  <?php echo $settings['description_required'] === 'yes' ? 'required' : ''; ?>></textarea>
                    </div>
                </div>

                <div class="merii-form-row">
                    <!-- Logo Upload -->
                    <div class="merii-field-group merii-field-width-100">
                        <label class="merii-field-label" for="logo">
                            <?php echo esc_html( $settings['logo_label'] ); ?>
                            <?php if ( $settings['logo_required'] === 'yes' ) : ?>
                                <span class="merii-required">*</span>
                            <?php endif; ?>
                        </label>
                        <input type="file" 
                               id="logo" 
                               name="logo" 
                               class="merii-form-field" 
                               accept="image/*" 
                               <?php echo $settings['logo_required'] === 'yes' ? 'required' : ''; ?>>
                    </div>
                </div>

                <?php
                // Render custom fields
                $current_row_fields = [];
                foreach ( $enabled_fields as $field ) :
                    $field_key = str_replace( '_merii_rcm_', '', $field['name'] );
                    
                    // Check if field should be shown
                    if ( isset( $settings['show_' . $field_key] ) && $settings['show_' . $field_key] !== 'yes' ) {
                        continue;
                    }

                    $field_label = isset( $settings['label_' . $field_key] ) ? $settings['label_' . $field_key] : $field['label'];
                    $field_required = isset( $settings['required_' . $field_key] ) && $settings['required_' . $field_key] === 'yes';
                    $field_width = isset( $settings['width_' . $field_key] ) ? $settings['width_' . $field_key] : '100';

                    // Collect fields for row management
                    $current_row_fields[] = [
                        'field' => $field,
                        'key' => $field_key,
                        'label' => $field_label,
                        'required' => $field_required,
                        'width' => $field_width
                    ];

                    // Output row when we have two 50% fields or one 100% field
                    if ( 
                        ( count( $current_row_fields ) === 2 && $current_row_fields[0]['width'] === '50' && $current_row_fields[1]['width'] === '50' ) ||
                        ( count( $current_row_fields ) === 1 && $current_row_fields[0]['width'] === '100' )
                    ) {
                        echo '<div class="merii-form-row">';
                        foreach ( $current_row_fields as $row_field ) {
                            $this->render_custom_field( $row_field );
                        }
                        echo '</div>';
                        $current_row_fields = [];
                    } elseif ( count( $current_row_fields ) === 2 ) {
                        // Handle case where we have two fields but not both 50%
                        echo '<div class="merii-form-row">';
                        $this->render_custom_field( $current_row_fields[0] );
                        echo '</div>';
                        $current_row_fields = [ $current_row_fields[1] ];
                    }
                endforeach;

                // Output remaining fields
                if ( ! empty( $current_row_fields ) ) {
                    echo '<div class="merii-form-row">';
                    foreach ( $current_row_fields as $row_field ) {
                        $this->render_custom_field( $row_field );
                    }
                    echo '</div>';
                }
                ?>

                <div class="merii-button-container">
                    <button type="submit" name="merii_business_submit" class="merii-submit-button">
                        <?php echo esc_html( $settings['submit_button_text'] ); ?>
                    </button>
                </div>
            </form>
        </div>

        <style>
            .merii-registration-form {
                max-width: 100%;
            }
            .merii-form-row {
                display: flex;
                flex-wrap: wrap;
                gap: 15px;
                margin-bottom: 0;
            }
            .merii-field-group {
                flex: 1;
                min-width: 0;
            }
            .merii-field-width-50 {
                flex: 0 0 calc(50% - 7.5px);
            }
            .merii-field-width-100 {
                flex: 0 0 100%;
            }
            .merii-field-label {
                display: block;
                margin-bottom: 8px;
                font-weight: 600;
            }
            .merii-required {
                color: #e74c3c;
                margin-left: 3px;
            }
            .merii-form-field {
                width: 100%;
                padding: 12px 15px;
                border: 1px solid #ddd;
                border-radius: 4px;
                font-size: 14px;
                transition: border-color 0.3s ease;
                box-sizing: border-box;
            }
            .merii-form-field:focus {
                outline: none;
                border-color: #007cba;
                box-shadow: 0 0 0 2px rgba(0, 124, 186, 0.1);
            }
            .merii-submit-button {
                background-color: #007cba;
                color: white;
                border: none;
                padding: 15px 30px;
                border-radius: 4px;
                cursor: pointer;
                font-size: 16px;
                font-weight: 600;
                transition: background-color 0.3s ease;
            }
            .merii-submit-button:hover {
                background-color: #005a87;
            }
            .merii-login-message {
                padding: 15px;
                background-color: #f8d7da;
                color: #721c24;
                border: 1px solid #f5c6cb;
                border-radius: 4px;
                margin-bottom: 20px;
            }
            .merii-success-message {
                padding: 15px;
                background-color: #d4edda;
                color: #155724;
                border: 1px solid #c3e6cb;
                border-radius: 4px;
                margin-bottom: 20px;
            }
            .merii-error-message {
                padding: 15px;
                background-color: #f8d7da;
                color: #721c24;
                border: 1px solid #f5c6cb;
                border-radius: 4px;
                margin-bottom: 20px;
            }
            .merii-radio-group {
                display: flex;
                flex-direction: column;
                gap: 8px;
            }
            .merii-radio-label {
                display: flex;
                align-items: center;
                gap: 8px;
                font-weight: normal;
                cursor: pointer;
            }
            .merii-radio-label input[type="radio"] {
                width: auto;
                margin: 0;
            }
            @media (max-width: 768px) {
                .merii-field-width-50 {
                    flex: 0 0 100%;
                }
                .merii-form-row {
                    gap: 10px;
                }
            }
        </style>
        <?php
    }

    private function render_custom_field( $field_data ) {
        $field = $field_data['field'];
        $field_key = $field_data['key'];
        $field_label = $field_data['label'];
        $field_required = $field_data['required'];
        $field_width = $field_data['width'];

        $width_class = $field_width === '50' ? 'merii-field-width-50' : 'merii-field-width-100';

        echo '<div class="merii-field-group ' . esc_attr( $width_class ) . '">';
        echo '<label class="merii-field-label" for="' . esc_attr( $field['name'] ) . '">';
        echo esc_html( $field_label );
        if ( $field_required ) {
            echo '<span class="merii-required">*</span>';
        }
        echo '</label>';

        switch ( $field['type'] ) {
            case 'textarea':
                echo '<textarea id="' . esc_attr( $field['name'] ) . '" name="' . esc_attr( $field['name'] ) . '" class="merii-form-field" rows="4"' . ( $field_required ? ' required' : '' ) . '></textarea>';
                break;

            case 'select':
                echo '<select id="' . esc_attr( $field['name'] ) . '" name="' . esc_attr( $field['name'] ) . '" class="merii-form-field"' . ( $field_required ? ' required' : '' ) . '>';
                echo '<option value="">-- Select --</option>';
                $choices = explode( "\n", $field['choices'] );
                foreach ( $choices as $choice ) {
                    $choice_parts = array_map( 'trim', explode( ':', $choice ) );
                    $choice_value = $choice_parts[0];
                    $choice_label = isset( $choice_parts[1] ) ? $choice_parts[1] : $choice_parts[0];
                    echo '<option value="' . esc_attr( $choice_value ) . '">' . esc_html( $choice_label ) . '</option>';
                }
                echo '</select>';
                break;

            case 'radio':
                echo '<div class="merii-radio-group">';
                $choices = explode( "\n", $field['choices'] );
                foreach ( $choices as $index => $choice ) {
                    $choice_parts = array_map( 'trim', explode( ':', $choice ) );
                    $choice_value = $choice_parts[0];
                    $choice_label = isset( $choice_parts[1] ) ? $choice_parts[1] : $choice_parts[0];
                    echo '<label class="merii-radio-label">';
                    echo '<input type="radio" name="' . esc_attr( $field['name'] ) . '" value="' . esc_attr( $choice_value ) . '"' . ( $field_required && $index === 0 ? ' required' : '' ) . '>';
                    echo '<span>' . esc_html( $choice_label ) . '</span>';
                    echo '</label>';
                }
                echo '</div>';
                break;

            case 'email':
                echo '<input type="email" id="' . esc_attr( $field['name'] ) . '" name="' . esc_attr( $field['name'] ) . '" class="merii-form-field"' . ( $field_required ? ' required' : '' ) . '>';
                break;

            case 'url':
                echo '<input type="url" id="' . esc_attr( $field['name'] ) . '" name="' . esc_attr( $field['name'] ) . '" class="merii-form-field"' . ( $field_required ? ' required' : '' ) . '>';
                break;

            case 'number':
                echo '<input type="number" id="' . esc_attr( $field['name'] ) . '" name="' . esc_attr( $field['name'] ) . '" class="merii-form-field"' . ( $field_required ? ' required' : '' ) . '>';
                break;

            case 'image':
                echo '<input type="file" id="' . esc_attr( $field['name'] ) . '" name="' . esc_attr( $field['name'] ) . '" class="merii-form-field" accept="image/*"' . ( $field_required ? ' required' : '' ) . '>';
                break;

            case 'file':
                echo '<input type="file" id="' . esc_attr( $field['name'] ) . '" name="' . esc_attr( $field['name'] ) . '" class="merii-form-field"' . ( $field_required ? ' required' : '' ) . '>';
                break;

            case 'user_select_multi':
                echo '<select id="' . esc_attr( $field['name'] ) . '" name="' . esc_attr( $field['name'] ) . '[]" class="merii-form-field" multiple' . ( $field_required ? ' required' : '' ) . '>';
                $users = get_users( [ 'fields' => ['ID', 'display_name'] ] );
                foreach ( $users as $user ) {
                    echo '<option value="' . esc_attr( $user->ID ) . '">' . esc_html( $user->display_name ) . '</option>';
                }
                echo '</select>';
                break;

            case 'text':
            default:
                echo '<input type="text" id="' . esc_attr( $field['name'] ) . '" name="' . esc_attr( $field['name'] ) . '" class="merii-form-field"' . ( $field_required ? ' required' : '' ) . '>';
                break;
        }

        echo '</div>';
    }

    private function handle_form_submission( $settings ) {
        // Validate required fields
        $errors = [];
        
        if ( $settings['business_name_required'] === 'yes' && empty( $_POST['business_name'] ) ) {
            $errors[] = __( 'Business name is required.', 'merii-rcm' );
        }
        
        if ( $settings['phone_required'] === 'yes' && empty( $_POST['phone'] ) ) {
            $errors[] = __( 'Phone number is required.', 'merii-rcm' );
        }
        
        if ( $settings['address_required'] === 'yes' && empty( $_POST['address'] ) ) {
            $errors[] = __( 'Address is required.', 'merii-rcm' );
        }
        
        if ( $settings['description_required'] === 'yes' && empty( $_POST['description'] ) ) {
            $errors[] = __( 'Description is required.', 'merii-rcm' );
        }

        // Check custom field requirements
        $custom_fields = get_option( 'merii_rcm_custom_fields', [] );
        $enabled_fields = array_filter( $custom_fields, function( $field ) {
            return $field['status'] === 'enabled';
        } );

        foreach ( $enabled_fields as $field ) {
            $field_key = str_replace( '_merii_rcm_', '', $field['name'] );
            
            if ( isset( $settings['show_' . $field_key] ) && $settings['show_' . $field_key] === 'yes' ) {
                if ( isset( $settings['required_' . $field_key] ) && $settings['required_' . $field_key] === 'yes' ) {
                    if ( empty( $_POST[ $field['name'] ] ) ) {
                        $field_label = isset( $settings['label_' . $field_key] ) ? $settings['label_' . $field_key] : $field['label'];
                        $errors[] = sprintf( __( '%s is required.', 'merii-rcm' ), $field_label );
                    }
                }
            }
        }

        if ( ! empty( $errors ) ) {
            echo '<div class="merii-error-message">';
            foreach ( $errors as $error ) {
                echo '<p>' . esc_html( $error ) . '</p>';
            }
            echo '</div>';
            return;
        }

        // Handle file uploads
        $featured_image_id = 0;
        if ( isset( $_FILES['logo'] ) && $_FILES['logo']['error'] === UPLOAD_ERR_OK ) {
            if ( ! function_exists( 'wp_handle_upload' ) ) {
                require_once( ABSPATH . 'wp-admin/includes/file.php' );
            }

            $uploadedfile = $_FILES['logo'];
            $upload_overrides = array( 'test_form' => false );
            $movefile = wp_handle_upload( $uploadedfile, $upload_overrides );

            if ( $movefile && ! isset( $movefile['error'] ) ) {
                $attachment = array(
                    'post_mime_type' => $movefile['type'],
                    'post_title'     => sanitize_file_name( $uploadedfile['name'] ),
                    'post_content'   => '',
                    'post_author'    => get_current_user_id(),
                    'post_status'    => 'inherit'
                );

                $featured_image_id = wp_insert_attachment( $attachment, $movefile['file'] );

                if ( ! function_exists( 'wp_generate_attachment_metadata' ) ) {
                    require_once( ABSPATH . 'wp-admin/includes/image.php' );
                }

                $attach_data = wp_generate_attachment_metadata( $featured_image_id, $movefile['file'] );
                wp_update_attachment_metadata( $featured_image_id, $attach_data );
            }
        }

        // Create the business post
        $post_data = array(
            'post_title'   => sanitize_text_field( $_POST['business_name'] ),
            'post_content' => sanitize_textarea_field( $_POST['description'] ),
            'post_type'    => 'merii_rcm_restaurant',
            'post_status'  => 'publish',
            'post_author'  => get_current_user_id(),
        );

        $post_id = wp_insert_post( $post_data );

        if ( $post_id && ! is_wp_error( $post_id ) ) {
            // Set featured image
            if ( $featured_image_id ) {
                set_post_thumbnail( $post_id, $featured_image_id );
            }

            // Save meta fields
            update_post_meta( $post_id, '_merii_rcm_phone', sanitize_text_field( $_POST['phone'] ) );
            update_post_meta( $post_id, '_merii_rcm_address', sanitize_text_field( $_POST['address'] ) );
            update_post_meta( $post_id, '_merii_rcm_owner_id', get_current_user_id() );

            // Save custom fields
            foreach ( $enabled_fields as $field ) {
                $field_key = str_replace( '_merii_rcm_', '', $field['name'] );
                
                if ( isset( $settings['show_' . $field_key] ) && $settings['show_' . $field_key] === 'yes' ) {
                    if ( isset( $_POST[ $field['name'] ] ) ) {
                        $value_to_save = '';
                        
                        switch ( $field['type'] ) {
                            case 'user_select_multi':
                                if ( is_array( $_POST[ $field['name'] ] ) ) {
                                    $value_to_save = array_map( 'absint', $_POST[ $field['name'] ] );
                                }
                                break;
                                
                            case 'image':
                            case 'file':
                                // Handle file uploads for custom fields
                                if ( isset( $_FILES[ $field['name'] ] ) && $_FILES[ $field['name'] ]['error'] === UPLOAD_ERR_OK ) {
                                    $uploadedfile = $_FILES[ $field['name'] ];
                                    $upload_overrides = array( 'test_form' => false );
                                    $movefile = wp_handle_upload( $uploadedfile, $upload_overrides );

                                    if ( $movefile && ! isset( $movefile['error'] ) ) {
                                        $attachment = array(
                                            'post_mime_type' => $movefile['type'],
                                            'post_title'     => sanitize_file_name( $uploadedfile['name'] ),
                                            'post_content'   => '',
                                            'post_author'    => get_current_user_id(),
                                            'post_status'    => 'inherit'
                                        );

                                        $attachment_id = wp_insert_attachment( $attachment, $movefile['file'] );

                                        if ( $attachment_id && ! is_wp_error( $attachment_id ) ) {
                                            $attach_data = wp_generate_attachment_metadata( $attachment_id, $movefile['file'] );
                                            wp_update_attachment_metadata( $attachment_id, $attach_data );
                                            $value_to_save = $attachment_id;
                                        }
                                    }
                                }
                                break;
                                
                            case 'textarea':
                                $value_to_save = sanitize_textarea_field( $_POST[ $field['name'] ] );
                                break;
                                
                            case 'email':
                                $value_to_save = sanitize_email( $_POST[ $field['name'] ] );
                                break;
                                
                            case 'url':
                                $value_to_save = esc_url_raw( $_POST[ $field['name'] ] );
                                break;
                                
                            default:
                                $value_to_save = sanitize_text_field( $_POST[ $field['name'] ] );
                                break;
                        }

                        if ( ! empty( $value_to_save ) ) {
                            update_post_meta( $post_id, $field['name'], $value_to_save );
                        }
                    }
                }
            }

            // Set default status
            update_post_meta( $post_id, '_merii_rcm_status', 'demo' );

            // Update user role to business_owner if not admin/editor
            $user = wp_get_current_user();
            if ( ! in_array( 'administrator', $user->roles ) && ! in_array( 'editor', $user->roles ) ) {
                $user->set_role( 'business_owner' );
            }

            // Show success message
            echo '<div class="merii-success-message">';
            echo '<p>' . esc_html( $settings['success_message'] ) . '</p>';
            echo '</div>';

            // Redirect if URL is provided
            if ( ! empty( $settings['redirect_url']['url'] ) ) {
                echo '<script>setTimeout(function(){ window.location.href = "' . esc_url( $settings['redirect_url']['url'] ) . '"; }, 2000);</script>';
            }

        } else {
            echo '<div class="merii-error-message">';
            echo '<p>' . __( 'There was an error creating your business. Please try again.', 'merii-rcm' ) . '</p>';
            echo '</div>';
        }
    }
}
