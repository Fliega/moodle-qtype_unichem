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
 * Connects a diagram of pressure and volume with the fields of its states and changes. The fields also work by themselves.
 *
 * @module     qtype_unichem/gas
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {init as initPlot} from 'qtype_unichem/plot';
import {readNumber} from 'qtype_unichem/titration';

/** @type {string[]} Changes with a curved line. */
const BENT = ['isothermal', 'adiabatic'];

/**
 * Changes of a gas with states to place.
 */
class Gas {
    /**
     * Constructor.
     *
     * @param {HTMLElement} root Element of the template qtype_unichem/gas_task.
     * @param {Plot} plot Diagram.
     */
    constructor(root, plot) {
        this.plot = plot;
        this.rows = [...root.querySelectorAll('[data-uch-point]')];
        this.steps = [...root.querySelectorAll('[data-uch-process]')];
        this.isClosed = 'uchClosed' in root.dataset;
        const open = this.rows.filter((row) => row.querySelector('input'));
        if (!open.length) {
            // The whole path is shown already.
            return;
        }
        open.forEach((row) => row.querySelectorAll('input').forEach((input) => {
            input.addEventListener('focus', () => this.choose(row));
            input.addEventListener('input', () => this.show());
        }));
        this.steps.forEach((step) => step.querySelector('select')?.addEventListener('change', () => this.show()));
        plot.onPlace = (place) => this.place(place);
        this.choose(open[0]);
    }

    /**
     * Work on a state.
     *
     * @param {HTMLElement} row Row of the state.
     */
    choose(row) {
        this.row = row;
        this.rows.forEach((one) => one.classList.toggle('uch-current', one === row));
        this.plot.setActive(row.dataset.uchPoint);
        this.show();
    }

    /**
     * Volume and pressure in a row.
     *
     * @param {HTMLElement} row Row.
     * @returns {number[]} NaN for values that are missing.
     */
    read(row) {
        return ['volume', 'pressure'].map((kind) => {
            const cell = row.querySelector(`[data-uch-kind="${kind}"]`);
            return readNumber(cell.querySelector('input')?.value ?? cell.dataset.uchGiven);
        });
    }

    /**
     * Show the states and the lines between them.
     */
    show() {
        const states = this.rows.map((row) => this.read(row));
        const isKnown = (state) => state.every((value) => !isNaN(value));
        const marks = states.map(([x, y], index) => ({x, y, text: String(index + 1)}));
        const ends = this.isClosed ? [...states, states[0]] : states;
        const legs = this.steps.map((step, index) => ({
            from: ends[index],
            to: ends[index + 1],
            bent: BENT.includes(step.dataset.uchProcess || step.querySelector('select')?.value),
        }));
        this.plot.setLegs(legs.filter(({from, to}) => isKnown(from) && isKnown(to)));
        this.plot.setMarks(marks.filter((mark, index) => isKnown(states[index])));
    }

    /**
     * Put the current state at a place in the diagram.
     *
     * @param {Object} place Place.
     */
    place(place) {
        const {axis, range} = this.plot.config;
        const write = (value, size) => String(Number(value.toFixed(Math.max(0, 2 - Math.floor(Math.log10(size))))));
        const values = {volume: write(place.x, axis[1]), pressure: write(place.y, range[1])};
        Object.entries(values).forEach(([kind, value]) => {
            const input = this.row.querySelector(`[data-uch-kind="${kind}"] input`);
            if (input && !input.readOnly) {
                input.value = value;
                input.dispatchEvent(new Event('change', {bubbles: true}));
            }
        });
        this.show();
    }
}

/**
 * Start a diagram of pressure and volume.
 *
 * @param {string} id Id of the element.
 * @returns {Promise<void>}
 */
export const init = async(id) => {
    const plot = await initPlot(`${id}-plot`);
    if (plot) {
        new Gas(document.getElementById(id), plot);
    }
};
