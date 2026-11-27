/**
 * Utilitas JavaScript CargoTrace (Fetch API, Peta Leaflet + OpenStreetMap, Form Dinamis)
 */
window.CargoTrace = (() => {
    const csrfToken = () =>
        document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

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
            throw new Error(data.message || `Permintaan gagal (${response.status})`);
        }
        return data;
    }

    /**
     * Inisialisasi peta rute Leaflet.js + OpenStreetMap dengan marker Asal, Tujuan,
     * Titik Pelacakan, dan garis rute dalam Bahasa Indonesia.
     */
    function initShipmentMap(containerId, config) {
        const el = document.getElementById(containerId);
        if (!el || typeof L === 'undefined') return null;

        const map = L.map(containerId, {
            zoomControl: false,
        }).setView([-2.5489, 118.0149], 4);

        L.control.zoom({
            zoomInTitle: 'Perbesar peta',
            zoomOutTitle: 'Perkecil peta',
        }).addTo(map);

        // Layer utama menggunakan data OpenStreetMap dengan label alfabet Latin yang bersih
        const osmLatinLayer = L.tileLayer('https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}{r}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">Kontributor OpenStreetMap</a> &copy; <a href="https://carto.com/attributions">CARTO</a>',
        });

        // Layer alternatif OpenStreetMap Standar
        const osmStandardLayer = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">Kontributor OpenStreetMap</a>',
        });

        osmLatinLayer.addTo(map);

        L.control.layers(
            {
                'Peta OSM (Label Latin)': osmLatinLayer,
                'OpenStreetMap Standar': osmStandardLayer,
            },
            null,
            { position: 'topright' }
        ).addTo(map);

        const points = [];

        const makePin = (color, label) =>
            L.divIcon({
                className: 'custom-map-pin',
                html: `<div style="background:${color};color:#fff;width:28px;height:28px;border-radius:9999px;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:700;border:2px solid #fff;box-shadow:0 2px 6px rgba(0,0,0,.35);">${label}</div>`,
                iconSize: [28, 28],
                iconAnchor: [14, 14],
            });

        const translateStatus = (status) => ({
            CREATED: 'DIBUAT (CREATED)',
            BOOKED: 'DIPESAN (BOOKED)',
            PICKED_UP: 'DIJEMPUT (PICKED_UP)',
            IN_TRANSIT: 'DALAM PERJALANAN (IN_TRANSIT)',
            DELIVERED: 'TERKIRIM (DELIVERED)',
        }[status] || status);

        const translateEventType = (type) => ({
            STATUS_UPDATE: 'Pembaruan Status',
            EXCEPTION: 'Kendala / Exception',
        }[type] || type);

        if (config.origin && config.origin.lat != null && config.origin.lng != null) {
            const latLng = [Number(config.origin.lat), Number(config.origin.lng)];
            points.push(latLng);
            L.marker(latLng, { icon: makePin('#0284c7', 'A') })
                .addTo(map)
                .bindPopup(
                    `<strong>Lokasi Asal:</strong> ${escapeHtml(config.origin.name)}<br>` +
                    `<strong>Kode Lokasi:</strong> ${escapeHtml(config.origin.code || '-')}`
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
                            `<div style="min-width:190px">` +
                            `<div style="font-weight:700;color:${color}">${escapeHtml(translateStatus(ev.status))}</div>` +
                            `<div style="font-size:11px;color:#64748b;margin-bottom:4px">${escapeHtml(translateEventType(ev.event_type))}</div>` +
                            `<div><strong>Lokasi:</strong> ${escapeHtml(ev.location_name)}</div>` +
                            `<div><strong>Waktu:</strong> ${escapeHtml(ev.occurred_at)}</div>` +
                            `<div style="margin-top:4px;font-size:12px;color:#475569"><strong>Keterangan:</strong> ${escapeHtml(ev.description)}</div>` +
                            `</div>`
                        );
                }
            });
        }

        if (config.destination && config.destination.lat != null && config.destination.lng != null) {
            const latLng = [Number(config.destination.lat), Number(config.destination.lng)];
            points.push(latLng);
            L.marker(latLng, { icon: makePin('#16a34a', 'T') })
                .addTo(map)
                .bindPopup(
                    `<strong>Lokasi Tujuan:</strong> ${escapeHtml(config.destination.name)}<br>` +
                    `<strong>Kode Lokasi:</strong> ${escapeHtml(config.destination.code || '-')}`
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
     * Memuat pengamatan cuaca langsung melalui endpoint proxy Laravel HTTP Client.
     */
    async function loadWeatherWidget(buttonEl, targetId, lat, lon) {
        const target = document.getElementById(targetId);
        if (!target) return;

        buttonEl.disabled = true;
        target.innerHTML = '<span class="text-xs text-slate-500">Mengambil data cuaca langsung...</span>';

        try {
            const res = await fetchJson(`/external/weather?lat=${encodeURIComponent(lat)}&lon=${encodeURIComponent(lon)}`);
            const w = res.data;
            target.innerHTML = `
                <div class="rounded-lg bg-sky-50 border border-sky-200 p-3 text-xs text-slate-700 space-y-1">
                    <div class="font-semibold text-sky-900">Pengamatan Cuaca (${escapeHtml(res.provider)})</div>
                    <div>Kondisi: <strong>${escapeHtml(w.condition)}</strong> | Suhu: <strong>${w.temperature_c}&deg;C</strong> | Angin: <strong>${w.wind_speed_kmh} km/jam</strong></div>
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
     * Mencari koordinat lokasi menggunakan endpoint proxy Nominatim OpenStreetMap.
     */
    async function geocodeLookup(queryInputId, latInputId, lonInputId, statusElId) {
        const query = document.getElementById(queryInputId)?.value?.trim();
        const statusEl = document.getElementById(statusElId);

        if (!query) {
            if (statusEl) statusEl.innerHTML = '<span class="text-rose-600">Masukkan nama kota atau pelabuhan terlebih dahulu.</span>';
            return;
        }

        if (statusEl) statusEl.innerHTML = '<span class="text-slate-500">Mencari koordinat melalui Nominatim...</span>';

        try {
            const res = await fetchJson(`/external/geocode?q=${encodeURIComponent(query)}`);
            const first = res.data?.[0];
            if (!first) {
                if (statusEl) statusEl.innerHTML = '<span class="text-amber-600">Koordinat tidak ditemukan.</span>';
                return;
            }
            document.getElementById(latInputId).value = Number(first.latitude).toFixed(6);
            document.getElementById(lonInputId).value = Number(first.longitude).toFixed(6);
            if (statusEl) {
                statusEl.innerHTML = `<span class="text-emerald-700">Ditemukan: ${escapeHtml(first.display_name)}</span>`;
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
