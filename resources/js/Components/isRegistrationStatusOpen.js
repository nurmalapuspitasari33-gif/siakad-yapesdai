const openStatuses = new Set(['1', 'true', 'active', 'aktif', 'dibuka', 'open']);

export default function isRegistrationStatusOpen(status) {
    if (typeof status === 'boolean') {
        return status;
    }

    if (typeof status === 'number') {
        return status === 1;
    }

    return openStatuses.has(String(status ?? '').trim().toLowerCase());
}
