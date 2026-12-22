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
 * Lines of energy profiles and of changes of a gas as lists of points.
 *
 * @module     qtype_unichem/curves
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/** @type {number} Half of the length of the flat line of a state, as a share of the distance between two points. */
const FLAT = 0.22;

/** @type {number} Number of pieces of a curved line. */
const PIECES = 40;

/** @type {number[]} Shares of the way along a curved line. */
const SHARES = Array.from({length: PIECES + 1}, (value, index) => index / PIECES);

/**
 * Lines of an energy profile. Between points without an energy there is no line.
 *
 * @param {Object[]} stops Points at the places 1, 2, ... with energy (number or null) and transition.
 * @returns {number[][][]} Lines.
 */
export const fromStops = (stops) => {
    const ends = stops.map(({transition}) => transition ? 0 : FLAT);
    const lines = [];
    stops.forEach(({energy}, index) => {
        if (energy === null) {
            return;
        }
        const place = index + 1;
        if (ends[index]) {
            lines.push([[place - FLAT, energy], [place + FLAT, energy]]);
        }
        const next = stops[index + 1]?.energy ?? null;
        if (next !== null) {
            const [from, to] = [place + ends[index], place + 1 - ends[index + 1]];
            lines.push(SHARES.map((share) => [
                from + share * (to - from), energy + (next - energy) * (1 - Math.cos(Math.PI * share)) / 2,
            ]));
        }
    });
    return lines;
};

/**
 * Lines of the changes of a gas.
 *
 * @param {Object[]} legs Changes with from and to (volume and pressure), and bent, whether the temperature or the heat is constant.
 * @returns {number[][][]} Lines.
 */
export const fromLegs = (legs) => legs.map(({from, to, bent}) => {
    const canBend = Math.min(...from, ...to) > 0 && Math.abs(Math.log(to[0] / from[0])) > 1e-6;
    if (!bent || !canBend) {
        return [from, to];
    }
    // Both kinds of curved lines are powers of the volume. The ends determine the exponent.
    const exponent = Math.log(to[1] / from[1]) / Math.log(to[0] / from[0]);
    return SHARES.map((share) => {
        const volume = from[0] + share * (to[0] - from[0]);
        return [volume, from[1] * (volume / from[0]) ** exponent];
    });
});
