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
 * Connects an energy profile with the fields of its points. The fields also work by themselves.
 *
 * @module     qtype_unichem/profile
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {init as initPlot} from 'qtype_unichem/plot';
import {readNumber} from 'qtype_unichem/titration';

/**
 * An energy profile with points to place.
 */
class Profile {
    /**
     * Constructor.
     *
     * @param {HTMLElement} root Element of the template qtype_unichem/profile_task.
     * @param {Plot} plot Diagram.
     */
    constructor(root, plot) {
        this.plot = plot;
        this.stops = plot.config.stops;
        this.inputs = [...root.querySelectorAll('[data-uch-stop]')].map((row) => row.querySelector('input'));
        this.inputs.forEach((input) => input?.addEventListener('input', () => this.show()));
        if (this.inputs.some((input) => input && !input.readOnly)) {
            plot.onPlace = (place) => this.place(place);
        }
        this.show();
    }

    /**
     * Draw the profile with the energies in the fields.
     */
    show() {
        this.plot.setStops(this.stops.map((stop, index) => {
            const energy = readNumber(this.inputs[index]?.value);
            return this.inputs[index] ? {...stop, energy: isNaN(energy) ? null : energy} : stop;
        }));
    }

    /**
     * Move the point next to a place to its height.
     *
     * @param {Object} place Place.
     */
    place(place) {
        const index = Math.min(this.stops.length, Math.max(1, Math.round(place.x))) - 1;
        const input = this.inputs[index];
        if (!input || input.readOnly) {
            return;
        }
        const [low, high] = this.plot.config.range;
        const digits = Math.max(0, 2 - Math.floor(Math.log10(high - low)));
        input.value = String(Number(place.y.toFixed(digits)));
        input.dispatchEvent(new Event('change', {bubbles: true}));
        this.show();
    }
}

/**
 * Start an energy profile.
 *
 * @param {string} id Id of the element.
 * @returns {Promise<void>}
 */
export const init = async(id) => {
    const plot = await initPlot(`${id}-plot`);
    if (plot) {
        new Profile(document.getElementById(id), plot);
    }
};
