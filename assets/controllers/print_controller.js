import { Controller } from '@hotwired/stimulus';

/*
 * Opens the browser's print dialog for the bulletin on screen.
 *
 * Usage: <button type="button" data-controller="print" data-action="print#open">
 */
export default class extends Controller {
    open() {
        window.print();
    }
}
