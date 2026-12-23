<?= view('frontend/inc/header') ?>

<?php if (empty($googleMapsKey)): ?>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
<?php endif; ?>

<style>
.jf-locations-hero {
    position: relative;
    overflow: hidden;
    padding: 72px 0 92px;
}
.jf-locations-hero .page-header-box h1 {
    font-size: clamp(30px, 3.6vw, 48px);
    font-weight: 600;
    margin-bottom: 10px;
}
.jf-hero-subtitle {
    color: rgba(255, 255, 255, 0.94);
    font-size: 18px;
    font-weight: 500;
    margin-bottom: 8px;
}
.jf-hero-intro {
    color: rgba(255, 255, 255, 0.82);
    font-size: 14px;
    max-width: 720px;
    margin: 0 auto;
    line-height: 1.65;
}
.jf-finder-shell {
    margin-top: -54px;
    position: relative;
    z-index: 10;
}
.jf-finder-card {
    background: var(--white-color);
    border-radius: 24px;
    padding: 22px 24px;
    box-shadow: 0 18px 45px rgba(122, 8, 33, 0.10);
    border: 1px solid rgba(122, 8, 33, 0.10);
}
.jf-hub-tabs {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 10px;
    margin-bottom: 18px;
}
.jf-hub-tab-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 9px 16px;
    border-radius: 999px;
    border: 1px solid rgba(122, 8, 33, 0.18);
    background: var(--secondary-color);
    color: var(--primary-color);
    font-size: 13px;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.25s ease;
}
.jf-hub-tab-btn:hover,
.jf-hub-tab-btn.active {
    background: var(--primary-color);
    color: var(--white-color);
    border-color: var(--primary-color);
}
.jf-finder-grid {
    display: grid;
    grid-template-columns: 1.25fr auto 1.15fr auto auto;
    gap: 12px;
    align-items: end;
}
.jf-field-label {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 12px;
    font-weight: 600;
    color: var(--primary-color);
    text-transform: uppercase;
    letter-spacing: 0.04em;
    margin-bottom: 6px;
}
.jf-gps-link {
    background: none;
    border: none;
    padding: 0;
    color: var(--primary-color);
    font-size: 12px;
    font-weight: 600;
    text-transform: none;
    letter-spacing: 0;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 4px;
}
.jf-gps-link:hover {
    text-decoration: underline;
}
.jf-input-wrap {
    position: relative;
}
.jf-input-icon {
    position: absolute;
    left: 13px;
    top: 50%;
    transform: translateY(-50%);
    color: var(--primary-color);
    font-size: 14px;
    pointer-events: none;
}
.jf-control {
    width: 100%;
    height: 46px;
    padding: 10px 36px 10px 38px;
    border-radius: 12px;
    border: 1px solid rgba(122, 8, 33, 0.22);
    background: #ffffff;
    color: #2c2624;
    font-size: 14px;
    font-family: var(--default-font);
    outline: none;
    transition: border-color 0.2s ease, box-shadow 0.2s ease;
}
.jf-control:focus {
    border-color: var(--primary-color);
    box-shadow: 0 0 0 3px rgba(122, 8, 33, 0.10);
}
.jf-clear-btn {
    position: absolute;
    right: 10px;
    top: 50%;
    transform: translateY(-50%);
    width: 22px;
    height: 22px;
    border-radius: 50%;
    border: none;
    background: var(--secondary-color);
    color: var(--primary-color);
    font-size: 12px;
    line-height: 1;
    cursor: pointer;
    display: none;
    align-items: center;
    justify-content: center;
}
.jf-clear-btn.visible {
    display: inline-flex;
}
.jf-origin-dropdown {
    position: absolute;
    top: calc(100% + 6px);
    left: 0;
    right: 0;
    max-height: 300px;
    overflow-y: auto;
    background: #ffffff;
    border: 1px solid rgba(122, 8, 33, 0.18);
    border-radius: 14px;
    box-shadow: 0 16px 36px rgba(0, 0, 0, 0.14);
    z-index: 60;
    display: none;
}
.jf-origin-dropdown.open {
    display: block;
}
.jf-origin-option {
    padding: 10px 14px;
    cursor: pointer;
    border-bottom: 1px solid rgba(122, 8, 33, 0.06);
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    transition: background-color 0.15s ease;
}
.jf-origin-option:last-child {
    border-bottom: none;
}
.jf-origin-option:hover {
    background: var(--secondary-color);
}
.jf-origin-option-title {
    font-size: 13px;
    font-weight: 600;
    color: #2c2624;
}
.jf-origin-option-sub {
    font-size: 11px;
    color: var(--text-color);
}
.jf-origin-cat-pill {
    font-size: 10px;
    font-weight: 600;
    padding: 3px 8px;
    border-radius: 999px;
    background: var(--secondary-color);
    color: var(--primary-color);
    white-space: nowrap;
}
.jf-swap-badge {
    width: 42px;
    height: 46px;
    border-radius: 12px;
    border: 1px solid rgba(122, 8, 33, 0.18);
    background: var(--secondary-color);
    color: var(--primary-color);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.2s ease;
}
.jf-swap-badge:hover {
    background: var(--primary-color);
    color: var(--white-color);
}
.jf-mode-group {
    display: inline-flex;
    background: var(--secondary-color);
    padding: 4px;
    border-radius: 12px;
    border: 1px solid rgba(122, 8, 33, 0.14);
    height: 46px;
    align-items: center;
    gap: 4px;
}
.jf-mode-btn {
    border: none;
    background: transparent;
    color: var(--text-color);
    font-size: 13px;
    font-weight: 500;
    padding: 7px 12px;
    border-radius: 9px;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 5px;
    transition: all 0.2s ease;
    white-space: nowrap;
}
.jf-mode-btn.active {
    background: var(--primary-color);
    color: var(--white-color);
}
.jf-primary-cta {
    height: 46px;
    padding: 0 22px;
    border-radius: 12px;
    border: none;
    background: var(--primary-color);
    color: var(--white-color);
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    white-space: nowrap;
    transition: opacity 0.2s ease, transform 0.2s ease;
}
.jf-primary-cta:hover {
    opacity: 0.92;
    transform: translateY(-1px);
    color: var(--white-color);
}
.jf-primary-cta:disabled {
    opacity: 0.65;
    cursor: not-allowed;
    transform: none;
}
.jf-workspace-panel {
    background: var(--white-color);
    border-radius: 24px;
    padding: 18px;
    box-shadow: 0 12px 35px rgba(0, 0, 0, 0.06);
}
.jf-map-stage {
    position: relative;
    border-radius: 18px;
    overflow: hidden;
    border: 1px solid rgba(122, 8, 33, 0.12);
    min-height: 490px;
    background: var(--secondary-color);
}
#jfInteractiveMap {
    width: 100%;
    height: 490px;
    z-index: 1;
}
.jf-map-toolbar {
    position: absolute;
    top: 12px;
    right: 12px;
    z-index: 10;
    display: flex;
    gap: 8px;
}
.jf-map-mini-btn {
    background: #ffffff;
    border: 1px solid rgba(122, 8, 33, 0.20);
    color: var(--primary-color);
    border-radius: 10px;
    padding: 7px 12px;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.10);
}
.jf-map-mini-btn:hover {
    background: var(--primary-color);
    color: #ffffff;
}
.jf-map-legend {
    position: absolute;
    left: 14px;
    bottom: 14px;
    z-index: 10;
    background: rgba(255, 255, 255, 0.95);
    border: 1px solid rgba(122, 8, 33, 0.14);
    border-radius: 12px;
    padding: 10px 14px;
    font-size: 12px;
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.10);
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
}
.jf-legend-item {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    color: #2c2624;
    font-weight: 500;
}
.jf-legend-dot {
    width: 11px;
    height: 11px;
    border-radius: 50%;
    display: inline-block;
}
.jf-route-sidebar {
    background: var(--secondary-color);
    border: 1px solid rgba(122, 8, 33, 0.12);
    border-radius: 18px;
    padding: 20px;
    height: 100%;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
}
.jf-route-stats {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
    margin: 14px 0;
}
.jf-stat-box {
    background: #ffffff;
    border-radius: 14px;
    padding: 14px;
    border: 1px solid rgba(122, 8, 33, 0.10);
}
.jf-stat-val {
    font-size: 22px;
    font-weight: 700;
    color: var(--primary-color);
    line-height: 1.2;
}
.jf-stat-lbl {
    font-size: 12px;
    color: var(--text-color);
    margin-top: 3px;
}
.jf-endpoint-list {
    background: #ffffff;
    border-radius: 14px;
    padding: 14px;
    border: 1px solid rgba(122, 8, 33, 0.10);
    margin-bottom: 14px;
}
.jf-endpoint-row {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    font-size: 13px;
}
.jf-endpoint-row + .jf-endpoint-row {
    margin-top: 10px;
    padding-top: 10px;
    border-top: 1px dashed rgba(122, 8, 33, 0.18);
}
.jf-alt-routes {
    display: flex;
    flex-direction: column;
    gap: 6px;
    margin-bottom: 12px;
}
.jf-alt-btn {
    text-align: left;
    padding: 8px 12px;
    border-radius: 10px;
    border: 1px solid rgba(122, 8, 33, 0.18);
    background: #ffffff;
    font-size: 12px;
    color: #2c2624;
    cursor: pointer;
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.jf-alt-btn.active {
    background: var(--primary-color);
    color: #ffffff;
    border-color: var(--primary-color);
}
.jf-steps-box {
    background: #ffffff;
    border-radius: 14px;
    border: 1px solid rgba(122, 8, 33, 0.10);
    padding: 12px 14px;
    margin-top: 12px;
    max-height: 220px;
    overflow-y: auto;
}
.jf-steps-list {
    list-style: none;
    padding: 0;
    margin: 0;
}
.jf-steps-list li {
    padding: 7px 0;
    border-bottom: 1px solid rgba(122, 8, 33, 0.08);
    font-size: 12.5px;
    display: flex;
    justify-content: space-between;
    gap: 10px;
    color: #3d3735;
}
.jf-steps-list li:last-child {
    border-bottom: none;
}
.jf-clinic-card {
    background: #ffffff;
    border-radius: 18px;
    border: 2px solid transparent;
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.05);
    overflow: hidden;
    height: 100%;
    display: flex;
    flex-direction: column;
    transition: transform 0.25s ease, border-color 0.25s ease, box-shadow 0.25s ease;
}
.jf-clinic-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 14px 32px rgba(122, 8, 33, 0.10);
}
.jf-clinic-card.is-selected {
    border-color: var(--primary-color);
    box-shadow: 0 14px 34px rgba(122, 8, 33, 0.16);
}
.jf-clinic-media {
    position: relative;
    height: 145px;
    background: linear-gradient(135deg, #7a0821 0%, #520415 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    color: #ffffff;
    overflow: hidden;
}
.jf-clinic-media img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}
.jf-clinic-selected-pill {
    position: absolute;
    top: 10px;
    right: 10px;
    background: var(--primary-color);
    color: #ffffff;
    font-size: 11px;
    font-weight: 600;
    padding: 4px 10px;
    border-radius: 999px;
    border: 1px solid rgba(255, 255, 255, 0.4);
    display: none;
}
.jf-clinic-card.is-selected .jf-clinic-selected-pill {
    display: inline-block;
}
.jf-clinic-body {
    padding: 18px;
    display: flex;
    flex-direction: column;
    flex-grow: 1;
    justify-content: space-between;
}
.jf-clinic-metric {
    background: var(--secondary-color);
    border-radius: 10px;
    padding: 7px 10px;
    font-size: 12px;
    font-weight: 600;
    color: var(--primary-color);
    margin: 10px 0;
    display: none;
    align-items: center;
    gap: 8px;
}
.jf-clinic-metric.visible {
    display: flex;
}
.jf-hub-chip {
    background: #ffffff;
    border: 1px solid rgba(122, 8, 33, 0.14);
    border-radius: 14px;
    padding: 14px 16px;
    text-align: left;
    width: 100%;
    cursor: pointer;
    transition: all 0.2s ease;
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 10px;
}
.jf-hub-chip:hover {
    border-color: var(--primary-color);
    background: var(--secondary-color);
}
@media (max-width: 1199px) {
    .jf-finder-grid {
        grid-template-columns: 1fr 1fr;
    }
    .jf-swap-wrap {
        display: none;
    }
}
@media (max-width: 767px) {
    .jf-locations-hero {
        padding: 46px 0 74px;
    }
    .jf-finder-card {
        padding: 16px;
    }
    .jf-finder-grid {
        grid-template-columns: 1fr;
    }
    .jf-mode-group {
        width: 100%;
        justify-content: space-between;
    }
    .jf-mode-btn {
        flex: 1;
        justify-content: center;
    }
    .jf-primary-cta {
        width: 100%;
    }
    #jfInteractiveMap,
    .jf-map-stage {
        min-height: 360px;
        height: 360px;
    }
}
</style>

<!-- Section A – Page Hero -->
<div class="page-header bg-section dark-section jf-locations-hero">
    <div class="container">
        <div class="row">
            <div class="col-lg-12">
                <div class="page-header-box">
                    <nav class="wow fadeInUp mb-2">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="<?= base_url() ?>">home</a></li>
                            <li class="breadcrumb-item active" aria-current="page">Locations &amp; Directions</li>
                        </ol>
                    </nav>
                    <h1 class="text-anime-style-3" data-cursor="-opaque">How to Reach Us</h1>
                    <p class="jf-hero-subtitle">Find the Nearest Joint Factory Clinic and Plan Your Visit.</p>
                    <p class="jf-hero-intro">
                        Select your current GPS position, airport, railway station, bus stand, or town anywhere in Kerala to calculate real road routes, distances, and travel times to any of Dr. Ram Sudhan Subramaniyan's consultation clinics.
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Section B – Interactive Route Finder -->
<section class="main-section jf-finder-shell">
    <div class="container">
        <div class="jf-finder-card">
            <!-- Quick Regional Category Filters -->
            <div class="jf-hub-tabs" role="tablist" aria-label="Quick starting hub categories">
                <button type="button" class="jf-hub-tab-btn active" data-hub-cat="all">
                    <i class="fa-solid fa-compass"></i> All Starting Points
                </button>
                <button type="button" class="jf-hub-tab-btn" data-hub-cat="airport">
                    <i class="fa-solid fa-plane-departure"></i> Airports (CCJ &amp; COK)
                </button>
                <button type="button" class="jf-hub-tab-btn" data-hub-cat="railway_station">
                    <i class="fa-solid fa-train"></i> Railway Stations
                </button>
                <button type="button" class="jf-hub-tab-btn" data-hub-cat="bus_stand">
                    <i class="fa-solid fa-bus"></i> Bus Stands
                </button>
                <button type="button" class="jf-hub-tab-btn" data-hub-cat="city_town">
                    <i class="fa-solid fa-city"></i> Cities &amp; Highways
                </button>
            </div>

            <div class="jf-finder-grid">
                <!-- From -->
                <div>
                    <div class="jf-field-label">
                        <span>From (Starting Location)</span>
                        <button type="button" id="jfUseGpsBtn" class="jf-gps-link">
                            <i class="fa-solid fa-location-crosshairs"></i> Use My Location
                        </button>
                    </div>
                    <div class="jf-input-wrap">
                        <i class="fa-solid fa-map-pin jf-input-icon"></i>
                        <input type="text" id="jfOriginInput" class="jf-control" placeholder="Search city, airport, railway station, bus stand..." autocomplete="off">
                        <button type="button" id="jfClearOriginBtn" class="jf-clear-btn" aria-label="Clear starting location">&times;</button>
                        <div id="jfOriginDropdown" class="jf-origin-dropdown" role="listbox"></div>
                    </div>
                </div>

                <!-- Indicator -->
                <div class="jf-swap-wrap">
                    <button type="button" id="jfResetFinderBtn" class="jf-swap-badge" title="Reset route">
                        <i class="fa-solid fa-rotate-left"></i>
                    </button>
                </div>

                <!-- To (5 Clinics) -->
                <div>
                    <div class="jf-field-label">
                        <span>To (Destination Clinic)</span>
                        <span class="text-muted text-lowercase fw-normal"><?= count($clinics) ?> clinics</span>
                    </div>
                    <div class="jf-input-wrap">
                        <i class="fa-solid fa-hospital jf-input-icon"></i>
                        <select id="jfClinicSelect" class="jf-control" aria-label="Select destination clinic">
                            <?php foreach ($clinics as $c): ?>
                                <option value="<?= (int) $c['id'] ?>"
                                        data-lat="<?= esc($c['latitude']) ?>"
                                        data-lng="<?= esc($c['longitude']) ?>">
                                    <?= esc($c['name']) ?> – <?= esc($c['city_label']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <!-- Travel Mode -->
                <div>
                    <div class="jf-field-label"><span>Travel Mode</span></div>
                    <div class="jf-mode-group" role="group" aria-label="Travel mode">
                        <button type="button" class="jf-mode-btn active" data-mode="DRIVE">
                            <i class="fa-solid fa-car"></i> Car
                        </button>
                        <button type="button" class="jf-mode-btn" data-mode="TRANSIT">
                            <i class="fa-solid fa-train-subway"></i> Transit
                        </button>
                        <button type="button" class="jf-mode-btn" data-mode="WALK">
                            <i class="fa-solid fa-person-walking"></i> Walk
                        </button>
                    </div>
                </div>

                <!-- Find Route -->
                <div>
                    <button type="button" id="jfFindRouteBtn" class="jf-primary-cta">
                        <i class="fa-solid fa-route"></i> Find Route
                    </button>
                </div>
            </div>

            <div id="jfFinderAlert" class="alert alert-danger mt-3 mb-0 d-none" role="alert"></div>
        </div>
    </div>
</section>

<!-- Section C & D – Interactive Map + Route Information Panel -->
<section class="main-section" id="jfMapSection">
    <div class="container">
        <div class="jf-workspace-panel">
            <div class="row g-3">
                <div class="col-lg-8">
                    <div class="jf-map-stage">
                        <div id="jfInteractiveMap" aria-label="Interactive clinic route map"></div>
                        <div class="jf-map-toolbar">
                            <button type="button" id="jfFitClinicsBtn" class="jf-map-mini-btn">
                                <i class="fa-solid fa-expand me-1"></i> Fit All Clinics
                            </button>
                        </div>
                        <div class="jf-map-legend">
                            <span class="jf-legend-item"><span class="jf-legend-dot" style="background:#7a0821;"></span> Clinic Destination</span>
                            <span class="jf-legend-item"><span class="jf-legend-dot" style="background:#1d4ed8;"></span> Starting Point</span>
                            <span class="jf-legend-item"><span style="display:inline-block;width:18px;height:4px;background:#7a0821;border-radius:2px;"></span> Road Route</span>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="jf-route-sidebar" id="jfRouteSidebar">
                        <!-- Initial Empty State -->
                        <div id="jfRouteEmptyState" class="text-center my-auto py-4">
                            <div class="mb-3" style="width:56px;height:56px;margin:0 auto;border-radius:50%;background:#ffffff;color:var(--primary-color);display:flex;align-items:center;justify-content:center;font-size:22px;box-shadow:0 4px 12px rgba(122,8,33,0.12);">
                                <i class="fa-solid fa-diamond-turn-right"></i>
                            </div>
                            <h2 class="h5 fw-semibold mb-2">Plan Your Route</h2>
                            <p class="small text-muted mb-3">
                                Choose a starting location above, click <strong>Use My Location</strong>, or pick any transport hub below to view real road distance, travel time, and turn-by-turn directions.
                            </p>
                            <button type="button" class="jf-primary-cta w-100" id="jfQuickGpsPromptBtn">
                                <i class="fa-solid fa-location-crosshairs"></i> Detect My Current Location
                            </button>
                        </div>

                        <!-- Loading State -->
                        <div id="jfRouteLoadingState" class="text-center my-auto py-5 d-none">
                            <div class="spinner-border" style="color:var(--primary-color);" role="status">
                                <span class="visually-hidden">Calculating road route...</span>
                            </div>
                            <p class="mt-3 mb-0 small fw-medium">Calculating real road route...</p>
                        </div>

                        <!-- Calculated Route Information -->
                        <div id="jfRouteResultState" class="d-none">
                            <div>
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="badge rounded-pill px-3 py-2" style="background:var(--primary-color);color:#fff;">
                                        <i class="fa-solid fa-route me-1"></i> Route Information
                                    </span>
                                    <span id="jfModeBadge" class="small fw-semibold" style="color:var(--primary-color);">Driving</span>
                                </div>

                                <div class="jf-route-stats">
                                    <div class="jf-stat-box">
                                        <div class="jf-stat-val" id="jfResDistance">--</div>
                                        <div class="jf-stat-lbl">Road Distance</div>
                                    </div>
                                    <div class="jf-stat-box">
                                        <div class="jf-stat-val" id="jfResDuration">--</div>
                                        <div class="jf-stat-lbl">Est. Travel Time</div>
                                    </div>
                                </div>

                                <div class="jf-endpoint-list">
                                    <div class="jf-endpoint-row">
                                        <i class="fa-solid fa-circle-dot mt-1" style="color:#1d4ed8;"></i>
                                        <div>
                                            <div class="small text-muted">Starting Location</div>
                                            <div class="fw-semibold" id="jfResOriginName">--</div>
                                        </div>
                                    </div>
                                    <div class="jf-endpoint-row">
                                        <i class="fa-solid fa-location-dot mt-1" style="color:var(--primary-color);"></i>
                                        <div>
                                            <div class="small text-muted">Destination Clinic</div>
                                            <div class="fw-semibold" id="jfResDestName">--</div>
                                            <div class="small text-muted" id="jfResDestAddr"></div>
                                        </div>
                                    </div>
                                </div>

                                <div id="jfAltRoutesWrap" class="jf-alt-routes d-none"></div>

                                <div class="small fw-medium mb-2" id="jfResSummary" style="color:var(--primary-color);"></div>

                                <div id="jfStepsWrap" class="jf-steps-box d-none">
                                    <div class="small fw-semibold mb-2" style="color:var(--primary-color);">Turn-by-Turn Instructions</div>
                                    <ul class="jf-steps-list" id="jfStepsList"></ul>
                                </div>
                            </div>

                            <div class="mt-3 d-grid gap-2">
                                <a id="jfOpenGoogleMapsBtn" href="#" target="_blank" rel="noopener" class="jf-primary-cta text-decoration-none">
                                    <i class="fa-solid fa-arrow-up-right-from-square"></i> Open in Google Maps
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Section E – Clinic Locations -->
<section class="main-section">
    <div class="container">
        <div class="inner-section bg-white p-3 p-md-4 p-lg-5">
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
                <div class="section-title mb-0">
                    <h3 class="wow fadeInUp">Consultation Centres</h3>
                    <h2 class="text-anime-style-3" data-cursor="-opaque">Our Consultation Locations</h2>
                </div>
                <button type="button" id="jfCompareRoutesBtn" class="jf-hub-tab-btn">
                    <i class="fa-solid fa-scale-balanced"></i> Compare Road Distances
                </button>
            </div>

            <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 row-cols-xl-5 g-3" id="jfClinicsGrid">
                <?php foreach ($clinics as $idx => $clinic): ?>
                    <div class="col">
                        <article class="jf-clinic-card <?= $idx === 0 ? 'is-selected' : '' ?>"
                                 data-clinic-id="<?= (int) $clinic['id'] ?>">
                            <div class="jf-clinic-media">
                                <?php if (!empty($clinic['image'])): ?>
                                    <img src="<?= validImg($clinic['image']) ?>" alt="<?= esc($clinic['name']) ?>">
                                <?php else: ?>
                                    <div class="text-center px-3">
                                        <i class="fa-regular fa-hospital fa-2x mb-2"></i>
                                        <div class="small fw-semibold opacity-90"><?= esc($clinic['city_label']) ?></div>
                                    </div>
                                <?php endif; ?>
                                <span class="jf-clinic-selected-pill">✓ Selected</span>
                            </div>

                            <div class="jf-clinic-body">
                                <div>
                                    <h3 class="h6 fw-semibold mb-1" style="color:var(--primary-color);"><?= esc($clinic['name']) ?></h3>
                                    <div class="small fw-medium mb-2" style="color:#2c2624;">
                                        <i class="fa-solid fa-location-dot me-1" style="color:var(--primary-color);"></i>
                                        <?= esc($clinic['city_label']) ?>
                                    </div>
                                    <p class="small text-muted mb-2"><?= esc($clinic['address']) ?></p>
                                    <?php if (!empty($clinic['description'])): ?>
                                        <p class="small mb-2" style="font-size:12px;line-height:1.5;"><?= esc($clinic['description']) ?></p>
                                    <?php endif; ?>
                                    <?php if (!empty($clinic['phone'])): ?>
                                        <div class="small mb-1">
                                            <i class="fa-solid fa-phone me-1" style="color:var(--primary-color);"></i>
                                            <a href="tel:<?= esc(preg_replace('/[^0-9+]/', '', $clinic['phone'])) ?>" class="text-dark fw-medium">
                                                <?= esc($clinic['phone']) ?>
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                    <div class="small text-muted" style="font-size:11px;">
                                        GPS: <?= esc(number_format((float) $clinic['latitude'], 5)) ?>, <?= esc(number_format((float) $clinic['longitude'], 5)) ?>
                                    </div>

                                    <div class="jf-clinic-metric" id="jfClinicMetric_<?= (int) $clinic['id'] ?>">
                                        <i class="fa-solid fa-car"></i>
                                        <span class="jf-metric-text"></span>
                                    </div>
                                </div>

                                <div class="d-grid gap-2 mt-3">
                                    <button type="button" class="jf-primary-cta w-100 jf-get-directions-btn"
                                            style="height:40px;font-size:13px;"
                                            data-clinic-id="<?= (int) $clinic['id'] ?>">
                                        Get Directions <i class="fa-solid fa-arrow-right"></i>
                                    </button>
                                    <a href="<?= esc($clinic['google_maps_url'] ?: 'https://www.google.com/maps/search/?api=1&query=' . $clinic['latitude'] . ',' . $clinic['longitude']) ?>"
                                       target="_blank" rel="noopener"
                                       class="btn btn-sm btn-outline-secondary rounded-3" style="font-size:12px;">
                                        <i class="fa-solid fa-map-location-dot me-1"></i> Google Maps Pin
                                    </a>
                                </div>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>

<!-- Section F – Regional Connectivity -->
<section class="main-section">
    <div class="container">
        <div class="inner-section bg-secondary p-3 p-md-4 p-lg-5">
            <div class="row align-items-end mb-4">
                <div class="col-lg-8">
                    <div class="section-title mb-0">
                        <h3 class="wow fadeInUp">Kerala Travel &amp; Access</h3>
                        <h2 class="text-anime-style-3" data-cursor="-opaque">Regional Connectivity &amp; Transport Hubs</h2>
                        <p class="mt-2 mb-0">
                            Click any airport, railway station, bus stand, or town along NH 66 and NH 544 below to calculate live road routes and compare travel times across all Joint Factory clinics.
                        </p>
                    </div>
                </div>
            </div>

            <div class="row g-4">
                <?php
                $catIcons = [
                    'airport'         => 'fa-plane-departure',
                    'railway_station' => 'fa-train',
                    'bus_stand'       => 'fa-bus',
                    'city_town'       => 'fa-road',
                ];
                foreach ($hubCategories as $catKey => $catLabel):
                    $catItems = $hubsByCategory[$catKey] ?? [];
                    if (empty($catItems)) {
                        continue;
                    }
                ?>
                    <div class="col-lg-6">
                        <div class="bg-white rounded-4 p-3 p-md-4 h-100 border" style="border-color:rgba(122,8,33,0.12) !important;">
                            <div class="d-flex align-items-center gap-2 mb-3">
                                <span style="width:36px;height:36px;border-radius:10px;background:var(--primary-color);color:#fff;display:inline-flex;align-items:center;justify-content:center;">
                                    <i class="fa-solid <?= esc($catIcons[$catKey] ?? 'fa-location-dot') ?>"></i>
                                </span>
                                <h3 class="h5 mb-0 fw-semibold"><?= esc($catLabel) ?></h3>
                            </div>
                            <div class="row g-2">
                                <?php foreach ($catItems as $hub): ?>
                                    <div class="col-sm-6">
                                        <button type="button" class="jf-hub-chip jf-regional-hub-btn"
                                                data-name="<?= esc($hub['name']) ?>"
                                                data-lat="<?= esc($hub['latitude']) ?>"
                                                data-lng="<?= esc($hub['longitude']) ?>">
                                            <div>
                                                <div class="small fw-semibold text-dark"><?= esc($hub['name']) ?></div>
                                                <div class="text-muted" style="font-size:11px;">
                                                    <?= esc($hub['district'] ?? '') ?><?= !empty($hub['highway_corridor']) ? ' • ' . esc($hub['highway_corridor']) : '' ?>
                                                </div>
                                            </div>
                                            <i class="fa-solid fa-route mt-1" style="color:var(--primary-color);font-size:13px;"></i>
                                        </button>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>

<script>
window.JF_LOCATIONS_CONFIG = {
    siteUrl: <?= json_encode(rtrim(base_url(), '/') . '/') ?>,
    googleMapsKey: <?= json_encode($googleMapsKey) ?>,
    clinics: <?= json_encode(array_map(static function ($c) {
        return [
            'id'              => (int) $c['id'],
            'name'            => $c['name'],
            'city_label'      => $c['city_label'],
            'address'         => $c['address'],
            'description'     => $c['description'],
            'phone'           => $c['phone'],
            'lat'             => (float) $c['latitude'],
            'lng'             => (float) $c['longitude'],
            'google_maps_url' => $c['google_maps_url'],
        ];
    }, $clinics), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>,
    hubs: <?= json_encode(array_map(static function ($h) use ($hubCategories) {
        return [
            'id'               => (int) $h['id'],
            'name'             => $h['name'],
            'category'         => $h['category'],
            'category_label'   => $hubCategories[$h['category']] ?? ucfirst($h['category']),
            'district'         => $h['district'],
            'highway_corridor' => $h['highway_corridor'],
            'lat'              => (float) $h['latitude'],
            'lng'              => (float) $h['longitude'],
        ];
    }, $hubs), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>
};
</script>

<?= view('frontend/inc/footerLink') ?>

<?php if (!empty($googleMapsKey)): ?>
<script async defer src="https://maps.googleapis.com/maps/api/js?key=<?= esc($googleMapsKey, 'url') ?>&libraries=places&callback=jfInitGoogleMap"></script>
<?php else: ?>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<?php endif; ?>
<script src="<?= base_url('public/assets/template/js/locations-finder.js') ?>"></script>
</body>
</html>
