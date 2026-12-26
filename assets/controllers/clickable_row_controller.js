import { Controller } from '@hotwired/stimulus';

/*
 * A clickable table row (docs/04, "Tableau : tri, ligne cliquable" ; US-009).
 *
 * The row only changed background on hover, promising a click that never happened. The project
 * name stays a real link: it carries the keyboard and the screen reader, and this controller only
 * widens the target for the mouse. So a row never becomes the sole way to reach its page.
 *
 * A click on anything already interactive, or made to select text, is left alone.
 */
export default class extends Controller {
    open(event) {
        const row = event.target.closest('tr[data-href]');
        if (!row || event.target.closest('a, button, input, label, select, textarea')) {
            return;
        }
        if (!(window.getSelection()?.isCollapsed ?? true)) {
            return;
        }
        window.location.assign(row.dataset.href);
    }
}
