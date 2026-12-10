import { ref } from 'vue';
import { useInspectionData } from './useInspectionData';

export const shiftOptions = [
    'Shift 1 (07:00 - 15:00)',
    'Shift 2 (15:00 - 23:00)',
    'Shift 3 (23:00 - 07:00)',
];

export function useSettings() {
    const {
        operatorName,
        operatorRole,
        activeShift,
        operatorInitials,
        notifyOnFail,
        notifySound,
        notifyStorageLow,
        storageWarnThreshold,
        storageTotalGb,
        storageUsedGb,
        storageStatus,
        persistSettings,
    } = useInspectionData();

    const savedFeedback = ref('');

    function showFeedback(message) {
        savedFeedback.value = message;
        setTimeout(() => {
            savedFeedback.value = '';
        }, 2800);
    }

    async function saveSettings() {
        try {
            await persistSettings();
            showFeedback('Pengaturan profil & notifikasi berhasil disimpan.');
        } catch (err) {
            showFeedback(`Gagal simpan: ${err.message}`);
        }
    }

    async function applyStoragePreset(usedGb) {
        storageUsedGb.value = usedGb;
        try {
            await persistSettings();
            showFeedback(`Simulasi storage Raspi diperbarui (${storageStatus.value.percent}%).`);
        } catch (err) {
            showFeedback(`Gagal update storage: ${err.message}`);
        }
    }

    async function toggleNotification(field) {
        if (field === 'storage') notifyStorageLow.value = !notifyStorageLow.value;
        else if (field === 'fail') notifyOnFail.value = !notifyOnFail.value;
        else if (field === 'sound') notifySound.value = !notifySound.value;

        try {
            await persistSettings();
            showFeedback('Pengaturan notifikasi diperbarui.');
        } catch (err) {
            showFeedback(`Gagal memperbarui notifikasi: ${err.message}`);
        }
    }

    async function saveThreshold() {
        try {
            await persistSettings();
            showFeedback(`Ambang batas storage disimpan (≥ ${storageWarnThreshold.value}%).`);
        } catch (err) {
            showFeedback(`Gagal simpan ambang batas: ${err.message}`);
        }
    }

    async function resetDefaults() {
        operatorName.value = 'Inas Samara';
        operatorRole.value = 'Carton Vision Line';
        activeShift.value = 'Shift 1 (07:00 - 15:00)';
        notifyOnFail.value = true;
        notifySound.value = true;
        notifyStorageLow.value = true;
        storageWarnThreshold.value = 85;
        storageTotalGb.value = 32;
        storageUsedGb.value = 28.4;

        try {
            await persistSettings();
            showFeedback('Pengaturan dikembalikan ke default.');
        } catch (err) {
            showFeedback(`Gagal reset: ${err.message}`);
        }
    }

    return {
        operatorName,
        operatorRole,
        activeShift,
        operatorInitials,
        shiftOptions,
        notifyOnFail,
        notifySound,
        notifyStorageLow,
        storageWarnThreshold,
        storageTotalGb,
        storageUsedGb,
        storageStatus,
        savedFeedback,
        saveSettings,
        applyStoragePreset,
        toggleNotification,
        saveThreshold,
        resetDefaults,
    };
}
