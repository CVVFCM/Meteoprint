/*
 * Anonymous visitor identity + favorites mirror, both in localStorage.
 *
 * The visitor id is a browser-generated UUID — the only credential of the favorites
 * API. The favorites mirror (a slug array) exists purely for instant star-state paint
 * on shared-cached pages; the server list is the source of truth and rewrites it.
 */

const VISITOR_KEY = 'meteoprint.visitor';
const FAVORITES_KEY = 'meteoprint.favorites';

/** Returns the visitor id, minting one on first use. */
export function visitorId() {
    let id = localStorage.getItem(VISITOR_KEY);
    if (!id) {
        id = crypto.randomUUID();
        localStorage.setItem(VISITOR_KEY, id);
    }

    return id;
}

/** Returns the visitor id only if one already exists (never mints). */
export function existingVisitorId() {
    return localStorage.getItem(VISITOR_KEY);
}

/** @returns {string[]} slugs of locally known favorites */
export function favoriteSlugs() {
    try {
        const parsed = JSON.parse(localStorage.getItem(FAVORITES_KEY));

        return Array.isArray(parsed) ? parsed : [];
    } catch {
        return [];
    }
}

/** @param {string[]} slugs */
export function storeFavoriteSlugs(slugs) {
    localStorage.setItem(FAVORITES_KEY, JSON.stringify(slugs));
}
