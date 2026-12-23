(function () {
    const cfg = window.JF_LOCATIONS_CONFIG || {};
    const clinics = cfg.clinics || [];
    const hubs = cfg.hubs || [];
    const hasGoogle = Boolean(cfg.googleMapsKey);

    const state = {
        origin: null, // { name, lat, lng }
        clinicId: clinics.length ? clinics[0].id : null,
        travelMode: 'DRIVE',
        activeHubCategory: 'all',
        routes: [],
        activeRouteIndex: 0,
        mapEngine: null,
        leafletMap: null,
        leafletLayers: { clinics: [], origin: null, routes: [] },
        googleMap: null,
        googleMarkers: { clinics: [], origin: null },
        googlePolylines: [],
        googleInfoWindow: null
    };

    const el = {
        originInput: document.getElementById('jfOriginInput'),
        clearOriginBtn: document.getElementById('jfClearOriginBtn'),
        originDropdown: document.getElementById('jfOriginDropdown'),
        clinicSelect: document.getElementById('jfClinicSelect'),
        findRouteBtn: document.getElementById('jfFindRouteBtn'),
        useGpsBtn: document.getElementById('jfUseGpsBtn'),
        quickGpsBtn: document.getElementById('jfQuickGpsPromptBtn'),
        resetBtn: document.getElementById('jfResetFinderBtn'),
        fitBtn: document.getElementById('jfFitClinicsBtn'),
        compareBtn: document.getElementById('jfCompareRoutesBtn'),
        finderAlert: document.getElementById('jfFinderAlert'),
        emptyState: document.getElementById('jfRouteEmptyState'),
        loadingState: document.getElementById('jfRouteLoadingState'),
        resultState: document.getElementById('jfRouteResultState'),
        resDistance: document.getElementById('jfResDistance'),
        resDuration: document.getElementById('jfResDuration'),
        resOriginName: document.getElementById('jfResOriginName'),
        resDestName: document.getElementById('jfResDestName'),
        resDestAddr: document.getElementById('jfResDestAddr'),
        resSummary: document.getElementById('jfResSummary'),
        modeBadge: document.getElementById('jfModeBadge'),
        altRoutesWrap: document.getElementById('jfAltRoutesWrap'),
        stepsWrap: document.getElementById('jfStepsWrap'),
        stepsList: document.getElementById('jfStepsList'),
        openGoogleBtn: document.getElementById('jfOpenGoogleMapsBtn')
    };

    function escapeHtml(text) {
        return String(text ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function showError(msg) {
        if (!el.finderAlert) return;
        el.finderAlert.textContent = msg;
        el.finderAlert.classList.remove('d-none');
    }

    function clearError() {
        if (!el.finderAlert) return;
        el.finderAlert.textContent = '';
        el.finderAlert.classList.add('d-none');
    }

    function getSelectedClinic() {
        return clinics.find(c => Number(c.id) === Number(state.clinicId)) || clinics[0] || null;
    }

    function setSelectedClinic(clinicId, triggerRouteIfOrigin) {
        state.clinicId = Number(clinicId);
        if (el.clinicSelect) {
            el.clinicSelect.value = String(state.clinicId);
        }
        document.querySelectorAll('.jf-clinic-card').forEach(card => {
            const isMatch = Number(card.getAttribute('data-clinic-id')) === state.clinicId;
            card.classList.toggle('is-selected', isMatch);
        });
        if (triggerRouteIfOrigin && state.origin) {
            calculateRoute();
        } else {
            focusClinicOnMap(getSelectedClinic());
        }
    }

    function setOrigin(originObj, triggerCompareAndRoute) {
        state.origin = {
            name: originObj.name,
            lat: Number(originObj.lat),
            lng: Number(originObj.lng)
        };
        if (el.originInput) {
            el.originInput.value = state.origin.name;
        }
        if (el.clearOriginBtn) {
            el.clearOriginBtn.classList.add('visible');
        }
        hideOriginDropdown();
        clearError();
        updateOriginMarker();

        if (triggerCompareAndRoute) {
            compareAllClinics();
            calculateRoute();
        }
    }

    function resetAll() {
        state.origin = null;
        state.routes = [];
        state.activeRouteIndex = 0;
        if (el.originInput) el.originInput.value = '';
        if (el.clearOriginBtn) el.clearOriginBtn.classList.remove('visible');
        clearError();
        clearRouteLayers();
        clearOriginMarker();
        document.querySelectorAll('.jf-clinic-metric').forEach(m => m.classList.remove('visible'));
        el.loadingState.classList.add('d-none');
        el.resultState.classList.add('d-none');
        el.emptyState.classList.remove('d-none');
        fitAllClinics();
    }

    // ---------- Origin Dropdown & Search ----------
    function renderOriginDropdown(items) {
        if (!el.originDropdown) return;
        if (!items || items.length === 0) {
            el.originDropdown.innerHTML = '<div class="p-3 text-center small text-muted">No matching locations found. Try another town, station, or use GPS.</div>';
            el.originDropdown.classList.add('open');
            return;
        }
        el.originDropdown.innerHTML = items.map((item, idx) => `
            <div class="jf-origin-option" data-idx="${idx}" role="option">
                <div>
                    <div class="jf-origin-option-title">${escapeHtml(item.name)}</div>
                    <div class="jf-origin-option-sub">${escapeHtml(item.subtitle || '')}</div>
                </div>
                <span class="jf-origin-cat-pill">${escapeHtml(item.category_label || item.category || 'Location')}</span>
            </div>
        `).join('');

        el.originDropdown.querySelectorAll('.jf-origin-option').forEach(node => {
            node.addEventListener('mousedown', function (e) {
                e.preventDefault();
                const idx = Number(this.getAttribute('data-idx'));
                const chosen = items[idx];
                if (chosen) {
                    setOrigin(chosen, true);
                }
            });
        });
        el.originDropdown.classList.add('open');
    }

    function hideOriginDropdown() {
        if (el.originDropdown) {
            el.originDropdown.classList.remove('open');
        }
    }

    function getFilteredLocalHubs(query, catFilter) {
        const q = (query || '').trim().toLowerCase();
        return hubs
            .filter(h => catFilter === 'all' || h.category === catFilter)
            .filter(h => {
                if (!q) return true;
                return (
                    h.name.toLowerCase().includes(q) ||
                    (h.district || '').toLowerCase().includes(q) ||
                    (h.highway_corridor || '').toLowerCase().includes(q)
                );
            })
            .map(h => ({
                name: h.name,
                subtitle: [h.district, h.highway_corridor].filter(Boolean).join(' • '),
                category_label: h.category_label,
                lat: h.lat,
                lng: h.lng
            }));
    }

    let searchTimer = null;
    function handleOriginTyping() {
        clearTimeout(searchTimer);
        const q = (el.originInput.value || '').trim();
        if (el.clearOriginBtn) {
            el.clearOriginBtn.classList.toggle('visible', q.length > 0);
        }

        const localMatches = getFilteredLocalHubs(q, state.activeHubCategory);
        if (q.length < 3 || hasGoogle) {
            renderOriginDropdown(localMatches.slice(0, 12));
            return;
        }

        renderOriginDropdown(localMatches.slice(0, 6));
        searchTimer = setTimeout(() => {
            fetch(cfg.siteUrl + 'locations/search-origin?q=' + encodeURIComponent(q))
                .then(r => r.json())
                .then(data => {
                    if (data && data.success && Array.isArray(data.results)) {
                        const mapped = data.results.map(r => ({
                            name: r.name,
                            subtitle: r.subtitle || '',
                            category_label: r.source === 'hub' ? r.category : 'Kerala Place',
                            lat: r.lat,
                            lng: r.lng
                        }));
                        renderOriginDropdown(mapped);
                    }
                })
                .catch(() => {});
        }, 300);
    }

    // ---------- Browser Geolocation ----------
    function detectCurrentLocation() {
        clearError();
        if (!navigator.geolocation) {
            showError('Geolocation is not supported by your browser. Please search for your town or transport hub.');
            return;
        }
        if (el.useGpsBtn) {
            el.useGpsBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Locating...';
        }
        navigator.geolocation.getCurrentPosition(
            pos => {
                if (el.useGpsBtn) {
                    el.useGpsBtn.innerHTML = '<i class="fa-solid fa-location-crosshairs"></i> Use My Location';
                }
                setOrigin({
                    name: 'My Current Location (GPS)',
                    lat: pos.coords.latitude,
                    lng: pos.coords.longitude
                }, true);
            },
            err => {
                if (el.useGpsBtn) {
                    el.useGpsBtn.innerHTML = '<i class="fa-solid fa-location-crosshairs"></i> Use My Location';
                }
                const msgMap = {
                    1: 'Location permission was denied. Please allow location access or search for your city/station.',
                    2: 'Your current position could not be determined. Please select a starting location manually.',
                    3: 'Location request timed out. Please try again or pick a starting location.'
                };
                showError(msgMap[err.code] || 'Unable to detect your location.');
            },
            { enableHighAccuracy: true, timeout: 10000, maximumAge: 60000 }
        );
    }

    // ---------- Dynamic Road Routing ----------
    function calculateRoute() {
        clearError();
        const clinic = getSelectedClinic();
        if (!clinic) {
            showError('No destination clinic is available.');
            return;
        }
        if (!state.origin) {
            showError('Please choose a starting location or click "Use My Location" first.');
            if (el.originInput) el.originInput.focus();
            return;
        }

        el.emptyState.classList.add('d-none');
        el.resultState.classList.add('d-none');
        el.loadingState.classList.remove('d-none');
        if (el.findRouteBtn) el.findRouteBtn.disabled = true;

        const body = new URLSearchParams({
            origin_lat: String(state.origin.lat),
            origin_lng: String(state.origin.lng),
            clinic_id: String(clinic.id),
            travel_mode: state.travelMode
        });

        fetch(cfg.siteUrl + 'locations/route', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: body.toString()
        })
            .then(r => r.json())
            .then(data => {
                el.loadingState.classList.add('d-none');
                if (el.findRouteBtn) el.findRouteBtn.disabled = false;

                if (!data || !data.success || !Array.isArray(data.routes) || data.routes.length === 0) {
                    el.emptyState.classList.remove('d-none');
                    showError((data && data.message) || 'Could not calculate road route.');
                    return;
                }

                state.routes = data.routes;
                state.activeRouteIndex = 0;
                renderRoutePanel(data);
                drawRoutesOnMap(data.routes, 0);
            })
            .catch(() => {
                el.loadingState.classList.add('d-none');
                el.emptyState.classList.remove('d-none');
                if (el.findRouteBtn) el.findRouteBtn.disabled = false;
                showError('Network error while calculating road route. Please try again.');
            });
    }

    function renderRoutePanel(data) {
        const activeRoute = state.routes[state.activeRouteIndex] || state.routes[0];
        const clinic = data.clinic || getSelectedClinic();
        const modeLabels = { DRIVE: 'Driving', TRANSIT: 'Transit', WALK: 'Walking' };
        const gModeMap = { DRIVE: 'driving', TRANSIT: 'transit', WALK: 'walking' };

        el.resDistance.textContent = activeRoute.distance_text;
        el.resDuration.textContent = activeRoute.duration_text;
        el.modeBadge.textContent = modeLabels[state.travelMode] || 'Driving';
        el.resOriginName.textContent = state.origin.name;
        el.resDestName.textContent = `${clinic.name} (${clinic.city_label})`;
        el.resDestAddr.textContent = clinic.address;
        el.resSummary.textContent = activeRoute.summary ? `Via ${activeRoute.summary}` : '';

        // Alternatives
        if (state.routes.length > 1) {
            el.altRoutesWrap.classList.remove('d-none');
            el.altRoutesWrap.innerHTML = state.routes.map((rt, idx) => `
                <button type="button" class="jf-alt-btn ${idx === state.activeRouteIndex ? 'active' : ''}" data-ridx="${idx}">
                    <span><strong>Route ${idx + 1}:</strong> ${escapeHtml(rt.summary)}</span>
                    <span>${escapeHtml(rt.distance_text)} • ${escapeHtml(rt.duration_text)}</span>
                </button>
            `).join('');
            el.altRoutesWrap.querySelectorAll('.jf-alt-btn').forEach(btn => {
                btn.addEventListener('click', function () {
                    state.activeRouteIndex = Number(this.getAttribute('data-ridx'));
                    renderRoutePanel(data);
                    drawRoutesOnMap(state.routes, state.activeRouteIndex);
                });
            });
        } else {
            el.altRoutesWrap.classList.add('d-none');
            el.altRoutesWrap.innerHTML = '';
        }

        // Turn-by-turn steps
        if (Array.isArray(activeRoute.steps) && activeRoute.steps.length > 0) {
            el.stepsWrap.classList.remove('d-none');
            el.stepsList.innerHTML = activeRoute.steps.map((st, idx) => `
                <li>
                    <span><strong>${idx + 1}.</strong> ${escapeHtml(st.instruction)}</span>
                    <span class="text-muted text-nowrap">${escapeHtml(st.distance_text || '')}</span>
                </li>
            `).join('');
        } else {
            el.stepsWrap.classList.add('d-none');
            el.stepsList.innerHTML = '';
        }

        const gMode = gModeMap[state.travelMode] || 'driving';
        el.openGoogleBtn.href = `https://www.google.com/maps/dir/?api=1&origin=${encodeURIComponent(state.origin.lat + ',' + state.origin.lng)}&destination=${encodeURIComponent(clinic.latitude + ',' + clinic.longitude)}&travelmode=${gMode}`;

        el.resultState.classList.remove('d-none');
    }

    function compareAllClinics() {
        if (!state.origin) {
            showError('Please choose a starting location first to compare road distances to all 5 clinics.');
            if (el.originInput) el.originInput.focus();
            return;
        }
        const mode = state.travelMode === 'WALK' ? 'WALK' : 'DRIVE';
        const body = new URLSearchParams({
            origin_lat: String(state.origin.lat),
            origin_lng: String(state.origin.lng),
            travel_mode: mode
        });

        fetch(cfg.siteUrl + 'locations/compare', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: body.toString()
        })
            .then(r => r.json())
            .then(data => {
                if (!data || !data.success || !data.metrics) return;
                Object.entries(data.metrics).forEach(([cid, info]) => {
                    const box = document.getElementById('jfClinicMetric_' + cid);
                    if (box) {
                        box.querySelector('.jf-metric-text').textContent = `${info.distance_text} • ${info.duration_text}`;
                        box.classList.add('visible');
                    }
                });
            })
            .catch(() => {});
    }

    // ---------- Map Engines (Google Maps Primary / Leaflet+OSM Fallback) ----------
    function initLeafletMap() {
        if (typeof L === 'undefined') return;
        state.mapEngine = 'leaflet';
        const map = L.map('jfInteractiveMap', { scrollWheelZoom: true }).setView([10.38, 76.23], 10);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);
        state.leafletMap = map;

        const clinicIcon = L.divIcon({
            className: 'jf-leaflet-pin',
            html: '<div style="width:28px;height:28px;border-radius:50% 50% 50% 0;background:#7a0821;border:3px solid #fff;transform:rotate(-45deg);box-shadow:0 3px 10px rgba(0,0,0,0.3);display:flex;align-items:center;justify-content:center;"><span style="transform:rotate(45deg);color:#fff;font-size:12px;font-weight:700;">+</span></div>',
            iconSize: [28, 28],
            iconAnchor: [14, 28],
            popupAnchor: [0, -28]
        });

        clinics.forEach(c => {
            const marker = L.marker([c.lat, c.lng], { icon: clinicIcon }).addTo(map);
            marker.bindPopup(`
                <div style="min-width:200px;font-family:Poppins,sans-serif;">
                    <strong style="color:#7a0821;font-size:13px;">${escapeHtml(c.name)}</strong><br>
                    <span style="font-size:11px;color:#69615D;">${escapeHtml(c.city_label)}</span><br>
                    <p style="font-size:11px;margin:5px 0 8px;">${escapeHtml(c.address)}</p>
                    <button type="button" onclick="window.__jfSelectClinicFromMap(${c.id})" style="background:#7a0821;color:#fff;border:none;border-radius:6px;padding:5px 10px;font-size:11px;cursor:pointer;">Set as Destination</button>
                </div>
            `);
            state.leafletLayers.clinics.push({ id: c.id, marker });
        });

        fitAllClinics();
    }

    window.jfInitGoogleMap = function () {
        if (typeof google === 'undefined' || !google.maps) {
            initLeafletMap();
            return;
        }
        state.mapEngine = 'google';
        const map = new google.maps.Map(document.getElementById('jfInteractiveMap'), {
            center: { lat: 10.38, lng: 76.23 },
            zoom: 10,
            mapTypeControl: false,
            streetViewControl: false
        });
        state.googleMap = map;
        state.googleInfoWindow = new google.maps.InfoWindow();

        clinics.forEach(c => {
            const marker = new google.maps.Marker({
                position: { lat: c.lat, lng: c.lng },
                map,
                title: c.name,
                icon: {
                    path: google.maps.SymbolPath.CIRCLE,
                    scale: 9,
                    fillColor: '#7a0821',
                    fillOpacity: 1,
                    strokeColor: '#ffffff',
                    strokeWeight: 3
                }
            });
            marker.addListener('click', () => {
                state.googleInfoWindow.setContent(`
                    <div style="max-width:220px;font-family:Poppins,sans-serif;">
                        <strong style="color:#7a0821;">${escapeHtml(c.name)}</strong>
                        <div style="font-size:12px;color:#69615D;margin:3px 0;">${escapeHtml(c.address)}</div>
                        <button type="button" onclick="window.__jfSelectClinicFromMap(${c.id})" style="background:#7a0821;color:#fff;border:none;border-radius:6px;padding:5px 10px;font-size:11px;cursor:pointer;">Set as Destination</button>
                    </div>
                `);
                state.googleInfoWindow.open(map, marker);
            });
            state.googleMarkers.clinics.push({ id: c.id, marker });
        });

        // Attach Google Places Autocomplete to origin input
        if (google.maps.places && el.originInput) {
            const ac = new google.maps.places.Autocomplete(el.originInput, {
                componentRestrictions: { country: 'in' },
                fields: ['geometry', 'name', 'formatted_address']
            });
            ac.addListener('place_changed', () => {
                const place = ac.getPlace();
                if (place && place.geometry && place.geometry.location) {
                    setOrigin({
                        name: place.name || place.formatted_address,
                        lat: place.geometry.location.lat(),
                        lng: place.geometry.location.lng()
                    }, true);
                }
            });
        }

        fitAllClinics();
    };

    window.__jfSelectClinicFromMap = function (clinicId) {
        setSelectedClinic(clinicId, true);
    };

    function updateOriginMarker() {
        clearOriginMarker();
        if (!state.origin) return;
        if (state.mapEngine === 'leaflet' && state.leafletMap) {
            const originIcon = L.divIcon({
                className: 'jf-leaflet-origin',
                html: '<div style="width:18px;height:18px;border-radius:50%;background:#1d4ed8;border:3px solid #fff;box-shadow:0 2px 8px rgba(0,0,0,0.35);"></div>',
                iconSize: [18, 18],
                iconAnchor: [9, 9]
            });
            state.leafletLayers.origin = L.marker([state.origin.lat, state.origin.lng], { icon: originIcon })
                .addTo(state.leafletMap)
                .bindPopup('<strong>Starting Point:</strong> ' + escapeHtml(state.origin.name));
        } else if (state.mapEngine === 'google' && state.googleMap) {
            state.googleMarkers.origin = new google.maps.Marker({
                position: { lat: state.origin.lat, lng: state.origin.lng },
                map: state.googleMap,
                title: state.origin.name,
                icon: {
                    path: google.maps.SymbolPath.CIRCLE,
                    scale: 8,
                    fillColor: '#1d4ed8',
                    fillOpacity: 1,
                    strokeColor: '#ffffff',
                    strokeWeight: 3
                }
            });
        }
    }

    function clearOriginMarker() {
        if (state.leafletMap && state.leafletLayers.origin) {
            state.leafletMap.removeLayer(state.leafletLayers.origin);
            state.leafletLayers.origin = null;
        }
        if (state.googleMarkers.origin) {
            state.googleMarkers.origin.setMap(null);
            state.googleMarkers.origin = null;
        }
    }

    function clearRouteLayers() {
        if (state.leafletMap && state.leafletLayers.routes.length) {
            state.leafletLayers.routes.forEach(layer => state.leafletMap.removeLayer(layer));
            state.leafletLayers.routes = [];
        }
        if (state.googlePolylines.length) {
            state.googlePolylines.forEach(p => p.setMap(null));
            state.googlePolylines = [];
        }
    }

    function drawRoutesOnMap(routes, activeIndex) {
        clearRouteLayers();
        if (!routes || !routes.length) return;

        if (state.mapEngine === 'leaflet' && state.leafletMap) {
            let activeBounds = null;
            // Draw inactive alternatives first, active route on top
            routes.forEach((rt, idx) => {
                if (idx === activeIndex || !rt.coordinates || !rt.coordinates.length) return;
                const poly = L.polyline(rt.coordinates, {
                    color: '#9ca3af',
                    weight: 4,
                    opacity: 0.75,
                    dashArray: '6, 6'
                }).addTo(state.leafletMap);
                state.leafletLayers.routes.push(poly);
            });
            const activeRt = routes[activeIndex];
            if (activeRt && activeRt.coordinates && activeRt.coordinates.length) {
                const activePoly = L.polyline(activeRt.coordinates, {
                    color: '#7a0821',
                    weight: 6,
                    opacity: 0.92
                }).addTo(state.leafletMap);
                state.leafletLayers.routes.push(activePoly);
                activeBounds = activePoly.getBounds();
            }
            if (activeBounds && activeBounds.isValid()) {
                state.leafletMap.fitBounds(activeBounds, { padding: [45, 45] });
            }
        } else if (state.mapEngine === 'google' && state.googleMap) {
            const bounds = new google.maps.LatLngBounds();
            routes.forEach((rt, idx) => {
                if (!rt.coordinates || !rt.coordinates.length) return;
                const isActive = idx === activeIndex;
                const path = rt.coordinates.map(pt => {
                    const ll = { lat: pt[0], lng: pt[1] };
                    if (isActive) bounds.extend(ll);
                    return ll;
                });
                const poly = new google.maps.Polyline({
                    path,
                    geodesic: true,
                    strokeColor: isActive ? '#7a0821' : '#9ca3af',
                    strokeOpacity: isActive ? 0.95 : 0.65,
                    strokeWeight: isActive ? 6 : 4,
                    zIndex: isActive ? 10 : 5,
                    map: state.googleMap
                });
                state.googlePolylines.push(poly);
            });
            if (!bounds.isEmpty()) {
                state.googleMap.fitBounds(bounds, 50);
            }
        }
    }

    function fitAllClinics() {
        if (!clinics.length) return;
        if (state.mapEngine === 'leaflet' && state.leafletMap) {
            const pts = clinics.map(c => [c.lat, c.lng]);
            if (state.origin) pts.push([state.origin.lat, state.origin.lng]);
            state.leafletMap.fitBounds(L.latLngBounds(pts), { padding: [40, 40] });
        } else if (state.mapEngine === 'google' && state.googleMap) {
            const bounds = new google.maps.LatLngBounds();
            clinics.forEach(c => bounds.extend({ lat: c.lat, lng: c.lng }));
            if (state.origin) bounds.extend({ lat: state.origin.lat, lng: state.origin.lng });
            state.googleMap.fitBounds(bounds, 45);
        }
    }

    function focusClinicOnMap(clinic) {
        if (!clinic) return;
        if (state.mapEngine === 'leaflet' && state.leafletMap) {
            state.leafletMap.setView([clinic.lat, clinic.lng], 13, { animate: true });
            const found = state.leafletLayers.clinics.find(x => Number(x.id) === Number(clinic.id));
            if (found) found.marker.openPopup();
        } else if (state.mapEngine === 'google' && state.googleMap) {
            state.googleMap.panTo({ lat: clinic.lat, lng: clinic.lng });
            state.googleMap.setZoom(13);
        }
    }

    // ---------- Event Bindings ----------
    function bindEvents() {
        if (!hasGoogle) {
            initLeafletMap();
        }

        document.querySelectorAll('.jf-hub-tab-btn[data-hub-cat]').forEach(btn => {
            btn.addEventListener('click', function () {
                document.querySelectorAll('.jf-hub-tab-btn[data-hub-cat]').forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                state.activeHubCategory = this.getAttribute('data-hub-cat') || 'all';
                renderOriginDropdown(getFilteredLocalHubs(el.originInput.value, state.activeHubCategory).slice(0, 12));
                el.originInput.focus();
            });
        });

        if (el.originInput) {
            el.originInput.addEventListener('focus', () => {
                renderOriginDropdown(getFilteredLocalHubs(el.originInput.value, state.activeHubCategory).slice(0, 12));
            });
            el.originInput.addEventListener('input', handleOriginTyping);
            el.originInput.addEventListener('blur', () => {
                setTimeout(hideOriginDropdown, 180);
            });
        }

        if (el.clearOriginBtn) {
            el.clearOriginBtn.addEventListener('click', () => {
                resetAll();
                el.originInput.focus();
            });
        }

        if (el.clinicSelect) {
            el.clinicSelect.addEventListener('change', function () {
                setSelectedClinic(this.value, true);
            });
        }

        document.querySelectorAll('.jf-mode-btn').forEach(btn => {
            btn.addEventListener('click', function () {
                document.querySelectorAll('.jf-mode-btn').forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                state.travelMode = this.getAttribute('data-mode') || 'DRIVE';
                if (state.origin) {
                    calculateRoute();
                    if (state.travelMode !== 'TRANSIT') compareAllClinics();
                }
            });
        });

        if (el.findRouteBtn) el.findRouteBtn.addEventListener('click', calculateRoute);
        if (el.useGpsBtn) el.useGpsBtn.addEventListener('click', detectCurrentLocation);
        if (el.quickGpsBtn) el.quickGpsBtn.addEventListener('click', detectCurrentLocation);
        if (el.resetBtn) el.resetBtn.addEventListener('click', resetAll);
        if (el.fitBtn) el.fitBtn.addEventListener('click', fitAllClinics);
        if (el.compareBtn) el.compareBtn.addEventListener('click', compareAllClinics);

        document.querySelectorAll('.jf-get-directions-btn').forEach(btn => {
            btn.addEventListener('click', function () {
                const cid = Number(this.getAttribute('data-clinic-id'));
                setSelectedClinic(cid, false);
                const mapSec = document.getElementById('jfMapSection');
                if (mapSec) mapSec.scrollIntoView({ behavior: 'smooth', block: 'start' });
                if (state.origin) {
                    calculateRoute();
                } else if (el.originInput) {
                    el.originInput.focus();
                    renderOriginDropdown(getFilteredLocalHubs('', state.activeHubCategory).slice(0, 12));
                }
            });
        });

        document.querySelectorAll('.jf-regional-hub-btn').forEach(btn => {
            btn.addEventListener('click', function () {
                setOrigin({
                    name: this.getAttribute('data-name'),
                    lat: Number(this.getAttribute('data-lat')),
                    lng: Number(this.getAttribute('data-lng'))
                }, true);
                const mapSec = document.getElementById('jfMapSection');
                if (mapSec) mapSec.scrollIntoView({ behavior: 'smooth', block: 'start' });
            });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bindEvents);
    } else {
        bindEvents();
    }
})();
