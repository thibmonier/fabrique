import { Controller } from '@hotwired/stimulus';

/*
 * Theme choice (DES-02), kept from one visit to the next in localStorage. Only the theme name is
 * stored there; no token or personal data ever goes to localStorage (rule 11).
 *
 * Light unless the user chose otherwise, whatever the system prefers (US-016, decided by the
 * Product Owner on 2026-12-26): the tool opens in the theme of its mockups.
 *
 * One controller for every screen. The import pages used to drive the theme through a query
 * string, so the same control behaved differently depending on where you stood.
 */
export default class extends Controller {
    static targets = ['choice'];

    connect() {
        this.apply(this.stored() ?? 'light');
    }

    choose(event) {
        const theme = event.currentTarget.dataset.themeChoice;
        try {
            window.localStorage.setItem('theme', theme);
        } catch (e) {
            // Private mode: keep the choice for this page only.
        }
        this.apply(theme);
    }

    apply(theme) {
        document.documentElement.setAttribute('data-theme', theme);
        this.choiceTargets.forEach((choice) => {
            choice.setAttribute('aria-current', choice.dataset.themeChoice === theme ? 'true' : 'false');
        });
    }

    stored() {
        try {
            const value = window.localStorage.getItem('theme');

            return value === 'dark' || value === 'light' ? value : null;
        } catch (e) {
            return null;
        }
    }
}
