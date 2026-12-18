// History tab: the chosen day's route on the map and its stops and movements as a list.
// Uses the globals of dashboard.blade.php (window.map) and device-panel.js (escapeHtml).

const deviceHistory = {
    device: null,
    layer: null,
    segments: [],
    active: false,
    lastLoadedPing: null,
    requestId: 0,

    init() {
        this.dateInput = document.getElementById('history-date');
        this.summary = document.getElementById('history-summary');
        this.list = document.getElementById('history-list');

        this.dateInput.addEventListener('change', () => this.load(true));
        document.getElementById('history-prev').addEventListener('click', () => this.moveDay(-1));
        document.getElementById('history-next').addEventListener('click', () => this.moveDay(1));
        this.list.addEventListener('click', event => {
            const row = event.target.closest('.history-row');
            if (row) this.focus(this.segments[Number(row.dataset.index)]);
        });
    },

    // Local calendar day as YYYY-MM-DD
    dayString(date) {
        return [date.getFullYear(), date.getMonth() + 1, date.getDate()]
            .map(n => String(n).padStart(2, '0')).join('-');
    },

    moveDay(step) {
        const day = new Date(`${this.dateInput.value}T00:00:00`);
        day.setDate(day.getDate() + step);
        this.dateInput.value = this.dayString(day);
        this.load(true);
    },

    // Start at the last day with data, so an offline device does not open on an empty day
    setDevice(device) {
        if (this.device?.deviceId === device.deviceId) return;
        this.clear();
        this.device = device;
        this.dateInput.max = this.dayString(new Date());
        this.dateInput.value = this.dayString(new Date(Math.min(device.lastUpdate, Date.now())));
    },

    open() {
        this.active = true;
        this.load(true);
    },

    close() {
        this.active = false;
        this.clear();
    },

    clear() {
        this.requestId++;
        this.layer?.remove();
        this.layer = null;
        this.segments = [];
        this.lastLoadedPing = null;
    },

    isToday() {
        return this.dateInput.value === this.dayString(new Date());
    },

    // Called after every location refresh: extend today's route as the phone moves
    onLocations(locations) {
        if (!this.active || !this.device || !this.isToday()) return;
        const current = locations.find(l => l.deviceId === this.device.deviceId);
        if (current && current.lastUpdate !== this.lastLoadedPing) {
            // Follow a phone that leaves the view, unless the map was moved elsewhere
            const follow = isInView(this.device) && !isInView(current);
            this.device = current;
            this.load(false, follow);
        }
    },

    async load(isNewDay, fit = isNewDay) {
        if (!this.device || !this.dateInput.value) return;

        const requestId = ++this.requestId;
        const pingAtLoad = this.device.lastUpdate;
        const start = new Date(`${this.dateInput.value}T00:00:00`);
        const end = new Date(start);
        end.setDate(end.getDate() + 1);
        document.getElementById('history-next').disabled = this.isToday();

        if (isNewDay) {
            this.layer?.remove();
            this.layer = null;
            this.summary.textContent = 'Loading route...';
            this.list.innerHTML = '';
        }

        try {
            const response = await fetch(
                `/api/locations/${encodeURIComponent(this.device.deviceId)}/history?from=${start.getTime()}&to=${end.getTime() - 1}`,
                { headers: { 'Accept': 'application/json' } });
            if (!response.ok) throw new Error(`HTTP ${response.status}`);
            const data = await response.json();
            if (requestId !== this.requestId) return; // a newer request or another device took over

            this.lastLoadedPing = pingAtLoad;
            this.segments = data.segments;
            this.renderList(data);
            this.draw(fit);
        } catch (error) {
            if (requestId !== this.requestId) return;
            console.error('Error loading history:', error);
            if (isNewDay) this.summary.textContent = 'Could not load the route. Choose the day again to retry.';
        }
    },

    time(ms) {
        return new Date(ms).toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' });
    },

    duration(ms) {
        const minutes = Math.max(1, Math.round(ms / 60000));
        const hours = Math.floor(minutes / 60);
        return hours ? `${hours} h ${minutes % 60} min` : `${minutes} min`;
    },

    distance(metres) {
        return metres < 1000 ? `${metres} m` : `${(metres / 1000).toFixed(1)} km`;
    },

    renderList(data) {
        if (data.segments.length === 0) {
            this.summary.textContent = 'No movement recorded on this day.';
            this.list.innerHTML = '';
            return;
        }

        const stops = data.segments.filter(s => s.type === 'stop').length;
        this.summary.textContent = `${this.distance(data.distance)} travelled, ${stops} stop${stops === 1 ? '' : 's'}`;

        let stopNumber = 0;
        this.list.innerHTML = data.segments.map((s, index) => {
            const isStop = s.type === 'stop';
            const title = isStop
                ? `Stayed ${this.duration(s.end - s.start)}`
                : `Moved ${this.distance(s.distance)} in ${this.duration(s.end - s.start)}`;
            return `<li><button type="button" class="history-row ${s.type}" data-index="${index}">
                <span class="history-mark">${isStop ? ++stopNumber : ''}</span>
                <span>
                    <span class="history-title">${title}</span>
                    <span class="history-time">${escapeHtml(this.time(s.start))} to ${escapeHtml(this.time(s.end))}</span>
                    ${s.hasGap ? '<span class="history-time">Part of this route is missing (dashed line)</span>' : ''}
                </span>
            </button></li>`;
        }).join('');
    },

    draw(fit) {
        this.layer?.remove();
        this.layer = null;
        if (this.segments.length === 0) return;

        const GAP_MS = 5 * 60 * 1000;
        this.layer = L.featureGroup();
        this.segments.filter(s => s.type === 'move').forEach(move => {
            // Solid where the phone reported, dashed across missing data
            let solid = [move.path[0]];
            const flush = () => {
                if (solid.length > 1) {
                    L.polyline(solid.map(p => [p[0], p[1]]), { color: '#1d4ed8', weight: 5, opacity: .85 }).addTo(this.layer);
                }
            };
            for (let i = 1; i < move.path.length; i++) {
                const [from, to] = [move.path[i - 1], move.path[i]];
                if (to[2] - from[2] > GAP_MS) {
                    flush();
                    L.polyline([[from[0], from[1]], [to[0], to[1]]],
                        { color: '#1d4ed8', weight: 3, opacity: .7, dashArray: '6 8' }).addTo(this.layer);
                    solid = [to];
                } else {
                    solid.push(to);
                }
            }
            flush();
        });

        let stopNumber = 0;
        this.segments.filter(s => s.type === 'stop').forEach(stop => {
            L.marker([stop.lat, stop.lng], {
                icon: L.divIcon({ className: 'history-stop-icon', html: String(++stopNumber), iconSize: [26, 26] }),
                zIndexOffset: -100
            }).bindPopup(`<b>Stayed ${this.duration(stop.end - stop.start)}</b><br>${this.time(stop.start)} to ${this.time(stop.end)}`)
                .addTo(this.layer);
        });

        this.layer.addTo(window.map);
        if (fit) fitBesideDrawer(this.layer.getBounds(), 16);
    },

    focus(segment) {
        const points = segment.type === 'stop' ? [[segment.lat, segment.lng]] : segment.path.map(p => [p[0], p[1]]);
        fitBesideDrawer(L.latLngBounds(points), 17);
    }
};

// Width of the map hidden behind the open details drawer (below the map on phones)
function coveredWidth() {
    const isPhone = window.matchMedia('(max-width: 767px)').matches;
    const drawer = document.getElementById('info-drawer');
    return !isPhone && drawer.classList.contains('open') ? drawer.offsetWidth : 0;
}

function isInView(location) {
    const point = window.map.latLngToContainerPoint([location.latitude, location.longitude]);
    const size = window.map.getSize();
    return point.x >= 0 && point.y >= 0 && point.x <= size.x - coveredWidth() && point.y <= size.y;
}

// Fit the part of the map that the details drawer does not cover
function fitBesideDrawer(bounds, maxZoom) {
    window.map.fitBounds(bounds, {
        paddingTopLeft: [40, 40],
        paddingBottomRight: [coveredWidth() + 40, 40],
        maxZoom
    });
}
