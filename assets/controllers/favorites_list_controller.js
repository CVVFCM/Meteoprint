import { Controller } from '@hotwired/stimulus';
import { existingVisitorId, storeFavoriteSlugs } from '../visitor.js';

/*
 * Homepage favorites section: fetches the visitor's favorites and renders them.
 *
 * The section's server HTML is identical for everyone (the service worker caches
 * navigated pages); all personalization happens here, on every Turbo visit.
 * Rendering uses createElement/textContent exclusively — custom spot names are
 * user-controlled and must never reach innerHTML.
 *
 * Usage: <section data-controller="favorites-list"
 *                 data-favorites-list-{confirm,delete-label,hours-label}-value="...">
 *            <ul data-favorites-list-target="list" hidden></ul>
 *            <p data-favorites-list-target="empty" hidden>...</p>
 */
export default class extends Controller {
    static targets = ['list', 'empty'];
    static values = { confirm: String, deleteLabel: String, hoursLabel: String };

    async connect() {
        const visitor = existingVisitorId();
        if (!visitor) {
            this.showEmpty();

            return;
        }

        try {
            const response = await fetch(`/api/favorites?visitor=${visitor}`);
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }
            const { favorites } = await response.json();

            // The server list is the source of truth — refresh the local mirror.
            storeFavoriteSlugs(favorites.map((favorite) => favorite.slug));
            this.render(favorites, visitor);
        } catch {
            this.showEmpty();
        }
    }

    render(favorites, visitor) {
        if (0 === favorites.length) {
            this.showEmpty();

            return;
        }

        this.listTarget.replaceChildren(...favorites.map((favorite) => this.renderItem(favorite, visitor)));
        this.listTarget.hidden = false;
        this.emptyTarget.hidden = true;
    }

    renderItem(favorite, visitor) {
        const item = document.createElement('li');
        item.className = 'home__favorites-item';

        const link = document.createElement('a');
        link.className = 'home__favorites-link';
        link.href = favorite.url;
        link.textContent = favorite.name;
        item.append(link);

        const hours = document.createElement('a');
        hours.className = 'home__favorites-hours';
        hours.href = favorite.hoursUrl;
        hours.textContent = this.hoursLabelValue;
        item.append(hours);

        if (favorite.deletable) {
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'home__favorites-delete';
            remove.textContent = this.deleteLabelValue;
            remove.addEventListener('click', () => this.deleteSpot(favorite.slug, item, visitor));
            item.append(remove);
        }

        return item;
    }

    async deleteSpot(slug, item, visitor) {
        if (!window.confirm(this.confirmValue)) {
            return;
        }

        try {
            const response = await fetch(`/api/spots/${slug}?visitor=${visitor}`, { method: 'DELETE' });
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }
            item.remove();
            storeFavoriteSlugs(
                Array.from(this.listTarget.querySelectorAll('.home__favorites-link'))
                    .map((link) => new URL(link.href).pathname.replace('/forecast/', '')),
            );
            if (0 === this.listTarget.children.length) {
                this.showEmpty();
            }
        } catch {
            // Leave the item in place; the next visit re-syncs.
        }
    }

    showEmpty() {
        this.listTarget.hidden = true;
        this.emptyTarget.hidden = false;
    }
}
