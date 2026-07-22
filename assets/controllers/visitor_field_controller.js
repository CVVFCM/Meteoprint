import { Controller } from '@hotwired/stimulus';
import { visitorId } from '../visitor.js';

/*
 * Fills the hidden visitor-id field of the custom-spot form from localStorage
 * (minting the id — the visitor is about to own a spot).
 *
 * Usage: {{ form_start(form, {attr: {'data-controller': 'visitor-field'}}) }}
 */
export default class extends Controller {
    connect() {
        const input = this.element.querySelector('input[name$="[visitorId]"]');
        if (input) {
            input.value = visitorId();
        }
    }
}
