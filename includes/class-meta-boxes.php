<?php
if (!defined('ABSPATH')) exit;

class Sunwinwin_Meta_Boxes {

    public function __construct() {
        add_action('add_meta_boxes', [$this, 'add_meta_boxes']);
        add_action('save_post',      [$this, 'save_meta']);
    }

    public function add_meta_boxes() {
        add_meta_box('sun_inverter_meta', 'Inverter Details', [$this, 'inverter_fields'], 'sun_inverter', 'normal', 'high');
        add_meta_box('sun_battery_meta',  'Battery Details',  [$this, 'battery_fields'],  'sun_battery',  'normal', 'high');
        add_meta_box('sun_module_meta',   'Module Details',   [$this, 'module_fields'],   'sun_module',   'normal', 'high');
        add_meta_box('sun_wallbox_meta',  'Wallbox Details',  [$this, 'wallbox_fields'],  'sun_wallbox',  'normal', 'high');
    }

    private function style() {
        ?>
        <style>
            .sun-field-table { width:100%; border-collapse:collapse; }
            .sun-field-table tr td { padding: 8px 4px; vertical-align: middle; }
            .sun-field-table tr td:first-child { font-weight: 600; width: 180px; color: #3c434a; }
            .sun-field-table input[type="number"],
            .sun-field-table select { width: 100%; max-width: 280px; padding: 6px 10px; border-radius: 4px; border: 1px solid #ccd0d4; }
            .sun-field-note { font-size: 12px; color: #777; margin-top: 3px; }
            .sun-default-row td { padding-top: 14px !important; border-top: 1px dashed #e0e0e0; }
            .sun-default-label { display: inline-flex; align-items: center; gap: 8px; cursor: pointer; font-weight: 600; color: #3c434a; }
            .sun-default-label input[type="checkbox"] { width: 16px; height: 16px; accent-color: #012F2F; cursor: pointer; }
            .sun-default-badge { display: inline-block; background: #012F2F; color: #FFE01B; font-size: 11px; font-weight: 700; padding: 2px 8px; border-radius: 4px; margin-left: 6px; }
            .sun-default-hint { font-size: 12px; color: #777; margin-top: 4px; }
        </style>
        <?php
    }

    /**
     * Renders the "Set as Default" checkbox row.
     * $key examples: 'battery', 'module_standard', 'module_premium', 'wallbox_standard', 'wallbox_premium'
     */
    private function default_row($post_id, $key, $label_suffix = '') {
        $option_key      = 'sunwinwin_default_' . $key;
        $current_default = get_option($option_key);
        $is_default      = ((int) $current_default === $post_id);
        ?>
        <tr class="sun-default-row">
            <td colspan="2">
                <label class="sun-default-label">
                    <input type="checkbox"
                           name="sun_set_default[<?php echo esc_attr($key); ?>]"
                           value="1"
                           <?php checked($is_default); ?>>
                    Set as Default<?php echo $label_suffix ? ' <em>(' . esc_html($label_suffix) . ')</em>' : ''; ?>
                    <?php if ($is_default): ?>
                        <span class="sun-default-badge">✓ Currently Default</span>
                    <?php endif; ?>
                </label>
                <div class="sun-default-hint">When checked, this item will be pre-selected in the calculator when the page loads.</div>
            </td>
        </tr>
        <?php
    }

    public function inverter_fields($post) {
        $this->style();
        wp_nonce_field('sun_meta_save', 'sun_meta_nonce');
        $kw       = get_post_meta($post->ID, 'inverter_kw', true);
        $standard = get_post_meta($post->ID, 'inverter_standard_price', true);
        $premium  = get_post_meta($post->ID, 'inverter_premium_price', true);
        ?>
        <table class="sun-field-table">
            <tr>
                <td><label for="inverter_kw">Size (kW)</label></td>
                <td>
                    <input type="number" step="0.1" name="inverter_kw" id="inverter_kw" value="<?php echo esc_attr($kw); ?>">
                    <div class="sun-field-note">The calculator auto-selects the best inverter match — no default needed here.</div>
                </td>
            </tr>
            <tr>
                <td><label for="inverter_standard_price">Standard Price (€)</label></td>
                <td>
                    <input type="number" step="1" name="inverter_standard_price" id="inverter_standard_price" value="<?php echo esc_attr($standard); ?>">
                    <div class="sun-field-note">e.g. Huawei / Sungrow tier</div>
                </td>
            </tr>
            <tr>
                <td><label for="inverter_premium_price">Premium Price (€)</label></td>
                <td>
                    <input type="number" step="1" name="inverter_premium_price" id="inverter_premium_price" value="<?php echo esc_attr($premium); ?>">
                    <div class="sun-field-note">e.g. Fronius / Verto Plus tier</div>
                </td>
            </tr>
        </table>
        <?php
    }

    public function battery_fields($post) {
        $this->style();
        wp_nonce_field('sun_meta_save', 'sun_meta_nonce');
        $kwh   = get_post_meta($post->ID, 'battery_kwh', true);
        $price = get_post_meta($post->ID, 'battery_price', true);
        ?>
        <table class="sun-field-table">
            <tr>
                <td><label for="battery_kwh">Capacity (kWh)</label></td>
                <td>
                    <input type="number" step="0.01" name="battery_kwh" id="battery_kwh" value="<?php echo esc_attr($kwh); ?>">
                </td>
            </tr>
            <tr>
                <td><label for="battery_price">Price (€)</label></td>
                <td>
                    <input type="number" step="1" name="battery_price" id="battery_price" value="<?php echo esc_attr($price); ?>">
                </td>
            </tr>
            <?php $this->default_row($post->ID, 'battery'); ?>
        </table>
        <?php
    }

    public function module_fields($post) {
        $this->style();
        wp_nonce_field('sun_meta_save', 'sun_meta_nonce');
        $w        = get_post_meta($post->ID, 'module_watt', true);
        $standard = get_post_meta($post->ID, 'module_standard_price', true);
        $premium  = get_post_meta($post->ID, 'module_premium_price', true);
        ?>
        <table class="sun-field-table">
            <tr>
                <td><label for="module_watt">Power (Watt)</label></td>
                <td>
                    <input type="number" step="1" name="module_watt" id="module_watt" value="<?php echo esc_attr($w); ?>">
                </td>
            </tr>
            <tr>
                <td><label for="module_standard_price">Standard Price (€/module)</label></td>
                <td>
                    <input type="number" step="0.01" name="module_standard_price" id="module_standard_price" value="<?php echo esc_attr($standard); ?>">
                    <div class="sun-field-note">Leave blank if not available in Standard tier (Glas-Glas Fullblack)</div>
                </td>
            </tr>
            <tr>
                <td><label for="module_premium_price">Premium Price (€/module)</label></td>
                <td>
                    <input type="number" step="0.01" name="module_premium_price" id="module_premium_price" value="<?php echo esc_attr($premium); ?>">
                    <div class="sun-field-note">Leave blank if not available in Premium tier (TOPCon)</div>
                </td>
            </tr>
            <?php $this->default_row($post->ID, 'module_standard', 'Standard tier'); ?>
            <?php $this->default_row($post->ID, 'module_premium',  'Premium tier'); ?>
        </table>
        <?php
    }

    public function wallbox_fields($post) {
        $this->style();
        wp_nonce_field('sun_meta_save', 'sun_meta_nonce');
        $tier  = get_post_meta($post->ID, 'wallbox_tier', true);
        $price = get_post_meta($post->ID, 'wallbox_price', true);
        ?>
        <table class="sun-field-table">
            <tr>
                <td><label for="wallbox_tier">Tier</label></td>
                <td>
                    <select name="wallbox_tier" id="wallbox_tier">
                        <option value="standard" <?php selected($tier, 'standard'); ?>>Standard (e.g. Huawei / Sungrow)</option>
                        <option value="premium"  <?php selected($tier, 'premium'); ?>>Premium (e.g. Fronius Wattpilot)</option>
                    </select>
                </td>
            </tr>
            <tr>
                <td><label for="wallbox_price">Price (€)</label></td>
                <td>
                    <input type="number" step="1" name="wallbox_price" id="wallbox_price" value="<?php echo esc_attr($price); ?>">
                </td>
            </tr>
            <?php $this->default_row($post->ID, 'wallbox_standard', 'Standard tier'); ?>
            <?php $this->default_row($post->ID, 'wallbox_premium',  'Premium tier'); ?>
        </table>
        <p style="font-size:12px;color:#777;margin-top:8px;">ℹ️ Set default for the tier this wallbox belongs to.</p>
        <?php
    }

    public function save_meta($post_id) {
        if (!isset($_POST['sun_meta_nonce']) || !wp_verify_nonce($_POST['sun_meta_nonce'], 'sun_meta_save')) return;
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
        if (!current_user_can('edit_post', $post_id)) return;

        // Save regular fields
        $fields = [
            'inverter_kw', 'inverter_standard_price', 'inverter_premium_price',
            'battery_kwh', 'battery_price',
            'module_watt', 'module_standard_price', 'module_premium_price',
            'wallbox_tier', 'wallbox_price',
        ];

        foreach ($fields as $field) {
            if (isset($_POST[$field])) {
                $value = $field === 'wallbox_tier'
                    ? sanitize_text_field($_POST[$field])
                    : (string) floatval($_POST[$field]);
                if ($_POST[$field] === '') {
                    delete_post_meta($post_id, $field);
                } else {
                    update_post_meta($post_id, $field, $value);
                }
            }
        }

        // Save "Set as Default" checkboxes
        $default_keys = ['battery', 'module_standard', 'module_premium', 'wallbox_standard', 'wallbox_premium'];
        $submitted    = isset($_POST['sun_set_default']) ? (array) $_POST['sun_set_default'] : [];

        foreach ($default_keys as $key) {
            $option = 'sunwinwin_default_' . $key;
            if (!empty($submitted[$key])) {
                // Set this post as the default
                update_option($option, $post_id);
            } else {
                // If this post WAS the default and is now unchecked, clear it
                if ((int) get_option($option) === $post_id) {
                    delete_option($option);
                }
            }
        }
    }
}
