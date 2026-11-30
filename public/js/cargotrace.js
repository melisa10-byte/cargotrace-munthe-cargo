/**
 * Munthe Cargo Vanilla JavaScript Utilities
 * Supports full bilingual UI & Leaflet/OpenFreeMap labels (EN / ID),
 * single-shipment route maps, and the global world map.
 */
window.CargoTrace = (() => {
    let worldMapInstance = null;
    let worldShipmentBounds = {};
    let worldShipmentMarkers = {};

    const csrfToken = () =>
        document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    const getLocale = () =>
        document.querySelector('meta[name="app-locale"]')?.getAttribute('content') === 'id' ? 'id' : 'en';

    const dict = {
        en: {
            reqFailed: 'Request failed',
            zoomIn: 'Zoom in',
            zoomOut: 'Zoom out',
            origin: 'Origin',
            destination: 'Destination',
            originPin: 'O',
            destPin: 'D',
            code: 'Code',
            location: 'Location',
            time: 'Time',
            notes: 'Notes',
            mapLangLabel: 'Map:',
            carrier: 'Carrier',
            status: 'Status',
            delay: 'Delay',
            onTime: 'On Time',
            openEx: 'Open Exceptions',
            viewDetail: 'Detail',
            viewTimeline: 'Timeline',
            viewRouteMap: 'Route Map',
            fetchingWeather: 'Fetching live weather data...',
            weatherObs: 'Weather Observation',
            condition: 'Condition',
            temp: 'Temp',
            wind: 'Wind',
            windUnit: 'km/h',
            enterQuery: 'Enter city/port name to geocode first.',
            searchingGeo: 'Searching coordinates via Nominatim...',
            noGeoFound: 'No coordinates found.',
            found: 'Found',
        },
        id: {
            reqFailed: 'Permintaan gagal',
            zoomIn: 'Perbesar peta',
            zoomOut: 'Perkecil peta',
            origin: 'Lokasi Asal',
            destination: 'Lokasi Tujuan',
            originPin: 'A',
            destPin: 'T',
            code: 'Kode',
            location: 'Lokasi',
            time: 'Waktu',
            notes: 'Keterangan',
            mapLangLabel: 'Peta:',
            carrier: 'Carrier',
            status: 'Status',
            delay: 'Keterlambatan',
            onTime: 'Tepat Waktu',
            openEx: 'Exception Terbuka',
            viewDetail: 'Detail',
            viewTimeline: 'Linimasa',
            viewRouteMap: 'Peta Rute',
            fetchingWeather: 'Mengambil data cuaca langsung...',
            weatherObs: 'Pengamatan Cuaca',
            condition: 'Kondisi',
            temp: 'Suhu',
            wind: 'Angin',
            windUnit: 'km/jam',
            enterQuery: 'Masukkan nama kota atau pelabuhan terlebih dahulu.',
            searchingGeo: 'Mencari koordinat melalui Nominatim...',
            noGeoFound: 'Koordinat tidak ditemukan.',
            found: 'Ditemukan',
        },
    };

    const t = (key, locale = getLocale()) => dict[locale]?.[key] || dict.en[key] || key;

    const getTextFieldExpr = (locale) =>
        locale === 'id'
            ? ['coalesce', ['get', 'name:id'], ['get', 'name_id'], ['get', 'name:en'], ['get', 'name_en'], ['get', 'name:latin'], ['get', 'name']]
            : ['coalesce', ['get', 'name:en'], ['get', 'name_en'], ['get', 'name:latin'], ['get', 'name']];

    async function fetchJson(url, options = {}) {
        const response = await fetch(url, {
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken(),
                ...(options.headers || {}),
            },
            ...options,
        });

        const data = await response.json().catch(() => ({}));
        if (!response.ok) {
            throw new Error(data.message || `${t('reqFailed')} (${response.status})`);
        }
        return data;
    }

    function localizeStyleJson(style, locale) {
        if (!style || !Array.isArray(style.layers)) return style;
        const expr = getTextFieldExpr(locale);

        style.layers.forEach((layer) => {
            const textField = layer.layout?.['text-field'];
            if (layer.type === 'symbol' && textField && JSON.stringify(textField).includes('name')) {
                layer.layout['text-field'] = expr;
            }
        });

        return style;
    }

    function addRasterFallback(map) {
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
        }).addTo(map);
    }

    function makePin(color, label, size = 28) {
        const half = Math.round(size / 2);
        return L.divIcon({
            className: 'custom-map-pin',
            html: `<div style="background:${color};color:#fff;width:${size}px;height:${size}px;border-radius:9999px;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:700;border:2px solid #fff;box-shadow:0 2px 6px rgba(0,0,0,.35);">${label}</div>`,
            iconSize: [size, size],
            iconAnchor: [half, half],
        });
    }

    /**
     * Shared initializer for bilingual Leaflet + OpenFreeMap / OpenStreetMap maps.
     */
    async function createLocalizedMap(containerId, { center, zoom, minZoom = 2, onLocaleChange }) {
        const el = document.getElementById(containerId);
        if (!el || typeof L === 'undefined') return null;

        let activeMapLocale = getLocale();
        const map = L.map(containerId, {
            zoomControl: false,
            minZoom,
            worldCopyJump: true,
        }).setView(center, zoom);

        window.addEventListener('resize', () => {
            setTimeout(() => map.invalidateSize(), 150);
        });

        L.control.zoom({
            zoomInTitle: t('zoomIn', activeMapLocale),
            zoomOutTitle: t('zoomOut', activeMapLocale),
        }).addTo(map);

        let glLayer = null;
        let styleLayersCache = [];

        if (typeof L.maplibreGL === 'function') {
            try {
                const styleRes = await fetch('https://tiles.openfreemap.org/styles/liberty');
                if (styleRes.ok) {
                    const styleJson = await styleRes.json();
                    styleLayersCache = (styleJson.layers || [])
                        .filter((l) => l.type === 'symbol' && l.layout?.['text-field'] && JSON.stringify(l.layout['text-field']).includes('name'))
                        .map((l) => l.id);

                    localizeStyleJson(styleJson, activeMapLocale);

                    glLayer = L.maplibreGL({
                        style: styleJson,
                        interactive: false,
                    }).addTo(map);

                    map.attributionControl.addAttribution(
                        '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors | <a href="https://openfreemap.org">OpenFreeMap</a>'
                    );
                } else {
                    addRasterFallback(map);
                }
            } catch {
                addRasterFallback(map);
            }
        } else {
            addRasterFallback(map);
        }

        const LangControl = L.Control.extend({
            options: { position: 'topright' },
            onAdd: function () {
                const div = L.DomUtil.create('div', 'leaflet-bar bg-white rounded-lg shadow border border-slate-300 px-2 py-1 flex items-center gap-1 text-xs font-semibold');
                L.DomEvent.disableClickPropagation(div);

                const renderButtons = () => {
                    div.innerHTML = `
                        <span class="text-slate-500 mr-1">${t('mapLangLabel', activeMapLocale)}</span>
                        <button type="button" data-map-lang="en" class="px-1.5 py-0.5 rounded ${activeMapLocale === 'en' ? 'bg-blue-600 text-white' : 'text-slate-700 hover:bg-slate-100'}">EN</button>
                        <button type="button" data-map-lang="id" class="px-1.5 py-0.5 rounded ${activeMapLocale === 'id' ? 'bg-blue-600 text-white' : 'text-slate-700 hover:bg-slate-100'}">ID</button>
                    `;
                    div.querySelectorAll('button[data-map-lang]').forEach((btn) => {
                        btn.addEventListener('click', () => {
                            activeMapLocale = btn.getAttribute('data-map-lang');
                            const glMap = glLayer?.getMaplibreMap?.();
                            if (glMap) {
                                const expr = getTextFieldExpr(activeMapLocale);
                                styleLayersCache.forEach((layerId) => {
                                    if (glMap.getLayer(layerId)) {
                                        glMap.setLayoutProperty(layerId, 'text-field', expr);
                                    }
                                });
                            }
                            if (typeof onLocaleChange === 'function') {
                                onLocaleChange(activeMapLocale);
                            }
                            renderButtons();
                        });
                    });
                };

                renderButtons();
                return div;
            },
        });
        map.addControl(new LangControl());

        return { map, getActiveLocale: () => activeMapLocale };
    }

    /**
     * Single-shipment route map.
     */
    async function initShipmentMap(containerId, config) {
        let markersLayer = null;
        const points = [];

        const ctx = await createLocalizedMap(containerId, {
            center: [1.3521, 103.8198],
            zoom: 4,
            onLocaleChange: (loc) => renderMarkers(loc),
        });
        if (!ctx) return null;

        markersLayer = L.layerGroup().addTo(ctx.map);

        function renderMarkers(locale) {
            markersLayer.clearLayers();
            points.length = 0;

            if (config.origin && config.origin.lat != null && config.origin.lng != null) {
                const latLng = [Number(config.origin.lat), Number(config.origin.lng)];
                points.push(latLng);
                L.marker(latLng, { icon: makePin('#2563eb', t('originPin', locale)) })
                    .addTo(markersLayer)
                    .bindPopup(
                        `<strong>${t('origin', locale)}:</strong> ${escapeHtml(config.origin.name)}<br>` +
                        `<strong>${t('code', locale)}:</strong> ${escapeHtml(config.origin.code || '-')}`
                    );
            }

            if (Array.isArray(config.events)) {
                config.events.forEach((ev, idx) => {
                    if (ev.lat != null && ev.lng != null) {
                        const latLng = [Number(ev.lat), Number(ev.lng)];
                        points.push(latLng);
                        const isException = ev.event_type === 'EXCEPTION';
                        const color = isException ? '#dc2626' : '#0f766e';
                        const badge = isException ? '!' : String(idx + 1);

                        L.marker(latLng, { icon: makePin(color, badge) })
                            .addTo(markersLayer)
                            .bindPopup(
                                `<div style="min-width:185px">` +
                                `<div style="font-weight:700;color:${color}">${escapeHtml(ev.status)} (${escapeHtml(ev.event_type)})</div>` +
                                `<div><strong>${t('location', locale)}:</strong> ${escapeHtml(ev.location_name)}</div>` +
                                `<div><strong>${t('time', locale)}:</strong> ${escapeHtml(ev.occurred_at)}</div>` +
                                `<div style="margin-top:4px;font-size:12px;color:#475569"><strong>${t('notes', locale)}:</strong> ${escapeHtml(ev.description)}</div>` +
                                `</div>`
                            );
                    }
                });
            }

            if (config.destination && config.destination.lat != null && config.destination.lng != null) {
                const latLng = [Number(config.destination.lat), Number(config.destination.lng)];
                points.push(latLng);
                L.marker(latLng, { icon: makePin('#16a34a', t('destPin', locale)) })
                    .addTo(markersLayer)
                    .bindPopup(
                        `<strong>${t('destination', locale)}:</strong> ${escapeHtml(config.destination.name)}<br>` +
                        `<strong>${t('code', locale)}:</strong> ${escapeHtml(config.destination.code || '-')}`
                    );
            }

            if (points.length >= 2) {
                L.polyline(points, {
                    color: '#2563eb',
                    weight: 3,
                    opacity: 0.75,
                    dashArray: '6, 6',
                }).addTo(markersLayer);
            }
        }

        renderMarkers(ctx.getActiveLocale());

        if (points.length >= 2) {
            ctx.map.fitBounds(points, { padding: [40, 40] });
        } else if (points.length === 1) {
            ctx.map.setView(points[0], 8);
        }

        return ctx.map;
    }

    /**
     * Global World Map displaying all authorized shipments across the globe.
     */
    async function initWorldMap(containerId, shipments) {
        let worldLayer = null;

        const ctx = await createLocalizedMap(containerId, {
            center: [15, 20],
            zoom: 2,
            minZoom: 2,
            onLocaleChange: (loc) => renderShipments(loc),
        });
        if (!ctx) return null;

        worldMapInstance = ctx.map;
        worldLayer = L.layerGroup().addTo(ctx.map);

        function renderShipments(locale) {
            worldLayer.clearLayers();
            worldShipmentBounds = {};
            worldShipmentMarkers = {};

            (shipments || []).forEach((s) => {
                const routePoints = [];

                if (s.origin?.lat != null && s.origin?.lng != null) {
                    const origPt = [Number(s.origin.lat), Number(s.origin.lng)];
                    routePoints.push(origPt);
                    L.circleMarker(origPt, {
                        radius: 4,
                        color: '#1d4ed8',
                        fillColor: '#60a5fa',
                        fillOpacity: 0.9,
                        weight: 1.5,
                    }).addTo(worldLayer).bindPopup(`<strong>${t('origin', locale)}:</strong> ${escapeHtml(s.origin.name)}`);
                }

                (s.events || []).forEach((ev) => {
                    if (ev.lat != null && ev.lng != null) {
                        routePoints.push([Number(ev.lat), Number(ev.lng)]);
                    }
                });

                if (s.destination?.lat != null && s.destination?.lng != null) {
                    const destPt = [Number(s.destination.lat), Number(s.destination.lng)];
                    routePoints.push(destPt);
                    L.circleMarker(destPt, {
                        radius: 4,
                        color: '#15803d',
                        fillColor: '#4ade80',
                        fillOpacity: 0.9,
                        weight: 1.5,
                    }).addTo(worldLayer).bindPopup(`<strong>${t('destination', locale)}:</strong> ${escapeHtml(s.destination.name)}`);
                }

                const lineColor = s.open_exceptions_count > 0
                    ? '#dc2626'
                    : (s.is_delayed ? '#d97706' : (s.current_status === 'DELIVERED' ? '#16a34a' : '#2563eb'));

                if (routePoints.length >= 2) {
                    L.polyline(routePoints, {
                        color: lineColor,
                        weight: 2.5,
                        opacity: 0.75,
                        dashArray: s.current_status === 'DELIVERED' ? null : '5, 5',
                    }).addTo(worldLayer);
                    worldShipmentBounds[s.id] = routePoints;
                }

                if (s.current_coords?.lat != null && s.current_coords?.lng != null) {
                    const pos = [Number(s.current_coords.lat), Number(s.current_coords.lng)];
                    const badge = s.open_exceptions_count > 0 ? '!' : (s.current_status === 'DELIVERED' ? '✓' : '●');
                    const delayText = s.is_delayed
                        ? `<span style="color:#b45309;font-weight:700">${escapeHtml(s.delay_severity)} (+${s.delay_hours}h)</span>`
                        : `<span style="color:#047857;font-weight:600">${t('onTime', locale)}</span>`;

                    const marker = L.marker(pos, { icon: makePin(lineColor, badge, 26) })
                        .addTo(worldLayer)
                        .bindPopup(
                            `<div style="min-width:220px;font-size:12px;line-height:1.45">` +
                            `<div style="font-weight:700;font-size:13px;color:#1e3a8a;margin-bottom:4px">${escapeHtml(s.shipment_number)}</div>` +
                            `<div><strong>${t('status', locale)}:</strong> ${escapeHtml(s.current_status)}</div>` +
                            `<div><strong>${t('carrier', locale)}:</strong> ${escapeHtml(s.carrier)}</div>` +
                            `<div><strong>${t('location', locale)}:</strong> ${escapeHtml(s.current_location || '-')}</div>` +
                            `<div><strong>${t('delay', locale)}:</strong> ${delayText}</div>` +
                            (s.open_exceptions_count > 0 ? `<div style="color:#dc2626;font-weight:700">${t('openEx', locale)}: ${s.open_exceptions_count}</div>` : '') +
                            `<div style="margin-top:6px;display:flex;gap:8px;font-weight:600">` +
                            `<a href="${escapeHtml(s.detail_url)}" style="color:#2563eb">${t('viewDetail', locale)}</a>` +
                            `<a href="${escapeHtml(s.timeline_url)}" style="color:#4f46e5">${t('viewTimeline', locale)}</a>` +
                            `<a href="${escapeHtml(s.map_url)}" style="color:#059669">${t('viewRouteMap', locale)}</a>` +
                            `</div>` +
                            `</div>`
                        );
                    worldShipmentMarkers[s.id] = marker;
                }
            });
        }

        renderShipments(ctx.getActiveLocale());
        return ctx.map;
    }

    function focusWorldShipment(shipmentId) {
        if (!worldMapInstance) return;
        const bounds = worldShipmentBounds[shipmentId];
        const marker = worldShipmentMarkers[shipmentId];
        if (bounds && bounds.length >= 2) {
            worldMapInstance.fitBounds(bounds, { padding: [50, 50], maxZoom: 6 });
        } else if (marker) {
            worldMapInstance.setView(marker.getLatLng(), 5);
        }
        if (marker) {
            marker.openPopup();
        }
    }

    function resetWorldMapView() {
        if (!worldMapInstance) return;
        worldMapInstance.setView([15, 20], 2);
    }

    async function loadWeatherWidget(buttonEl, targetId, lat, lon) {
        const target = document.getElementById(targetId);
        if (!target) return;

        buttonEl.disabled = true;
        target.innerHTML = `<span class="text-xs text-slate-500">${t('fetchingWeather')}</span>`;

        try {
            const res = await fetchJson(`/external/weather?lat=${encodeURIComponent(lat)}&lon=${encodeURIComponent(lon)}`);
            const w = res.data;
            target.innerHTML = `
                <div class="rounded-lg bg-blue-50 border border-blue-200 p-3 text-xs text-slate-700 space-y-1">
                    <div class="font-semibold text-blue-900">${t('weatherObs')} (${escapeHtml(res.provider)})</div>
                    <div>${t('condition')}: <strong>${escapeHtml(w.condition)}</strong> | ${t('temp')}: <strong>${w.temperature_c}&deg;C</strong> | ${t('wind')}: <strong>${w.wind_speed_kmh} ${t('windUnit')}</strong></div>
                    <div class="text-[11px] text-slate-500">${escapeHtml(res.disclaimer || '')}</div>
                </div>
            `;
        } catch (err) {
            target.innerHTML = `<div class="rounded-lg bg-amber-50 border border-amber-200 p-2.5 text-xs text-amber-800">${escapeHtml(err.message)}</div>`;
        } finally {
            buttonEl.disabled = false;
        }
    }

    async function geocodeLookup(queryInputId, latInputId, lonInputId, statusElId) {
        const query = document.getElementById(queryInputId)?.value?.trim();
        const statusEl = document.getElementById(statusElId);

        if (!query) {
            if (statusEl) statusEl.innerHTML = `<span class="text-rose-600">${t('enterQuery')}</span>`;
            return;
        }

        if (statusEl) statusEl.innerHTML = `<span class="text-slate-500">${t('searchingGeo')}</span>`;

        try {
            const res = await fetchJson(`/external/geocode?q=${encodeURIComponent(query)}`);
            const first = res.data?.[0];
            if (!first) {
                if (statusEl) statusEl.innerHTML = `<span class="text-amber-600">${t('noGeoFound')}</span>`;
                return;
            }
            document.getElementById(latInputId).value = Number(first.latitude).toFixed(6);
            document.getElementById(lonInputId).value = Number(first.longitude).toFixed(6);
            if (statusEl) {
                statusEl.innerHTML = `<span class="text-emerald-700">${t('found')}: ${escapeHtml(first.display_name)}</span>`;
            }
        } catch (err) {
            if (statusEl) statusEl.innerHTML = `<span class="text-amber-700">${escapeHtml(err.message)}</span>`;
        }
    }

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    return {
        fetchJson,
        initShipmentMap,
        initWorldMap,
        focusWorldShipment,
        resetWorldMapView,
        loadWeatherWidget,
        geocodeLookup,
    };
})();
