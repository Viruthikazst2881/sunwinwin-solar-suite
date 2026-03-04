<?php
/*
Plugin Name: Sunwinwin Solar Suite
Description: Professional PV Calculator System with full admin price management
Version: 2.0
Author: Sunwinwin
*/

if (!defined('ABSPATH')) exit;

define('SUNWINWIN_PATH', plugin_dir_path(__FILE__));
define('SUNWINWIN_URL', plugin_dir_url(__FILE__));
define('SUNWINWIN_VERSION', '2.0');

require_once SUNWINWIN_PATH . 'includes/class-cpt.php';
require_once SUNWINWIN_PATH . 'includes/class-meta-boxes.php';
require_once SUNWINWIN_PATH . 'includes/class-settings.php';
require_once SUNWINWIN_PATH . 'includes/class-shortcode.php';

add_action('plugins_loaded', function () {
    new Sunwinwin_CPT();
    new Sunwinwin_Meta_Boxes();
    new Sunwinwin_Settings();
    new Sunwinwin_Shortcode();
});

register_activation_hook(__FILE__, 'sunwinwin_activate');
function sunwinwin_activate() {
    // Set default fixed prices on first activation if not already set
    $defaults = [
        'understructure_per_module'   => 55,
        'mounting_per_module'         => 75,
        'mounting_extra_fixed'        => 80,
        'scaffold_price_per_floor'    => 400,
        'elec_per_inverter'           => 500,
        'elec_per_battery_base'       => 400,
        'elec_per_battery_module_5kwh'=> 250,
        'elec_wallbox_install'        => 500,
        'elec_meter_cabinet_work'     => 1500,
        'elec_registration_fees'      => 800,
        'extra_backup'                => 1000,
        'extra_sub_distribution'      => 1200,
        'extra_wall_hole'             => 150,
        'extra_per_field'             => 300,
        'extra_wallbox_per_meter'     => 20,
        'wallbox_free_cable_meters'   => 7,
    ];
    foreach ($defaults as $key => $val) {
        if (get_option('sunwinwin_' . $key) === false) {
            update_option('sunwinwin_' . $key, $val);
        }
    }
}
