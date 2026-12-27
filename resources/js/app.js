import './bootstrap';

// Trim the one-time ?lang= switch parameter from the address bar after render.
const url = new URL(window.location.href);
if (url.searchParams.has('lang')) {
    url.searchParams.delete('lang');
    window.history.replaceState(window.history.state, '', url.pathname + url.search + url.hash);
}

// Apply the weather city or hour-range filter as soon as an option is selected.
document.addEventListener('change', (event) => {
    const select = event.target.closest?.('.th-weather-search select[name="city"], .th-hourly-filter select');
    if (!select?.form) {
        return;
    }

    if (typeof select.form.requestSubmit === 'function') {
        select.form.requestSubmit();
    } else {
        select.form.submit();
    }
});

// Capture and refresh the signed-in user's browser location for travel estimates.
const locationUrl = document.querySelector('meta[name="user-location-url"]')?.content;
if (locationUrl) {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
    const updatedAt = document.querySelector('meta[name="user-location-updated-at"]')?.content;
    const staleAfterMs = 30 * 60 * 1000;
    const isStale = !updatedAt || Number.isNaN(Date.parse(updatedAt)) || Date.now() - Date.parse(updatedAt) > staleAfterMs;

    const setLocationStatus = (text) => {
        const status = document.querySelector('[data-location-status]');
        if (status && text) {
            status.textContent = text;
        }
    };

    const saveLocation = async (position) => {
        if (!csrfToken) {
            return false;
        }

        const response = await fetch(locationUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify({
                latitude: position.coords.latitude,
                longitude: position.coords.longitude,
                accuracy: Number.isFinite(position.coords.accuracy) ? position.coords.accuracy : null,
            }),
        });

        return response.ok;
    };

    const locate = ({ button = null, reload = false } = {}) => {
        const messageButton = button || document.querySelector('[data-locate-location]');

        if (!('geolocation' in navigator)) {
            setLocationStatus(messageButton?.dataset.unavailableText || '');
            return;
        }

        if (button) {
            button.disabled = true;
        }
        setLocationStatus(messageButton?.dataset.locatingText || '');

        navigator.geolocation.getCurrentPosition(
            async (position) => {
                try {
                    const saved = await saveLocation(position);
                    if (!saved) {
                        throw new Error('location-save-failed');
                    }

                    setLocationStatus(messageButton?.dataset.savedText || '');

                    if (reload || document.querySelector('[data-location-missing]')) {
                        window.location.reload();
                    } else if (button) {
                        button.disabled = false;
                    }
                } catch (error) {
                    if (button) {
                        button.disabled = false;
                    }
                    setLocationStatus(messageButton?.dataset.unavailableText || '');
                }
            },
            (error) => {
                if (button) {
                    button.disabled = false;
                }
                const text = error.code === error.PERMISSION_DENIED
                    ? messageButton?.dataset.deniedText
                    : messageButton?.dataset.unavailableText;
                setLocationStatus(text || '');
            },
            { enableHighAccuracy: false, timeout: 12000, maximumAge: 5 * 60 * 1000 }
        );
    };

    document.addEventListener('click', (event) => {
        const button = event.target.closest?.('[data-locate-location]');
        if (!button) {
            return;
        }

        event.preventDefault();
        locate({ button, reload: true });
    });

    if (isStale) {
        const autoLocate = () => locate({ reload: true });

        if (navigator.permissions?.query) {
            navigator.permissions.query({ name: 'geolocation' })
                .then((permission) => {
                    if (permission.state !== 'denied') {
                        autoLocate();
                    }
                })
                .catch(autoLocate);
        } else {
            autoLocate();
        }
    }
}

// Fill place latitude/longitude from the browser when a local person shares their place.
const placeLocationButton = document.getElementById('place-use-location');
if (placeLocationButton) {
    const latitudeInput = document.getElementById('place-latitude');
    const longitudeInput = document.getElementById('place-longitude');
    const placeLocationStatus = document.getElementById('place-location-status');
    const setPlaceStatus = (value) => {
        if (placeLocationStatus) {
            placeLocationStatus.textContent = value || '';
        }
    };

    placeLocationButton.addEventListener('click', () => {
        if (!latitudeInput || !longitudeInput) {
            return;
        }
        if (!('geolocation' in navigator)) {
            setPlaceStatus(placeLocationButton.dataset.unavailableText || '');
            return;
        }

        placeLocationButton.disabled = true;
        setPlaceStatus(placeLocationButton.dataset.locatingText || '');

        navigator.geolocation.getCurrentPosition(
            (position) => {
                latitudeInput.value = position.coords.latitude.toFixed(6);
                longitudeInput.value = position.coords.longitude.toFixed(6);
                latitudeInput.dispatchEvent(new Event('input', { bubbles: true }));
                longitudeInput.dispatchEvent(new Event('input', { bubbles: true }));
                setPlaceStatus(placeLocationButton.dataset.locatedText || '');
                placeLocationButton.disabled = false;
            },
            (error) => {
                const message = error.code === error.PERMISSION_DENIED
                    ? placeLocationButton.dataset.deniedText
                    : placeLocationButton.dataset.unavailableText;
                setPlaceStatus(message || '');
                placeLocationButton.disabled = false;
            },
            { enableHighAccuracy: true, timeout: 12000, maximumAge: 60000 }
        );
    });
}

// Resolve a Google Plus Code or street address into latitude/longitude.
const placeAddressInput = document.getElementById('place-address');
if (placeAddressInput) {
    const latitudeInput = document.getElementById('place-latitude');
    const longitudeInput = document.getElementById('place-longitude');
    const provinceInput = document.getElementById('place-province');
    const resolveButton = document.getElementById('place-resolve-address');
    const addressStatus = document.getElementById('place-address-status');
    const setAddressStatus = (value) => {
        if (addressStatus) {
            addressStatus.textContent = value || '';
        }
    };
    let lastRequested = '';
    let requestId = 0;

    const resolveAddress = async ({ force = false } = {}) => {
        if (!latitudeInput || !longitudeInput) {
            return;
        }

        const address = placeAddressInput.value.trim();

        if (!address) {
            lastRequested = '';
            setAddressStatus('');
            return;
        }

        if (!force && address === lastRequested) {
            return;
        }

        lastRequested = address;
        const currentId = ++requestId;
        setAddressStatus(placeAddressInput.dataset.resolvingText || '');

        const params = new URLSearchParams({ address });

        if (provinceInput?.value) {
            params.set('province', provinceInput.value);
        }
        if (latitudeInput.value) {
            params.set('latitude', latitudeInput.value);
        }
        if (longitudeInput.value) {
            params.set('longitude', longitudeInput.value);
        }

        try {
            const response = await fetch(`${placeAddressInput.dataset.geocodeUrl}?${params.toString()}`, {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            const payload = await response.json().catch(() => ({}));

            if (currentId !== requestId) {
                return;
            }

            const latitude = Number(payload.latitude ?? payload.lat);
            const longitude = Number(payload.longitude ?? payload.lng);

            if (!response.ok || !Number.isFinite(latitude) || !Number.isFinite(longitude)) {
                lastRequested = '';
                setAddressStatus(payload.message || placeAddressInput.dataset.failedText || '');
                return;
            }

            latitudeInput.value = latitude.toFixed(6);
            longitudeInput.value = longitude.toFixed(6);
            latitudeInput.dispatchEvent(new Event('input', { bubbles: true }));
            longitudeInput.dispatchEvent(new Event('input', { bubbles: true }));
            setAddressStatus(placeAddressInput.dataset.resolvedText || '');
        } catch (error) {
            if (currentId !== requestId) {
                return;
            }
            lastRequested = '';
            setAddressStatus(placeAddressInput.dataset.failedText || '');
        }
    };

    placeAddressInput.addEventListener('blur', () => resolveAddress());
    placeAddressInput.addEventListener('change', () => resolveAddress());
    resolveButton?.addEventListener('click', (event) => {
        event.preventDefault();
        resolveAddress({ force: true });
    });
    provinceInput?.addEventListener('change', () => {
        if (placeAddressInput.value.trim()) {
            resolveAddress({ force: true });
        }
    });
}

// Real-time notification bell: update the badge and recent list without a reload.
const notificationsSummaryUrl = document.querySelector('meta[name="notifications-summary-url"]')?.content;
const currentUserId = document.querySelector('meta[name="auth-user-id"]')?.content;
const notificationItems = document.querySelector('[data-notification-items]');
const notificationBadge = document.querySelector('[data-notification-badge]');
const notificationPill = document.querySelector('[data-notification-pill]');
const notificationFooter = document.querySelector('[data-notification-footer]');
const activeChatPeer = document.querySelector('.th-chat-shell[data-peer]')?.dataset.peer || '';

let lastUnreadCount = null;

const renderNotificationSummary = (data) => {
    const unread = Number(data?.unread || 0);
    const unreadIncreased = lastUnreadCount !== null && unread > lastUnreadCount;
    lastUnreadCount = unread;

    if (notificationBadge) {
        notificationBadge.textContent = unread > 99 ? '99+' : String(unread);
        notificationBadge.hidden = unread <= 0;
    }
    if (notificationPill) {
        notificationPill.textContent = String(unread);
        notificationPill.hidden = unread <= 0;
    }

    const notifications = Array.isArray(data?.notifications) ? data.notifications : null;

    if (!notifications || !notificationItems) {
        return;
    }

    notificationItems.replaceChildren();

    if (notifications.length === 0) {
        const empty = document.createElement('div');
        empty.className = 'th-dropdown-empty';
        const icon = document.createElement('i');
        icon.className = 'bi bi-bell-slash';
        icon.setAttribute('aria-hidden', 'true');
        const label = document.createElement('span');
        label.textContent = notificationItems.dataset.emptyText || '';
        empty.append(icon, label);
        notificationItems.append(empty);
    } else {
        notifications.forEach(notification => {
            const link = document.createElement('a');
            link.className = 'th-notif-item' + (notification.read ? '' : ' is-unread');
            link.href = notification.url || '/chat';
            const iconWrap = document.createElement('span');
            iconWrap.className = 'th-notif-icon';
            iconWrap.setAttribute('aria-hidden', 'true');
            const icon = document.createElement('i');
            icon.className = 'bi bi-chat-dots';
            iconWrap.append(icon);
            const copy = document.createElement('span');
            const title = document.createElement('strong');
            title.textContent = notification.label || '';
            const time = document.createElement('small');
            time.textContent = notification.time || '';
            copy.append(title, time);
            link.append(iconWrap, copy);
            notificationItems.append(link);
        });
    }

    if (notificationFooter) {
        notificationFooter.hidden = notifications.length === 0;
    }

    if (unreadIncreased && window.location.pathname === '/chat' && !activeChatPeer) {
        window.location.reload();
    }
};

const refreshNotifications = async () => {
    if (!notificationsSummaryUrl) {
        return;
    }
    try {
        const response = await fetch(notificationsSummaryUrl, {
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            credentials: 'same-origin',
        });
        if (!response.ok) {
            return;
        }
        renderNotificationSummary(await response.json());
    } catch (error) {
        // Keep the existing badge when the refresh request fails.
    }
};

window.travelHubNotifications = { refresh: refreshNotifications };

if (currentUserId && window.Echo) {
    window.Echo.private(`user.${currentUserId}`).listen('MessageSent', event => {
        const message = event?.message;
        if (!message || String(message.sender_id) === String(currentUserId)) {
            return;
        }
        if (activeChatPeer && String(message.sender_id) === String(activeChatPeer)) {
            return;
        }
        refreshNotifications();
    });
}

// Polling fallback for hosting without a running Reverb WebSocket server.
if (notificationsSummaryUrl) {
    refreshNotifications();
    window.setInterval(() => {
        if (document.visibilityState === 'visible') {
            refreshNotifications();
        }
    }, 8000);
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') {
            refreshNotifications();
        }
    });
}
