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
 * Connects a titration curve with the fields of its points. The fields also work by themselves.
 *
 * @module     qtype_unichem/titration
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {init as initPlot} from 'qtype_unichem/plot';

/**
 * Read a number at the start of a text.
 *
 * @param {string|undefined} text Text, possibly with a decimal comma and a unit.
 * @returns {number} NaN if there is none.
 */
export const readNumber = (text) => parseFloat((text ?? '').trim().replace(',', '.').replace('\u2212', '-'));

/**
 * A titration curve with points to find.
 */
class Titration {
    /**
     * Constructor.
     *
     * @param {HTMLElement} root Element of the template qtype_unichem/titration_task.
     * @param {Plot} plot Diagram.
     */
    constructor(root, plot) {
        this.plot = plot;
        this.rows = [...root.querySelectorAll('[data-uch-point]')];
        this.rows.forEach((row) => row.querySelectorAll('input').forEach((input) => {
            input.addEventListener('focus', () => this.choose(row));
            input.addEventListener('input', () => this.show());
        }));
        plot.onPlace = (place) => this.place(place);
        this.choose(this.rows[0]);
    }

    /**
     * Work on a point.
     *
     * @param {HTMLElement} row Row of the point.
     */
    choose(row) {
        this.row = row;
        this.rows.forEach((one) => one.classList.toggle('uch-current', one === row));
        this.plot.setActive(row.dataset.uchPoint);
        this.show();
    }

    /**
     * Field of a row.
     *
     * @param {HTMLElement} row Row.
     * @param {string} kind What it holds: volume or value.
     * @returns {HTMLInputElement|null}
     */
    getInput(row, kind) {
        return row.querySelector(`[data-uch-kind="${kind}"] input`);
    }

    /**
     * Show the points of all rows.
     */
    show() {
        const marks = this.rows.map((row) => ({
            x: readNumber(this.getInput(row, 'volume')?.value ?? row.dataset.uchGiven),
            y: readNumber(this.getInput(row, 'value')?.value),
            text: row.dataset.uchPoint,
        }));
        this.plot.setMarks(marks.filter(({x, y}) => !isNaN(x) && !isNaN(y)));
    }

    /**
     * Put the current point at a place in the diagram.
     *
     * @param {Object} place Place.
     */
    place(place) {
        const [low, high] = this.plot.config.axis;
        const digits = Math.max(0, 3 - Math.ceil(Math.log10(high - low)));
        const values = {volume: place.x.toFixed(digits), value: place.y.toFixed(2)};
        Object.entries(values).forEach(([kind, value]) => {
            const input = this.getInput(this.row, kind);
            if (input && !input.readOnly) {
                input.value = value;
                input.dispatchEvent(new Event('change', {bubbles: true}));
            }
        });
        this.show();
    }
}

/**
 * Start a titration curve.
 *
 * @param {string} id Id of the element.
 * @returns {Promise<void>}
 */
export const init = async(id) => {
    const plot = await initPlot(`${id}-plot`);
    if (plot) {
        new Titration(document.getElementById(id), plot);
    }
};
