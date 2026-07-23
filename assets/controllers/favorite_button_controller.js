import { Controller } from '@hotwired/stimulus';
import { visitorId, existingVisitorId, favoriteSlugs, storeFavoriteSlugs } from '../visitor.js';

/*
 * Star button on forecast pages.
 *
 * The server always renders the button un-pressed (the page is shared-cached and must
 * stay identical for every visitor); connect() re-paints from the localStorage mirror
 * on every Turbo visit. Toggling is optimistic: mirror + UI flip first, then a
 * fire-and-forget API call, reverted on failure.
 *
 * Usage: <button data-controller="favorite-button" data-action="favorite-button#toggle"
 *                data-favorite-button-slug-value="..."
 *                data-favorite-button-label-add-value="..."
 *                data-favorite-button-label-remove-value="..." aria-pressed="false">
 */
export default class extends Controller {
    static values = { slug: String, labelAdd: String, labelRemove: String };

    connect() {
        // Instant paint from the local mirror, then reconcile with the server (the
        // mirror can lag — e.g. right after a custom spot was auto-favorited, or on
        // another device sharing nothing but the page).
        this.toggled = false;
        this.paint(favoriteSlugs().includes(this.slugValue));
        this.reconcile();
    }

    async reconcile() {
        const visitor = existingVisitorId();
        if (!visitor) {
            return;
        }

        try {
            const response = await fetch(`/api/favorites?visitor=${visitor}`);
            if (!response.ok) {
                return;
            }
            const { favorites } = await response.json();
            const slugs = favorites.map((favorite) => favorite.slug);
            // A user toggle while the request was in flight wins over the stale answer.
            if (this.toggled) {
                return;
            }
            storeFavoriteSlugs(slugs);
            this.paint(slugs.includes(this.slugValue));
        } catch {
            // Offline or transient failure — keep the mirror's answer.
        }
    }

    async toggle() {
        this.toggled = true;
        const wasFavorite = favoriteSlugs().includes(this.slugValue);
        this.store(!wasFavorite);
        this.paint(!wasFavorite);

        try {
            const response = wasFavorite
                ? await fetch(`/api/favorites/${this.slugValue}?visitor=${visitorId()}`, { method: 'DELETE' })
                : await fetch('/api/favorites', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ visitor: visitorId(), slug: this.slugValue }),
                });
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }
        } catch {
            // Revert the optimistic flip; the next page load re-syncs from the server.
            this.store(wasFavorite);
            this.paint(wasFavorite);
        }
    }

    paint(isFavorite) {
        this.element.setAttribute('aria-pressed', isFavorite ? 'true' : 'false');
        this.element.setAttribute('aria-label', isFavorite ? this.labelRemoveValue : this.labelAddValue);
    }

    store(isFavorite) {
        const slugs = favoriteSlugs().filter((slug) => slug !== this.slugValue);
        if (isFavorite) {
            slugs.push(this.slugValue);
        }
        storeFavoriteSlugs(slugs);
    }
}
