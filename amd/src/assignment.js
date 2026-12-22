// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Connects a spectrum, the fields of its peaks and the structure. The fields also work by themselves.
 *
 * @module     qtype_unichem/assignment
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {init as initCanvas} from 'qtype_unichem/canvas';
import {init as initPlot} from 'qtype_unichem/plot';

/**
 * A spectrum whose peaks are assigned to atoms.
 */
class Assignment {
    /**
     * Constructor.
     *
     * @param {HTMLElement} root Element of the spectrum in the template qtype_unichem/spectra_task.
     * @param {Plot} plot Diagram.
     * @param {Canvas|null} canvas Structure.
     */
    constructor(root, plot, canvas) {
        this.plot = plot;
        this.canvas = canvas;
        this.rows = [...root.querySelectorAll('[data-uch-letter]')];
        this.rows.forEach((row) => {
            const input = row.querySelector('input');
            input.addEventListener('focus', () => this.choose(row));
            input.addEventListener('input', () => this.show());
        });
        plot.onPlace = (place) => this.chooseNearest(place);
        if (canvas) {
            canvas.listenForChoice((item) => this.toggle(item));
        }
        if (this.rows.length) {
            this.choose(this.rows[0]);
        }
    }

    /**
     * Work on a peak.
     *
     * @param {HTMLElement} row Row of the peak.
     */
    choose(row) {
        this.row = row;
        this.rows.forEach((one) => one.classList.toggle('uch-current', one === row));
        this.plot.setActive(row.dataset.uchLetter);
        this.show();
    }

    /**
     * Work on the peak that is closest to a place in the diagram.
     *
     * @param {Object} place Place.
     */
    chooseNearest(place) {
        const labels = this.plot.config.labels.filter(({text}) => text);
        if (labels.length) {
            const [nearest] = labels.sort((one, other) => Math.abs(one.x - place.x) - Math.abs(other.x - place.x));
            this.rows.find((row) => row.dataset.uchLetter === nearest.text)?.querySelector('input').focus();
        }
    }

    /**
     * Numbers of the atoms in the current field.
     *
     * @returns {number[]}
     */
    getNumbers() {
        const text = this.row?.querySelector('input').value ?? '';
        return [...new Set((text.match(/\d+/g) ?? []).map(Number))];
    }

    /**
     * Mark the atoms of the current field in the structure.
     */
    show() {
        this.canvas?.setMarks(this.getNumbers());
    }

    /**
     * Add atoms to the current field, or take them out.
     *
     * @param {Object} item Atom or bond.
     */
    toggle(item) {
        const input = this.row?.querySelector('input');
        if (!input || input.readOnly) {
            return;
        }
        const {structure} = this.canvas;
        const chosen = (item.from ? [item.from, item.to] : [item]).map((atom) => structure.getNumber(atom));
        const before = this.getNumbers();
        const isIn = chosen.every((number) => before.includes(number));
        const numbers = isIn
            ? before.filter((number) => !chosen.includes(number)) : [...new Set([...before, ...chosen])];
        input.value = numbers.sort((one, other) => one - other)
            .filter((number) => structure.atoms[number - 1])
            .map((number) => this.canvas.getName(structure.atoms[number - 1])).join(', ');
        input.dispatchEvent(new Event('change', {bubbles: true}));
        this.show();
        this.canvas.announce(`${this.row.dataset.uchLetter}: ${input.value || this.canvas.texts.none}`);
    }
}

/**
 * Start a spectrum.
 *
 * @param {string} id Id of the element.
 * @returns {Promise<void>}
 */
export const init = async(id) => {
    const [plot, canvas] = await Promise.all([initPlot(`${id}-plot`), initCanvas(`${id}-structure`)]);
    if (plot) {
        new Assignment(document.getElementById(id), plot, canvas);
    }
};
