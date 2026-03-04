<?php
if (!defined('ABSPATH')) exit;

class Sunwinwin_CPT {

    public function __construct() {
        add_action('init', [$this, 'register_post_types']);
        add_action('admin_menu', [$this, 'register_parent_menu']);
    }

    public function register_parent_menu() {
        add_menu_page(
            'Solar Suite',
            'Solar Suite',
            'manage_options',
            'sunwinwin_suite',
            ['\Sunwinwin_Settings', 'render_dashboard'],
            'dashicons-admin-generic',
            25
        );
    }

    public function register_post_types() {

        // INVERTERS
        register_post_type('sun_inverter', [
            'labels' => [
                'name'               => 'Inverters',
                'singular_name'      => 'Inverter',
                'add_new_item'       => 'Add New Inverter',
                'edit_item'          => 'Edit Inverter',
            ],
            'public'       => false,
            'show_ui'      => true,
            'show_in_menu' => 'sunwinwin_suite',
            'supports'     => ['title'],
        ]);

        // BATTERY
        register_post_type('sun_battery', [
            'labels' => [
                'name'               => 'Battery Standard',
                'singular_name'      => 'Battery',
                'add_new_item'       => 'Add New Battery',
                'edit_item'          => 'Edit Battery',
            ],
            'public'       => false,
            'show_ui'      => true,
            'show_in_menu' => 'sunwinwin_suite',
            'supports'     => ['title'],
        ]);

        // MODULES
        register_post_type('sun_module', [
            'labels' => [
                'name'               => 'Modules',
                'singular_name'      => 'Module',
                'add_new_item'       => 'Add New Module',
                'edit_item'          => 'Edit Module',
            ],
            'public'       => false,
            'show_ui'      => true,
            'show_in_menu' => 'sunwinwin_suite',
            'supports'     => ['title'],
        ]);

        // WALLBOX
        register_post_type('sun_wallbox', [
            'labels' => [
                'name'               => 'Wallbox',
                'singular_name'      => 'Wallbox',
                'add_new_item'       => 'Add New Wallbox',
                'edit_item'          => 'Edit Wallbox',
            ],
            'public'       => false,
            'show_ui'      => true,
            'show_in_menu' => 'sunwinwin_suite',
            'supports'     => ['title'],
        ]);
    }
}
