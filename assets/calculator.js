/**
 * Sunwinwin Solar Suite — Calculator Logic
 * PRICES object is injected by PHP via wp_localize_script as window.SunwinwinPrices
 */
(function () {
  "use strict";

  /* PRICES comes from PHP via wp_localize_script */
  const PRICES = window.SunwinwinPrices;

  /* ===== HELPERS ===== */
  const $ = id => document.getElementById(id);
  const EUR = v =>
    (Math.round(v * 100) / 100).toLocaleString("de-DE", {
      minimumFractionDigits: 2,
      maximumFractionDigits: 2,
    }) + " €";

  /* ===== DYNAMIC LABEL UPDATES ===== */
  function updateScaffoldLabels() {
    const pf = PRICES.scaffold_price_per_floor;
    const n1 = $("scaffold-label-1"); if (n1) n1.textContent = `1 Etage + Dach · ${EUR(pf)}`;
    const n2 = $("scaffold-label-2"); if (n2) n2.textContent = `${EUR(pf * 2)}`;
    const n3 = $("scaffold-label-3"); if (n3) n3.textContent = `${EUR(pf * 3)}`;
  }

  function updateExtraLabels() {
    const lbk = $("lbl-backup");    if (lbk) lbk.textContent = `Pauschal ${EUR(PRICES.extras.backup)}`;
    const lbs = $("lbl-subdist");   if (lbs) lbs.textContent = `Pauschal ${EUR(PRICES.extras.sub_distribution_board)}`;
    const lwh = $("lbl-wallholes"); if (lwh) lwh.textContent = `Wanddurchbrüche (Anzahl · ${EUR(PRICES.extras.wall_hole)}/Stk.)`;
    const lf  = $("lbl-fields");    if (lf)  lf.textContent  = `Modulfelder (Anzahl · ${EUR(PRICES.extras.per_field)}/Feld)`;
    const wdn = $("wb-dist-note");  if (wdn) wdn.textContent = `Bis ${PRICES.wallbox_free_cable_meters} m inkl., danach ${EUR(PRICES.extras.wallbox_extra_meter)}/m.`;
  }

  /* ===== STATE ===== */
  let state = {
    roof: "steildach",
    scaffold: 1,
    modules: PRICES.defaults.module_count,
    modTier: "standard",
    modW: 0,
    invTier: "standard",
    batOn: false,
    batKwh: 0,
    wbOn: false,
    wbTier: "standard",
    wbModel: "",
    wbDist: 8,
    backup: false,
    subdist: false,
    wallholes: 0,
    fields: 1,
  };

  /* ===== INVERTER AUTO-PICK ===== */
  function pickInverterSize(kwp) {
    if (!PRICES.inverter.length) return null;
    const target = kwp * 0.8,
      min = kwp * 0.75,
      max = kwp;
    const candidates = PRICES.inverter.filter(x => x.kw >= min && x.kw <= max);
    const pool = candidates.length ? candidates : PRICES.inverter.slice();
    let best = pool[0],
      bestD = Math.abs(pool[0].kw - target);
    for (const x of pool) {
      const d = Math.abs(x.kw - target);
      if (d < bestD) { best = x; bestD = d; }
    }
    return best;
  }

  /* ===== FILL DROPDOWNS ===== */
  function fillModuleModels() {
    const sel = $("pc_mod_model");
    const currentVal = state.modW;
    sel.innerHTML = "";
    PRICES.modules
      .filter(m => m[state.modTier] != null)
      .forEach(r => {
        const o = document.createElement("option");
        o.value = r.w;
        o.textContent = `${r.w} W (${EUR(r[state.modTier])}/Modul)${state.modTier === "premium" ? " - Premium" : ""}`;
        sel.appendChild(o);
      });

    // Priority: 1) previously selected, 2) admin default, 3) first option
    const adminDefault =
      state.modTier === "premium"
        ? PRICES.defaults.module_premium
        : PRICES.defaults.module_standard;

    if (currentVal && Array.from(sel.options).some(o => parseInt(o.value) === currentVal)) {
      sel.value = currentVal;
    } else if (adminDefault && Array.from(sel.options).some(o => parseInt(o.value) === adminDefault)) {
      sel.value = String(adminDefault);
    }
    state.modW = sel.value ? parseInt(sel.value) : 0;
  }

  function fillBattery() {
    const sel = $("pc_bat_size");
    sel.innerHTML = "";
    PRICES.battery_standard
      .slice()
      .sort((a, b) => a.kwh - b.kwh)
      .forEach(r => {
        const o = document.createElement("option");
        o.value = r.kwh.toFixed(2);
        o.textContent = `${r.kwh.toFixed(2)} kWh  ·  ${EUR(r.price)}`;
        sel.appendChild(o);
      });

    // Apply admin default battery
    if (
      PRICES.defaults.battery_kwh &&
      Array.from(sel.options).some(o => o.value === PRICES.defaults.battery_kwh)
    ) {
      sel.value = PRICES.defaults.battery_kwh;
    }
    state.batKwh = sel.value ? parseFloat(sel.value) : 0;
  }

  function fillWallboxModels() {
    const sel = $("pc_wb_model");
    sel.innerHTML = "";
    PRICES.wallbox
      .filter(w => w.tier === state.wbTier)
      .forEach(r => {
        const o = document.createElement("option");
        o.value = r.name;
        o.textContent = `${r.name}  ·  ${EUR(r.price)}`;
        sel.appendChild(o);
      });

    // Apply admin default wallbox
    const adminDefault =
      state.wbTier === "premium"
        ? PRICES.defaults.wallbox_premium
        : PRICES.defaults.wallbox_standard;

    if (adminDefault && Array.from(sel.options).some(o => o.value === adminDefault)) {
      sel.value = adminDefault;
    }
    state.wbModel = sel.value || "";
  }

  /* ===== OPTION GROUPS ===== */
  function makeOptGroup(containerId, stateKey, onChange) {
    const cont = $(containerId);
    if (!cont) return;
    cont.querySelectorAll(".pv-opt").forEach(opt => {
      opt.addEventListener("click", () => {
        cont.querySelectorAll(".pv-opt").forEach(o => o.classList.remove("active"));
        opt.classList.add("active");
        state[stateKey] = opt.dataset.val;
        if (stateKey === "scaffold") state.scaffold = parseInt(opt.dataset.val);
        onChange();
      });
    });
  }

  /* ===== TOGGLE SWITCHES ===== */
  function makeSwitch(btnId, stateKey, collapseId, onChange) {
    const btn = $(btnId);
    if (!btn) return;
    btn.addEventListener("click", () => {
      state[stateKey] = !state[stateKey];
      btn.classList.toggle("active", state[stateKey]);
      if (collapseId) {
        const col = $(collapseId);
        col.classList.toggle("open", state[stateKey]);
      }
      onChange();
    });
  }

  /* ===== UPDATE STATS BAR ===== */
  function updateStats() {
    const kwp = state.modW ? (state.modules * state.modW) / 1000 : 0;
    $("mod-count-val").innerHTML = `${state.modules} <span>Module</span>`;
    $("stat-kwp").textContent = kwp ? kwp.toFixed(2) : "–";
    $("stat-area").textContent = state.modules * 2;
    if (kwp) {
      const inv = pickInverterSize(kwp);
      $("stat-inv").textContent = inv ? inv.kw : "–";
    } else {
      $("stat-inv").textContent = "–";
    }
  }

  /* ===== MAIN CALCULATION ===== */
  function calc() {
    updateStats();
    const n = state.modules,
      modW = state.modW;
    if (!modW) { renderEmpty(); return; }

    const kwp           = (n * modW) / 1000;
    const modRow        = PRICES.modules.find(m => m.w === modW);
    const modPriceEach  = modRow ? modRow[state.modTier] || 0 : 0;
    const modSum        = n * modPriceEach;
    const understructure = n * PRICES.understructure_per_module;
    const mounting      = n * PRICES.mounting_per_module + PRICES.mounting_extra_fixed;
    const scaffold      = state.scaffold * PRICES.scaffold_price_per_floor;
    const invPicked     = pickInverterSize(kwp);
    const invPrice      = invPicked ? invPicked[state.invTier] ?? 0 : 0;

    let elecBase = PRICES.elec.per_inverter + PRICES.elec.meter_cabinet_work + PRICES.elec.registration_fees;

    let batPrice = 0, batElec = 0;
    if (state.batOn) {
      const val = $("pc_bat_size").value || "";
      state.batKwh = val ? parseFloat(val) : 0;
      const br = PRICES.battery_standard.find(b => b.kwh.toFixed(2) === val);
      batPrice = br ? br.price : 0;
      batElec  = PRICES.elec.per_battery_base + Math.ceil(state.batKwh / 5) * PRICES.elec.per_battery_module_5kwh;
    }

    let wbPrice = 0, wbElec = 0, wbExtra = 0;
    if (state.wbOn) {
      const wbRow = PRICES.wallbox.find(w => w.name === $("pc_wb_model").value);
      wbPrice = wbRow ? wbRow.price : 0;
      wbElec  = PRICES.elec.wallbox_install_incl_cable;
      wbExtra = Math.max(0, state.wbDist - PRICES.wallbox_free_cable_meters) * PRICES.extras.wallbox_extra_meter;
    }

    let extras = 0;
    if (state.backup)  extras += PRICES.extras.backup;
    if (state.subdist) extras += PRICES.extras.sub_distribution_board;
    extras += state.wallholes * PRICES.extras.wall_hole;
    extras += state.fields    * PRICES.extras.per_field;

    const totalElec = elecBase + batElec + wbElec;
    const total = modSum + understructure + mounting + scaffold + invPrice + batPrice + wbPrice + totalElec + wbExtra + extras;

    $("res-kwp-badge").textContent = `${kwp.toFixed(2)} kWp · ${state.modules} Module · ${state.modules * 2} m²`;
    $("res-total").textContent = EUR(total);

    /* Build line items */
    const lines = [
      { name: `${n} × ${modW} W Module`, sub: state.modTier === "premium" ? "TOPCon" : "Glas-Glas Fullblack", val: modSum },
      { name: "Unterkonstruktion", sub: "Novotegra Premium", val: understructure },
      { name: "Montage", sub: null, val: mounting },
      { name: "Gerüst & Absturzsicherung", sub: null, val: scaffold },
      { divider: true },
      { name: `Wechselrichter ${invPicked ? invPicked.kw : "–"} kW`, sub: state.invTier === "premium" ? "Fronius / Verto Plus" : "Huawei / Sungrow", val: invPrice, hl: true },
      { divider: true },
    ];

    if (state.batOn && state.batKwh) {
      lines.push({ name: `Batteriespeicher ${state.batKwh.toFixed(1)} kWh`, sub: "Standard", val: batPrice });
      lines.push({ name: "Speicher-Elektroinstallation", sub: null, val: batElec });
    } else {
      lines.push({ name: "Batteriespeicher", sub: null, val: null, dim: true });
    }

    lines.push({ divider: true });

    if (state.wbOn && wbPrice) {
      lines.push({ name: $("pc_wb_model").value || "Wallbox", sub: state.wbTier, val: wbPrice });
      if (wbElec)  lines.push({ name: "Wallbox-Montage inkl. Kabel", sub: null, val: wbElec });
      if (wbExtra) lines.push({ name: `Kabelweg-Extra (${state.wbDist}m)`, sub: null, val: wbExtra });
    } else {
      lines.push({ name: "Wallbox", sub: null, val: null, dim: true });
    }

    lines.push({ divider: true });
    lines.push({ name: "Elektro · Zählerschrank · Anmeldung", sub: null, val: totalElec });
    if (extras) lines.push({ name: "Extras & Zusatzoptionen", sub: null, val: extras });

    /* Render line items */
    const cont = $("res-lines");
    cont.innerHTML = "";
    lines.forEach(l => {
      if (l.divider) {
        const d = document.createElement("div");
        d.className = "pv-res-divider";
        cont.appendChild(d);
        return;
      }
      const row = document.createElement("div");
      row.className = "pv-line" + (l.hl ? " highlight" : "") + (l.dim ? " dim" : "");
      row.innerHTML = `<div class="pv-line-name">${l.name}${l.sub ? `<span class="sub">${l.sub}</span>` : ""}</div>
        <div class="pv-line-val">${l.val != null ? EUR(l.val) : "nicht gewählt"}</div>`;
      cont.appendChild(row);
    });
  }

  function renderEmpty() {
    $("res-kwp-badge").textContent = "Bitte Modulvariante wählen";
    $("res-total").textContent = "– €";
    $("res-lines").innerHTML = "";
  }

  /* ===== PDF EXPORT ===== */
  function exportPdf() {
    calc();
    const lines = $("res-lines").innerHTML;
    const total = $("res-total").textContent;
    const kwp   = $("res-kwp-badge").textContent;

    const html = `<!doctype html><html><head><meta charset="utf-8"><title>PV-Angebot</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700;900&display=swap" rel="stylesheet">
    <style>
      body{font-family:'Roboto',sans-serif;background:#F7F5F0;color:#012F2F;margin:2cm 1.8cm}
      h1{font-size:2.2rem;color:#012F2F;border-bottom:4px solid #FFE01B;padding-bottom:6px}
      .meta{color:#577373;font-size:.85rem;margin-bottom:24px}
      .kwp{background:#012F2F;color:#FFE01B;display:inline-block;padding:5px 16px;border-radius:30px;font-size:.8rem;font-weight:700;margin-bottom:20px}
      .line{display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid #012F2F15;font-size:.85rem}
      .line .n{color:#2b5f5f} .line .v{font-weight:700}
      .line.hl .n{color:#012F2F;font-weight:700} .line.hl .v{color:#012F2F}
      .line.dim{opacity:.4} .line.dim .v{font-style:italic;font-weight:400}
      .divider{height:1px;background:linear-gradient(90deg,#FFE01B80,transparent);margin:6px 0}
      .total{font-size:2rem;font-weight:900;background:#FFE01B;display:inline-block;padding:10px 28px;border-radius:60px;border:3px solid #012F2F;margin-top:20px}
      .foot{color:#577070;margin-top:24px;font-size:.75rem}
    </style></head><body>
    <h1>PV-Angebot</h1>
    <div class="meta">Erstellt am ${new Date().toLocaleString("de-DE")} &middot; Netto-Preise</div>
    <div class="kwp">${kwp}</div>
    <div class="lines">${lines
      .replace(/pv-line highlight/g, "line hl")
      .replace(/pv-line dim/g, "line dim")
      .replace(/pv-line"/g, 'line"')
      .replace(/pv-line /g, "line ")
      .replace(/pv-res-divider/g, "divider")
      .replace(/pv-line-name/g, "n")
      .replace(/pv-line-val/g, "v")
      .replace(/ class="sub"[^>]*>([^<]*)<\/span>/g, " <em>$1</em>")
    }</div>
    <div class="total">${total}</div>
    <div class="foot">Unverbindlicher Richtwert &middot; Details wie im Kalkulator</div>
    <script>window.onload = () => window.print();<\/script>
    </body></html>`;

    const w = window.open("", "_blank");
    if (!w) { alert("Popup blockiert – bitte Popups erlauben."); return; }
    w.document.open();
    w.document.write(html);
    w.document.close();
  }

  /* ===== INIT ===== */
  function init() {
    updateScaffoldLabels();
    updateExtraLabels();

    fillModuleModels();
    fillBattery();
    fillWallboxModels();

    makeOptGroup("roof-opts",     "roof",    calc);
    makeOptGroup("scaffold-opts", "scaffold", calc);
    makeOptGroup("mod-tier-opts", "modTier", () => { fillModuleModels(); calc(); });
    makeOptGroup("inv-tier-opts", "invTier", calc);
    makeOptGroup("wb-tier-opts",  "wbTier",  () => { fillWallboxModels(); calc(); });

    makeSwitch("bat-switch",    "batOn",    "bat-collapse", calc);
    makeSwitch("wb-switch",     "wbOn",     "wb-collapse",  calc);
    makeSwitch("backup-switch", "backup",   null,           calc);
    makeSwitch("subdist-switch","subdist",  null,           calc);

    const mod = $("pc_modules");
    mod.addEventListener("input",  () => { state.modules = parseInt(mod.value); calc(); });
    $("pc_mod_model").addEventListener("change", e => { state.modW = parseInt(e.target.value) || 0; calc(); });
    $("pc_bat_size").addEventListener("change",  () => calc());
    $("pc_wb_model").addEventListener("change",  () => calc());
    $("pc_wb_dist").addEventListener("input",    e => { state.wbDist = parseFloat(e.target.value) || 0; calc(); });
    $("pc_wallholes").addEventListener("input",  e => { state.wallholes = parseInt(e.target.value) || 0; calc(); });
    $("pc_fields").addEventListener("input",     e => { state.fields = parseInt(e.target.value) || 1; calc(); });
    $("pv-print-btn").addEventListener("click",  exportPdf);

    state.modW = parseInt($("pc_mod_model").value) || 0;
    calc();
  }

  if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", init);
  else init();
})();
