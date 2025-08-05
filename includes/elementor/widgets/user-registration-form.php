<?php
/**
 * Elementor User Registration Form Widget
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Elementor_Merii_User_Registration_Form extends \Elementor\Widget_Base {

    public function get_name() {
        return 'merii_user_registration_form';
    }

    public function get_title() {
        return __( 'User Registration Form', 'merii-rcm' );
    }

    public function get_icon() {
        return 'eicon-lock-user';
    }

    public function get_categories() {
        return [ 'merii-rcm-category' ];
    }

    public function get_keywords() {
        return [ 'merii', 'user', 'registration', 'signup', 'form', 'login' ];
    }

    protected function register_controls() {
        // Content Tab - Form Fields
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
                'default' => __( 'Create Your Account', 'merii-rcm' ),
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

        // First Name Field
        $this->add_control(
            'first_name_heading',
            [
                'label' => __( 'First Name Field', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::HEADING,
                'separator' => 'before',
            ]
        );

        $this->add_control(
            'first_name_label',
            [
                'label' => __( 'First Name Label', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => __( 'First Name', 'merii-rcm' ),
            ]
        );

        $this->add_control(
            'first_name_placeholder',
            [
                'label' => __( 'First Name Placeholder', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => __( 'Enter your first name', 'merii-rcm' ),
            ]
        );

        $this->add_control(
            'first_name_required',
            [
                'label' => __( 'First Name Required', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'return_value' => 'yes',
                'default' => 'yes',
            ]
        );

        $this->add_control(
            'first_name_width',
            [
                'label' => __( 'First Name Width', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::SELECT,
                'default' => '50',
                'options' => [
                    '100' => __( '100%', 'merii-rcm' ),
                    '50' => __( '50%', 'merii-rcm' ),
                ],
            ]
        );

        // Last Name Field
        $this->add_control(
            'last_name_heading',
            [
                'label' => __( 'Last Name Field', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::HEADING,
                'separator' => 'before',
            ]
        );

        $this->add_control(
            'last_name_label',
            [
                'label' => __( 'Last Name Label', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => __( 'Last Name', 'merii-rcm' ),
            ]
        );

        $this->add_control(
            'last_name_placeholder',
            [
                'label' => __( 'Last Name Placeholder', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => __( 'Enter your last name', 'merii-rcm' ),
            ]
        );

        $this->add_control(
            'last_name_required',
            [
                'label' => __( 'Last Name Required', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'return_value' => 'yes',
                'default' => 'yes',
            ]
        );

        $this->add_control(
            'last_name_width',
            [
                'label' => __( 'Last Name Width', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::SELECT,
                'default' => '50',
                'options' => [
                    '100' => __( '100%', 'merii-rcm' ),
                    '50' => __( '50%', 'merii-rcm' ),
                ],
            ]
        );

        // Email Field
        $this->add_control(
            'email_heading',
            [
                'label' => __( 'Email Field', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::HEADING,
                'separator' => 'before',
            ]
        );

        $this->add_control(
            'email_label',
            [
                'label' => __( 'Email Label', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => __( 'Email Address', 'merii-rcm' ),
            ]
        );

        $this->add_control(
            'email_placeholder',
            [
                'label' => __( 'Email Placeholder', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => __( 'Enter your email address', 'merii-rcm' ),
            ]
        );

        $this->add_control(
            'email_width',
            [
                'label' => __( 'Email Width', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::SELECT,
                'default' => '100',
                'options' => [
                    '100' => __( '100%', 'merii-rcm' ),
                    '50' => __( '50%', 'merii-rcm' ),
                ],
            ]
        );

        // Phone Field
        $this->add_control(
            'phone_heading',
            [
                'label' => __( 'Phone Field', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::HEADING,
                'separator' => 'before',
            ]
        );

        $this->add_control(
            'show_phone_field',
            [
                'label' => __( 'Show Phone Field', 'merii-rcm' ),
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
                'condition' => [
                    'show_phone_field' => 'yes',
                ],
            ]
        );

        $this->add_control(
            'phone_placeholder',
            [
                'label' => __( 'Phone Placeholder', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => __( 'Enter your phone number', 'merii-rcm' ),
                'condition' => [
                    'show_phone_field' => 'yes',
                ],
            ]
        );

        $this->add_control(
            'phone_required',
            [
                'label' => __( 'Phone Required', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'return_value' => 'yes',
                'default' => 'no',
                'condition' => [
                    'show_phone_field' => 'yes',
                ],
            ]
        );

        $this->add_control(
            'phone_width',
            [
                'label' => __( 'Phone Width', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::SELECT,
                'default' => '100',
                'options' => [
                    '100' => __( '100%', 'merii-rcm' ),
                    '50' => __( '50%', 'merii-rcm' ),
                ],
                'condition' => [
                    'show_phone_field' => 'yes',
                ],
            ]
        );

        // Password Field
        $this->add_control(
            'password_heading',
            [
                'label' => __( 'Password Field', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::HEADING,
                'separator' => 'before',
            ]
        );

        $this->add_control(
            'password_label',
            [
                'label' => __( 'Password Label', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => __( 'Password', 'merii-rcm' ),
            ]
        );

        $this->add_control(
            'password_placeholder',
            [
                'label' => __( 'Password Placeholder', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => __( 'Enter your password', 'merii-rcm' ),
            ]
        );

        $this->add_control(
            'password_width',
            [
                'label' => __( 'Password Width', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::SELECT,
                'default' => '50',
                'options' => [
                    '100' => __( '100%', 'merii-rcm' ),
                    '50' => __( '50%', 'merii-rcm' ),
                ],
            ]
        );

        // Confirm Password Field
        $this->add_control(
            'confirm_password_heading',
            [
                'label' => __( 'Confirm Password Field', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::HEADING,
                'separator' => 'before',
            ]
        );

        $this->add_control(
            'confirm_password_label',
            [
                'label' => __( 'Confirm Password Label', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => __( 'Confirm Password', 'merii-rcm' ),
            ]
        );

        $this->add_control(
            'confirm_password_placeholder',
            [
                'label' => __( 'Confirm Password Placeholder', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => __( 'Confirm your password', 'merii-rcm' ),
            ]
        );

        $this->add_control(
            'confirm_password_width',
            [
                'label' => __( 'Confirm Password Width', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::SELECT,
                'default' => '50',
                'options' => [
                    '100' => __( '100%', 'merii-rcm' ),
                    '50' => __( '50%', 'merii-rcm' ),
                ],
            ]
        );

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
                'default' => __( 'Create Account', 'merii-rcm' ),
            ]
        );

        $this->add_control(
            'auto_login',
            [
                'label' => __( 'Auto Login After Registration', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'label_on' => __( 'Yes', 'merii-rcm' ),
                'label_off' => __( 'No', 'merii-rcm' ),
                'return_value' => 'yes',
                'default' => 'yes',
            ]
        );

        $this->add_control(
            'redirect_url',
            [
                'label' => __( 'Redirect URL After Registration', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::URL,
                'placeholder' => __( 'https://your-domain.com/welcome', 'merii-rcm' ),
                'default' => [
                    'url' => '',
                    'is_external' => false,
                    'nofollow' => false,
                ],
            ]
        );

        $this->add_control(
            'user_role',
            [
                'label' => __( 'Default User Role', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::SELECT,
                'default' => 'business_owner',
                'options' => $this->get_user_roles(),
            ]
        );

        $this->add_control(
            'success_message',
            [
                'label' => __( 'Success Message', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::TEXTAREA,
                'default' => __( 'Your account has been created successfully!', 'merii-rcm' ),
            ]
        );

        $this->add_control(
            'minimum_password_length',
            [
                'label' => __( 'Minimum Password Length', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::NUMBER,
                'min' => 4,
                'max' => 20,
                'step' => 1,
                'default' => 6,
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
                    '{{WRAPPER}} .merii-user-registration-form' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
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
                    '{{WRAPPER}} .merii-user-registration-form' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->add_control(
            'form_background_color',
            [
                'label' => __( 'Background Color', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .merii-user-registration-form' => 'background-color: {{VALUE}}',
                ],
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Border::get_type(),
            [
                'name' => 'form_border',
                'label' => __( 'Border', 'merii-rcm' ),
                'selector' => '{{WRAPPER}} .merii-user-registration-form',
            ]
        );

        $this->add_control(
            'form_border_radius',
            [
                'label' => __( 'Border Radius', 'merii-rcm' ),
                'type' => \Elementor\Controls_Manager::DIMENSIONS,
                'size_units' => [ 'px', '%' ],
                'selectors' => [
                    '{{WRAPPER}} .merii-user-registration-form' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Box_Shadow::get_type(),
            [
                'name' => 'form_box_shadow',
                'label' => __( 'Box Shadow', 'merii-rcm' ),
                'selector' => '{{WRAPPER}} .merii-user-registration-form',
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

    private function get_user_roles() {
        $roles = [];
        $wp_roles = wp_roles();
        foreach ( $wp_roles->roles as $role_key => $role ) {
            $roles[ $role_key ] = $role['name'];
        }
        return $roles;
    }

    protected function render() {
        $settings = $this->get_settings_for_display();
        
        // Handle form submission BEFORE any output
        if ( isset( $_POST['merii_user_register_submit'] ) && wp_verify_nonce( $_POST['merii_user_register_nonce'], 'merii_user_register_form' ) ) {
            $registration_result = $this->handle_form_submission( $settings );
            if ( $registration_result === 'redirect' ) {
                return; // Stop execution if redirect happened
            }
        }
        
        // Check if user is already logged in
        if ( is_user_logged_in() ) {
            echo '<div class="merii-info-message">' . __( 'You are already logged in.', 'merii-rcm' ) . '</div>';
            return;
        }

        ?>
        <div class="merii-user-registration-form">
            <?php if ( $settings['show_form_title'] === 'yes' && ! empty( $settings['form_title'] ) ) : ?>
                <h2 class="merii-form-title"><?php echo esc_html( $settings['form_title'] ); ?></h2>
            <?php endif; ?>

            <form method="post" class="merii-user-form">
                <?php wp_nonce_field( 'merii_user_register_form', 'merii_user_register_nonce' ); ?>

                <?php
                // Organize fields by rows based on their width settings
                $fields = [
                    [
                        'name' => 'first_name',
                        'type' => 'text',
                        'label' => $settings['first_name_label'],
                        'placeholder' => $settings['first_name_placeholder'],
                        'required' => $settings['first_name_required'] === 'yes',
                        'width' => $settings['first_name_width']
                    ],
                    [
                        'name' => 'last_name',
                        'type' => 'text',
                        'label' => $settings['last_name_label'],
                        'placeholder' => $settings['last_name_placeholder'],
                        'required' => $settings['last_name_required'] === 'yes',
                        'width' => $settings['last_name_width']
                    ],
                    [
                        'name' => 'email',
                        'type' => 'email',
                        'label' => $settings['email_label'],
                        'placeholder' => $settings['email_placeholder'],
                        'required' => true,
                        'width' => $settings['email_width']
                    ]
                ];

                // Add phone field if enabled
                if ( $settings['show_phone_field'] === 'yes' ) {
                    $fields[] = [
                        'name' => 'phone',
                        'type' => 'tel',
                        'label' => $settings['phone_label'],
                        'placeholder' => $settings['phone_placeholder'],
                        'required' => $settings['phone_required'] === 'yes',
                        'width' => $settings['phone_width']
                    ];
                }

                // Add password fields
                $fields[] = [
                    'name' => 'password',
                    'type' => 'password',
                    'label' => $settings['password_label'],
                    'placeholder' => $settings['password_placeholder'],
                    'required' => true,
                    'width' => $settings['password_width']
                ];

                $fields[] = [
                    'name' => 'confirm_password',
                    'type' => 'password',
                    'label' => $settings['confirm_password_label'],
                    'placeholder' => $settings['confirm_password_placeholder'],
                    'required' => true,
                    'width' => $settings['confirm_password_width']
                ];

                // Render fields in rows
                $current_row_fields = [];
                foreach ( $fields as $field ) {
                    $current_row_fields[] = $field;

                    // Output row when we have two 50% fields or one 100% field
                    if ( 
                        ( count( $current_row_fields ) === 2 && $current_row_fields[0]['width'] === '50' && $current_row_fields[1]['width'] === '50' ) ||
                        ( count( $current_row_fields ) === 1 && $current_row_fields[0]['width'] === '100' )
                    ) {
                        echo '<div class="merii-form-row">';
                        foreach ( $current_row_fields as $row_field ) {
                            $this->render_form_field( $row_field );
                        }
                        echo '</div>';
                        $current_row_fields = [];
                    } elseif ( count( $current_row_fields ) === 2 ) {
                        // Handle case where we have two fields but not both 50%
                        echo '<div class="merii-form-row">';
                        $this->render_form_field( $current_row_fields[0] );
                        echo '</div>';
                        $current_row_fields = [ $current_row_fields[1] ];
                    }
                }

                // Output remaining fields
                if ( ! empty( $current_row_fields ) ) {
                    echo '<div class="merii-form-row">';
                    foreach ( $current_row_fields as $row_field ) {
                        $this->render_form_field( $row_field );
                    }
                    echo '</div>';
                }
                ?>

                <div class="merii-button-container">
                    <button type="submit" name="merii_user_register_submit" class="merii-submit-button">
                        <?php echo esc_html( $settings['submit_button_text'] ); ?>
                    </button>
                </div>
            </form>
        </div>

        <style>
            .merii-user-registration-form {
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
            .merii-info-message,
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
            .merii-password-strength {
                margin-top: 5px;
                font-size: 12px;
                height: 3px;
                background-color: #ddd;
                border-radius: 2px;
                overflow: hidden;
            }
            .merii-strength-bar {
                height: 100%;
                transition: width 0.3s ease;
            }
            .merii-strength-weak { background-color: #e74c3c; }
            .merii-strength-medium { background-color: #f39c12; }
            .merii-strength-strong { background-color: #27ae60; }
            @media (max-width: 768px) {
                .merii-field-width-50 {
                    flex: 0 0 100%;
                }
                .merii-form-row {
                    gap: 10px;
                }
            }
        </style>

        <script>
            document.addEventListener('DOMContentLoaded', function() {
                const passwordField = document.querySelector('input[name="password"]');
                const confirmPasswordField = document.querySelector('input[name="confirm_password"]');
                
                if (passwordField) {
                    // Create password strength indicator
                    const strengthContainer = document.createElement('div');
                    strengthContainer.className = 'merii-password-strength';
                    const strengthBar = document.createElement('div');
                    strengthBar.className = 'merii-strength-bar';
                    strengthContainer.appendChild(strengthBar);
                    passwordField.parentNode.appendChild(strengthContainer);
                    
                    passwordField.addEventListener('input', function() {
                        const password = this.value;
                        const strength = calculatePasswordStrength(password);
                        
                        strengthBar.style.width = strength.percentage + '%';
                        strengthBar.className = 'merii-strength-bar merii-strength-' + strength.level;
                    });
                }
                
                // Password confirmation validation
                if (confirmPasswordField) {
                    confirmPasswordField.addEventListener('input', function() {
                        if (passwordField.value !== this.value) {
                            this.setCustomValidity('Passwords do not match');
                        } else {
                            this.setCustomValidity('');
                        }
                    });
                }
                
                function calculatePasswordStrength(password) {
                    let score = 0;
                    
                    if (password.length >= 6) score += 25;
                    if (password.length >= 10) score += 25;
                    if (/[a-z]/.test(password)) score += 10;
                    if (/[A-Z]/.test(password)) score += 15;
                    if (/[0-9]/.test(password)) score += 15;
                    if (/[^A-Za-z0-9]/.test(password)) score += 10;
                    
                    let level = 'weak';
                    if (score >= 50) level = 'medium';
                    if (score >= 80) level = 'strong';
                    
                    return { percentage: Math.min(score, 100), level: level };
                }
            });
        </script>
        <?php
    }

    private function render_form_field( $field ) {
        $width_class = $field['width'] === '50' ? 'merii-field-width-50' : 'merii-field-width-100';
        
        echo '<div class="merii-field-group ' . esc_attr( $width_class ) . '">';
        echo '<label class="merii-field-label" for="' . esc_attr( $field['name'] ) . '">';
        echo esc_html( $field['label'] );
        if ( $field['required'] ) {
            echo '<span class="merii-required">*</span>';
        }
        echo '</label>';
        
        echo '<input type="' . esc_attr( $field['type'] ) . '" ';
        echo 'id="' . esc_attr( $field['name'] ) . '" ';
        echo 'name="' . esc_attr( $field['name'] ) . '" ';
        echo 'class="merii-form-field" ';
        echo 'placeholder="' . esc_attr( $field['placeholder'] ) . '" ';
        if ( $field['required'] ) {
            echo 'required ';
        }
        echo '>';
        
        echo '</div>';
    }

    private function handle_form_submission( $settings ) {
        // Validate and sanitize inputs
        $errors = [];
        
        $first_name = sanitize_text_field( $_POST['first_name'] ?? '' );
        $last_name = sanitize_text_field( $_POST['last_name'] ?? '' );
        $email = sanitize_email( $_POST['email'] ?? '' );
        $phone = sanitize_text_field( $_POST['phone'] ?? '' );
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        // Validation
        if ( $settings['first_name_required'] === 'yes' && empty( $first_name ) ) {
            $errors[] = __( 'First name is required.', 'merii-rcm' );
        }
        
        if ( $settings['last_name_required'] === 'yes' && empty( $last_name ) ) {
            $errors[] = __( 'Last name is required.', 'merii-rcm' );
        }
        
        if ( empty( $email ) || ! is_email( $email ) ) {
            $errors[] = __( 'Please enter a valid email address.', 'merii-rcm' );
        }
        
        if ( email_exists( $email ) ) {
            $errors[] = __( 'This email address is already registered.', 'merii-rcm' );
        }
        
        if ( $settings['show_phone_field'] === 'yes' && $settings['phone_required'] === 'yes' && empty( $phone ) ) {
            $errors[] = __( 'Phone number is required.', 'merii-rcm' );
        }
        
        $min_length = $settings['minimum_password_length'];
        if ( strlen( $password ) < $min_length ) {
            $errors[] = sprintf( __( 'Password must be at least %d characters long.', 'merii-rcm' ), $min_length );
        }
        
        if ( $password !== $confirm_password ) {
            $errors[] = __( 'Passwords do not match.', 'merii-rcm' );
        }

        if ( ! empty( $errors ) ) {
            echo '<div class="merii-error-message">';
            foreach ( $errors as $error ) {
                echo '<p>' . esc_html( $error ) . '</p>';
            }
            echo '</div>';
            return 'error';
        }

        // Create username from email
        $username = sanitize_user( $email );
        if ( username_exists( $username ) ) {
            $username = sanitize_user( $email . rand( 1, 1000 ) );
        }

        // Create user
        $user_data = [
            'user_login' => $username,
            'user_email' => $email,
            'user_pass' => $password,
            'first_name' => $first_name,
            'last_name' => $last_name,
            'display_name' => trim( $first_name . ' ' . $last_name ),
            'role' => $settings['user_role']
        ];

        $user_id = wp_insert_user( $user_data );

        if ( is_wp_error( $user_id ) ) {
            echo '<div class="merii-error-message">';
            echo '<p>' . esc_html( $user_id->get_error_message() ) . '</p>';
            echo '</div>';
            return 'error';
        }

        // Save phone number as user meta if provided
        if ( ! empty( $phone ) ) {
            update_user_meta( $user_id, 'phone', $phone );
        }

        // Auto login and redirect if enabled (use wp_redirect instead of JavaScript)
        if ( $settings['auto_login'] === 'yes' ) {
            wp_set_current_user( $user_id );
            wp_set_auth_cookie( $user_id );
            
            // Redirect if URL is provided
            if ( ! empty( $settings['redirect_url']['url'] ) ) {
                wp_redirect( esc_url( $settings['redirect_url']['url'] ) );
                exit;
            }
        }

        // Show success message if no redirect
        echo '<div class="merii-success-message">';
        echo '<p>' . esc_html( $settings['success_message'] ) . '</p>';
        echo '</div>';

        // JavaScript redirect as fallback if not auto-login
        if ( $settings['auto_login'] !== 'yes' && ! empty( $settings['redirect_url']['url'] ) ) {
            echo '<script>setTimeout(function(){ window.location.href = "' . esc_url( $settings['redirect_url']['url'] ) . '"; }, 2000);</script>';
        }
        
        return 'success';
    }
}
