import { Controller } from '@hotwired/stimulus';

const STORAGE_KEY = 'cookie-consent';

/*
 * Cookie banner: shows until the user accepts, then remembers the choice in localStorage.
 */
export default class extends Controller {
    connect() {
        if (localStorage.getItem(STORAGE_KEY) !== 'accepted') {
            this.element.hidden = false;
        }
    }

    accept() {
        localStorage.setItem(STORAGE_KEY, 'accepted');
        this.element.hidden = true;
    }
}
