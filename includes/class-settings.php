<?php
if (!defined('ABSPATH')) exit;

class Sunwinwin_Settings {

    public function __construct() {
        add_action('admin_menu',  [$this, 'register_settings_page']);
        add_action('admin_init',  [$this, 'register_settings']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_admin_styles']);
    }

    public function register_settings_page() {
        add_submenu_page(
            'sunwinwin_suite',
            'Calculator Settings',
            'Calculator Settings',
            'manage_options',
            'sunwinwin_settings',
            [$this, 'render_settings_page']
        );
    }

    public function register_settings() {
        $fields = [
            'understructure_per_module',
            'mounting_per_module',
            'mounting_extra_fixed',
            'scaffold_price_per_floor',
            'elec_per_inverter',
            'elec_per_battery_base',
            'elec_per_battery_module_5kwh',
            'elec_wallbox_install',
            'elec_meter_cabinet_work',
            'elec_registration_fees',
            'extra_backup',
            'extra_sub_distribution',
            'extra_wall_hole',
            'extra_per_field',
            'extra_wallbox_per_meter',
            'wallbox_free_cable_meters',
        ];
        foreach ($fields as $field) {
            register_setting('sunwinwin_settings_group', 'sunwinwin_' . $field, [
                'type'              => 'number',
                'sanitize_callback' => 'floatval',
            ]);
        }
    }

    public function enqueue_admin_styles($hook) {
        // Only on our pages
        if (strpos($hook, 'sunwinwin') === false && strpos($hook, 'sun_inverter') === false
            && strpos($hook, 'sun_battery') === false && strpos($hook, 'sun_module') === false
            && strpos($hook, 'sun_wallbox') === false) return;

        wp_add_inline_style('wp-admin', $this->admin_css());
    }

    private function admin_css() {
        return '
        .sun-admin-wrap { max-width: 900px; }
        .sun-dashboard-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px,1fr)); gap: 16px; margin: 20px 0; }
        .sun-dashboard-card { background: #fff; border: 1px solid #e0e0e0; border-radius: 8px; padding: 20px; text-align: center; box-shadow: 0 1px 4px rgba(0,0,0,.06); }
        .sun-dashboard-card h3 { margin: 0 0 6px; font-size: 14px; color: #555; }
        .sun-dashboard-card .count { font-size: 36px; font-weight: 700; color: #012F2F; }
        .sun-dashboard-card a { display: inline-block; margin-top: 10px; font-size: 13px; }
        .sun-settings-section { background: #fff; border: 1px solid #e0e0e0; border-radius: 8px; padding: 24px; margin-bottom: 24px; }
        .sun-settings-section h2 { margin: 0 0 16px; padding-bottom: 10px; border-bottom: 2px solid #FFE01B; font-size: 16px; color: #012F2F; }
        .sun-field-row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 12px; }
        .sun-field-row label { font-weight: 600; font-size: 13px; color: #3c434a; display: block; margin-bottom: 4px; }
        .sun-field-row input[type="number"] { width: 100%; max-width: 200px; padding: 7px 10px; border-radius: 4px; border: 1px solid #ccd0d4; font-size: 14px; }
        .sun-field-note { font-size: 12px; color: #888; margin-top: 3px; }
        .sun-shortcode-box { background: #f0f6fc; border: 1px solid #c3d9f0; border-radius: 6px; padding: 14px 18px; margin: 12px 0; font-family: monospace; font-size: 15px; color: #012F2F; }
        .sun-badge { display: inline-block; background: #012F2F; color: #FFE01B; border-radius: 4px; padding: 2px 8px; font-size: 11px; font-weight: 700; vertical-align: middle; margin-left: 6px; }
        ';
    }

    public static function render_dashboard() {
        $inv_count = wp_count_posts('sun_inverter')->publish;
        $bat_count = wp_count_posts('sun_battery')->publish;
        $mod_count = wp_count_posts('sun_module')->publish;
        $wb_count  = wp_count_posts('sun_wallbox')->publish;
        ?>
        <div class="wrap sun-admin-wrap">
            <h1>☀️ Solar Suite <span class="sun-badge">v2.0</span></h1>
            <p>Manage all pricing components for the PV calculator. Use the shortcode <code>[preis_calc]</code> to embed the calculator on any page.</p>

            <div class="sun-dashboard-grid">
                <div class="sun-dashboard-card">
                    <h3>Inverters</h3>
                    <div class="count"><?php echo $inv_count; ?></div>
                    <a href="<?php echo admin_url('edit.php?post_type=sun_inverter'); ?>">Manage →</a>
                </div>
                <div class="sun-dashboard-card">
                    <h3>Batteries</h3>
                    <div class="count"><?php echo $bat_count; ?></div>
                    <a href="<?php echo admin_url('edit.php?post_type=sun_battery'); ?>">Manage →</a>
                </div>
                <div class="sun-dashboard-card">
                    <h3>Modules</h3>
                    <div class="count"><?php echo $mod_count; ?></div>
                    <a href="<?php echo admin_url('edit.php?post_type=sun_module'); ?>">Manage →</a>
                </div>
                <div class="sun-dashboard-card">
                    <h3>Wallboxes</h3>
                    <div class="count"><?php echo $wb_count; ?></div>
                    <a href="<?php echo admin_url('edit.php?post_type=sun_wallbox'); ?>">Manage →</a>
                </div>
            </div>

            <div class="sun-settings-section">
                <h2>Shortcode</h2>
                <p>Embed the price calculator on any page or post:</p>
                <div class="sun-shortcode-box">[preis_calc]</div>
            </div>

            <div class="sun-settings-section">
                <h2>Quick Links</h2>
                <p>
                    <a href="<?php echo admin_url('options-general.php?page=sunwinwin_settings'); ?>" class="button button-primary">⚙️ Calculator Settings (Fixed Prices)</a>
                    &nbsp;
                    <a href="<?php echo admin_url('post-new.php?post_type=sun_inverter'); ?>" class="button">+ Add Inverter</a>
                    &nbsp;
                    <a href="<?php echo admin_url('post-new.php?post_type=sun_battery'); ?>" class="button">+ Add Battery</a>
                    &nbsp;
                    <a href="<?php echo admin_url('post-new.php?post_type=sun_module'); ?>" class="button">+ Add Module</a>
                    &nbsp;
                    <a href="<?php echo admin_url('post-new.php?post_type=sun_wallbox'); ?>" class="button">+ Add Wallbox</a>
                </p>
            </div>
        </div>
        <?php
    }

    public function render_settings_page() {
        if (!current_user_can('manage_options')) return;
        ?>
        <div class="wrap sun-admin-wrap">
            <h1>⚙️ Calculator Settings</h1>
            <p>These fixed prices power the PV calculator. All values in <strong>€</strong>.</p>

            <form method="post" action="options.php">
                <?php settings_fields('sunwinwin_settings_group'); ?>

                <!-- INSTALLATION -->
                <div class="sun-settings-section">
                    <h2>Installation & Mounting</h2>
                    <div class="sun-field-row">
                        <div>
                            <label>Understructure per Module (€)</label>
                            <input type="number" step="0.01" name="sunwinwin_understructure_per_module" value="<?php echo esc_attr(get_option('sunwinwin_understructure_per_module', 55)); ?>">
                            <div class="sun-field-note">Novotegra Premium rail system, per module</div>
                        </div>
                        <div>
                            <label>Mounting per Module (€)</label>
                            <input type="number" step="0.01" name="sunwinwin_mounting_per_module" value="<?php echo esc_attr(get_option('sunwinwin_mounting_per_module', 75)); ?>">
                            <div class="sun-field-note">Labour cost per module installed</div>
                        </div>
                    </div>
                    <div class="sun-field-row">
                        <div>
                            <label>Mounting Fixed Extra (€)</label>
                            <input type="number" step="0.01" name="sunwinwin_mounting_extra_fixed" value="<?php echo esc_attr(get_option('sunwinwin_mounting_extra_fixed', 80)); ?>">
                            <div class="sun-field-note">One-time fixed setup cost per job</div>
                        </div>
                        <div>
                            <label>Scaffolding per Floor (€)</label>
                            <input type="number" step="1" name="sunwinwin_scaffold_price_per_floor" value="<?php echo esc_attr(get_option('sunwinwin_scaffold_price_per_floor', 400)); ?>">
                            <div class="sun-field-note">Multiplied by number of floors selected</div>
                        </div>
                    </div>
                </div>

                <!-- ELECTRICAL -->
                <div class="sun-settings-section">
                    <h2>Electrical / Installation Costs</h2>
                    <div class="sun-field-row">
                        <div>
                            <label>Electrical per Inverter (€)</label>
                            <input type="number" step="1" name="sunwinwin_elec_per_inverter" value="<?php echo esc_attr(get_option('sunwinwin_elec_per_inverter', 500)); ?>">
                        </div>
                        <div>
                            <label>Meter Cabinet Work (€)</label>
                            <input type="number" step="1" name="sunwinwin_elec_meter_cabinet_work" value="<?php echo esc_attr(get_option('sunwinwin_elec_meter_cabinet_work', 1500)); ?>">
                        </div>
                    </div>
                    <div class="sun-field-row">
                        <div>
                            <label>Registration Fees (€)</label>
                            <input type="number" step="1" name="sunwinwin_elec_registration_fees" value="<?php echo esc_attr(get_option('sunwinwin_elec_registration_fees', 800)); ?>">
                        </div>
                        <div>
                            <label>Battery Base Electrical (€)</label>
                            <input type="number" step="1" name="sunwinwin_elec_per_battery_base" value="<?php echo esc_attr(get_option('sunwinwin_elec_per_battery_base', 400)); ?>">
                        </div>
                    </div>
                    <div class="sun-field-row">
                        <div>
                            <label>Battery per 5 kWh Module (€)</label>
                            <input type="number" step="1" name="sunwinwin_elec_per_battery_module_5kwh" value="<?php echo esc_attr(get_option('sunwinwin_elec_per_battery_module_5kwh', 250)); ?>">
                            <div class="sun-field-note">Added per 5 kWh block of battery capacity</div>
                        </div>
                        <div>
                            <label>Wallbox Install incl. Cable (€)</label>
                            <input type="number" step="1" name="sunwinwin_elec_wallbox_install" value="<?php echo esc_attr(get_option('sunwinwin_elec_wallbox_install', 500)); ?>">
                        </div>
                    </div>
                </div>

                <!-- EXTRAS -->
                <div class="sun-settings-section">
                    <h2>Extras & Optional Add-ons</h2>
                    <div class="sun-field-row">
                        <div>
                            <label>Backup / Emergency Power (€)</label>
                            <input type="number" step="1" name="sunwinwin_extra_backup" value="<?php echo esc_attr(get_option('sunwinwin_extra_backup', 1000)); ?>">
                            <div class="sun-field-note">Flat fee when backup toggle is on</div>
                        </div>
                        <div>
                            <label>Sub Distribution Board (€)</label>
                            <input type="number" step="1" name="sunwinwin_extra_sub_distribution" value="<?php echo esc_attr(get_option('sunwinwin_extra_sub_distribution', 1200)); ?>">
                            <div class="sun-field-note">Flat fee when Unterverteiler is toggled</div>
                        </div>
                    </div>
                    <div class="sun-field-row">
                        <div>
                            <label>Wall Hole per Unit (€)</label>
                            <input type="number" step="1" name="sunwinwin_extra_wall_hole" value="<?php echo esc_attr(get_option('sunwinwin_extra_wall_hole', 150)); ?>">
                            <div class="sun-field-note">Per Wanddurchbruch (wall penetration)</div>
                        </div>
                        <div>
                            <label>Per Module Field (€)</label>
                            <input type="number" step="1" name="sunwinwin_extra_per_field" value="<?php echo esc_attr(get_option('sunwinwin_extra_per_field', 300)); ?>">
                            <div class="sun-field-note">Per separate roof section / field</div>
                        </div>
                    </div>
                    <div class="sun-field-row">
                        <div>
                            <label>Wallbox Extra per Meter (€)</label>
                            <input type="number" step="1" name="sunwinwin_extra_wallbox_per_meter" value="<?php echo esc_attr(get_option('sunwinwin_extra_wallbox_per_meter', 20)); ?>">
                            <div class="sun-field-note">Applied to each meter beyond the free distance</div>
                        </div>
                        <div>
                            <label>Wallbox Free Cable Meters</label>
                            <input type="number" step="1" name="sunwinwin_wallbox_free_cable_meters" value="<?php echo esc_attr(get_option('sunwinwin_wallbox_free_cable_meters', 7)); ?>">
                            <div class="sun-field-note">Included in base install price (default: 7 m)</div>
                        </div>
                    </div>
                </div>

                <?php submit_button('Save Settings'); ?>
            </form>
        </div>
        <?php
    }
}
