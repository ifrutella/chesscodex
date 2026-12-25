// JSON values in localStorage, which can be blocked (private mode) or full.
export const store = {
    // {} when there is nothing to read.
    get(key) { try { return JSON.parse(localStorage.getItem(key)) || {}; } catch { return {}; } },
    // Whether the value was saved.
    set(key, value) { try { localStorage.setItem(key, JSON.stringify(value)); return true; } catch { return false; } },
};
