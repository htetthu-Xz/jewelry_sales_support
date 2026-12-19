const key = 'jewelry:receipt-arrival';

// Best-effort, tab-scoped decoration only. The receipt URL never depends on storage.
export function markReceiptArrival(path) {
    try { window.sessionStorage.setItem(key, path); } catch { /* Storage may be blocked. */ }
}

export function takeReceiptArrival(path) {
    try {
        if (window.sessionStorage.getItem(key) !== path) return false;
        window.sessionStorage.removeItem(key);
        return true;
    } catch {
        return false;
    }
}
