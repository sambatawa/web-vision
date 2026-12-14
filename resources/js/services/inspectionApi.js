const API_BASE = '/api';

function getCsrfToken() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') : '';
}

async function request(path, options = {}) {
    const res = await fetch(`${API_BASE}${path}`, {
        cache: 'no-store',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': getCsrfToken(),
            ...(options.headers || {}),
        },
        ...options,
    });

    if (!res.ok) {
        let message = `HTTP ${res.status}`;
        try {
            const errBody = await res.json();
            if (errBody?.message) message = errBody.message;
            else if (errBody?.error) message = errBody.error;
        } catch {
            // ignore non-JSON error body
        }
        throw new Error(message);
    }

    return res.json();
}

export function fetchInspectionState() {
    return request('/inspection');
}

export function submitCartonInspection(payload = null) {
    return request('/inspection/simulate', {
        method: 'POST',
        body: JSON.stringify(payload || {}),
    });
}

export function saveInspectionSettings(settings) {
    return request('/settings', {
        method: 'PUT',
        body: JSON.stringify(settings),
    });
}
