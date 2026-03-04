<?php
if (!defined('ABSPATH')) exit;

class Sunwinwin_Shortcode {

    public function __construct() {
        add_shortcode('preis_calc', [$this, 'render']);
        add_action('wp_enqueue_scripts', [$this, 'register_assets']);
    }

    /**
     * Register CSS and JS with WordPress.
     * Files are only registered here — not loaded yet.
     * They are enqueued inside render() only when the shortcode is actually used.
     */
    public function register_assets() {
        wp_register_style(
            'sunwinwin-calculator',
            SUNWINWIN_URL . 'assets/calculator.css',
            [],
            SUNWINWIN_VERSION
        );

        wp_register_script(
            'sunwinwin-calculator',
            SUNWINWIN_URL . 'assets/calculator.js',
            [],
            SUNWINWIN_VERSION,
            true // load in footer
        );
    }

    /**
     * Fetch all published posts of a given post type.
     */
    private function get_posts_with_meta($post_type) {
        return get_posts([
            'post_type'      => $post_type,
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'orderby'        => 'menu_order',
            'order'          => 'ASC',
        ]);
    }

    /**
     * Build the full prices + defaults data array from the database.
     * This is passed to JS as window.SunwinwinPrices via wp_localize_script.
     */
    private function build_prices_data() {

        // ---- INVERTERS ----
        $inverter_rows = [];
        foreach ($this->get_posts_with_meta('sun_inverter') as $p) {
            $kw       = floatval(get_post_meta($p->ID, 'inverter_kw', true));
            $standard = get_post_meta($p->ID, 'inverter_standard_price', true);
            $premium  = get_post_meta($p->ID, 'inverter_premium_price', true);
            if (!$kw) continue;
            $inverter_rows[] = [
                'kw'       => $kw,
                'standard' => $standard !== '' ? floatval($standard) : null,
                'premium'  => $premium  !== '' ? floatval($premium)  : null,
            ];
        }
        usort($inverter_rows, fn($a, $b) => $a['kw'] <=> $b['kw']);

        // ---- BATTERIES ----
        $battery_rows = [];
        foreach ($this->get_posts_with_meta('sun_battery') as $p) {
            $kwh   = floatval(get_post_meta($p->ID, 'battery_kwh', true));
            $price = floatval(get_post_meta($p->ID, 'battery_price', true));
            if (!$kwh) continue;
            $battery_rows[] = ['kwh' => $kwh, 'price' => $price];
        }
        usort($battery_rows, fn($a, $b) => $a['kwh'] <=> $b['kwh']);

        // ---- MODULES ----
        $module_rows = [];
        foreach ($this->get_posts_with_meta('sun_module') as $p) {
            $w        = intval(get_post_meta($p->ID, 'module_watt', true));
            $standard = get_post_meta($p->ID, 'module_standard_price', true);
            $premium  = get_post_meta($p->ID, 'module_premium_price', true);
            if (!$w) continue;
            $module_rows[] = [
                'w'        => $w,
                'standard' => $standard !== '' ? floatval($standard) : null,
                'premium'  => $premium  !== '' ? floatval($premium)  : null,
            ];
        }
        usort($module_rows, fn($a, $b) => $a['w'] <=> $b['w']);

        // ---- WALLBOXES ----
        $wallbox_rows = [];
        foreach ($this->get_posts_with_meta('sun_wallbox') as $p) {
            $tier  = get_post_meta($p->ID, 'wallbox_tier', true) ?: 'standard';
            $price = floatval(get_post_meta($p->ID, 'wallbox_price', true));
            $wallbox_rows[] = [
                'name'  => get_the_title($p),
                'tier'  => $tier,
                'price' => $price,
            ];
        }

        // ---- FIXED PRICES from Settings ----
        $g = fn($k, $d) => floatval(get_option('sunwinwin_' . $k, $d));

        // ---- DEFAULTS (resolve post IDs → usable values) ----
        $def_bat_id     = (int) get_option('sunwinwin_default_battery');
        $def_mod_std_id = (int) get_option('sunwinwin_default_module_standard');
        $def_mod_pre_id = (int) get_option('sunwinwin_default_module_premium');
        $def_wb_std_id  = (int) get_option('sunwinwin_default_wallbox_standard');
        $def_wb_pre_id  = (int) get_option('sunwinwin_default_wallbox_premium');

        $def_bat_kwh = '';
        if ($def_bat_id) {
            $kwh = floatval(get_post_meta($def_bat_id, 'battery_kwh', true));
            if ($kwh) $def_bat_kwh = number_format($kwh, 2, '.', '');
        }

        $def_mod_std_w = 0;
        if ($def_mod_std_id) $def_mod_std_w = intval(get_post_meta($def_mod_std_id, 'module_watt', true));

        $def_mod_pre_w = 0;
        if ($def_mod_pre_id) $def_mod_pre_w = intval(get_post_meta($def_mod_pre_id, 'module_watt', true));

        $def_wb_std_name = '';
        if ($def_wb_std_id) $def_wb_std_name = get_the_title($def_wb_std_id);

        $def_wb_pre_name = '';
        if ($def_wb_pre_id) $def_wb_pre_name = get_the_title($def_wb_pre_id);

        return [
            'inverter'                  => $inverter_rows,
            'battery_standard'          => $battery_rows,
            'modules'                   => $module_rows,
            'wallbox'                   => $wallbox_rows,
            'understructure_per_module' => $g('understructure_per_module', 55),
            'mounting_per_module'       => $g('mounting_per_module', 75),
            'mounting_extra_fixed'      => $g('mounting_extra_fixed', 80),
            'scaffold_price_per_floor'  => $g('scaffold_price_per_floor', 400),
            'elec' => [
                'per_inverter'               => $g('elec_per_inverter', 500),
                'per_battery_base'           => $g('elec_per_battery_base', 400),
                'per_battery_module_5kwh'    => $g('elec_per_battery_module_5kwh', 250),
                'wallbox_install_incl_cable' => $g('elec_wallbox_install', 500),
                'meter_cabinet_work'         => $g('elec_meter_cabinet_work', 1500),
                'registration_fees'          => $g('elec_registration_fees', 800),
            ],
            'extras' => [
                'backup'                 => $g('extra_backup', 1000),
                'wallbox_extra_meter'    => $g('extra_wallbox_per_meter', 20),
                'sub_distribution_board' => $g('extra_sub_distribution', 1200),
                'wall_hole'              => $g('extra_wall_hole', 150),
                'per_field'              => $g('extra_per_field', 300),
            ],
            'wallbox_free_cable_meters' => $g('wallbox_free_cable_meters', 7),
            'defaults' => [
                'module_count'     => intval($g('default_module_count', 10)) ?: 10,
                'battery_kwh'      => $def_bat_kwh,
                'module_standard'  => $def_mod_std_w,
                'module_premium'   => $def_mod_pre_w,
                'wallbox_standard' => $def_wb_std_name,
                'wallbox_premium'  => $def_wb_pre_name,
            ],
        ];
    }

    public function render() {
        // Enqueue CSS — loads in <head>
        wp_enqueue_style('sunwinwin-calculator');

        // Attach price data to the JS file as window.SunwinwinPrices
        wp_localize_script('sunwinwin-calculator', 'SunwinwinPrices', $this->build_prices_data());

        // Enqueue JS — loads in footer after localize data is ready
        wp_enqueue_script('sunwinwin-calculator');

        $default_modules = intval(get_option('sunwinwin_default_module_count', 10)) ?: 10;

        ob_start();
        ?>

<div class="pv-widget">
  <div class="pv-body">

    <!-- LEFT: CONFIG -->
    <div class="pv-config">
      <div class="pv-section-heading">
        <h3>Wichtigste Hardware</h3>
        <div class="heading-underline"></div>
      </div>

      <!-- DACHFORM -->
      <div class="pv-section-label">
        <div class="pv-section-dot"></div>
        <span>Dachform</span>
      </div>
      <div class="pv-options" id="roof-opts">
        <div class="pv-opt active" data-val="steildach">
          <span class="opt-check">✓</span>
          <span class="opt-icon"><img src="https://sunwinwin.de/wp-content/uploads/2026/02/house.png" alt=""></span>
          <span class="opt-name">Steildach</span>
          <span class="opt-detail">Klassische Dachneigung</span>
        </div>
        <div class="pv-opt" data-val="flachdach">
          <span class="opt-check">✓</span>
          <span class="opt-icon"><img src="https://sunwinwin.de/wp-content/uploads/2026/02/building.png" alt=""></span>
          <span class="opt-name">Flachdach</span>
          <span class="opt-detail">Aufgeständert</span>
        </div>
      </div>
      <div style="font-size:14px;color:#7A9999;margin:8px 0 16px 4px;">Preis identisch kalkuliert, Auswahl nur fürs Formular.</div>

      <!-- GERÜST -->
      <div class="pv-section-label" style="margin-top:22px">
        <div class="pv-section-dot"></div>
        <span>Gerüst &amp; Absturzsicherung</span>
      </div>
      <div class="pv-options" id="scaffold-opts">
        <div class="pv-opt active" data-val="1">
          <span class="opt-check">✓</span>
          <span class="opt-name">Bungalow</span>
          <span class="opt-detail" id="scaffold-label-1">1 Etage + Dach</span>
        </div>
        <div class="pv-opt" data-val="2">
          <span class="opt-check">✓</span>
          <span class="opt-name">2 Etagen + Dach</span>
          <span class="opt-detail" id="scaffold-label-2"></span>
        </div>
        <div class="pv-opt" data-val="3">
          <span class="opt-check">✓</span>
          <span class="opt-name">3 Etagen + Dach</span>
          <span class="opt-detail" id="scaffold-label-3"></span>
        </div>
      </div>

      <!-- MODULE -->
      <div class="pv-section-label" style="margin-top:28px">
        <div class="pv-section-dot"></div>
        <span>Module</span>
      </div>
      <div class="pv-slider-wrap">
        <div class="pv-slider-top">
          <span class="pv-slider-label">Anzahl Module</span>
          <span class="pv-slider-val" id="mod-count-val"><?php echo $default_modules; ?> <span>Module</span></span>
        </div>
        <input type="range" class="pv-range" id="pc_modules" min="10" max="50" step="1" value="<?php echo esc_attr($default_modules); ?>">
        <div class="pv-slider-stats">
          <div class="pv-stat-pill" style="display:flex;flex-direction:column;align-items:flex-start;line-height:1.3;padding:6px 12px;">
            <div style="display:flex;align-items:center;gap:3px;">
              <span class="opt-icon"><img src="https://sunwinwin.de/wp-content/uploads/2026/02/thunder.png" alt=""></span>
              <b id="stat-kwp">–</b> <span>kWp</span>
            </div>
            <div style="font-size:12px;font-weight:400;color:#577373;margin-top:2px;">(aus Modulanzahl × Modul-Watt)</div>
          </div>
          <div class="pv-stat-pill" style="display:flex;flex-direction:column;align-items:flex-start;line-height:1.3;padding:6px 12px;">
            <div style="display:flex;align-items:center;gap:3px;">
              <span class="opt-icon"><img src="https://sunwinwin.de/wp-content/uploads/2026/02/triangular-ruler.png" alt=""></span>
              <b id="stat-area">–</b> <span>m²</span>
            </div>
            <div style="font-size:12px;font-weight:400;color:#577373;">m² Dachfläche (2 m² pro Modul)</div>
          </div>
          <div class="pv-stat-pill" style="display:flex;flex-direction:column;align-items:flex-start;line-height:1.3;padding:6px 12px;">
            <div style="display:flex;align-items:center;gap:3px;">
              <span class="opt-icon"><img src="https://sunwinwin.de/wp-content/uploads/2026/02/power-plug.png" alt=""></span>
              <span>WR auto:</span> <b id="stat-inv">–</b> <span>kW</span>
            </div>
            <div style="font-size:12px;font-weight:400;color:#577373;">(≈ 20% unter kWp)</div>
          </div>
        </div>
      </div>

      <div class="pv-select-label" style="margin-bottom:6px;margin-top:16px;">Modul-Tier</div>
      <div class="pv-options" id="mod-tier-opts">
        <div class="pv-opt active" data-val="standard">
          <span class="opt-check">✓</span>
          <span class="opt-name">Standard</span>
          <span class="opt-detail">Glas-Glas Fullblack</span>
        </div>
        <div class="pv-opt" data-val="premium">
          <span class="opt-check">✓</span>
          <span class="opt-name">Premium</span>
          <span class="opt-detail">TOPCon Technologie</span>
        </div>
      </div>

      <div style="height:10px"></div>
      <div class="pv-select-group">
        <span class="pv-select-label">Modul-Variante (Watt)</span>
        <select class="pv-select" id="pc_mod_model"></select>
      </div>

      <!-- WECHSELRICHTER -->
      <div class="pv-section-label">
        <div class="pv-section-dot"></div>
        <span>Wechselrichter-Tier</span>
      </div>
      <div class="pv-options" id="inv-tier-opts">
        <div class="pv-opt active" data-val="standard">
          <span class="opt-check">✓</span>
          <span class="opt-name">Standard</span>
          <span class="opt-detail">Huawei / Sungrow</span>
        </div>
        <div class="pv-opt" data-val="premium">
          <span class="opt-check">✓</span>
          <span class="opt-name">Premium</span>
          <span class="opt-detail">Fronius / Verto Plus</span>
        </div>
      </div>
      <div style="font-size:14px;color:#7A9999;margin:8px 0 16px 4px;">Autoauswahl: nächstliegend zur Regel (20–25% Unterdimensionierung).</div>

      <!-- BATTERIESPEICHER -->
      <div class="pv-section-label">
        <div class="pv-section-dot"></div>
        <span>Batteriespeicher</span>
      </div>
      <div class="pv-toggle-row">
        <div class="pv-switch-wrap" id="bat-switch">
          <div class="pv-switch-info">
            <span class="sw-name">Speicher hinzufügen</span>
            <span class="sw-price">Standard-Auswahl aktiv</span>
          </div>
          <div class="pv-switch-toggle"></div>
        </div>
      </div>
      <div class="pv-collapse" id="bat-collapse">
        <div class="pv-select-group">
          <span class="pv-select-label">Speicher-Größe (kWh)</span>
          <select class="pv-select" id="pc_bat_size"></select>
          <div style="font-size:14px;color:#7A9999;margin-top:6px;line-height:1.4;padding-left:2px;">Standard-Speicher gelten als kompatibel zu allen Wechselrichtern.</div>
        </div>
      </div>

      <!-- WALLBOX -->
      <div class="pv-section-label">
        <div class="pv-section-dot"></div>
        <span>Wallbox</span>
      </div>
      <div class="pv-toggle-row">
        <div class="pv-switch-wrap" id="wb-switch">
          <div class="pv-switch-info">
            <span class="sw-name">Wallbox hinzufügen</span>
            <span class="sw-price">E-Auto laden</span>
          </div>
          <div class="pv-switch-toggle"></div>
        </div>
      </div>
      <div class="pv-collapse" id="wb-collapse">
        <div class="pv-select-label" style="margin-bottom:6px;">Wallbox-Tier</div>
        <div class="pv-options" id="wb-tier-opts" style="margin-bottom:10px">
          <div class="pv-opt active" data-val="standard">
            <span class="opt-check">✓</span>
            <span class="opt-name">Standard</span>
            <span class="opt-detail">Huawei / Sungrow</span>
          </div>
          <div class="pv-opt" data-val="premium">
            <span class="opt-check">✓</span>
            <span class="opt-name">Premium</span>
            <span class="opt-detail">Fronius Wattpilot</span>
          </div>
        </div>
        <div class="pv-select-group">
          <span class="pv-select-label">Wallbox-Modell</span>
          <select class="pv-select" id="pc_wb_model"></select>
        </div>
        <div class="pv-select-group">
          <span class="pv-select-label">Distanz Wallbox → WR/Speicher (m)</span>
          <input type="number" class="pv-num-input" id="pc_wb_dist" min="0" step="0.5" value="8">
          <div style="font-size:14px;color:#7A9999;margin:8px 0 16px 4px;" id="wb-dist-note">Bis 7 m inkl., danach 20 €/m.</div>
        </div>
        <div style="height:8px"></div>
      </div>

      <!-- EXTRAS -->
      <div class="pv-section-label">
        <div class="pv-section-dot"></div>
        <span>Zusatzinfo</span>
      </div>
      <div class="pv-toggle-row">
        <div class="pv-switch-wrap" id="backup-switch">
          <div class="pv-switch-info">
            <span class="sw-name">Backup / Notstrom</span>
            <span class="sw-price" id="lbl-backup">Pauschal 1.000 €</span>
          </div>
          <div class="pv-switch-toggle"></div>
        </div>
        <div class="pv-switch-wrap" id="subdist-switch">
          <div class="pv-switch-info">
            <span class="sw-name">Unterverteiler</span>
            <span class="sw-price" id="lbl-subdist">Pauschal 1.200 €</span>
          </div>
          <div class="pv-switch-toggle"></div>
        </div>
      </div>
      <div class="pv-toggle-row" style="margin-top:10px;">
        <div class="pv-select-group">
          <span class="pv-select-label" id="lbl-wallholes">Wanddurchbrüche (Anzahl · 150 €/Stk.)</span>
          <input type="number" class="pv-num-input" id="pc_wallholes" min="0" step="1" value="0">
        </div>
        <div class="pv-select-group">
          <span class="pv-select-label" id="lbl-fields">Modulfelder (Anzahl · 300 €/Feld)</span>
          <input type="number" class="pv-num-input" id="pc_fields" min="1" step="1" value="1">
        </div>
      </div>

    </div><!-- /pv-config -->

    <!-- RIGHT: RESULTS -->
    <div class="pv-results">
      <div class="pv-kwp-badge">
        <div class="dot"></div>
        <span id="res-kwp-badge">Kalkulation wird geladen…</span>
      </div>
      <div class="pv-results-label">Gesamtpreis (netto)</div>
      <div class="pv-total-block">
        <span class="pv-total-num" id="res-total">– €</span>
        <div class="pv-total-sub">Alle Angaben netto · Richtwert</div>
      </div>
      <div class="pv-line-items" id="res-lines"></div>
      <button class="pv-print-btn" id="pv-print-btn">
        <svg width="16" height="16" fill="none" viewBox="0 0 24 24"><rect x="3" y="8" width="18" height="11" rx="2" stroke="#012F2F" stroke-width="2"/><path d="M7 8V5a1 1 0 0 1 1-1h8a1 1 0 0 1 1 1v3" stroke="#012F2F" stroke-width="2"/><rect x="7" y="14" width="10" height="2" rx="1" fill="#012F2F"/></svg>
        Als PDF drucken / speichern
      </button>
    </div>

  </div>
</div>

        <?php
        return ob_get_clean();
    }
}
