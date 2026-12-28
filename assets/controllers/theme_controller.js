import {Controller} from '@hotwired/stimulus';

const STORAGE_KEY = 'meteoprint.theme';
const CYCLE = ['auto', 'light', 'dark'];

/*
 * Three-state theme switch: auto (follow the OS) → light → dark.
 *
 * The chosen theme is stamped on <html data-theme> and persisted in
 * localStorage; the inline pre-paint script in base.html.twig replays it
 * before CSS resolves on the next page load. "auto" removes the attribute so
 * prefers-color-scheme decides. The <html> attribute survives Turbo visits
 * (Turbo swaps <body> only), so connect() just repaints the button.
 */
export default class extends Controller {
    static values = {
        labelAuto: String,
        labelLight: String,
        labelDark: String,
    };

    connect() {
        this.paint(this.current());
    }

    cycle() {
        const next = CYCLE[(CYCLE.indexOf(this.current()) + 1) % CYCLE.length];

        if (next === 'auto') {
            delete document.documentElement.dataset.theme;
        } else {
            document.documentElement.dataset.theme = next;
        }

        try {
            if (next === 'auto') {
                localStorage.removeItem(STORAGE_KEY);
            } else {
                localStorage.setItem(STORAGE_KEY, next);
            }
        } catch {
            // Storage blocked: the attribute still applies for this page.
        }

        this.paint(next);
    }

    current() {
        const theme = document.documentElement.dataset.theme;

        return theme === 'light' || theme === 'dark' ? theme : 'auto';
    }

    paint(theme) {
        const labels = {
            auto: this.labelAutoValue,
            light: this.labelLightValue,
            dark: this.labelDarkValue,
        };
        this.element.setAttribute('aria-label', labels[theme]);
        this.element.setAttribute('title', labels[theme]);
        this.element.dataset.themeState = theme;
    }
}
