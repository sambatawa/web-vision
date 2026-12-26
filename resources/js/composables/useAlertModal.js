import { ref, readonly } from 'vue';

const activeAlert = ref(null);
let alertSeq = 0;

/**
 * Global alert & confirmation popup modal controller.
 *
 * Supported variants: 'warning' | 'error' | 'success' | 'info' | 'confirm'
 */
function openAlert(options = {}) {
    return new Promise((resolve) => {
        if (activeAlert.value?.resolve) {
            activeAlert.value.resolve(false);
        }

        alertSeq += 1;
        activeAlert.value = {
            id: alertSeq,
            variant: options.variant || 'info',
            eyebrow: options.eyebrow || '',
            title: options.title || '',
            message: options.message || '',
            details: Array.isArray(options.details) ? options.details.filter(Boolean) : [],
            confirmText: options.confirmText || '',
            cancelText: options.cancelText || '',
            showCancel: Boolean(options.showCancel),
            dangerConfirm: Boolean(options.dangerConfirm),
            onAction: typeof options.onAction === 'function' ? options.onAction : null,
            resolve,
        };
    });
}

function closeAlert(result = false) {
    const current = activeAlert.value;
    activeAlert.value = null;
    if (current?.resolve) {
        current.resolve(result);
    }
}

async function confirmAlert() {
    const current = activeAlert.value;
    if (!current) return;
    activeAlert.value = null;
    if (current.onAction) {
        await current.onAction();
    }
    if (current.resolve) {
        current.resolve(true);
    }
}

export function showAlertModal(options) {
    return openAlert(options);
}

export function showConfirmModal(options) {
    return openAlert({
        variant: 'confirm',
        showCancel: true,
        ...options,
    });
}

export function useAlertModal() {
    return {
        activeAlert: readonly(activeAlert),
        showAlert: openAlert,
        showConfirm: showConfirmModal,
        closeAlert,
        confirmAlert,
    };
}
