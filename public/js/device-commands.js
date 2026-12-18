/**
 * Lock, unlock and alarm buttons in the device drawer.
 * The phone collects a request when it next checks in (within about 30 seconds).
 */
const deviceCommands = (() => {
    const box = document.getElementById('device-commands');
    const state = document.getElementById('command-state');
    const message = document.getElementById('command-message');
    const result = document.getElementById('command-result');
    const lockBtn = document.getElementById('lock-btn');
    const alarmBtn = document.getElementById('alarm-btn');
    const stopAlarmBtn = document.getElementById('stop-alarm-btn');

    let deviceId = null;
    let locked = false;
    let pollTimer = null;

    const LABELS = {
        lock: 'Lock', unlock: 'Unlock', alarm: 'Play sound', stop_alarm: 'Stop sound',
    };

    function csrf() {
        return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    }

    function timeOf(ms) {
        return ms ? new Date(ms).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) : '';
    }

    function render(data) {
        locked = data.locked;
        lockBtn.textContent = locked ? 'Unlock phone' : 'Lock phone';
        lockBtn.classList.toggle('danger', !locked);
        box.classList.toggle('is-locked', locked);

        const latest = data.commands && data.commands[0];
        let text = locked ? 'Phone is locked' : 'Phone is not locked';
        if (latest && latest.status !== 'cancelled') {
            text += latest.status === 'pending'
                ? ` · ${LABELS[latest.type]} sent at ${timeOf(latest.requestedAt)}, waiting for the phone to come online`
                : ` · ${LABELS[latest.type]} received by the phone at ${timeOf(latest.deliveredAt)}`;
        }
        state.textContent = text;

        // Keep checking until the phone has collected the request; an offline
        // phone collects it later, so stop after a few minutes
        clearTimeout(pollTimer);
        if (latest && latest.status === 'pending' && Date.now() - latest.requestedAt < 3 * 60 * 1000) {
            pollTimer = setTimeout(load, 5000);
        }
    }

    async function load() {
        if (!deviceId) return;
        const id = deviceId;
        try {
            const response = await fetch(`/api/devices/${encodeURIComponent(id)}/commands`, {
                headers: { Accept: 'application/json' },
            });
            if (response.ok && id === deviceId) render(await response.json());
        } catch (error) {
            console.error('Could not load phone controls', error);
        }
    }

    function show(text, ok) {
        result.className = 'update-message ' + (ok ? 'success' : 'error');
        result.textContent = text;
    }

    async function send(type, button) {
        if (!deviceId) return;
        button.disabled = true;
        try {
            const response = await fetch(`/api/devices/${encodeURIComponent(deviceId)}/commands`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf() },
                body: JSON.stringify({ type, message: message.value.trim() || null }),
            });
            const data = await response.json();
            if (!response.ok) {
                show(data.message || 'Could not send the request', false);
                return;
            }
            show(`${LABELS[type]} sent. The phone receives it within about 30 seconds.`, true);
            await load();
        } catch (error) {
            show('Network error. Please try again.', false);
        } finally {
            button.disabled = false;
        }
    }

    lockBtn.addEventListener('click', () => {
        if (locked) {
            send('unlock', lockBtn);
        } else if (confirm('Lock this phone? It can be unlocked here, in the parent app, or on the phone with the app password.')) {
            send('lock', lockBtn);
        }
    });
    alarmBtn.addEventListener('click', () => send('alarm', alarmBtn));
    stopAlarmBtn.addEventListener('click', () => send('stop_alarm', stopAlarmBtn));

    return {
        setDevice(deviceData) {
            if (deviceData.deviceId !== deviceId) {
                message.value = '';
                result.className = 'update-message';
                result.textContent = '';
            }
            deviceId = deviceData.deviceId;
            locked = !!deviceData.locked;
            render({ locked, commands: [] });
            load();
        },
        close() {
            clearTimeout(pollTimer);
            deviceId = null;
        },
    };
})();
