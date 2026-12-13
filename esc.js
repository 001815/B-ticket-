/*
 * HTML-escape helper used by every page that builds markup from API data.
 * Always wrap text that came from a user (names, cities, plates, messages...)
 * in esc() before putting it inside a template string passed to .html().
 */
function esc(value) {
    if (value === null || value === undefined) return "";
    return String(value)
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#39;");
}
