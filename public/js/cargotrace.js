/**
 * Munthe Cargo / CargoTrace Vanilla JavaScript Utilities
 * Supports bilingual UI (EN / ID) via <meta name="app-locale">.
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
            code: 'Code',
            location: 'Location',
            time: 'Time',
            notes: 'Notes',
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
            code: 'Kode',
            location: 'Lokasi',
            time: 'Waktu',
            notes: 'Keterangan',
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

    const t = (key) => dict[getLocale()][key] || dict.en[key] || key;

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
     * Initialize a Leaflet.js + OpenStreetMap route map with localized labels (name:id or name:en),
     * Origin, Destination, Tracking Event markers, and route polyline.
     */
    function initShipmentMap(containerId, config) {
        const el = document.getElementById(containerId);
        if (!el || typeof L === 'undefined') return null;

        const locale = getLocale();
        const map = L.map(containerId, { zoomControl: false }).setView([1.3521, 103.8198], 4);

        L.control.zoom({
            zoomInTitle: t('zoomIn'),
            zoomOutTitle: t('zoomOut'),
        }).addTo(map);

        if (typeof L.maplibreGL === 'function') {
            const glLayer = L.maplibreGL({
                style: 'https://tiles.openfreemap.org/styles/liberty',
                interactive: false,
            }).addTo(map);

            map.attributionControl.addAttribution(
                '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors | <a href="https://openfreemap.org">OpenFreeMap</a>'
            );

            const applyMapLanguage = () => {
                const glMap = glLayer.getMaplibreMap?.();
                if (!glMap) return;
                const style = glMap.getStyle();
                if (!style || !Array.isArray(style.layers)) return;

                const expression = locale === 'id'
                    ? ['coalesce', ['get', 'name:id'], ['get', 'name:en'], ['get', 'name:latin'], ['get', 'name']]
                    : ['coalesce', ['get', 'name:en'], ['get', 'name:latin'], ['get', 'name']];

                style.layers.forEach((layer) => {
                    const textField = layer.layout?.['text-field'];
                    if (
                        layer.type === 'symbol' &&
                        textField &&
                        JSON.stringify(textField).includes('name')
                    ) {
                        glMap.setLayoutProperty(layer.id, 'text-field', expression);
                    }
                });
            };

            const glMap = glLayer.getMaplibreMap?.();
            if (glMap) {
                glMap.on('style.load', applyMapLanguage);
                glMap.on('load', applyMapLanguage);
            }
        } else {
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
            }).addTo(map);
        }

        const points = [];

        const makePin = (color, label) =>
            L.divIcon({
                className: 'custom-map-pin',
                html: `<div style="background:${color};color:#fff;width:28px;height:28px;border-radius:9999px;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:700;border:2px solid #fff;box-shadow:0 2px 6px rgba(0,0,0,.35);">${label}</div>`,
                iconSize: [28, 28],
                iconAnchor: [14, 14],
            });

        if (config.origin && config.origin.lat != null && config.origin.lng != null) {
            const latLng = [Number(config.origin.lat), Number(config.origin.lng)];
            points.push(latLng);
            L.marker(latLng, { icon: makePin('#2563eb', 'O') })
                .addTo(map)
                .bindPopup(
                    `<strong>${t('origin')}:</strong> ${escapeHtml(config.origin.name)}<br>` +
                    `<strong>${t('code')}:</strong> ${escapeHtml(config.origin.code || '-')}`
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
                        .addTo(map)
                        .bindPopup(
                            `<div style="min-width:180px">` +
                            `<div style="font-weight:700;color:${color}">${escapeHtml(ev.status)} (${escapeHtml(ev.event_type)})</div>` +
                            `<div><strong>${t('location')}:</strong> ${escapeHtml(ev.location_name)}</div>` +
                            `<div><strong>${t('time')}:</strong> ${escapeHtml(ev.occurred_at)}</div>` +
                            `<div style="margin-top:4px;font-size:12px;color:#475569"><strong>${t('notes')}:</strong> ${escapeHtml(ev.description)}</div>` +
                            `</div>`
                        );
                }
            });
        }

        if (config.destination && config.destination.lat != null && config.destination.lng != null) {
            const latLng = [Number(config.destination.lat), Number(config.destination.lng)];
            points.push(latLng);
            L.marker(latLng, { icon: makePin('#16a34a', 'D') })
                .addTo(map)
                .bindPopup(
                    `<strong>${t('destination')}:</strong> ${escapeHtml(config.destination.name)}<br>` +
                    `<strong>${t('code')}:</strong> ${escapeHtml(config.destination.code || '-')}`
                );
        }

        if (points.length >= 2) {
            L.polyline(points, {
                color: '#2563eb',
                weight: 3,
                opacity: 0.75,
                dashArray: '6, 6',
            }).addTo(map);
            map.fitBounds(points, { padding: [40, 40] });
        } else if (points.length === 1) {
            map.setView(points[0], 8);
        }

        return map;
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
