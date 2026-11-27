/**
 * Munthe Cargo Vanilla JavaScript Utilities
 * Supports full bilingual UI & Leaflet/OpenFreeMap labels (EN / ID).
 */
window.CargoTrace = (() => {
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

    /**
     * Rewrite OpenFreeMap / OpenMapTiles symbol layers to display clean ID or EN labels
     * before mounting into MapLibre GL Leaflet.
     */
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

    /**
     * Initialize a Leaflet.js + OpenStreetMap (via OpenFreeMap vector tiles) route map
     * with live EN / ID language switching on both map labels and marker popups.
     */
    async function initShipmentMap(containerId, config) {
        const el = document.getElementById(containerId);
        if (!el || typeof L === 'undefined') return null;

        let activeMapLocale = getLocale();
        const map = L.map(containerId, { zoomControl: false }).setView([1.3521, 103.8198], 4);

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

        const markersLayer = L.layerGroup().addTo(map);
        const points = [];

        const makePin = (color, label) =>
            L.divIcon({
                className: 'custom-map-pin',
                html: `<div style="background:${color};color:#fff;width:28px;height:28px;border-radius:9999px;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:700;border:2px solid #fff;box-shadow:0 2px 6px rgba(0,0,0,.35);">${label}</div>`,
                iconSize: [28, 28],
                iconAnchor: [14, 14],
            });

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

        renderMarkers(activeMapLocale);

        if (points.length >= 2) {
            map.fitBounds(points, { padding: [40, 40] });
        } else if (points.length === 1) {
            map.setView(points[0], 8);
        }

        // In-map live language control (EN | ID)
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
                            renderMarkers(activeMapLocale);
                            renderButtons();
                        });
                    });
                };

                renderButtons();
                return div;
            },
        });
        map.addControl(new LangControl());

        return map;
    }

    function addRasterFallback(map) {
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
        }).addTo(map);
    }

    /**
     * Load live weather observation via Laravel HTTP Client proxy endpoint.
     */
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

    /**
     * Lookup coordinates using OpenStreetMap Nominatim proxy endpoint.
     */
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
        loadWeatherWidget,
        geocodeLookup,
    };
})();
