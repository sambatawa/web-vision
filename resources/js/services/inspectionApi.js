const API_BASE = '/api';

function getCsrfToken() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') : '';
}

async function rawRequest(url, options = {}) {
    const res = await fetch(url, {
        cache: 'no-store',
        credentials: 'same-origin',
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
        let errors = null;
        try {
            const errBody = await res.json();
            if (errBody?.errors) {
                errors = errBody.errors;
                const firstKey = Object.keys(errBody.errors)[0];
                if (firstKey && Array.isArray(errBody.errors[firstKey])) {
                    message = errBody.errors[firstKey][0];
                }
            } else if (errBody?.message) {
                message = errBody.message;
            } else if (errBody?.error) {
                message = errBody.error;
            }
        } catch {
        }
        const error = new Error(message);
        error.errors = errors;
        error.status = res.status;
        throw error;
    }

    return res.json();
}

function request(path, options = {}) {
    return rawRequest(`${API_BASE}${path}`, options);
}

export function fetchInspectionState() {
    return request('/inspection');
}

export function saveInspectionSettings(settings) {
    return rawRequest('/pengaturan/simpan', {
        method: 'PUT',
        body: JSON.stringify(settings),
    });
}

export function fetchUsersList() {
    return rawRequest('/pengguna/list');
}

export function createUserAccount(payload) {
    return rawRequest('/pengguna', {
        method: 'POST',
        body: JSON.stringify(payload),
    });
}

export function updateUserAccount(id, payload) {
    return rawRequest(`/pengguna/${id}`, {
        method: 'PUT',
        body: JSON.stringify(payload),
    });
}

export function deleteUserAccount(id) {
    return rawRequest(`/pengguna/${id}`, {
        method: 'DELETE',
    });
}

export function generateUserResetCode(id) {
    return rawRequest(`/pengguna/${id}/reset-code`, {
        method: 'POST',
    });
}
