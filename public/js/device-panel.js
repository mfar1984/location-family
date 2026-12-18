// Device list beside the map. Uses the globals of dashboard.blade.php: avatarIcons.

const DEVICE_STATUS_LABELS = { online: 'Online', late: 'Late', offline: 'Offline', never: 'No location' };
const DEVICE_STATUS_ORDER = { online: 0, late: 1, offline: 2, never: 3 };

function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, c => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[c]));
}

function formatTimeAgo(timestamp) {
    const seconds = Math.max(0, Math.floor((Date.now() - timestamp) / 1000));
    if (seconds < 60) return 'just now';
    const units = [['day', 86400], ['hour', 3600], ['minute', 60]];
    const [unit, size] = units.find(([, s]) => seconds >= s);
    const count = Math.floor(seconds / size);
    return `${count} ${unit}${count === 1 ? '' : 's'} ago`;
}

const devicePanel = {
    devices: [],
    filter: 'all',
    selectedId: null,
    loaded: false,
    onSelect: () => {},

    init(onSelect) {
        this.onSelect = onSelect;
        this.list = document.getElementById('device-list');
        this.search = document.getElementById('device-search');
        this.foot = document.getElementById('device-panel-foot');

        this.search.addEventListener('input', () => this.render());
        document.querySelectorAll('.device-filter').forEach(button => {
            button.addEventListener('click', () => {
                this.filter = button.dataset.status;
                this.render();
            });
        });
        this.list.addEventListener('click', event => {
            const row = event.target.closest('.device-row');
            if (!row) return;
            const device = this.devices.find(d => d.deviceId === row.dataset.deviceId);
            if (device) {
                this.select(device.deviceId);
                this.onSelect(device);
            }
        });
    },

    select(deviceId) {
        this.selectedId = deviceId;
        this.list.querySelectorAll('.device-row').forEach(row => {
            row.classList.toggle('selected', row.dataset.deviceId === deviceId);
        });
    },

    update(devices) {
        this.devices = [...devices].sort((a, b) =>
            DEVICE_STATUS_ORDER[a.status] - DEVICE_STATUS_ORDER[b.status] || a.name.localeCompare(b.name));
        this.loaded = true;
        this.foot.className = 'device-panel-foot';
        this.foot.textContent = `Updated ${new Date().toLocaleTimeString()}`;
        this.render();
    },

    failed() {
        this.foot.className = 'device-panel-foot failed';
        this.foot.textContent = 'Cannot reach the server. Retrying every 10 seconds.';
    },

    matchesFilter(device, filter) {
        if (filter === 'all') return true;
        // Devices that never reported are also not reachable
        if (filter === 'offline') return device.status === 'offline' || device.status === 'never';
        return device.status === filter;
    },

    render() {
        if (!this.loaded) return;

        document.querySelectorAll('.device-filter').forEach(button => {
            const status = button.dataset.status;
            const count = this.devices.filter(d => this.matchesFilter(d, status)).length;
            button.querySelector('.count').textContent = count;
            button.setAttribute('aria-pressed', String(status === this.filter));
        });

        const term = this.search.value.trim().toLowerCase();
        const visible = this.devices.filter(d => this.matchesFilter(d, this.filter)
            && (!term || `${d.name} ${d.owner ?? ''}`.toLowerCase().includes(term)));

        if (visible.length === 0) {
            this.list.innerHTML = `<li class="device-empty">${this.devices.length === 0
                ? 'No devices yet. Install the LocaFam app on the phone and register it with your license key, found in Profile Settings.'
                : 'No devices match this search or filter.'}</li>`;
            return;
        }

        // Keep keyboard focus on the same row when a refresh redraws the list
        const focusedId = document.activeElement?.closest?.('.device-row')?.dataset.deviceId;
        this.list.innerHTML = visible.map(d => `<li>${this.row(d)}</li>`).join('');
        if (focusedId) {
            [...this.list.querySelectorAll('.device-row')]
                .find(row => row.dataset.deviceId === focusedId)?.focus({ preventScroll: true });
        }
    },

    row(d) {
        const hasBattery = d.batteryLevel !== null && d.batteryLevel !== undefined;
        return `<button type="button" data-device-id="${escapeHtml(d.deviceId)}"
                class="device-row is-${d.status}${d.deviceId === this.selectedId ? ' selected' : ''}">
            ${this.avatar(d.avatar)}
            <span class="device-row-text">
                <div class="device-row-name">${escapeHtml(d.name)}</div>
                ${d.owner ? `<div class="device-row-owner">${escapeHtml(d.owner)}</div>` : ''}
                <div class="device-row-seen">${d.lastSeen ? `Seen ${formatTimeAgo(d.lastSeen)}` : 'Never sent a location'}</div>
            </span>
            <span class="device-row-side">
                <div class="device-status ${d.status}">${DEVICE_STATUS_LABELS[d.status]}</div>
                ${d.locked ? '<div class="device-row-locked">Locked</div>' : ''}
                ${hasBattery ? `<div class="device-row-battery${d.batteryLevel <= 20 ? ' low' : ''}">Battery ${Number(d.batteryLevel)}%</div>` : ''}
            </span>
        </button>`;
    },

    avatar(avatar) {
        if (avatar?.type === 'upload' && avatar.url) {
            return `<span class="device-row-avatar"><img src="${escapeHtml(avatar.url)}" alt=""></span>`;
        }
        const icon = avatarIcons[avatar?.value];
        return icon
            ? `<span class="device-row-avatar" style="background:${escapeHtml(icon.color)}">${escapeHtml(icon.emoji)}</span>`
            : '<span class="device-row-avatar">👤</span>';
    }
};
