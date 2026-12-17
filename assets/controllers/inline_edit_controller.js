import { Controller } from '@hotwired/stimulus';

/*
 * FR-23: Esc in the edited row works like the "Anuluj" link.
 */
export default class extends Controller {
    static targets = ['cancel'];

    cancel() {
        this.cancelTarget.click();
    }
}
