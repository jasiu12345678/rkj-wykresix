import { Controller } from '@hotwired/stimulus';

/*
 * Copies the share link. If the browser blocks the clipboard (e.g. no HTTPS),
 * the link is selected so the user can copy it by hand.
 */
export default class extends Controller {
    static targets = ['source', 'button'];

    async copy() {
        this.sourceTarget.select();

        try {
            await navigator.clipboard.writeText(this.sourceTarget.value);
            this.buttonTarget.textContent = 'Skopiowano';
        } catch {
            this.buttonTarget.textContent = 'Zaznaczono';
        }
    }
}
